<script setup>
/**
 * Synchronise les langues d’une classe ou d’un monstre (ordre = ordre de la liste).
 */
import { ref, computed, watch } from "vue";
import { useForm } from "@inertiajs/vue3";
import { useNotificationStore } from "@/Composables/store/useNotificationStore";
import EditActionDock from "@/Pages/Molecules/action/EditActionDock.vue";
import Container from "@/Pages/Atoms/data-display/Container.vue";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import LanguageChip from "@/Pages/Molecules/entity/language/LanguageChip.vue";
import EntityRelationPickerModal from "@/Pages/Organismes/entity/EntityRelationPickerModal.vue";
import { warnDev } from "@/Utils/dev-logger";

const props = defineProps({
    relations: {
        type: Array,
        default: () => [],
    },
    availableItems: {
        type: Array,
        default: () => [],
    },
    entityId: {
        type: Number,
        required: true,
    },
    /** breed | monster | npc */
    entityType: {
        type: String,
        required: true,
        validator: (v) => ["breed", "monster", "npc"].includes(v),
    },
});

const notificationStore = useNotificationStore();

const localIds = ref(
    props.relations.map((r) => Number(r.id)).filter((n) => Number.isFinite(n))
);

watch(
    () => props.relations,
    (next) => {
        localIds.value = next.map((r) => Number(r.id)).filter((n) => Number.isFinite(n));
    },
    { deep: true }
);

const byId = computed(() => {
    const m = new Map();
    for (const r of props.relations) {
        m.set(Number(r.id), r);
    }
    for (const a of props.availableItems) {
        const id = Number(a.id);
        if (!m.has(id)) m.set(id, a);
    }
    return m;
});

const linkedLanguages = computed(() =>
    localIds.value.map((id) => byId.value.get(id)).filter(Boolean)
);

const pickerOpen = ref(false);

const addId = (id, { silent = false } = {}) => {
    const n = Number(id);
    if (!Number.isFinite(n) || localIds.value.includes(n)) return false;
    localIds.value = [...localIds.value, n];
    if (!silent) {
        notificationStore.success("Langue ajoutée à la liste.", { duration: 2000, placement: "top-right" });
    }
    return true;
};

const onPickerConfirm = (entities) => {
    let added = 0;
    for (const entity of Array.isArray(entities) ? entities : []) {
        if (addId(entity.id, { silent: true })) added += 1;
    }
    if (added > 0) {
        notificationStore.success(
            added > 1 ? `${added} langues ajoutées.` : "Langue ajoutée à la liste.",
            { duration: 2000, placement: "top-right" },
        );
    }
};

const removeId = (id) => {
    const n = Number(id);
    localIds.value = localIds.value.filter((x) => x !== n);
};

const origIds = computed(() => [...props.relations].map((r) => Number(r.id)).sort((a, b) => a - b));
const hasUnsavedChanges = computed(() => {
    const loc = [...localIds.value].sort((a, b) => a - b);
    return JSON.stringify(origIds.value) !== JSON.stringify(loc);
});

const form = useForm({ languages: [] });

const save = () => {
    form.languages = [...localIds.value];
    const routeByType = {
        breed: { name: "entities.breeds.updateLanguages", param: "breed" },
        monster: { name: "entities.monsters.updateLanguages", param: "monster" },
        npc: { name: "entities.npcs.updateLanguages", param: "npc" },
    };
    const target = routeByType[props.entityType] || routeByType.monster;
    const routeName = target.name;
    const params = { [target.param]: props.entityId };
    form.patch(route(routeName, params), {
        preserveScroll: true,
        onSuccess: () => {
            notificationStore.success("Langues mises à jour.", {
                duration: 3000,
                placement: "top-right",
            });
        },
        onError: (errors) => {
            notificationStore.error("Erreur lors de la mise à jour des langues.", {
                duration: 5000,
                placement: "top-center",
            });
            warnDev("[EntityLanguagesEditor] erreurs", errors);
        },
    });
};
</script>

<template>
    <Container class="space-y-4">
        <div>
            <h3 class="text-lg font-semibold">Langues</h3>
            <p class="text-sm text-base-content/70 mt-1 max-w-3xl">
                Langues parlées ou comprises (référentiel admin). L’ordre dans la liste définit l’ordre d’affichage.
            </p>
        </div>

        <ul
            v-if="linkedLanguages.length"
            class="space-y-2 rounded-lg border border-base-300/60 bg-glass-2xl p-3"
            style="--bg-color: var(--color-base-100)"
        >
            <li
                v-for="lang in linkedLanguages"
                :key="lang.id"
                class="flex flex-wrap items-center justify-between gap-2 border-b border-base-300/40 pb-2 last:border-0 last:pb-0"
            >
                <LanguageChip :language="lang" />
                <button type="button" class="btn btn-ghost btn-xs text-error shrink-0" @click="removeId(lang.id)">
                    Retirer
                </button>
            </li>
        </ul>
        <p v-else class="text-sm text-base-content/50 italic">Aucune langue liée.</p>

        <div>
            <Btn
                type="button"
                color="primary"
                variant="outline"
                size="sm"
                class="gap-2"
                @click="pickerOpen = true"
            >
                <i class="fa-solid fa-plus" aria-hidden="true" />
                Ajouter des langues
            </Btn>
            <EntityRelationPickerModal
                :open="pickerOpen"
                entity-type="languages"
                item-label="langue"
                item-label-plural="langues"
                :blacklist="localIds"
                :local-items="availableItems"
                @close="pickerOpen = false"
                @confirm="onPickerConfirm"
            />
        </div>

        <div class="flex justify-end border-t border-base-300 pt-2">
            <EditActionDock
                :processing="form.processing"
                :disabled="!hasUnsavedChanges"
                :show-secondary="false"
                :secondary-actions="[]"
                :fixed-on-desktop="false"
                @primary="save"
            />
        </div>
    </Container>
</template>
