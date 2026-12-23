<script setup>
/**
 * Mode Modifier de la fiche Full PNJ / monstre : mêmes emplacements, avec des champs.
 *
 * @example
 * <CreatureSheetIdentityEditor kind="npc" :entity="npc" :portrait-url="url" @saved="reload" @cancel="close" />
 */
import { computed, onMounted, reactive, ref, watch } from "vue";
import axios from "axios";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import InputField from "@/Pages/Molecules/data-input/InputField.vue";
import SelectField from "@/Pages/Molecules/data-input/SelectField.vue";
import TextareaField from "@/Pages/Molecules/data-input/TextareaField.vue";
import RichTextEditorField from "@/Pages/Molecules/data-input/RichTextEditorField.vue";
import CheckboxField from "@/Pages/Molecules/data-input/CheckboxField.vue";
import ConfirmModal from "@/Pages/Molecules/action/ConfirmModal.vue";
import NpcStylePicker from "@/Pages/Molecules/entity/npc/NpcStylePicker.vue";
import CreatureSheetHeader from "@/Pages/Molecules/entity/shared/CreatureSheetHeader.vue";
import { creatureKitErrorMessage, creatureKitRequest } from "@/Utils/entity/creatureKitRequest";
import {
    LIFE_DICE_OPTIONS,
    creatureSheetIdentityPayload,
    readCreatureSheetIdentity,
} from "@/Utils/entity/creatureSheetIdentity";
import { getCreatureSizeOptions, getUserRoleOptions } from "@/Utils/Entity/SharedConstants";
import { HOSTILITY_OPTIONS } from "@/Utils/Entity/Constants";
import { usePermissions } from "@/Composables/permissions/usePermissions";
import { useNotificationStore } from "@/Composables/store/useNotificationStore";
import { specializationSlugFromName } from "@/Utils/entity/specializationStyles";

const props = defineProps({
    kind: { type: String, required: true },
    entity: { type: Object, required: true },
    portraitUrl: { type: String, default: "" },
    canDelete: { type: Boolean, default: false },
});

const emit = defineEmits(["saved", "cancel", "deleted"]);

const notificationStore = useNotificationStore();
const { isAdmin } = usePermissions();
const saving = ref(false);
const uploading = ref(false);
const deleting = ref(false);
const deleteOpen = ref(false);
const options = reactive({
    breeds: [],
    specializations: [],
    monsterRaces: [],
    owners: [],
    styles: [],
});
const stylesReady = ref(false);
const draft = reactive(readCreatureSheetIdentity(props.kind, props.entity));
const fileInput = ref(null);

watch(
    () => Number(props.entity?.id ?? props.entity?._data?.id ?? 0),
    () => {
        Object.assign(draft, readCreatureSheetIdentity(props.kind, props.entity));
    },
);

const isMonster = computed(() => props.kind === "monster");
const entityId = computed(() => Number(props.entity?.id ?? props.entity?._data?.id ?? 0));
const sizeOptions = computed(() => getCreatureSizeOptions());
const hostilityOptions = computed(() => HOSTILITY_OPTIONS.map(({ value, label }) => ({ value, label })));
const roleOptions = computed(() => getUserRoleOptions());
const breedOptions = computed(() => [
    { value: "", label: "—" },
    ...options.breeds.map((row) => ({ value: row.id, label: row.name })),
]);
const specializationOptions = computed(() => [
    { value: "", label: "—" },
    ...options.specializations.map((row) => ({ value: row.id, label: row.name })),
]);
const raceOptions = computed(() => [
    { value: "", label: "— Aucune —" },
    ...options.monsterRaces.map((row) => ({ value: row.id, label: row.name })),
]);
const ownerOptions = computed(() => [
    { value: "", label: "—" },
    ...options.owners.map((row) => ({ value: row.id, label: row.name })),
]);
const specializationSlug = computed(() => {
    const spec = options.specializations.find((row) => Number(row.id) === Number(draft.specialization_id));
    return specializationSlugFromName(spec?.name || "");
});

/**
 * @returns {Promise<void>}
 */
async function loadOptions() {
    try {
        const { data } = await axios.get(route("api.entities.creature-sheet-edit-options"), {
            params: { kind: props.kind },
        });
        options.breeds = Array.isArray(data?.breeds) ? data.breeds : [];
        options.specializations = Array.isArray(data?.specializations) ? data.specializations : [];
        options.monsterRaces = Array.isArray(data?.monster_races) ? data.monster_races : [];
        options.owners = Array.isArray(data?.owners) ? data.owners : [];
    } catch (error) {
        notificationStore.error(creatureKitErrorMessage(error), { duration: 4500 });
    }
    await loadStyles();
}

/**
 * @returns {Promise<void>}
 */
