<script setup>
/**
 * Affichage lecture des bonus_entries (chips carac, liens texte, degrés, condition/commentaire).
 * Traits / capacités / sorts : pastille unifiée (vignette + nom) ; libellé de type optionnel.
 * Repli sur les chips bonus/effect plats si aucune entrée structurée.
 */
import { computed, markRaw, onMounted, ref, watch } from 'vue';
import CharacteristicEffectsGrid from '@/Pages/Molecules/data-display/CharacteristicEffectsGrid.vue';
import { buildCharacteristicEffectCell } from '@/Composables/entity/useCharacteristicEffectFormatter';
import { hydrateBonusEntries } from '@/Utils/entity/itemBonusEntries.js';
import { fetchEntityModelsByIds } from '@/Composables/entity/useEntityTableFetch';
import EntityViewTextLink from '@/Pages/Molecules/entity/shared/EntityViewTextLink.vue';
import CreatureTraitViewMinimal from '@/Pages/Molecules/entity/creature-trait/CreatureTraitViewMinimal.vue';
import CapabilityViewMinimal from '@/Pages/Molecules/entity/capability/CapabilityViewMinimal.vue';
import SpellViewMinimal from '@/Pages/Molecules/entity/spell/SpellViewMinimal.vue';
import SpellEffectsJournal from '@/Pages/Molecules/entity/spell/SpellEffectsJournal.vue';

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

const raw = computed(() => props.item?._data || props.item || {});

const entries = computed(() =>
    hydrateBonusEntries(raw.value.bonus_entries, raw.value.bonus, raw.value.effect),
);

const hasStructured = computed(
    () => Array.isArray(raw.value.bonus_entries) && raw.value.bonus_entries.length > 0,
);

function chipsFromRawValues(rawValues, size = 'sm') {
    const cell = buildCharacteristicEffectCell({
        rawValues,
        options: {},
        // Les bonus_entries peuvent pointer des clés creature (intrinsèques) ou object.
        sourceGroups: ['creature', 'item', 'panoply', 'consumable', 'spell'],
        size,
    });
    return cell?.type === 'chips' ? cell.params?.items || [] : [];
}

const flatChipItems = computed(() =>
    chipsFromRawValues([raw.value.bonus, raw.value.effect], props.density === 'full' ? 'lg' : 'sm'),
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
    return chipsFromRawValues([map], props.density === 'full' ? 'lg' : 'sm');
});

const otherEntries = computed(() =>
    entries.value.filter((e) => e.type !== 'characteristic'),
);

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

onMounted(() => {
    void hydrateLinkedEntities();
});
</script>

<template>
    <div class="item-bonus-entries-display space-y-2">
        <template v-if="hasStructured">
            <CharacteristicEffectsGrid
                v-if="characteristicChips.length"
                :items="characteristicChips"
                :label-mode="labelMode"
            />

            <div
                v-for="(entry, index) in otherEntries"
                :key="entry.id || index"
                class="space-y-0.5"
            >
                <div
                    v-if="linkMeta(entry.type)"
                    class="flex min-w-0 flex-wrap items-baseline gap-x-1.5 gap-y-0"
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
                        :sub-effect-layout="density === 'full' ? 'compact' : 'minimal'"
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
        />
    </div>
</template>
