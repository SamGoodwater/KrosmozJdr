<script setup>
/**
 * Affichage lecture des bonus_entries (chips carac, liens texte, degrés, condition/commentaire).
 * Full : boxes densifiées (icône + nom coloré + valeur blanche, meta intégrée).
 * Compact : pastilles unifiées (vignette + nom) ; libellé de type optionnel.
 * Repli sur les chips bonus/effect plats si aucune entrée structurée.
 */
import { computed, markRaw, onMounted, ref, watch } from 'vue';
import CharacteristicEffectsGrid from '@/Pages/Molecules/data-display/CharacteristicEffectsGrid.vue';
import CharacteristicInfoPanel from '@/Pages/Molecules/data-display/CharacteristicInfoPanel.vue';
import { buildCharacteristicEffectCell } from '@/Composables/entity/useCharacteristicEffectFormatter';
import { getCharacteristicColorStyle } from '@/Composables/entity/useCharacteristicDisplay.js';
import { useCharacteristicsPiniaStore } from '@/Composables/store/useCharacteristicsPiniaStore.js';
import { hydrateBonusEntries, bonusCharacteristicDisplay } from '@/Utils/entity/itemBonusEntries.js';
import { resolveCharacteristicMetaFromCatalog } from '@/Utils/characteristic/collectCharacteristicOptions.js';
import { normalizeCharacteristicIcon } from '@/Utils/Entity/characteristicTooltipLabels.js';
import { fetchEntityModelsByIds } from '@/Composables/entity/useEntityTableFetch';
import EntityViewTextLink from '@/Pages/Molecules/entity/shared/EntityViewTextLink.vue';
import CreatureTraitViewMinimal from '@/Pages/Molecules/entity/creature-trait/CreatureTraitViewMinimal.vue';
import CapabilityViewMinimal from '@/Pages/Molecules/entity/capability/CapabilityViewMinimal.vue';
import SpellViewMinimal from '@/Pages/Molecules/entity/spell/SpellViewMinimal.vue';
import SpellEffectsJournal from '@/Pages/Molecules/entity/spell/SpellEffectsJournal.vue';
import Tooltip from '@/Pages/Atoms/feedback/Tooltip.vue';
import Icon from '@/Pages/Atoms/data-display/Icon.vue';

const props = defineProps({
    item: { type: Object, required: true },
    /** Payload degrés `{ degrees, default_degree_id }` si disponible. */
    spellDegrees: { type: Object, default: null },
    /** Mode dense (minimal / line) ou étendu (full). */
    density: {
        type: String,
        default: 'compact',
        validator: (v) => ['compact', 'full'].includes(v),
    },
    labelMode: {
        type: String,
        default: 'icon-only',
    },
    /**
     * Affiche le sous-libellé Trait / Capacité / Sort (carte minimale étendue, line, full).
     * Compact carte minimale : false → vignette + nom seuls.
     */
    showEntityTypeLabels: {
        type: Boolean,
        default: false,
    },
});

/** @type {Readonly<Record<string, { hydrateType: string, entityProp: string, fallbackIcon: string, typeLabel: string, minimalComponent: object }>>} */
const ENTITY_LINK_META = Object.freeze({
    trait: {
        hydrateType: 'creature-traits',
        entityProp: 'creatureTrait',
        fallbackIcon: 'fa-solid fa-star',
        typeLabel: 'Trait',
        minimalComponent: markRaw(CreatureTraitViewMinimal),
    },
    capability: {
        hydrateType: 'capabilities',
        entityProp: 'capability',
        fallbackIcon: 'fa-solid fa-magic',
        typeLabel: 'Capacité',
        minimalComponent: markRaw(CapabilityViewMinimal),
    },
    spell: {
        hydrateType: 'spells',
        entityProp: 'spell',
        fallbackIcon: 'fa-solid fa-wand-magic-sparkles',
        typeLabel: 'Sort',
        minimalComponent: markRaw(SpellViewMinimal),
    },
});

const isFull = computed(() => props.density === 'full');
const characteristicsStore = useCharacteristicsPiniaStore();

const raw = computed(() => props.item?._data || props.item || {});

const entries = computed(() =>
    hydrateBonusEntries(raw.value.bonus_entries, raw.value.bonus, raw.value.effect),
);

/** Entrées hydratées (bonus_entries ou repli plat) → même UI boxes / pastilles. */
const hasStructured = computed(() => entries.value.length > 0);

function chipsFromRawValues(rawValues, size = 'sm') {
    const cell = buildCharacteristicEffectCell({
        rawValues,
        options: {},
        sourceGroups: ['creature', 'item', 'panoply', 'consumable', 'spell'],
        size,
    });
    return cell?.type === 'chips' ? cell.params?.items || [] : [];
}

