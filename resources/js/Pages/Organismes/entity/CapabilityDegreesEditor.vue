<script setup>
/**
 * Éditeur des paliers d’une capacité (paramètres, note, effet, états).
 *
 * @example
 * <CapabilityDegreesEditor :capability-id="id" :capability="cap" :capability-degrees="payload" />
 */
import { computed, watch } from "vue";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import InputCore from "@/Pages/Atoms/data-input/InputCore.vue";
import ToggleCore from "@/Pages/Atoms/data-input/ToggleCore.vue";
import EntityDegreeTabs from "@/Pages/Molecules/entity/shared/EntityDegreeTabs.vue";
import SpellDegreePropertyField from "@/Pages/Molecules/entity/spell/SpellDegreePropertyField.vue";
import RichTextEditorField from "@/Pages/Molecules/data-input/RichTextEditorField.vue";
import {
    capabilityDegreeLevelNumber,
    capabilityDegreeTabLabel,
} from "@/Composables/capability/useCapabilityDegrees";
import { useCapabilityDegreesDraft } from "@/Composables/capability/useCapabilityDegreesDraft";

const PROPERTY_LABELS = {
    pa: "PA",
    po: "PO",
    time_before_use_again: "Temps avant réutilisation",
    casting_time: "Temps d’incantation",
    duration: "Durée",
    powerful: "Puissant",
    pa_from_wakfu_reserve: "PA depuis réserve Wakfu",
    po_editable: "PO modifiable",
    ritual_available: "Rituel disponible",
};

const NUMBERISH_KEYS = ["pa", "po", "time_before_use_again", "casting_time", "duration", "powerful"];
const BOOL_KEYS = ["pa_from_wakfu_reserve", "po_editable", "ritual_available"];

const props = defineProps({
    capabilityId: { type: Number, required: true },
    capability: { type: Object, default: null },
    capabilityDegrees: { type: Object, default: () => ({ degrees: [] }) },
    availableConditions: { type: Array, default: () => [] },
});

const emit = defineEmits(["changed", "dirty-change"]);

const draft = useCapabilityDegreesDraft({
    capabilityId: () => props.capabilityId,
    capabilityDegrees: () => props.capabilityDegrees,
    capability: () => props.capability,
});

const {
    editableDegrees,
    baseDegree,
    active,
    activeIndex,
    saving,
    errorMessage,
    dirty,
    selectDegree,
    addDegree,
    deleteActiveDegree,
    patchActiveRaw,
    flushAll,
    parseBaseLevel,
} = draft;

watch(dirty, (v) => emit("dirty-change", v));
watch(
    () => draft.degreesPayload.value,
    (v) => emit("changed", v),
    { deep: true },
);

const inheritedHint = computed(() => {
    const prev = editableDegrees.value[activeIndex.value - 1] || baseDegree.value;
    if (!prev) return {};
    return {
        ...(prev.properties || {}),
        effect: prev.effect,
    };
});

const activeRaw = computed(() => active.value?.raw || {});

const conditionQuery = computed({
    get: () => active.value?._conditionQuery || "",
    set: (v) => {
        if (active.value) active.value._conditionQuery = v;
    },
});

const selectedConditionIds = computed(() =>
    Array.isArray(activeRaw.value.condition_ids) ? activeRaw.value.condition_ids.map(Number) : [],
);

const selectedConditions = computed(() => {
    const ids = new Set(selectedConditionIds.value);
    return (props.availableConditions || []).filter((c) => ids.has(Number(c.id)));
});

const filteredConditionsToAdd = computed(() => {
    const q = String(conditionQuery.value || "").trim().toLowerCase();
    const selected = new Set(selectedConditionIds.value);
    return (props.availableConditions || [])
        .filter((c) => !selected.has(Number(c.id)))
        .filter((c) => {
            if (!q) return true;
            return String(c.name || "").toLowerCase().includes(q);
        })
        .slice(0, 12);
});

