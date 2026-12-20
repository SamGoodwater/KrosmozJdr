<script setup>
/**
 * Lecture du grimoire PNJ : variantes choisies, libellées comme sur la classe.
 *
 * @description
 * Affiche les sorts `npc_spell` regroupés par emplacement (niveau / index).
 * Si la classe est chargée, réutilise les titres `breedVariantGroupTitle`.
 */
import { computed } from 'vue';
import EntityViewTextLink from '@/Pages/Molecules/entity/shared/EntityViewTextLink.vue';
import SpellViewMinimal from '@/Pages/Molecules/entity/spell/SpellViewMinimal.vue';
import { Spell } from '@/Models/Entity/Spell';
import {
    breedVariantGroupTitle,
    getBreedChoiceNumber,
} from '@/Utils/entity/breedSpellSlots';
import { filterEntitiesUsableAtLevel } from '@/Utils/Entity/entityUsableAtLevel';
import { damageFormulaAtLevel } from '@/Utils/Entity/effectTierAtLevel';

const props = defineProps({
    spells: { type: Array, default: () => [] },
    breed: { type: Object, default: null },
    tableMeta: { type: Object, default: () => ({}) },
    characteristicRuntime: { type: Object, default: null },
    levelEffective: { type: [Number, String], default: null },
    sectionClass: { type: String, default: '' },
});

const rows = computed(() => {
    const raw = Array.isArray(props.spells) ? props.spells : [];
    const filtered = filterEntitiesUsableAtLevel(raw, props.levelEffective);
    const playLevel = Number(props.levelEffective);
    return filtered
        .map((row) => {
            const spell = row instanceof Spell ? row : new Spell(row);
            const pivot = row?.pivot ?? row?._data?.pivot ?? spell?._data?.pivot ?? {};
            const characterLevel = Number(pivot.character_level ?? 0);
            const slotIndex = Number(pivot.slot_index ?? 0);
            const choice = getBreedChoiceNumber(characterLevel, slotIndex);
            const title =
                characterLevel > 0 && slotIndex > 0
                    ? breedVariantGroupTitle({
                        character_level: characterLevel,
                        slot_index: slotIndex,
                        spells: [row],
                    })
                    : 'Grimoire';
            return {
                spell,
                characterLevel,
                slotIndex,
                choice: choice ?? 999,
                title,
            };
        })
        .filter((row) => {
            if (!Number.isFinite(playLevel) || playLevel <= 0) return true;
            return row.characterLevel <= 0 || row.characterLevel <= playLevel;
        })
        .sort((a, b) => {
            if (a.choice !== b.choice) return a.choice - b.choice;
            if (a.characterLevel !== b.characterLevel) return a.characterLevel - b.characterLevel;
            return a.slotIndex - b.slotIndex;
        });
});
</script>

<template>
    <div v-if="rows.length" class="npc-class-grimoire-read" :class="sectionClass">
        <ul class="m-0 flex list-none flex-col gap-2 p-0">
            <li
                v-for="row in rows"
                :key="`${row.spell.id}-${row.characterLevel}-${row.slotIndex}`"
                class="min-w-0"
            >
                <p class="mb-0.5 text-[0.625rem] font-semibold uppercase tracking-wide text-base-content/55">
                    {{ row.title }}
                </p>
                <span class="inline-flex min-w-0 max-w-full items-baseline gap-1">
                    <EntityViewTextLink
                        :entity="row.spell"
                        entity-prop="spell"
                        :minimal-component="SpellViewMinimal"
                        fallback-icon="fa-solid fa-wand-magic-sparkles"
                        ui-color="primary"
                        :show-actions-on-hover="true"
                        hydrate-type="spells"
                        hover-width-class="w-[min(92vw,36rem)] max-w-[36rem]"
                        :table-meta="tableMeta"
                        :characteristic-runtime="characteristicRuntime"
                        :creature-level="levelEffective"
                    />
                    <span
                        v-if="damageFormulaAtLevel(row.spell.effectUsagesChips, levelEffective)"
                        class="shrink-0 text-[0.65rem] tabular-nums text-base-content/70"
                    >
                        {{ damageFormulaAtLevel(row.spell.effectUsagesChips, levelEffective) }}
                    </span>
                </span>
            </li>
        </ul>
    </div>
</template>