async function loadStyles() {
    if (isMonster.value || !entityId.value) {
        options.styles = [];
        stylesReady.value = true;
        return;
    }
    if (!draft.specialization_id) {
        options.styles = [];
        draft.specialization_style = "";
        stylesReady.value = true;
        return;
    }
    stylesReady.value = false;
    options.styles = [];
    try {
        const { data } = await axios.get(route("entities.npcs.career-progression", { npc: entityId.value }), {
            params: {
                breed_id: draft.breed_id || "",
                specialization_id: draft.specialization_id || "",
            },
        });
        options.styles = Array.isArray(data?.specialization?.styles) ? data.specialization.styles : [];
        const slugs = options.styles.map((row) => String(row.slug || ""));
        if (draft.specialization_style && !slugs.includes(String(draft.specialization_style))) {
            draft.specialization_style = "";
        }
    } catch {
        options.styles = [];
    } finally {
        stylesReady.value = true;
    }
}

watch(
    () => [draft.breed_id, draft.specialization_id],
    () => {
        loadStyles();
    },
);

onMounted(() => {
    loadOptions();
});

/**
 * @returns {Promise<void>}
 */
async function save() {
    if (saving.value || !entityId.value) return;
    saving.value = true;
    try {
        const url = isMonster.value
            ? route("entities.monsters.update", { monster: entityId.value })
            : route("entities.npcs.update", { npc: entityId.value });
        await creatureKitRequest("patch", url, creatureSheetIdentityPayload(props.kind, draft, isAdmin.value));
        notificationStore.success("Fiche mise à jour.", { duration: 2500 });
        emit("saved");
    } catch (error) {
        notificationStore.error(creatureKitErrorMessage(error), { duration: 4500 });
    } finally {
        saving.value = false;
    }
}

/**
 * @param {Event} event
 * @returns {Promise<void>}
 */
async function onPickImage(event) {
    const file = event?.target?.files?.[0];
    if (!file || !entityId.value) return;
    uploading.value = true;
    try {
        const body = new FormData();
        body.append("file", file);
        const type = isMonster.value ? "monsters" : "npcs";
        const { data } = await axios.post(route("api.entities.upload-image", { entityType: type, id: entityId.value }), body, {
            headers: { Accept: "application/json" },
        });
        if (data?.url) {
            draft.image = data.url;
        }
        emit("saved");
    } catch (error) {
        notificationStore.error(creatureKitErrorMessage(error), { duration: 4500 });
    } finally {
        uploading.value = false;
        if (fileInput.value) fileInput.value.value = "";
    }
}

/**
 * @returns {Promise<void>}
 */
async function confirmDelete() {
    if (!props.canDelete || !entityId.value) return;
    deleting.value = true;
    try {
        const type = isMonster.value ? "monsters" : "npcs";
        await axios.delete(route("api.entities.delete", { entityType: type, id: entityId.value }), {
            headers: { Accept: "application/json" },
        });
        deleteOpen.value = false;
        emit("deleted");
    } catch (error) {
        notificationStore.error(creatureKitErrorMessage(error), { duration: 4500 });
    } finally {
        deleting.value = false;
    }
}
</script>

