<script setup>
import { computed, ref, watch } from "vue";
import axios from "axios";
import { useForm } from "@inertiajs/vue3";
import { useNotificationStore } from "@/Composables/store/useNotificationStore";
import Container from "@/Pages/Atoms/data-display/Container.vue";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import InputField from "@/Pages/Molecules/data-input/InputField.vue";
import EditActionDock from "@/Pages/Molecules/action/EditActionDock.vue";
import ConditionBadges from "@/Pages/Molecules/entity/condition/ConditionBadges.vue";
import EntityRelationPickerModal from "@/Pages/Organismes/entity/EntityRelationPickerModal.vue";
import { mergeEntityOptionsById } from "@/Utils/entity/mergeEntityOptionsById";
import { warnDev } from "@/Utils/dev-logger";

const props = defineProps({
    relations: { type: Array, default: () => [] },
    availableItems: { type: Array, default: () => [] },
    entityId: { type: Number, required: true },
    routeName: { type: String, required: true },
    routeParamName: { type: String, required: true },
    title: { type: String, default: "États" },
    help: {
        type: String,
        default:
            "Associe les états que cette entité peut appliquer. Le détail d’interaction reste décrit dans le texte.",
    },
});

const notificationStore = useNotificationStore();
const query = ref("");
const pickerOpen = ref(false);
const localIds = ref(normalizeIds(props.relations));
const localAvailable = ref([...props.availableItems]);

watch(() => props.relations, (next) => { localIds.value = normalizeIds(next); }, { deep: true });
watch(() => props.availableItems, (next) => { localAvailable.value = [...(next || [])]; }, { deep: true });

function normalizeIds(list) {
    return (Array.isArray(list) ? list : [])
        .map((condition) => Number(condition.id ?? condition))
        .filter((id) => Number.isFinite(id) && id > 0);
}

const byId = computed(() => mergeEntityOptionsById(props.relations, localAvailable.value));

const selectedConditions = computed(() => localIds.value.map((id) => byId.value.get(id)).filter(Boolean));
const selectedSet = computed(() => new Set(localIds.value));

const originalSignature = computed(() => JSON.stringify([...normalizeIds(props.relations)].sort((a, b) => a - b)));
const localSignature = computed(() => JSON.stringify([...localIds.value].sort((a, b) => a - b)));
const hasUnsavedChanges = computed(() => originalSignature.value !== localSignature.value);

function addCondition(id, entity = null) {
    const n = Number(id);
    if (!Number.isFinite(n) || selectedSet.value.has(n)) return;
    if (entity && typeof entity === "object") {
        const data = entity._data && typeof entity._data === "object" ? { ...entity._data, ...entity } : entity;
        localAvailable.value = [...localAvailable.value, { ...data, id: n }];
    }
    localIds.value = [...localIds.value, n];
    query.value = "";
}

function onPickerConfirm(entities) {
    for (const entity of Array.isArray(entities) ? entities : []) {
        addCondition(entity.id, entity);
    }
}

function removeCondition(id) {
    localIds.value = localIds.value.filter((current) => current !== Number(id));
}

async function createFromQuery() {
    const name = query.value.trim();
    if (!name) return;
    try {
        const { data } = await axios.post(route("entities.conditions.store"), {
            name,
            description: null,
            state: "playable",
            read_level: 0,
            write_level: 4,
            dissipable: true,
        });
        localAvailable.value = [...localAvailable.value, data];
        addCondition(data.id);
        notificationStore.success("État créé et ajouté.", { duration: 2500, placement: "top-right" });
    } catch (error) {
        notificationStore.error("Impossible de créer l’état.", { duration: 5000, placement: "top-center" });
        warnDev("[ConditionsEditor] création échouée", error);
    }
}

const form = useForm({ conditions: [] });

function save() {
    form.conditions = [...localIds.value];
    form.patch(route(props.routeName, { [props.routeParamName]: props.entityId }), {
        preserveScroll: true,
        onSuccess: () => notificationStore.success("États mis à jour.", { duration: 3000, placement: "top-right" }),
        onError: (errors) => {
            notificationStore.error("Erreur lors de la mise à jour des états.", { duration: 5000, placement: "top-center" });
            warnDev("[ConditionsEditor] erreurs", errors);
        },
    });
}
</script>

<template>
    <Container class="space-y-4">
        <div>
            <h3 class="text-lg font-semibold">{{ title }}</h3>
            <p class="text-sm text-base-content/70 max-w-3xl mt-1">{{ help }}</p>
        </div>

        <div v-if="selectedConditions.length" class="space-y-3 rounded-lg border border-base-300/60 bg-base-100/30 p-3">
            <ConditionBadges :conditions="selectedConditions" />
            <ul class="space-y-2">
                <li
                    v-for="condition in selectedConditions"
                    :key="condition.id"
                    class="flex flex-wrap items-center justify-between gap-2 border-b border-base-300/40 pb-2 last:border-0 last:pb-0"
                >
                    <div class="min-w-0 flex-1">
                        <div class="font-medium text-sm">{{ condition.name || `#${condition.id}` }}</div>
                        <p v-if="condition.description" class="text-xs text-base-content/60 line-clamp-1">
                            {{ condition.description }}
                        </p>
                    </div>
                    <button type="button" class="btn btn-ghost btn-xs text-error shrink-0" @click="removeCondition(condition.id)">
                        Retirer
                    </button>
                </li>
            </ul>
        </div>
        <p v-else class="text-sm text-base-content/50 italic">Aucun état lié.</p>

        <div class="space-y-2">
            <Btn
                type="button"
                color="primary"
                variant="outline"
                size="sm"
                class="gap-2"
                @click="pickerOpen = true"
            >
                <i class="fa-solid fa-plus" aria-hidden="true" />
                Ajouter des états
            </Btn>
            <EntityRelationPickerModal
                :open="pickerOpen"
                entity-type="conditions"
                item-label="état"
                item-label-plural="états"
                :blacklist="[...selectedSet]"
                :local-items="availableItems"
                @close="pickerOpen = false"
                @confirm="onPickerConfirm"
            />
            <div class="flex flex-wrap items-end gap-2 pt-1">
                <InputField
                    v-model="query"
                    label="Ou créer un nouvel état"
                    placeholder="Nom de l’état…"
                    size="sm"
                    class="flex-1 min-w-[12rem]"
                />
                <button
                    type="button"
                    class="btn btn-outline btn-sm"
                    :disabled="!query.trim()"
                    @click="createFromQuery"
                >
                    Créer
                </button>
            </div>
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