const flatChipItems = computed(() =>
    chipsFromRawValues([raw.value.bonus, raw.value.effect], isFull.value ? 'lg' : 'sm'),
);

const characteristicEntries = computed(() =>
    entries.value.filter((e) => e.type === 'characteristic'),
);

const characteristicChips = computed(() => {
    const map = {};
    for (const row of characteristicEntries.value) {
        const key = row.characteristic_key;
        if (!key) continue;
        map[key] = row.value;
    }
    return chipsFromRawValues([map], isFull.value ? 'lg' : 'sm');
});

/** Entrées hors degré, ordre catalogue (full boxes + compact). */
const otherEntries = computed(() =>
    entries.value.filter((e) => e.type !== 'characteristic' && e.type !== 'degree'),
);

const degreeEntries = computed(() => entries.value.filter((e) => e.type === 'degree'));

const degreesPayload = computed(() => {
    if (props.spellDegrees?.degrees?.length) return props.spellDegrees;
    return raw.value.spellDegrees || raw.value.spell_degrees || null;
});

function degreePayloadFor(entry) {
    const all = degreesPayload.value;
    if (!all?.degrees?.length) return null;
    const deg = all.degrees.find((d) => Number(d.id) === Number(entry.degree_id));
    if (!deg) return null;
    return { degrees: [deg], default_degree_id: deg.id };
}

/** Cache hydrate batch : `trait:2` → { id, name, image }. */
const hydratedByKey = ref(/** @type {Record<string, Record<string, unknown>>} */ ({}));

/**
 * @param {string} entryType
 * @param {number|string} id
 * @returns {string}
 */
function cacheKey(entryType, id) {
    return `${entryType}:${Number(id)}`;
}

/**
 * @param {Record<string, unknown>} entry
 * @returns {Record<string, unknown>}
 */
function resolveEntity(entry) {
    const id = Number(entry.entity_id);
    const cached = hydratedByKey.value[cacheKey(entry.type, id)];
    return {
        id,
        name: cached?.name || entry.entity_name || `#${id}`,
        image: cached?.image || '',
        ...(cached || {}),
    };
}

/**
 * @param {string} entryType
 * @returns {{ hydrateType: string, entityProp: string, fallbackIcon: string, typeLabel: string, minimalComponent: object }|null}
 */
function linkMeta(entryType) {
    return ENTITY_LINK_META[entryType] || null;
}

/**
 * @param {Record<string, unknown>} entry
 */
function characteristicView(entry) {
    return bonusCharacteristicDisplay(entry, characteristicsStore.characteristics);
}

/**
 * @param {Record<string, unknown>} entry
 * @returns {string}
 */
function characteristicIcon(entry) {
    return normalizeCharacteristicIcon(characteristicView(entry).icon || '');
}

/**
 * @param {Record<string, unknown>} entry
 * @returns {Record<string, string>}
 */
function characteristicColorStyle(entry) {
    return getCharacteristicColorStyle(characteristicView(entry).color) || {};
}

/**
 * Modèle pour {@link CharacteristicInfoPanel} (hover fiche caractéristique).
 *
 * @param {Record<string, unknown>} entry
 * @returns {Record<string, unknown>}
 */
function characteristicInfoModel(entry) {
    const view = characteristicView(entry);
    const meta =
        resolveCharacteristicMetaFromCatalog(characteristicsStore.characteristics, view.key) || {};
    return {
        key: view.key,
        name: view.name || meta.name || '',
        shortName: meta.short_name || view.name || '',
        icon: view.icon || meta.icon || '',
        color: view.color || meta.color || '',
        helper: meta.helper || '',
        descriptions: meta.descriptions || meta.description || '',
        displayValue: view.value,
        formulaDisplay: meta.formula_display || meta.formulaDisplay || '',
        limitMin: meta.limit_min ?? meta.limitMin ?? null,
        limitMax: meta.limit_max ?? meta.limitMax ?? null,
        defaultValue: meta.default_value ?? meta.defaultValue ?? null,
    };
}

/**
 * Précharge image + nom pour les stubs trait / capacité / sort.
 *
 * @returns {Promise<void>}
 */
