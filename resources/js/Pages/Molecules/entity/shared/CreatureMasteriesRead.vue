<script setup>
/**
 * Bloc compact des maîtrises d’une créature, hors compétences et sauvegardes.
 *
 * @description
 * Un seul encart : sous-titre puis badges. Les langues et métiers de carrière
 * ont des slots (imposés ou à choisir). Sur la fiche Full éditable, on peut
 * anticiper un palier, ajouter une langue ou un trait, un texte d’outil, de
 * jeu ou d’instrument, ou une catégorie libre.
 *
 * @example
 * <CreatureMasteriesRead :languages="languages" :traits="traits" :extras="extras" :level="4" can-edit />
 */
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import Tooltip from "@/Pages/Atoms/feedback/Tooltip.vue";
import Modal from "@/Pages/Molecules/action/Modal.vue";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import InputCore from "@/Pages/Atoms/data-input/InputCore.vue";
import EntityRelationPickerModal from "@/Pages/Organismes/entity/EntityRelationPickerModal.vue";
import { NPC_CAREER_ORIGINS } from "@/Utils/entity/npcCareer";
import {
    creatureMasteryGroups,
    jobsExceedLimit,
    masteryItemName,
} from "@/Utils/entity/creatureMasteries";
import { creatureKitErrorMessage, creatureKitRequest } from "@/Utils/entity/creatureKitRequest";
import { kitPickerInitialFilters } from "@/Utils/entity/npcGrimoireGrid";
import { useNotificationStore } from "@/Composables/store/useNotificationStore";

const props = defineProps({
    languages: { type: Array, default: () => [] },
    traits: { type: Array, default: () => [] },
    extras: { type: Array, default: () => [] },
    notes: { type: Array, default: () => [] },
    languageOrigins: { type: Array, default: () => [] },
    traitOrigins: { type: Array, default: () => [] },
    languageSlots: { type: Array, default: () => [] },
    jobSlots: { type: Array, default: () => [] },
    jobLimit: { type: Number, default: 6 },
    level: { type: [Number, String], default: 1 },
    canEdit: { type: Boolean, default: false },
    npcId: { type: Number, default: 0 },
    monsterId: { type: Number, default: 0 },
});

const emit = defineEmits(["masteries-changed"]);

const notificationStore = useNotificationStore();
const localLanguages = ref([...props.languages]);
const localTraits = ref([...props.traits]);
const localExtras = ref([...props.extras]);
const localNotes = ref([...props.notes]);
const localLanguageSlots = ref([...props.languageSlots]);
const localJobSlots = ref([...props.jobSlots]);
const busy = ref(false);
const picker = ref(null);
const addOpen = ref(false);
const addKind = ref("");
const textOpen = ref(false);
const textType = ref("tool");
const textLabel = ref("");
const textCategory = ref("");
const showFuture = ref(true);

watch(() => props.languages, (value) => { localLanguages.value = [...(value || [])]; });
watch(() => props.traits, (value) => { localTraits.value = [...(value || [])]; });
watch(() => props.extras, (value) => { localExtras.value = [...(value || [])]; });
watch(() => props.notes, (value) => { localNotes.value = [...(value || [])]; });
watch(() => props.languageSlots, (value) => { localLanguageSlots.value = [...(value || [])]; });
watch(() => props.jobSlots, (value) => { localJobSlots.value = [...(value || [])]; });

const groups = computed(() =>
    creatureMasteryGroups({
        languages: localLanguages.value,
        traits: localTraits.value,
        extras: localExtras.value,
        notes: localNotes.value,
        languageSlots: localLanguageSlots.value,
        jobSlots: localJobSlots.value,
        level: props.level,
        includeFutureSlots: showFuture.value || props.canEdit,
    }),
);

const overJobLimit = computed(() =>
    jobsExceedLimit(localExtras.value, localJobSlots.value, props.jobLimit),
);

