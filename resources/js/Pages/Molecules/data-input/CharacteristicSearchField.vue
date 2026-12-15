<script setup>
/**
 * Sélecteur de caractéristique réutilisable :
 * selects Groupe / Nature / Statut + un seul champ de recherche
 * (syntaxe inline `nature:…&group:…=texte`).
 *
 * @example
 * <CharacteristicSearchField
 *   v-model="key"
 *   :default-groups="['creature']"
 *   :default-natures="['intrinsic', 'descriptif']"
 *   :default-statuses="['validee']"
 * />
 */
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import SelectSearchField from '@/Pages/Molecules/data-input/SelectSearchField.vue';
import Icon from '@/Pages/Atoms/data-display/Icon.vue';
import CharacteristicInfoPanel from '@/Pages/Molecules/data-display/CharacteristicInfoPanel.vue';
import { useCharacteristicsPiniaStore } from '@/Composables/store/useCharacteristicsPiniaStore.js';
import { getCharacteristicColorStyle } from '@/Composables/entity/useCharacteristicDisplay.js';
import { collectCharacteristicOptionsFromQuery } from '@/Utils/characteristic/collectCharacteristicOptions.js';
import { normalizeCharacteristicIcon } from '@/Utils/Entity/characteristicTooltipLabels.js';
import {
    CHARACTERISTIC_SEARCH_GROUPS,
    CHARACTERISTIC_SEARCH_NATURES,
    CHARACTERISTIC_SEARCH_STATUSES,
    parseCharacteristicSearchQuery,
} from '@/Utils/characteristic/characteristicSearchQuery.js';

const props = defineProps({
    modelValue: { type: [String, Number, null], default: null },
    label: { type: [String, Object], default: 'Caractéristique' },
    placeholder: { type: String, default: 'Rechercher…' },
    helper: {
        type: [String, Object],
        default:
            'On peut aussi filtrer dans l’input : nature:intrinsic,descriptif&state:validee&group:creature=texte',
    },
    disabled: { type: Boolean, default: false },
    /** Groupes cochés au montage (buckets API : creature, item, spell…). */
    defaultGroups: { type: Array, default: () => [] },
    /** Natures cochées au montage. */
    defaultNatures: { type: Array, default: () => [] },
    /** Statuts cochés au montage (`validee`, `a_valider`…). */
    defaultStatuses: { type: Array, default: () => ['validee'] },
    showGroupFilter: { type: Boolean, default: true },
    showNatureFilter: { type: Boolean, default: true },
    showStatusFilter: { type: Boolean, default: true },
    /** Catalogue optionnel ; sinon store Pinia. */
    catalog: { type: Object, default: null },
});

const emit = defineEmits(['update:modelValue']);

const characteristicsStore = useCharacteristicsPiniaStore();

const selectedGroups = ref([...(props.defaultGroups || [])].map(String));
const selectedNatures = ref([...(props.defaultNatures || [])].map(String));
const selectedStatuses = ref([...(props.defaultStatuses || [])].map(String));
const searchQuery = ref('');
const isOpen = ref(false);
const highlightIndex = ref(-1);
const hoveredKey = ref(null);
const rootEl = ref(null);
const searchInputRef = ref(null);
const catalogReady = ref(false);

const catalogData = computed(() => {
    if (props.catalog && typeof props.catalog === 'object') return props.catalog;
    return characteristicsStore.characteristics || {};
});

const uiFilters = computed(() => ({
    groups: selectedGroups.value,
    natures: selectedNatures.value,
    statuses: selectedStatuses.value,
}));

const options = computed(() =>
    collectCharacteristicOptionsFromQuery(catalogData.value, uiFilters.value, searchQuery.value),
);

const hoveredOption = computed(() => {
    if (!hoveredKey.value) return null;
    return options.value.find((o) => String(o.value) === String(hoveredKey.value)) || null;
});

const selectedOption = computed(() => {
    const val = props.modelValue;
    if (val === null || val === undefined || val === '') return null;
    const all = collectCharacteristicOptionsFromQuery(catalogData.value, {}, '');
    return all.find((o) => String(o.value) === String(val)) || {
        value: String(val),
        label: String(val),
        icon: null,
        color: null,
    };
});

const selectedIcon = computed(() =>
    normalizeCharacteristicIcon(selectedOption.value?.icon || ''),
);

const selectedColorStyle = computed(
    () => getCharacteristicColorStyle(selectedOption.value?.color) || {},
);

watch(
    () => props.defaultGroups,
    (v) => {
        selectedGroups.value = [...(v || [])].map(String);
    },
);
watch(
    () => props.defaultNatures,
    (v) => {
        selectedNatures.value = [...(v || [])].map(String);
    },
);
watch(
    () => props.defaultStatuses,
    (v) => {
        selectedStatuses.value = [...(v || [])].map(String);
    },
);

