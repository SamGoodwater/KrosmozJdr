<script setup>
/**
 * Bloc « Bonus et effets » : lignes ordonnées (carac / trait / capacité / sort / texte / degré).
 */
import { computed, onMounted, reactive, ref, watch } from 'vue';
import {
    bonusCharacteristicDisplay,
    bonusEntryLabel,
    createBonusEntryId,
    hydrateBonusEntries,
    serializeBonusEntriesForSubmit,
} from '@/Utils/entity/itemBonusEntries.js';
import { useCharacteristicsPiniaStore } from '@/Composables/store/useCharacteristicsPiniaStore.js';
import { getCharacteristicColorStyle } from '@/Composables/entity/useCharacteristicDisplay.js';
import { normalizeCharacteristicIcon } from '@/Utils/Entity/characteristicTooltipLabels.js';
import EntityPickerCore from '@/Pages/Organismes/entity/EntityPickerCore.vue';
import SpellDegreesEditor from '@/Pages/Organismes/entity/SpellDegreesEditor.vue';
import CharacteristicSearchField from '@/Pages/Molecules/data-input/CharacteristicSearchField.vue';
import Icon from '@/Pages/Atoms/data-display/Icon.vue';

const props = defineProps({
    modelValue: { type: Array, default: () => [] },
    bonus: { type: [String, Object, null], default: null },
    effect: { type: [String, Object, null], default: null },
    itemId: { type: Number, required: true },
    /** Porteur des degrés API : `item` ou `consumable`. */
    ownerType: {
        type: String,
        default: 'item',
        validator: (v) => ['item', 'consumable'].includes(v),
    },
    spellDegrees: { type: Object, default: () => ({ degrees: [], default_degree_id: null }) },
    effectFormOptions: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['update:modelValue', 'dirty-change']);

const characteristicsStore = useCharacteristicsPiniaStore();
/** Équipement : bonus objet. Consommable : buffs / valeurs d’action. */
const characteristicSearchGroups = computed(() =>
    props.ownerType === 'consumable' ? ['consumable'] : ['item'],
);
const characteristicSearchNatures = computed(() =>
    props.ownerType === 'consumable'
        ? ['buff_debuff', 'action_value']
        : ['bonus_malus'],
);
const characteristicSearchHelper = computed(() =>
    props.ownerType === 'consumable'
        ? 'Filtre possible : nature:buff_debuff,action_value&state:validee&group:consumable=texte'
        : 'Filtre possible : nature:bonus_malus&state:validee&group:item=texte',
);
const degreesEditorRef = ref(null);
/** Snapshot serveur — jamais égal à degreesPayload du draft (sinon boucle changed ↔ prop). */
const localDegrees = ref(cloneSpellDegrees(props.spellDegrees));
const draftType = ref(null);
const editingIndex = ref(null);
const degreesDirty = ref(false);

/**
 * @param {unknown} value
 * @returns {{ degrees: Array<Record<string, unknown>>, default_degree_id: number|null }}
 */
function cloneSpellDegrees(value) {
    const src = value && typeof value === 'object' ? value : {};
    return {
        degrees: Array.isArray(src.degrees)
            ? src.degrees.map((d) => (d && typeof d === 'object' ? { ...d } : d))
            : [],
        default_degree_id: src.default_degree_id ?? null,
    };
}

const draft = reactive({
    characteristic_key: '',
    value: '',
    entity_id: null,
    entity_name: '',
    text: '',
    condition: '',
    comment: '',
});

const entries = computed({
    get: () => (Array.isArray(props.modelValue) ? props.modelValue : []),
    set: (v) => emit('update:modelValue', v),
});

const hasDegreeEntries = computed(() =>
    entries.value.some((e) => e?.type === 'degree' && Number(e.degree_id) > 0),
);

/**
 * @param {Record<string, unknown>} entry
 */
function characteristicDisplay(entry) {
    return bonusCharacteristicDisplay(entry, characteristicsStore.characteristics);
}

/**
 * @param {Record<string, unknown>} entry
 * @returns {string}
 */
function characteristicIcon(entry) {
    return normalizeCharacteristicIcon(characteristicDisplay(entry).icon || '');
}

/**
 * @param {Record<string, unknown>} entry
 * @returns {Record<string, string>}
 */
function characteristicColorStyle(entry) {
    return getCharacteristicColorStyle(characteristicDisplay(entry).color) || {};
}

watch(
    () => props.spellDegrees,
    (v) => {
        const next = cloneSpellDegrees(v);
        // N’écrase le draft que si les ids serveur changent (pas à chaque emit local).
        const prevSig = degreeIdsSignature(
            (localDegrees.value?.degrees || []).map((d) => ({ type: 'degree', degree_id: d.id })),
        );
        const nextSig = degreeIdsSignature(
            (next.degrees || []).map((d) => ({ type: 'degree', degree_id: d.id })),
        );
        if (prevSig === nextSig && localDegrees.value?.default_degree_id === next.default_degree_id) {
            return;
        }
        localDegrees.value = next;
    },
    { deep: true },
);

onMounted(async () => {
    try {
        await characteristicsStore.fetchOnce();
    } catch {
        // catalogue optionnel
    }
    if (!Array.isArray(props.modelValue) || props.modelValue.length === 0) {
        const hydrated = hydrateBonusEntries(props.modelValue, props.bonus, props.effect);
        if (hydrated.length) {
            entries.value = hydrated;
        }
    }
});

function resetDraft() {
    draft.characteristic_key = '';
    draft.value = '';
    draft.entity_id = null;
    draft.entity_name = '';
    draft.text = '';
    draft.condition = '';
    draft.comment = '';
}

function openDraft(type, index = null) {
    draftType.value = type;
    editingIndex.value = index;
    resetDraft();
    if (index != null && entries.value[index]) {
        const row = entries.value[index];
        draft.condition = row.condition || '';
        draft.comment = row.comment || '';
        if (type === 'characteristic') {
            draft.characteristic_key = row.characteristic_key || '';
            draft.value = row.value ?? '';
        } else if (type === 'text') {
            draft.text = row.text || '';
        } else if (['trait', 'capability', 'spell'].includes(type)) {
            draft.entity_id = row.entity_id ?? null;
            draft.entity_name = row.entity_name || '';
        }
    }
}

function cancelDraft() {
    draftType.value = null;
    editingIndex.value = null;
    resetDraft();
}

function onEntitySelected(entities) {
    const first = Array.isArray(entities) ? entities[0] : null;
    if (first) {
        draft.entity_name = first.name || first.creature?.name || '';
    }
}

function validateDraft() {
    if (!draftType.value) return false;
    if (draftType.value === 'characteristic') {
        return Boolean(String(draft.characteristic_key || '').trim()) && draft.value !== '' && draft.value != null;
    }
    if (draftType.value === 'text') {
        return Boolean(String(draft.text || '').trim());
    }
    if (['trait', 'capability', 'spell'].includes(draftType.value)) {
        return Number(draft.entity_id) > 0;
    }
    return true;
}

function commitDraft() {
    if (!validateDraft() || !draftType.value) return;
    const row = {
        id: editingIndex.value != null ? entries.value[editingIndex.value]?.id : createBonusEntryId(),
        type: draftType.value,
        condition: String(draft.condition || '').trim() || null,
        comment: String(draft.comment || '').trim() || null,
    };
    if (draftType.value === 'characteristic') {
        row.characteristic_key = String(draft.characteristic_key).trim();
        row.value = draft.value;
    } else if (draftType.value === 'text') {
        row.text = String(draft.text).trim();
    } else if (['trait', 'capability', 'spell'].includes(draftType.value)) {
        row.entity_id = Number(draft.entity_id);
        row.entity_name = draft.entity_name || null;
    }
    const next = [...entries.value];
    if (editingIndex.value != null) {
        next.splice(editingIndex.value, 1, row);
    } else {
        next.push(row);
    }
    entries.value = next;
    cancelDraft();
}

async function addDegreeEntry() {
    const editor = degreesEditorRef.value;
    if (editor?.addDegree) {
        await editor.addDegree();
        return;
    }
    const { default: axios } = await import('axios');
    const ownerSegment = props.ownerType === 'consumable' ? 'consumables' : 'items';
    const { data } = await axios.post(`/api/${ownerSegment}/${props.itemId}/degrees`, {
        required_level: 1,
        pa_from_wakfu_reserve: true,
    });
    if (data?.data) {
        localDegrees.value = cloneSpellDegrees(data.data);
    }
    const degreeId = data?.degree_id || localDegrees.value?.degrees?.slice(-1)?.[0]?.id;
    if (degreeId) {
        onDegreeAdded(degreeId);
    }
}

/**
 * Ensemble ordonné des degree_id présents dans les bonus_entries.
 *
 * @param {Array<Record<string, unknown>>} list
 * @returns {string}
 */
function degreeIdsSignature(list) {
    return (Array.isArray(list) ? list : [])
        .filter((e) => e?.type === 'degree')
        .map((e) => Number(e.degree_id))
        .filter((id) => Number.isFinite(id) && id > 0)
        .sort((a, b) => a - b)
        .join(',');
}

/**
 * Aligne les lignes `type: degree` sur les degrés connus, sans toucher à localDegrees
 * (sinon : changed → localDegrees → prop spellDegrees → draft → changed → boucle).
 *
 * @param {Array<{ id?: number }>} degrees
 */
function syncDegreeEntriesFromDegrees(degrees) {
    const ids = new Set(
        (Array.isArray(degrees) ? degrees : [])
            .map((d) => Number(d?.id))
            .filter((id) => Number.isFinite(id) && id > 0),
    );
    const nonDegree = entries.value.filter((e) => e?.type !== 'degree');
    const keptDegrees = entries.value.filter(
        (e) => e?.type === 'degree' && ids.has(Number(e.degree_id)),
    );
    const present = new Set(keptDegrees.map((e) => Number(e.degree_id)));
    for (const id of ids) {
        if (present.has(id)) continue;
        keptDegrees.push({
            id: createBonusEntryId(),
            type: 'degree',
            degree_id: id,
            condition: null,
            comment: null,
        });
    }
    const next = [...nonDegree, ...keptDegrees];
    if (degreeIdsSignature(next) === degreeIdsSignature(entries.value)) {
        return;
    }
    entries.value = next;
}

function onDegreeAdded(degreeId) {
    const id = Number(degreeId);
    if (!id) return;
    if (entries.value.some((e) => e.type === 'degree' && Number(e.degree_id) === id)) return;
    entries.value = [
        ...entries.value,
        {
            id: createBonusEntryId(),
            type: 'degree',
            degree_id: id,
            condition: null,
            comment: null,
        },
    ];
}

function onDegreeRemoved(degreeId) {
    const id = Number(degreeId);
    entries.value = entries.value.filter(
        (e) => !(e.type === 'degree' && Number(e.degree_id) === id),
    );
}

function onDegreesChanged(payload) {
    if (!payload || typeof payload !== 'object') return;
    syncDegreeEntriesFromDegrees(payload.degrees);
}

function removeEntry(index) {
    const row = entries.value[index];
    if (!row) return;
    if (row.type === 'degree' && row.degree_id && degreesEditorRef.value?.deleteDegreeById) {
        degreesEditorRef.value.deleteDegreeById(row.degree_id).then(() => {
            onDegreeRemoved(row.degree_id);
        });
        return;
    }
    const next = [...entries.value];
    next.splice(index, 1);
    entries.value = next;
}

function moveEntry(index, delta) {
    const target = index + delta;
    if (target < 0 || target >= entries.value.length) return;
    const next = [...entries.value];
    const [row] = next.splice(index, 1);
    next.splice(target, 0, row);
    entries.value = next;
}

function entryTypeLabel(type) {
    return (
        {
            characteristic: 'Caractéristique',
            trait: 'Trait',
            capability: 'Capacité',
            spell: 'Sort',
            text: 'Texte',
            degree: 'Degré',
        }[type] || type
    );
}

function entityPickerType(type) {
    if (type === 'trait') return 'creature-traits';
    if (type === 'capability') return 'capabilities';
    if (type === 'spell') return 'spells';
    return 'creature-traits';
}

watch(degreesDirty, (v) => emit('dirty-change', Boolean(v)));

async function flushDegrees() {
    const fn = degreesEditorRef.value?.flushAll || degreesEditorRef.value?.flushSave;
    if (typeof fn === 'function') {
        return fn();
    }
    return true;
}

function getEntriesForSubmit() {
    return serializeBonusEntriesForSubmit(entries.value);
}

defineExpose({
    flushDegrees,
    getEntriesForSubmit,
    isDirty: degreesDirty,
});
</script>

<template>
    <div class="space-y-4" data-cy="item-bonus-effects-editor">
        <div class="flex flex-wrap gap-2">
            <button type="button" class="btn btn-sm btn-outline" @click="openDraft('characteristic')">
                + Caractéristique
            </button>
            <button type="button" class="btn btn-sm btn-outline" @click="openDraft('trait')">
                + Trait
            </button>
            <button type="button" class="btn btn-sm btn-outline" @click="openDraft('capability')">
                + Capacité
            </button>
            <button type="button" class="btn btn-sm btn-outline" @click="openDraft('spell')">
                + Sort
            </button>
            <button type="button" class="btn btn-sm btn-outline" @click="openDraft('text')">
                + Texte
            </button>
            <button type="button" class="btn btn-sm btn-primary" @click="addDegreeEntry">
                + Degré d’effet
            </button>
        </div>

        <div
            v-if="draftType && draftType !== 'degree'"
            class="rounded-box border border-primary/40 bg-base-100 p-3 space-y-3"
        >
            <div class="text-sm font-medium">
                {{ editingIndex != null ? 'Modifier' : 'Ajouter' }} —
                {{ entryTypeLabel(draftType) }}
            </div>

            <CharacteristicSearchField
                v-if="draftType === 'characteristic'"
                v-model="draft.characteristic_key"
                label="Caractéristique"
                :default-groups="characteristicSearchGroups"
                :default-natures="characteristicSearchNatures"
                :default-statuses="['validee']"
                :helper="characteristicSearchHelper"
                placeholder="Rechercher…"
            />
            <label v-if="draftType === 'characteristic'" class="form-control w-full max-w-xs">
                <span class="label-text text-xs">Valeur</span>
                <input v-model="draft.value" type="text" class="input input-bordered input-sm" placeholder="10 ou formule" />
            </label>

            <div v-if="['trait', 'capability', 'spell'].includes(draftType)" class="max-w-xl">
                <label class="label text-xs py-0">{{ entryTypeLabel(draftType) }}</label>
                <EntityPickerCore
                    :entity-type="entityPickerType(draftType)"
                    :model-value="draft.entity_id"
                    variant="compact"
                    :placeholder="`Rechercher un ${entryTypeLabel(draftType).toLowerCase()}…`"
                    @update:model-value="draft.entity_id = $event"
                    @update:selected-entities="onEntitySelected"
                />
            </div>

            <label v-if="draftType === 'text'" class="form-control w-full">
                <span class="label-text text-xs">Texte libre</span>
                <textarea v-model="draft.text" class="textarea textarea-bordered textarea-sm" rows="2" />
            </label>

            <div class="grid gap-2 sm:grid-cols-2">
                <label class="form-control w-full">
                    <span class="label-text text-xs">Condition (optionnel)</span>
                    <input
                        v-model="draft.condition"
                        type="text"
                        class="input input-bordered input-sm"
                        placeholder="Condition…"
                    />
                </label>
                <label class="form-control w-full">
                    <span class="label-text text-xs">Commentaire (optionnel)</span>
                    <input
                        v-model="draft.comment"
                        type="text"
                        class="input input-bordered input-sm"
                        placeholder="Commentaire…"
                    />
                </label>
            </div>

            <div class="flex gap-2 justify-end">
                <button type="button" class="btn btn-ghost btn-sm" @click="cancelDraft">Annuler</button>
                <button
                    type="button"
                    class="btn btn-primary btn-sm"
                    :disabled="!validateDraft()"
                    @click="commitDraft"
                >
                    Valider
                </button>
            </div>
        </div>

        <div v-if="entries.length" class="space-y-2">
            <div
                v-for="(entry, index) in entries"
                :key="entry.id || index"
                class="rounded-box border border-base-300 bg-base-200/40 p-3"
            >
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0 space-y-1">
                        <div class="text-xs uppercase tracking-wide text-base-content/60">
                            {{ entryTypeLabel(entry.type) }}
                        </div>
                        <div
                            v-if="entry.type === 'characteristic'"
                            class="flex items-center gap-2 text-sm font-medium min-w-0"
                        >
                            <Icon
                                v-if="characteristicIcon(entry)"
                                :source="characteristicIcon(entry)"
                                :alt="characteristicDisplay(entry).name"
                                size="sm"
                                class="shrink-0"
                            />
                            <span class="truncate" :style="characteristicColorStyle(entry)">
                                {{ characteristicDisplay(entry).name }}
                            </span>
                            <span
                                v-if="characteristicDisplay(entry).value"
                                class="tabular-nums shrink-0"
                                :style="characteristicColorStyle(entry)"
                            >
                                {{ characteristicDisplay(entry).value }}
                            </span>
                        </div>
                        <div v-else class="text-sm font-medium">
                            {{ bonusEntryLabel(entry, characteristicsStore.characteristics) }}
                        </div>
                        <p v-if="entry.condition" class="text-xs text-warning">
                            Condition : {{ entry.condition }}
                        </p>
                        <p v-if="entry.comment" class="text-xs text-base-content/60 italic">
                            {{ entry.comment }}
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-1">
                        <button
                            v-if="entry.type !== 'degree'"
                            type="button"
                            class="btn btn-ghost btn-xs"
                            @click="openDraft(entry.type, index)"
                        >
                            Modifier
                        </button>
                        <button
                            type="button"
                            class="btn btn-ghost btn-xs"
                            :disabled="index === 0"
                            @click="moveEntry(index, -1)"
                        >
                            ↑
                        </button>
                        <button
                            type="button"
                            class="btn btn-ghost btn-xs"
                            :disabled="index === entries.length - 1"
                            @click="moveEntry(index, 1)"
                        >
                            ↓
                        </button>
                        <button
                            type="button"
                            class="btn btn-ghost btn-xs text-error"
                            @click="removeEntry(index)"
                        >
                            Retirer
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <p v-else class="text-sm text-base-content/60">Aucun bonus pour l’instant.</p>

        <div
            v-show="hasDegreeEntries || (localDegrees?.degrees?.length ?? 0) > 0"
            class="rounded-box border border-base-300 p-3"
        >
            <h4 class="text-sm font-semibold mb-2">Degrés d’effet</h4>
            <SpellDegreesEditor
                ref="degreesEditorRef"
                :spell-id="itemId"
                :owner-type="ownerType"
                :profile="ownerType === 'consumable' ? 'consumable' : 'item'"
                :spell-degrees="localDegrees"
                :effect-form-options="effectFormOptions"
                @changed="onDegreesChanged"
                @dirty-change="degreesDirty = $event"
                @degree-added="onDegreeAdded"
                @degree-removed="onDegreeRemoved"
            />
        </div>
    </div>
</template>