function formatInherited(key) {
    const v = inheritedHint.value[key];
    if (v === null || v === undefined || v === "") return "—";
    if (typeof v === "boolean") return v ? "Oui" : "Non";
    return String(v);
}

function clearField(key) {
    patchActiveRaw({ [key]: null });
}

function setRequiredLevel(v) {
    const n = Number(v);
    if (!Number.isFinite(n)) return;
    patchActiveRaw({ required_level: n });
}

function addCondition(id) {
    const n = Number(id);
    if (!Number.isFinite(n)) return;
    const next = [...new Set([...selectedConditionIds.value, n])];
    patchActiveRaw({ condition_ids: next, inherits_conditions: false });
    conditionQuery.value = "";
}

function removeCondition(id) {
    const n = Number(id);
    patchActiveRaw({
        condition_ids: selectedConditionIds.value.filter((x) => x !== n),
        inherits_conditions: false,
    });
}

defineExpose({
    flushAll,
    flushSave: () => flushAll(),
    errorMessage,
    dirty,
});
</script>

<template>
    <section
        class="space-y-3 rounded-xl border border-base-300/60 bg-glass-2xl p-4"
        style="--bg-color: var(--color-base-100)"
        data-cy="capability-degrees-editor"
    >
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-semibold text-primary-100">Paliers</h3>
                <p class="text-xs text-primary-300/80">
                    Base = niv. {{ parseBaseLevel() }}. Chaque palier ne stocke que ce qui change ;
                    un champ vide reprend le palier précédent.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Btn size="xs" variant="outline" color="primary" :disabled="saving" @click="addDegree">
                    + Palier
                </Btn>
                <Btn
                    v-if="active"
                    size="xs"
                    variant="ghost"
                    color="error"
                    :disabled="saving"
                    @click="deleteActiveDegree"
                >
                    Supprimer
                </Btn>
            </div>
        </div>

        <p v-if="errorMessage" class="text-sm text-error">{{ errorMessage }}</p>

        <p v-if="editableDegrees.length === 0" class="text-sm text-primary-300">
            Aucun palier. Ajoute-en un pour faire évoluer la capacité selon le niveau.
        </p>

        <template v-else>
            <EntityDegreeTabs
                :model-value="activeIndex"
                :degrees="editableDegrees"
                appearance="buttons"
                size="sm"
                :tab-label="capabilityDegreeTabLabel"
                :level-number="capabilityDegreeLevelNumber"
                data-cy="capability-degree-edit-tabs"
                @update:model-value="selectDegree"
            />

            <div v-if="active" class="space-y-4">
                <SpellDegreePropertyField label="Niveau requis" icon="fa-solid fa-layer-group">
                    <InputCore
                        type="number"
                        size="sm"
                        :model-value="active.required_level"
                        :min="parseBaseLevel() + 1"
                        @update:model-value="setRequiredLevel"
                    />
                </SpellDegreePropertyField>

                <div class="grid gap-3 sm:grid-cols-2">
                    <SpellDegreePropertyField
                        v-for="key in NUMBERISH_KEYS"
                        :key="key"
                        :label="PROPERTY_LABELS[key] || key"
                        icon="fa-solid fa-sliders"
                        :helper="
                            activeRaw[key] == null || activeRaw[key] === ''
                                ? `Hérité : ${formatInherited(key)}`
                                : 'Valeur propre (✕ pour hériter)'
                        "
                    >
                        <div class="flex items-center gap-2">
                            <InputCore
                                size="sm"
                                class="flex-1"
                                :model-value="activeRaw[key] ?? ''"
                                :placeholder="formatInherited(key)"
                                @update:model-value="(v) => patchActiveRaw({ [key]: v === '' ? null : v })"
                            />
                            <Btn
                                size="xs"
                                variant="ghost"
                                title="Hériter"
                                :disabled="activeRaw[key] == null || activeRaw[key] === ''"
                                @click="clearField(key)"
                            >
                                ✕
                            </Btn>
                        </div>
                    </SpellDegreePropertyField>

                    <SpellDegreePropertyField
                        v-for="key in BOOL_KEYS"
                        :key="key"
                        :label="PROPERTY_LABELS[key] || key"
                        icon="fa-solid fa-toggle-on"
                        :helper="
                            activeRaw[key] == null
                                ? `Hérité : ${formatInherited(key)}`
                                : 'Valeur propre (✕ pour hériter)'
                        "
                    >
                        <div class="flex items-center gap-2">
                            <ToggleCore
                                :model-value="Boolean(activeRaw[key])"
                                :indeterminate="activeRaw[key] == null"
                                size="sm"
                                @update:model-value="(v) => patchActiveRaw({ [key]: Boolean(v) })"
                            />
                            <Btn
                                size="xs"
                                variant="ghost"
                                title="Hériter"
                                :disabled="activeRaw[key] == null"
                                @click="clearField(key)"
                            >
                                ✕
                            </Btn>
                        </div>
                    </SpellDegreePropertyField>
                </div>

                <SpellDegreePropertyField label="Note de palier" icon="fa-solid fa-sticky-note">
                    <InputCore
                        size="sm"
                        class="w-full"
                        :model-value="activeRaw.note ?? active.note ?? ''"
                        placeholder="Ex. Au niveau 9 : +1d6"
                        @update:model-value="(v) => patchActiveRaw({ note: v === '' ? null : v })"
                    />
                </SpellDegreePropertyField>

                <div class="space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-primary-300">
                            Effet (texte riche)
                        </h4>
                        <div class="flex flex-wrap gap-2">
                            <Btn
                                size="xs"
                                variant="ghost"
                                @click="patchActiveRaw({ effect: inheritedHint.effect || '' })"
                            >
                                Reprendre le texte précédent
                            </Btn>
                            <Btn size="xs" variant="outline" @click="patchActiveRaw({ effect: null })">
                                Hériter l’effet
                            </Btn>
                        </div>
                    </div>
                    <RichTextEditorField
                        :model-value="activeRaw.effect ?? ''"
                        @update:model-value="(v) => patchActiveRaw({ effect: v })"
                    />
                </div>

                <div class="space-y-2">
                    <label class="flex items-center gap-2 text-sm">
                        <ToggleCore
                            :model-value="activeRaw.inherits_conditions !== false"
                            size="sm"
                            @update:model-value="(v) => patchActiveRaw({ inherits_conditions: Boolean(v) })"
                        />
                        <span>États hérités du palier précédent</span>
                    </label>

                    <div
                        v-if="activeRaw.inherits_conditions === false"
                        class="space-y-2 rounded-lg border border-base-300/50 p-3"
                    >
                        <div v-if="selectedConditions.length" class="flex flex-wrap gap-1.5">
                            <span
                                v-for="c in selectedConditions"
                                :key="c.id"
                                class="badge badge-sm badge-outline inline-flex items-center gap-1"
                            >
                                {{ c.name }}
                                <button
                                    type="button"
                                    class="text-error"
                                    title="Retirer"
                                    @click="removeCondition(c.id)"
                                >
                                    ×
                                </button>
                            </span>
                        </div>
                        <InputCore
                            size="sm"
                            class="w-full"
                            placeholder="Ajouter un état…"
                            :model-value="conditionQuery"
                            @update:model-value="(v) => (conditionQuery = v)"
                        />
                        <ul v-if="filteredConditionsToAdd.length" class="max-h-40 space-y-1 overflow-auto text-sm">
                            <li
                                v-for="c in filteredConditionsToAdd"
                                :key="c.id"
                            >
                                <button
                                    type="button"
                                    class="w-full rounded px-2 py-1 text-left hover:bg-base-200"
                                    @click="addCondition(c.id)"
                                >
                                    {{ c.name }}
                                </button>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </template>
    </section>
</template>
