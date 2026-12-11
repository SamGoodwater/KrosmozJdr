<script setup>
/**
 * AbilityScoreStack — Grille score → modificateur → sauvegarde → DD par caractéristique.
 *
 * @description
 * Affiche une colonne par stat (For, Int, …) : score en haut, modificateur mis en avant,
 * sauvegarde puis DD de sauvegarde en bas. Réutilise CharacteristicProperty pour icônes / popover.
 *
 * @props {Array<{stat: string, score: Object, modifier: Object, save: Object, saveDc?: Object}>} columns
 * @props {number|null} [levelEffective]
 * @props {'icon'|'labeled'|'spacious'} [density]
 * @props {Object|null} [runtime]
 *
 * @example
 * <AbilityScoreStack :columns="stackItems" density="icon" :runtime="runtime" />
 */
import { computed } from "vue";
import CharacteristicProperty from "@/Pages/Atoms/data-display/CharacteristicProperty.vue";
import DegreeValueFlash from "@/Pages/Atoms/feedback/DegreeValueFlash.vue";
import { truncateFormula } from "@/Composables/entity/creatureLevelSelection";
import {
    characteristicAtLevel,
    itemBonusAppliesAtLevel,
    levelTableFromRuntime,
    mergeRuntimeIntoViewModel,
    viewModelFromFormulaGroupItem,
} from "@/Composables/entity/useCharacteristicViewModel";
import { isLevelAwareStatInput } from "@/Utils/Entity/buildCreatureCharacteristicGroups";
import {
    CHARACTERISTIC_PROPERTY_BADGE,
    CHARACTERISTIC_PROPERTY_DENSITY,
    CHARACTERISTIC_PROPERTY_LAYOUT,
} from "@/Utils/Entity/Constants";
import { CHARACTERISTIC_CARD_DENSITY } from "@/Utils/Entity/creatureCharacteristicGroups.manifest";

const props = defineProps({
    columns: { type: Array, default: () => [] },
    levelEffective: { type: [Number, String], default: null },
    density: {
        type: String,
        default: CHARACTERISTIC_CARD_DENSITY.labeled,
    },
    runtime: { type: Object, default: null },
    /** Mode « Brut » : les scores saisis en formule ou table s'affichent tels quels (tronqués). */
    showFormulas: { type: Boolean, default: false },
});

const list = computed(() => (Array.isArray(props.columns) ? props.columns : []));

const gridClass = computed(() => {
    const d = props.density;
    if (d === CHARACTERISTIC_CARD_DENSITY.icon) {
        return "grid grid-cols-3 sm:grid-cols-6 gap-1.5";
    }
    if (d === CHARACTERISTIC_CARD_DENSITY.spacious) {
        return "grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3";
    }
    return "grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2";
});

const columnClass = computed(() => {
    const d = props.density;
    if (d === CHARACTERISTIC_CARD_DENSITY.icon) {
        return "ability-score-col flex flex-col items-center gap-0.5 rounded-md bg-base-200/40 px-1 py-1";
    }
    // labeled / spacious : textes longs (libellés complets) → alignement à gauche
    return "ability-score-col flex min-w-0 flex-col items-stretch gap-1 rounded-lg border border-base-300/70 bg-base-100/60 px-2.5 py-2 text-left";
});

const propertyDensity = computed(() => {
    const d = props.density;
    if (d === CHARACTERISTIC_CARD_DENSITY.icon) return CHARACTERISTIC_PROPERTY_DENSITY.iconOnly;
    if (d === CHARACTERISTIC_CARD_DENSITY.spacious) return CHARACTERISTIC_PROPERTY_DENSITY.medium;
    return CHARACTERISTIC_PROPERTY_DENSITY.short;
});

/** Densité icon : tooltip au survol ; sinon popover de décomposition au clic. */
const useDecompositionPopover = computed(
    () => props.density !== CHARACTERISTIC_CARD_DENSITY.icon,
);

function itemContributionsForKey(key) {
    const lines = props.runtime?.items?.lines;
    if (!Array.isArray(lines) || !key) return [];
    const short = String(key).replace(/_creature$/, "");
    const out = [];
    for (const line of lines) {
        const bonuses = line?.bonuses && typeof line.bonuses === "object" ? line.bonuses : {};
        let amount = bonuses[short];
        if (amount == null && bonuses[key] != null) amount = bonuses[key];
        if (amount == null || Number(amount) === 0) continue;
        if (!itemBonusAppliesAtLevel(line, props.levelEffective)) continue;
        out.push({
            item_id: line.item_id,
            name: line.name,
            quantity: line.quantity,
            amount,
        });
    }
    return out;
}

function formulaViewModel(item) {
    let vm = viewModelFromFormulaGroupItem(item);
    const key = vm.key;
    const rc = characteristicAtLevel(props.runtime, props.levelEffective, key);
    vm = mergeRuntimeIntoViewModel(vm, rc);
    const table = levelTableFromRuntime(props.runtime, key);
    if (table.length > 0) {
        vm.levelTable = table;
    }
    if (props.showFormulas && vm.totalRaw) {
        vm.displayValue = truncateFormula(vm.totalRaw);
    } else if (vm.total != null && vm.total !== "" && isLevelAwareStatInput(vm.displayValue)) {
        vm.displayValue = String(vm.total);
    }
    vm.itemContributions = itemContributionsForKey(key);
    return vm;
}

const isCompactIcon = computed(() => props.density === CHARACTERISTIC_CARD_DENSITY.icon);

const STACK_PARTS = computed(() => {
    const origin = isCompactIcon.value ? "origin-center" : "origin-left";
    return [
        { slot: "score", class: "opacity-80" },
        { slot: "modifier", class: `font-semibold scale-110 ${origin}` },
        { slot: "save", class: "opacity-90 text-[0.9em]" },
        { slot: "saveDc", class: "opacity-90 text-[0.9em]" },
    ];
});
</script>

<template>
    <div :class="gridClass" role="list" aria-label="Scores, modificateurs, sauvegardes et DD">
        <div
            v-for="col in list"
            :key="col.stat"
            :class="columnClass"
            role="listitem"
        >
            <template v-for="part in STACK_PARTS" :key="part.slot">
                <DegreeValueFlash v-if="col[part.slot]" :name="col[part.slot].def?.key ?? `${col.stat}:${part.slot}`">
                    <CharacteristicProperty
                        :view-model="formulaViewModel(col[part.slot])"
                        :density="propertyDensity"
                        :layout="CHARACTERISTIC_PROPERTY_LAYOUT.inline"
                        :badge="CHARACTERISTIC_PROPERTY_BADGE.none"
                        size="sm"
                        :prefer-decomposition-popover="useDecompositionPopover"
                        :class="[part.class, !isCompactIcon && 'w-full justify-start text-left']"
                    />
                </DegreeValueFlash>
            </template>
        </div>
    </div>
</template>
