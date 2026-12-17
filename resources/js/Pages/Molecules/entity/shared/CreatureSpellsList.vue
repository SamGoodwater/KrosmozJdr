<script setup>
/**
 * CreatureSpellsList — Sorts liés à une créature (monstre / PNJ).
 *
 * @description
 * Affiche une liste compacte : icône / vignette + nom ; au survol, `SpellViewMinimal`.
 * Données attendues : `creature.spells[]` (méta + `effect_usages_chips`).
 * Au clic, `EntityViewTextLink` ouvre `SpellViewMinimal` en `extended` (effets + menu d’options).
 * Un fetch `hydrate-type="spells"` complète éventuellement la fiche.
 * PNJ : le Resource mappe le grimoire `npc_spell` sur `creature.spells` pour réutiliser cette liste.
 *
 * @props {Object|null} creature - Créature avec relation `spells`
 * @props {Object} [tableMeta] - Meta tableau / contexte pour les cellules
 * @props {Object|null} [characteristicRuntime] - Runtime tooltips (optionnel)
 * @props {number|string|null} [levelEffective] - Niveau de lecture : masque les sorts hors portée
 * @props {string} [title] - Libellé de section (défaut : « Sorts »)
 * @props {string} [sectionClass] - Classes du conteneur de section
 */
import { computed } from "vue";
import EntityViewTextLink from "@/Pages/Molecules/entity/shared/EntityViewTextLink.vue";
import SpellViewMinimal from "@/Pages/Molecules/entity/spell/SpellViewMinimal.vue";
import { Spell } from "@/Models/Entity/Spell";
import { filterEntitiesUsableAtLevel } from "@/Utils/Entity/entityUsableAtLevel";
import { damageFormulaAtLevel } from "@/Utils/Entity/effectTierAtLevel";

const props = defineProps({
    creature: { type: Object, default: null },
    tableMeta: { type: Object, default: () => ({}) },
    characteristicRuntime: { type: Object, default: null },
    levelEffective: { type: [Number, String], default: null },
    title: { type: String, default: "Sorts" },
    sectionClass: { type: String, default: "" },
});

const spellModels = computed(() => {
    const raw = props.creature?.spells;
    if (!Array.isArray(raw) || raw.length === 0) return [];
    return filterEntitiesUsableAtLevel(raw, props.levelEffective).map((row) =>
        row instanceof Spell ? row : new Spell(row),
    );
});
</script>

<template>
    <div v-if="spellModels.length" class="creature-spells-list" :class="sectionClass">
        <p
            class="mb-1 text-[0.625rem] font-semibold uppercase tracking-wide text-base-content/60"
        >
            {{ title }}
        </p>
        <ul class="flex list-none flex-wrap gap-x-3 gap-y-1.5 p-0 m-0">
            <li v-for="spell in spellModels" :key="spell.id" class="min-w-0 max-w-full">
                <span class="inline-flex min-w-0 max-w-full items-baseline gap-1">
                    <EntityViewTextLink
                        :entity="spell"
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
                        v-if="damageFormulaAtLevel(spell.effectUsagesChips, levelEffective)"
                        class="shrink-0 text-[0.65rem] tabular-nums text-base-content/70"
                    >
                        {{ damageFormulaAtLevel(spell.effectUsagesChips, levelEffective) }}
                    </span>
                </span>
            </li>
        </ul>
    </div>
</template>