/**
 * Applique les jetons DSL de la recherche aux selects (la requête prime).
 */
function syncFiltersFromQuery() {
    const parsed = parseCharacteristicSearchQuery(searchQuery.value);
    if (!parsed.hasFilterTokens) return;
    if (parsed.groups.length) selectedGroups.value = [...parsed.groups];
    if (parsed.natures.length) selectedNatures.value = [...parsed.natures];
    if (parsed.statuses.length) selectedStatuses.value = [...parsed.statuses];
}

watch(searchQuery, () => {
    syncFiltersFromQuery();
    if (!isOpen.value && searchQuery.value) isOpen.value = true;
    highlightIndex.value = options.value.length ? 0 : -1;
});

watch([selectedGroups, selectedNatures, selectedStatuses], () => {
    if (isOpen.value) {
        highlightIndex.value = options.value.length ? 0 : -1;
    }
});

onMounted(async () => {
    try {
        await characteristicsStore.fetchOnce();
        if (!characteristicsStore.isCatalogPopulated(characteristicsStore.characteristics)) {
            await characteristicsStore.fetchOnce({ force: true });
        }
    } catch {
        // catalogue optionnel
    } finally {
        catalogReady.value = true;
    }
});

function onDocumentPointerDown(event) {
    if (!isOpen.value) return;
    const t = event.target;
    if (!(t instanceof Node)) return;
    if (rootEl.value?.contains(t)) return;
    if (t instanceof Element && t.closest('.characteristic-info-panel, [data-overlay-panel], .tooltip-floating-surface, .ssf-dropdown')) {
        return;
    }
    close();
}

onMounted(() => {
    // Bubble (pas capture) : évite de fermer la liste avant le handler de sélection.
    document.addEventListener('pointerdown', onDocumentPointerDown);
});
onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', onDocumentPointerDown);
});

async function open() {
    if (props.disabled) return;
    isOpen.value = true;
    highlightIndex.value = options.value.length ? 0 : -1;
    await nextTick();
    searchInputRef.value?.focus?.();
}

function close() {
    isOpen.value = false;
    highlightIndex.value = -1;
    hoveredKey.value = null;
}

/**
 * @param {object} opt
 */
function selectOption(opt) {
    if (!opt || opt.disabled) return;
    const value = String(opt.value ?? '').trim();
    if (!value) return;
    emit('update:modelValue', value);
    searchQuery.value = '';
    // Fermer après le tick pour ne pas détruire la cible au milieu du geste.
    nextTick(() => close());
}

function clearSelection() {
    emit('update:modelValue', null);
    nextTick(() => searchInputRef.value?.focus?.());
}

/**
 * @param {object} opt
 * @returns {Record<string, unknown>}
 */
function infoModelFor(opt) {
    return {
        key: opt.value,
        name: opt.name || opt.label,
        shortName: opt.short_name || opt.label,
        icon: opt.icon || '',
        color: opt.color || '',
        helper: opt.helper || '',
        limitMin: opt.limit_min ?? null,
        limitMax: opt.limit_max ?? null,
        defaultValue: opt.default_value ?? null,
        hideDisplayValueInTooltip: true,
        displayValue: '',
        cardGroup: opt.group || '',
    };
}

/**
 * @param {object} opt
 * @returns {string}
 */
function iconSourceFor(opt) {
    return normalizeCharacteristicIcon(opt?.icon || '');
}

/**
 * @param {object} opt
 * @returns {Record<string, string>}
 */
function colorStyleFor(opt) {
    return getCharacteristicColorStyle(opt?.color) || {};
}

function onOptionEnter(opt, index) {
    highlightIndex.value = index;
    hoveredKey.value = opt.value;
}

function onSearchKeydown(event) {
    const opts = options.value;
    if (event.key === 'Escape') {
        event.preventDefault();
        close();
        return;
    }
    if (event.key === 'ArrowDown') {
        event.preventDefault();
        if (!isOpen.value) {
            open();
            return;
        }
        if (!opts.length) return;
        highlightIndex.value = (highlightIndex.value + 1) % opts.length;
        hoveredKey.value = opts[highlightIndex.value]?.value ?? null;
        return;
    }
    if (event.key === 'ArrowUp') {
        event.preventDefault();
        if (!opts.length) return;
        highlightIndex.value = highlightIndex.value <= 0 ? opts.length - 1 : highlightIndex.value - 1;
        hoveredKey.value = opts[highlightIndex.value]?.value ?? null;
        return;
    }
    if (event.key === 'Enter') {
        event.preventDefault();
        const opt = opts[highlightIndex.value] || opts[0];
        if (opt) selectOption(opt);
    }
}
</script>

