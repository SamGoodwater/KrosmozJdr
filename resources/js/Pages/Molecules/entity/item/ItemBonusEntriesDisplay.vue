<script setup>
/**
 * Affichage lecture des bonus_entries (chips carac, liens texte, degrés, condition/commentaire).
 * Repli sur les chips bonus/effect plats si aucune entrée structurée.
 */
import { computed } from 'vue';
import CharacteristicEffectsGrid from '@/Pages/Molecules/data-display/CharacteristicEffectsGrid.vue';
import { buildCharacteristicEffectCell } from '@/Composables/entity/useCharacteristicEffectFormatter';
import { hydrateBonusEntries } from '@/Utils/entity/itemBonusEntries.js';
import CreatureTraitViewText from '@/Pages/Molecules/entity/creature-trait/CreatureTraitViewText.vue';
import CapabilityViewText from '@/Pages/Molecules/entity/capability/CapabilityViewText.vue';
import SpellViewText from '@/Pages/Molecules/entity/spell/SpellViewText.vue';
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

function stubEntity(entry) {
    return {
        id: entry.entity_id,
        name: entry.entity_name || `#${entry.entity_id}`,
    };
}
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
                <div v-if="entry.type === 'trait'" class="flex flex-wrap items-center gap-2">
                    <CreatureTraitViewText
                        :creature-trait="stubEntity(entry)"
                        hydrate-type="creature-traits"
                    />
                </div>
                <div v-else-if="entry.type === 'capability'" class="flex flex-wrap items-center gap-2">
                    <CapabilityViewText
                        :capability="stubEntity(entry)"
                        appearance="inline"
                        hydrate-type="capabilities"
                    />
                </div>
                <div v-else-if="entry.type === 'spell'" class="flex flex-wrap items-center gap-2">
                    <SpellViewText :spell="stubEntity(entry)" />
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