<template>
    <div class="space-y-3" data-cy="creature-sheet-identity-editor">
        <div class="flex flex-wrap items-center gap-2">
            <Btn size="sm" color="primary" type="button" :disabled="saving" data-cy="creature-sheet-save" @click="save">
                Enregistrer
            </Btn>
            <Btn size="sm" variant="ghost" type="button" data-cy="creature-sheet-cancel" @click="emit('cancel')">
                Annuler
            </Btn>
            <Btn
                v-if="canDelete"
                size="sm"
                color="error"
                variant="ghost"
                type="button"
                data-cy="creature-sheet-delete"
                @click="deleteOpen = true"
            >
                Supprimer
            </Btn>
        </div>

        <CreatureSheetHeader :has-description="true" :has-history="!isMonster" history-label="Histoire">
            <template #media>
                <button
                    type="button"
                    class="relative size-full max-h-32 max-w-32 overflow-hidden rounded-lg border border-dashed border-primary-400"
                    data-cy="creature-sheet-image"
                    :disabled="uploading"
                    @click="fileInput?.click()"
                >
                    <img
                        v-if="draft.image || portraitUrl"
                        :src="draft.image || portraitUrl"
                        alt=""
                        class="size-full object-cover"
                    >
                    <span v-else class="flex size-full items-center justify-center text-xs text-primary-300">Image</span>
                    <span class="absolute inset-x-0 bottom-0 bg-base-100/80 py-0.5 text-center text-[10px] uppercase tracking-wide">
                        {{ uploading ? "Envoi…" : "Changer" }}
                    </span>
                </button>
                <input ref="fileInput" type="file" accept="image/*" class="hidden" @change="onPickImage">
            </template>

            <template #level>
                <InputField v-model="draft.level" label="Niveau" class="w-24" />
            </template>

            <template #title>
                <InputField v-model="draft.name" label="Nom" class="min-w-40" />
            </template>

            <template #career>
                <div class="flex min-w-0 flex-col gap-2">
                    <div class="flex min-w-0 flex-wrap items-end gap-2">
                        <SelectField
                            v-if="!isMonster"
                            v-model="draft.breed_id"
                            label="Classe"
                            :options="breedOptions"
                            class="min-w-36"
                        />
                        <SelectField
                            v-if="!isMonster"
                            v-model="draft.specialization_id"
                            label="Spécialisation"
                            :options="specializationOptions"
                            class="min-w-36"
                        />
                        <SelectField
                            v-if="isMonster"
                            v-model="draft.monster_race_id"
                            label="Race"
                            :options="raceOptions"
                            class="min-w-36"
                        />
                    </div>
                    <NpcStylePicker
                        v-if="!isMonster && draft.specialization_id && options.styles.length"
                        compact
                        :styles="options.styles"
                        :model-value="draft.specialization_style"
                        :specialization-slug="specializationSlug || 'artiste'"
                        @update:model-value="(slug) => { draft.specialization_style = slug; }"
                    />
                    <p
                        v-else-if="!isMonster && draft.specialization_id && stylesReady && !options.styles.length"
                        class="text-xs text-base-content/60"
                    >
                        Cette spécialisation n’a pas de style à choisir.
                    </p>
                </div>
            </template>

            <template #secondary>
                <div class="grid w-full grid-cols-2 gap-2 md:grid-cols-3">
                    <SelectField
                        v-if="isMonster"
                        v-model="draft.size"
                        label="Taille"
                        :options="sizeOptions"
                    />
                    <InputField v-else v-model="draft.size" label="Taille" />
                    <InputField v-if="!isMonster" v-model="draft.weight" label="Poids" />
                    <InputField v-if="!isMonster" v-model="draft.age" label="Âge" />
                    <InputField v-model="draft.location" label="Lieu" />
                    <SelectField
                        v-if="isMonster"
                        v-model="draft.hostility"
                        label="Hostilité"
                        :options="hostilityOptions"
                    />
                    <SelectField v-model="draft.life_dice" label="Dé de vie" :options="LIFE_DICE_OPTIONS" />
                    <InputField v-if="isMonster" v-model="draft.life_formula" label="Formule de PV" />
                    <CheckboxField v-if="isMonster" v-model="draft.is_boss" label="Boss" />
                    <InputField v-if="isMonster && draft.is_boss" v-model="draft.boss_pa" label="PA légendaires" />
                </div>
            </template>

            <template #description>
                <RichTextEditorField
                    v-if="!isMonster"
                    v-model="draft.description"
                    label="Description"
                    height="8rem"
                />
                <TextareaField v-else v-model="draft.description" label="Description" :rows="3" />
            </template>

            <template v-if="!isMonster" #history>
                <RichTextEditorField v-model="draft.story" label="Histoire" height="8rem" />
            </template>
        </CreatureSheetHeader>

        <RichTextEditorField
            v-if="!isMonster"
            v-model="draft.npc_role"
            label="Rôle"
            height="6rem"
        />
        <RichTextEditorField
            v-if="!isMonster"
            v-model="draft.temperament"
            label="Caractère"
            height="6rem"
        />

        <div class="grid gap-2 md:grid-cols-2" data-cy="creature-sheet-rights">
            <SelectField
                v-if="isAdmin"
                v-model="draft.read_level"
                label="Lecture (min.)"
                :options="roleOptions"
            />
            <SelectField
                v-if="isAdmin"
                v-model="draft.write_level"
                label="Écriture (min.)"
                :options="roleOptions"
            />
            <SelectField
                v-if="isAdmin"
                v-model="draft.created_by"
                label="Propriétaire"
                :options="ownerOptions"
            />
            <CheckboxField v-if="isMonster && isAdmin" v-model="draft.auto_update" label="Mise à jour auto" />
        </div>

        <ConfirmModal
            :open="deleteOpen"
            title="Supprimer la fiche"
            message="La fiche part en corbeille."
            confirm-label="Mettre en corbeille"
            confirm-color="error"
            confirm-icon="fa-solid fa-trash-can"
            :confirm-disabled="deleting"
            @confirm="confirmDelete"
            @cancel="deleteOpen = false"
            @close="deleteOpen = false"
        />
    </div>
</template>

<style scoped>
:deep(.creature-sheet-header__media) {
    width: 8rem;
    height: 8rem;
    min-height: 8rem;
    max-height: 8rem;
    max-width: 8rem;
}
</style>