<template>
    <div ref="rootEl" class="form-control w-full gap-2">
        <div v-if="label" class="label py-0">
            <span class="label-text text-sm font-medium">{{ typeof label === 'string' ? label : label?.text }}</span>
        </div>

        <div
            v-if="showGroupFilter || showNatureFilter || showStatusFilter"
            class="grid gap-2 sm:grid-cols-3"
        >
            <SelectSearchField
                v-if="showGroupFilter"
                v-model="selectedGroups"
                label="Groupes"
                :options="CHARACTERISTIC_SEARCH_GROUPS"
                multiple
                searchable
                placeholder="Groupes…"
                :disabled="disabled"
            />
            <SelectSearchField
                v-if="showNatureFilter"
                v-model="selectedNatures"
                label="Natures"
                :options="CHARACTERISTIC_SEARCH_NATURES"
                multiple
                searchable
                placeholder="Natures…"
                :disabled="disabled"
            />
            <SelectSearchField
                v-if="showStatusFilter"
                v-model="selectedStatuses"
                label="Statut"
                :options="CHARACTERISTIC_SEARCH_STATUSES"
                multiple
                searchable
                placeholder="Statut…"
                :disabled="disabled"
            />
        </div>

        <div
            v-if="selectedOption"
            class="flex items-center gap-2 rounded-btn border border-base-300 bg-base-200/50 px-2 py-1"
        >
            <Icon
                v-if="selectedIcon"
                :source="selectedIcon"
                :alt="selectedOption.label"
                size="xs"
                class="shrink-0"
            />
            <span class="min-w-0 flex-1 truncate text-sm font-medium" :style="selectedColorStyle">
                {{ selectedOption.label }}
            </span>
            <span class="text-[10px] opacity-50 truncate max-w-[40%]">{{ selectedOption.value }}</span>
            <button
                type="button"
                class="btn btn-ghost btn-xs px-1"
                :disabled="disabled"
                aria-label="Effacer"
                @click="clearSelection"
            >
                ×
            </button>
        </div>

        <div class="relative">
            <label class="input input-bordered input-sm flex items-center gap-2 w-full">
                <Icon source="fa-solid fa-magnifying-glass" class="opacity-60 shrink-0" />
                <input
                    ref="searchInputRef"
                    v-model="searchQuery"
                    type="text"
                    class="grow bg-transparent outline-none"
                    :placeholder="placeholder"
                    :disabled="disabled"
                    @focus="open"
                    @keydown="onSearchKeydown"
                />
            </label>

            <div
                v-if="isOpen"
                class="absolute left-0 right-0 z-[80] mt-1 flex gap-2 items-start"
                @pointerdown.stop
            >
                <div class="min-w-0 flex-1 rounded-box border border-base-300 bg-base-100 p-2 shadow-lg">
                    <ul class="max-h-56 overflow-y-auto space-y-0.5 p-0 list-none m-0">
                        <li v-if="!catalogReady" class="px-2 py-1.5 text-sm opacity-60">
                            Chargement…
                        </li>
                        <li v-else-if="!options.length" class="px-2 py-1.5 text-sm opacity-60">
                            Aucune caractéristique
                        </li>
                        <li
                            v-for="(opt, index) in options"
                            :key="opt.value"
                        >
                            <button
                                type="button"
                                class="flex w-full items-center gap-2 rounded px-2 py-1.5 text-left text-sm transition-colors hover:bg-base-200"
                                :class="{
                                    'bg-base-200': index === highlightIndex,
                                    'ring-1 ring-primary/40 bg-primary/10': String(opt.value) === String(modelValue),
                                }"
                                @mouseenter="onOptionEnter(opt, index)"
                                @focus="onOptionEnter(opt, index)"
                                @click.stop.prevent="selectOption(opt)"
                            >
                                <Icon
                                    v-if="iconSourceFor(opt)"
                                    :source="iconSourceFor(opt)"
                                    :alt="opt.label"
                                    size="xs"
                                    class="shrink-0 pointer-events-none"
                                />
                                <span
                                    class="min-w-0 flex-1 truncate font-medium pointer-events-none"
                                    :style="colorStyleFor(opt)"
                                >{{ opt.label }}</span>
                                <span class="shrink-0 text-[10px] opacity-50 truncate max-w-[40%] pointer-events-none">{{ opt.value }}</span>
                            </button>
                        </li>
                    </ul>
                </div>

                <div
                    v-if="hoveredOption"
                    class="hidden md:block w-72 shrink-0 rounded-box border border-base-300 bg-neutral text-neutral-content p-2 shadow-lg max-h-64 overflow-y-auto"
                >
                    <CharacteristicInfoPanel
                        :model="infoModelFor(hoveredOption)"
                        :group="hoveredOption.group"
                        :fetch-card="false"
                        tone="dark"
                    />
                </div>
            </div>
        </div>

        <p v-if="helper" class="text-[10px] leading-snug text-base-content/55 px-0.5">
            {{ typeof helper === 'string' ? helper : helper?.text }}
        </p>
    </div>
</template>