const showBlock = computed(() => groups.value.length > 0 || props.canEdit);

const addTypes = computed(() => (addKind.value === "traits" ? ["creature-traits"] : ["languages"]));

/**
 * @param {object} item
 * @param {string} sectionKey
 * @returns {string}
 */
function tip(item, sectionKey) {
    const origins = sectionKey === "languages"
        ? props.languageOrigins
        : sectionKey === "traits"
            ? props.traitOrigins
            : [];
    const origin = origins.find((row) => Number(row.id) === Number(item.id));
    if (origin) {
        const label = NPC_CAREER_ORIGINS[origin.origin] || "Carrière";
        return `${label} · niveau ${origin.acquired_level}`;
    }
    if (item?.text) {
        return String(item.text);
    }
    if (item?.origin || item?.acquired_level) {
        const label = NPC_CAREER_ORIGINS[item.origin] || "Carrière";
        const level = Number(item.acquired_level);
        return Number.isFinite(level) && level > 0 ? `${label} · niveau ${level}` : label;
    }
    return masteryItemName(item);
}

function openSlotPicker(kind, slot, event) {
    if (!props.canEdit || slot?.imposed) return;
    picker.value = {
        kind,
        slot,
        x: Math.min(event.clientX, window.innerWidth - 220),
        y: Math.min(event.clientY, window.innerHeight - 180),
    };
}

function closePicker() {
    picker.value = null;
}

function onWindowClick() {
    closePicker();
}

onMounted(() => {
    window.addEventListener("click", onWindowClick);
});
onBeforeUnmount(() => {
    window.removeEventListener("click", onWindowClick);
});

function openAdd(kind) {
    addKind.value = kind;
    if (kind === "languages" || kind === "traits") {
        addOpen.value = true;
        return;
    }
    textType.value = kind;
    textLabel.value = "";
    textCategory.value = kind === "custom" ? "" : "";
    textOpen.value = true;
}

/**
 * @param {Record<string, unknown>} data
 */
async function mutateNpc(data) {
    if (!props.canEdit || !props.npcId || busy.value) return;
    busy.value = true;
    try {
        const payload = await creatureKitRequest(
            "patch",
            route("entities.npcs.updateMasteries", { npc: props.npcId }),
            data,
        );
        applyNpcPayload(payload);
        if (payload?.message) {
            notificationStore.success(String(payload.message), { duration: 2500 });
        }
        closePicker();
        textOpen.value = false;
        addOpen.value = false;
    } catch (error) {
        notificationStore.error(creatureKitErrorMessage(error), { duration: 4500 });
    } finally {
        busy.value = false;
    }
}

/**
 * @param {object} payload
 */
function applyNpcPayload(payload) {
    const sheet = payload?.career_sheet;
    if (sheet?.masteries) {
        localLanguageSlots.value = sheet.masteries.language_slots || [];
        localJobSlots.value = sheet.masteries.job_slots || [];
    }
    if (Array.isArray(payload?.languages)) {
        localLanguages.value = payload.languages;
    }
    if (Array.isArray(payload?.creature_traits)) {
        localTraits.value = payload.creature_traits;
    }
    const extras = sheet?.active?.extras || sheet?.presented?.extras;
    if (Array.isArray(extras)) {
        localExtras.value = extras;
    }
    const notes = sheet?.active?.notes || sheet?.presented?.notes;
    if (Array.isArray(notes)) {
        localNotes.value = notes;
    }
    emit("masteries-changed", payload);
}

async function pickLanguage(choice) {
    const slot = picker.value?.slot;
    if (!slot || !choice?.id) return;
    await mutateNpc({
        action: "pick_language",
        level: slot.level,
        slot: slot.slot,
        language_id: choice.id,
    });
}

async function pickJob(label) {
    const slot = picker.value?.slot;
    if (!slot || !label) return;
    await mutateNpc({
        action: "pick_job",
        level: slot.level,
        slot: slot.slot,
        label,
    });
}