async function hydrateLinkedEntities() {
    const byType = {
        trait: [],
        capability: [],
        spell: [],
    };
    for (const entry of otherEntries.value) {
        if (!ENTITY_LINK_META[entry.type]) continue;
        const id = Number(entry.entity_id);
        if (!Number.isFinite(id) || id <= 0) continue;
        if (hydratedByKey.value[cacheKey(entry.type, id)]) continue;
        byType[entry.type].push(id);
    }

    const jobs = [];
    for (const [entryType, ids] of Object.entries(byType)) {
        const unique = [...new Set(ids)];
        if (!unique.length) continue;
        const hydrateType = ENTITY_LINK_META[entryType].hydrateType;
        jobs.push(
            fetchEntityModelsByIds(hydrateType, unique)
                .then((models) => {
                    const next = { ...hydratedByKey.value };
                    for (const model of models || []) {
                        const id = Number(model?.id);
                        if (!id) continue;
                        const data = model?._data && typeof model._data === 'object' ? model._data : model;
                        next[cacheKey(entryType, id)] = {
                            ...(data && typeof data === 'object' ? data : {}),
                            id,
                            name: model?.name || data?.name || '',
                            image: model?.image || data?.image || '',
                        };
                    }
                    hydratedByKey.value = next;
                })
                .catch(() => {
                    /* stubs inchangés */
                }),
        );
    }
    if (jobs.length) {
        await Promise.all(jobs);
    }
}

watch(
    () =>
        otherEntries.value
            .filter((e) => ENTITY_LINK_META[e.type])
            .map((e) => `${e.type}:${e.entity_id}`)
            .join(','),
    () => {
        void hydrateLinkedEntities();
    },
);

onMounted(async () => {
    try {
        await characteristicsStore.fetchOnce();
    } catch {
        // catalogue optionnel
    }
    void hydrateLinkedEntities();
});
</script>