async function onLibraryPicked(rows) {
    const ids = (Array.isArray(rows) ? rows : [])
        .map((row) => Number(row?.id))
        .filter((id) => Number.isFinite(id) && id > 0);
    if (!ids.length) {
        addOpen.value = false;
        return;
    }
    if (props.npcId) {
        await mutateNpc(addKind.value === "traits"
            ? { action: "add_trait", trait_ids: ids }
            : { action: "add_language", language_ids: ids });
        return;
    }
    if (!props.monsterId) return;
    busy.value = true;
    try {
        if (addKind.value === "traits") {
            const current = localTraits.value.map((row) => Number(row.id)).filter((id) => id > 0);
            const payload = await creatureKitRequest(
                "patch",
                route("entities.monsters.updateCreatureTraits", { monster: props.monsterId }),
                { creature_traits: [...new Set([...current, ...ids])] },
            );
            if (Array.isArray(payload?.creature_traits)) localTraits.value = payload.creature_traits;
        } else {
            const current = localLanguages.value.map((row) => Number(row.id)).filter((id) => id > 0);
            const payload = await creatureKitRequest(
                "patch",
                route("entities.monsters.updateLanguages", { monster: props.monsterId }),
                { languages: [...new Set([...current, ...ids])] },
            );
            if (Array.isArray(payload?.languages)) localLanguages.value = payload.languages;
        }
        addOpen.value = false;
        notificationStore.success("Maîtrises mises à jour.", { duration: 2500 });
    } catch (error) {
        notificationStore.error(creatureKitErrorMessage(error), { duration: 4500 });
    } finally {
        busy.value = false;
    }
}

async function submitText() {
    const label = textLabel.value.trim();
    if (!label) return;
    const payload = {
        action: "add_extra",
        type: textType.value,
        label,
    };
    if (textType.value === "custom") {
        payload.category = textCategory.value.trim();
        if (!payload.category) return;
    }
    await mutateNpc(payload);
}

async function removeLanguage(item) {
    if (!props.canEdit || !item?.id) return;
    if (props.npcId) {
        await mutateNpc({ action: "remove_language", language_id: item.id });
        return;
    }
    if (!props.monsterId) return;
    const ids = localLanguages.value.map((row) => Number(row.id)).filter((id) => id > 0 && id !== Number(item.id));
    const payload = await creatureKitRequest(
        "patch",
        route("entities.monsters.updateLanguages", { monster: props.monsterId }),
        { languages: ids },
    );
    if (Array.isArray(payload?.languages)) localLanguages.value = payload.languages;
}

async function removeTrait(item) {
    if (!props.canEdit || !item?.id) return;
    if (props.npcId) {
        await mutateNpc({ action: "remove_trait", trait_id: item.id });
        return;
    }
    if (!props.monsterId) return;
    const ids = localTraits.value.map((row) => Number(row.id)).filter((id) => id > 0 && id !== Number(item.id));
    const payload = await creatureKitRequest(
        "patch",
        route("entities.monsters.updateCreatureTraits", { monster: props.monsterId }),
        { creature_traits: ids },
    );
    if (Array.isArray(payload?.creature_traits)) localTraits.value = payload.creature_traits;
}

async function removeExtra(item) {
    if (!props.canEdit || !props.npcId) return;
    await mutateNpc({
        action: "remove_extra",
        type: item.type,
        label: masteryItemName(item),
        category: item.category || "",
    });
}

function slotLabel(slot) {
    if (slot?.name) return slot.name;
    return slot?.future ? `À choisir · ${slot.level}` : "À choisir";
}

/**
 * @param {object} item
 * @param {string} sectionKey
 * @returns {boolean}
 */
function canRemoveItem(item, sectionKey) {
    if (!props.canEdit) return false;
    if (sectionKey === "languages") {
        const origin = props.languageOrigins.find((row) => Number(row.id) === Number(item.id));
        return origin?.origin !== "class";
    }
    if (sectionKey === "traits") {
        if (props.monsterId) return true;
        const origin = props.traitOrigins.find((row) => Number(row.id) === Number(item.id));
        return !origin || origin.origin === "addition";
    }
    return item?.origin === "addition" || item?.type === "custom";
}
</script>

<template>
    <div
        v-if="showBlock"
        class="space-y-2 rounded-box border border-base-300/70 bg-base-100/30 px-3 py-2.5"
        role="region"
        aria-label="Maîtrises"
        data-cy="creature-masteries"
    >
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-xs font-semibold uppercase tracking-wide text-primary-300">Maîtrises</h3>
            <div v-if="canEdit" class="flex flex-wrap items-center gap-1">
                <label v-if="npcId" class="flex items-center gap-1 text-[10px] uppercase tracking-wide text-base-content/55">
                    <input v-model="showFuture" type="checkbox" class="checkbox checkbox-xs" />
                    Anticiper
                </label>
                <button type="button" class="btn btn-ghost btn-xs" :disabled="busy" @click="openAdd('languages')">Langue</button>
                <button type="button" class="btn btn-ghost btn-xs" :disabled="busy" @click="openAdd('traits')">Trait</button>
                <template v-if="npcId">
                    <button type="button" class="btn btn-ghost btn-xs" :disabled="busy" @click="openAdd('tool')">Outil</button>
                    <button type="button" class="btn btn-ghost btn-xs" :disabled="busy" @click="openAdd('game')">Jeu</button>
                    <button type="button" class="btn btn-ghost btn-xs" :disabled="busy" @click="openAdd('instrument')">Instrument</button>
                    <button type="button" class="btn btn-ghost btn-xs" :disabled="busy" @click="openAdd('job')">Métier</button>
                    <button type="button" class="btn btn-ghost btn-xs" :disabled="busy" @click="openAdd('custom')">Autre</button>
                </template>
            </div>
        </div>

        <div v-for="group in groups" :key="group.key" class="space-y-1">
            <p class="text-[10px] font-semibold uppercase tracking-wide text-base-content/55">
                {{ group.title }}
                <span v-if="group.key === 'jobs' && overJobLimit" class="ml-1 text-error">
                    {{ jobLimit }} max.
                </span>
            </p>
            <div v-if="group.key === 'notes'" class="space-y-1">
                <p
                    v-for="item in group.items"
                    :key="`${masteryItemName(item)}-${item.text || ''}`"
                    class="text-xs leading-snug text-base-content/75"
                >
                    <span class="font-medium text-base-content/60">{{ masteryItemName(item) }} · </span>{{ item.text || masteryItemName(item) }}
                </p>
            </div>
            <div v-else class="flex flex-wrap gap-1.5">
                <template v-if="group.slots?.length">
                    <button
                        v-for="slot in group.slots"
                        :key="slot.key"
                        type="button"
                        class="badge badge-sm font-normal"
                        :class="[
                            slot.future ? 'mastery-slot--future' : '',
                            !slot.name ? 'badge-outline' : 'badge-ghost',
                            group.key === 'jobs' && overJobLimit ? 'mastery-slot--over' : '',
                        ]"
                        :disabled="!canEdit || slot.imposed"
                        @click.stop="openSlotPicker(group.key, slot, $event)"
                    >
                        {{ slotLabel(slot) }}
                    </button>
                </template>
                <Tooltip
                    v-for="item in group.items.filter((row) => {
                        if (group.key === 'languages') {
                            return !group.slots?.some((slot) => Number(slot.language_id) === Number(row.id) || slot.name === masteryItemName(row));
                        }
                        if (group.key === 'jobs') {
                            return !group.slots?.some((slot) => slot.name === masteryItemName(row));
                        }
                        return true;
                    })"
                    :key="item.id ?? `${masteryItemName(item)}-${item.category || ''}`"
                    :content="tip(item, group.key)"
                    placement="top"
                >
                    <span
                        class="badge badge-sm badge-ghost font-normal"
                        :class="group.key === 'jobs' && overJobLimit ? 'mastery-slot--over' : ''"
                    >
                        {{ masteryItemName(item) }}
                        <button
                            v-if="canRemoveItem(item, group.key)"
                            type="button"
                            class="ml-1 text-base-content/50"
                            :aria-label="`Retirer ${masteryItemName(item)}`"
                            @click.stop="group.key === 'languages' ? removeLanguage(item) : group.key === 'traits' ? removeTrait(item) : removeExtra(item)"
                        >
                            ×
                        </button>
                    </span>
                </Tooltip>
            </div>
        </div>

        <Teleport to="body">
            <div
                v-if="picker"
                class="fixed z-[80] min-w-[12rem] rounded-box border border-base-300 bg-base-100 p-2 shadow-lg"
                :style="{ left: `${picker.x}px`, top: `${picker.y}px` }"
                @click.stop
            >
                <p class="mb-1 text-[10px] font-semibold uppercase tracking-wide text-base-content/55">
                    {{ picker.kind === "jobs" ? "Métier" : "Langue" }}
                    <span v-if="picker.slot?.restriction" class="normal-case"> · {{ picker.slot.restriction }}</span>
                </p>
                <div class="flex max-h-48 flex-col gap-1 overflow-auto">
                    <button
                        v-for="choice in picker.slot?.choices || []"
                        :key="choice.id ?? choice"
                        type="button"
                        class="btn btn-ghost btn-xs justify-start"
                        :disabled="busy"
                        @click="picker.kind === 'jobs' ? pickJob(choice) : pickLanguage(choice)"
                    >
                        {{ choice.name ?? choice }}
                    </button>
                    <p v-if="!(picker.slot?.choices || []).length" class="px-1 text-xs text-base-content/60">
                        Aucun choix restant.
                    </p>
                </div>
                <button type="button" class="btn btn-ghost btn-xs mt-1" @click="closePicker">Fermer</button>
            </div>
        </Teleport>

        <EntityRelationPickerModal
            :open="addOpen"
            :entity-types="addTypes"
            :item-label="addKind === 'traits' ? 'trait' : 'langue'"
            :item-label-plural="addKind === 'traits' ? 'traits' : 'langues'"
            :initial-filters="kitPickerInitialFilters()"
            @close="addOpen = false"
            @confirm="onLibraryPicked"
        />

        <Modal :open="textOpen" size="sm" :close-on-esc="true" @close="textOpen = false">
            <template #header>
                <h3 class="text-base font-semibold">
                    {{ textType === "custom" ? "Maîtrise personnalisée" : "Ajouter une maîtrise" }}
                </h3>
            </template>
            <div class="space-y-2">
                <label v-if="textType === 'custom'" class="form-control w-full">
                    <span class="label-text text-xs">Catégorie</span>
                    <InputCore v-model="textCategory" placeholder="Savoir-faire, code…" />
                </label>
                <label class="form-control w-full">
                    <span class="label-text text-xs">{{ textType === "custom" ? "Nom" : "Maîtrise" }}</span>
                    <InputCore v-model="textLabel" placeholder="Nom" />
                </label>
            </div>
            <template #actions>
                <Btn variant="ghost" size="sm" @click="textOpen = false">Annuler</Btn>
                <Btn size="sm" :disabled="busy" @click="submitText">Ajouter</Btn>
            </template>
        </Modal>
    </div>
</template>

<style scoped>
.mastery-slot--future {
    opacity: 0.48 !important;
    filter: grayscale(0.85);
}
.mastery-slot--over {
    background: color-mix(in oklab, var(--color-error) 52%, var(--color-base-200));
    border-color: color-mix(in oklab, var(--color-error) 70%, transparent);
}
</style>