<template>
    <div class="item-bonus-entries-display" :class="isFull ? 'space-y-3' : 'space-y-2'">
        <!-- Full : boxes densifiées -->
        <template v-if="hasStructured && isFull">
            <div
                v-if="characteristicEntries.length || otherEntries.length"
                class="flex flex-wrap gap-2"
            >
                <!-- Caractéristiques : box + hover fiche CharacteristicInfoPanel -->
                <!-- Tooltip = inline-flex : condition/commentaire hors du trigger. -->
                <div
                    v-for="(entry, index) in characteristicEntries"
                    :key="entry.id || `char-${index}`"
                    class="flex max-w-full min-w-0 flex-col gap-0.5 rounded-lg bg-base-100/35 px-2.5 py-1.5"
                >
                    <Tooltip placement="top" class="min-w-0 max-w-full">
                        <template #content>
                            <CharacteristicInfoPanel
                                v-if="characteristicView(entry).key"
                                :model="characteristicInfoModel(entry)"
                                tone="dark"
                            />
                        </template>
                        <div class="flex min-w-0 items-center gap-2">
                            <Icon
                                v-if="characteristicIcon(entry)"
                                :source="characteristicIcon(entry)"
                                :alt="characteristicView(entry).name"
                                size="sm"
                                class="shrink-0"
                                :style="characteristicColorStyle(entry)"
                            />
                            <span
                                class="min-w-0 truncate text-sm font-medium"
                                :style="characteristicColorStyle(entry)"
                            >
                                {{ characteristicView(entry).name }}
                            </span>
                            <span
                                v-if="characteristicView(entry).signed?.text || characteristicView(entry).value"
                                class="shrink-0 text-base font-semibold tabular-nums"
                                :class="
                                    characteristicView(entry).signed?.kind === 'malus'
                                        ? 'text-error'
                                        : 'text-base-content'
                                "
                            >
                                {{ characteristicView(entry).signed?.text || characteristicView(entry).value }}
                            </span>
                        </div>
                    </Tooltip>
                    <p
                        v-if="entry.condition"
                        class="block w-full text-xs font-medium leading-snug text-warning"
                    >
                        {{ entry.condition }}
                    </p>
                    <p
                        v-if="entry.comment"
                        class="block w-full text-xs italic leading-snug text-base-content/55"
                    >
                        {{ entry.comment }}
                    </p>
                </div>

                <!-- Trait / capacité / sort : EntityViewTextLink → vue minimale (hover sort / clic sinon) -->
                <div
                    v-for="(entry, index) in otherEntries.filter((e) => linkMeta(e.type))"
                    :key="entry.id || `link-${index}`"
                    class="flex max-w-full min-w-0 flex-col gap-0.5 rounded-lg bg-base-100/35 px-2.5 py-1.5"
                >
                    <div class="flex min-w-0 items-center gap-2">
                        <EntityViewTextLink
                            :entity="resolveEntity(entry)"
                            :entity-prop="linkMeta(entry.type).entityProp"
                            :minimal-component="linkMeta(entry.type).minimalComponent"
                            :fallback-icon="linkMeta(entry.type).fallbackIcon"
                            :hydrate-type="linkMeta(entry.type).hydrateType"
                            appearance="inline"
                            neutral-chrome
                            :show-actions-on-hover="true"
                            hover-width-class="w-[min(92vw,22rem)] max-w-[22rem]"
                            name-max-width-class="max-w-[12rem]"
                        />
                        <span
                            v-if="showEntityTypeLabels"
                            class="shrink-0 text-[0.7rem] uppercase tracking-wide text-base-content/50"
                        >
                            {{ linkMeta(entry.type).typeLabel }}
                        </span>
                    </div>
                    <p
                        v-if="entry.condition"
                        class="block w-full text-xs font-medium leading-snug text-warning"
                    >
                        {{ entry.condition }}
                    </p>
                    <p
                        v-if="entry.comment"
                        class="block w-full text-xs italic leading-snug text-base-content/55"
                    >
                        {{ entry.comment }}
                    </p>
                </div>

                <!-- Texte libre -->
                <div
                    v-for="(entry, index) in otherEntries.filter((e) => e.type === 'text')"
                    :key="entry.id || `text-${index}`"
                    class="flex max-w-full min-w-0 flex-col gap-0.5 rounded-lg bg-base-100/35 px-2.5 py-1.5"
                >
                    <p class="block w-full text-sm text-base-content/90 whitespace-pre-wrap">
                        {{ entry.text }}
                    </p>
                    <p
                        v-if="entry.condition"
                        class="block w-full text-xs font-medium leading-snug text-warning"
                    >
                        {{ entry.condition }}
                    </p>
                    <p
                        v-if="entry.comment"
                        class="block w-full text-xs italic leading-snug text-base-content/55"
                    >
                        {{ entry.comment }}
                    </p>
                </div>
            </div>

            <div
                v-for="(entry, index) in degreeEntries"
                :key="entry.id || `deg-${index}`"
                class="space-y-1"
            >
                <SpellEffectsJournal
                    v-if="degreePayloadFor(entry)"
                    :spell-degrees="degreePayloadFor(entry)"
                    sub-effect-layout="compact"
                    hide-tabs
                    flush
                />
                <p v-else class="text-sm text-base-content/60">
                    Degré d’effet #{{ entry.degree_id }}
                </p>
                <p
                    v-if="entry.condition"
                    class="text-xs font-medium text-warning"
                >
                    {{ entry.condition }}
                </p>
                <p
                    v-if="entry.comment"
                    class="text-xs italic text-base-content/55"
                >
                    {{ entry.comment }}
                </p>
            </div>
        </template>

        <!-- Compact / line : pastilles légères -->
        <template v-else-if="hasStructured">
            <CharacteristicEffectsGrid
                v-if="characteristicChips.length"
                :items="characteristicChips"
                :label-mode="labelMode"
                density="compact"
            />

            <div
                v-for="(entry, index) in [...otherEntries, ...degreeEntries]"
                :key="entry.id || index"
                class="space-y-0.5"
            >
                <div
                    v-if="linkMeta(entry.type)"
                    class="flex min-w-0 flex-wrap items-center gap-x-1.5 gap-y-0"
                >
                    <EntityViewTextLink
                        :entity="resolveEntity(entry)"
                        :entity-prop="linkMeta(entry.type).entityProp"
                        :minimal-component="linkMeta(entry.type).minimalComponent"
                        :fallback-icon="linkMeta(entry.type).fallbackIcon"
                        :hydrate-type="linkMeta(entry.type).hydrateType"
                        appearance="inline"
                        compact
                        trigger="click"
                        neutral-chrome
                        :show-actions-on-hover="true"
                        hover-width-class="w-[min(92vw,22rem)] max-w-[22rem]"
                        name-max-width-class="max-w-[9rem]"
                    />
                    <span
                        v-if="showEntityTypeLabels"
                        class="shrink-0 text-[0.65rem] leading-none text-base-content/55"
                    >
                        {{ linkMeta(entry.type).typeLabel }}
                    </span>
                </div>
                <p
                    v-else-if="entry.type === 'text'"
                    class="text-sm text-base-content/90 whitespace-pre-wrap"
                >
                    {{ entry.text }}
                </p>
                <div v-else-if="entry.type === 'degree'" class="space-y-1">
                    <SpellEffectsJournal
                        v-if="degreePayloadFor(entry)"
                        :spell-degrees="degreePayloadFor(entry)"
                        sub-effect-layout="minimal"
                        hide-tabs
                        flush
                    />
                    <p v-else class="text-xs text-base-content/60">
                        Degré d’effet #{{ entry.degree_id }}
                    </p>
                </div>

                <p
                    v-if="entry.condition"
                    class="text-xs text-warning font-medium"
                >
                    {{ entry.condition }}
                </p>
                <p
                    v-if="entry.comment"
                    class="text-xs text-base-content/55 italic"
                >
                    {{ entry.comment }}
                </p>
            </div>
        </template>

        <CharacteristicEffectsGrid
            v-else-if="flatChipItems.length"
            :items="flatChipItems"
            :label-mode="labelMode"
            :density="isFull ? 'comfortable' : 'compact'"
        />
    </div>
</template>
