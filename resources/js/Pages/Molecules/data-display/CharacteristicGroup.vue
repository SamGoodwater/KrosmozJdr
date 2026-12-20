<script setup>
/**
 * CharacteristicGroup — Molécule regroupant des atomes de caractéristiques (Formula, Boolean, Badges).
 *
 * @description
 * Affiche une liste d'atomes avec un placement cohérent (grille/flex). Chaque item doit avoir
 * type ('formula' | 'boolean' | 'badges') et les props correspondantes (def, value, etc.).
 * Quand `runtime.levels` est fourni, `levelEffective` sélectionne la ligne de valeurs affichée.
 *
 * @props {Array<Object>} characteristics - Liste d'items { type, def, value?, formulaResolved?, formulaRaw?, levelTable?, items? }
 * @props {number|null} [levelEffective] - Level effectif pour les formules
 * @props {string} [title] - Titre optionnel du groupe (ex. "Stats de combat")
 * @props {'icon'|'labeled'|'spacious'|boolean} [density] - Densité d’affichage (boolean compact BC)
 */
import { computed } from "vue";
import CharacteristicProperty from "@/Pages/Atoms/data-display/CharacteristicProperty.vue";
import CharacteristicBoolean from "@/Pages/Atoms/data-display/CharacteristicBoolean.vue";
import CharacteristicBadges from "@/Pages/Atoms/data-display/CharacteristicBadges.vue";
import AbilityScoreStack from "@/Pages/Molecules/data-display/AbilityScoreStack.vue";
import DegreeValueFlash from "@/Pages/Atoms/feedback/DegreeValueFlash.vue";
import { truncateFormula } from "@/Composables/entity/creatureLevelSelection";
import {
    characteristicAtLevel,
    itemBonusAppliesAtLevel,
    levelTableFromRuntime,
    mergeRuntimeIntoViewModel,
    viewModelFromFormulaGroupItem,
} from "@/Composables/entity/useCharacteristicViewModel";
import { shouldHideCharacteristicLine } from "@/Composables/entity/useCharacteristicDisplay";
import { formatCreatureSkillDisplay } from "@/Utils/Entity/buildCreatureCompetenceGroups";
import {
    formatResistanceDisplay,
    isLevelAwareStatInput,
} from "@/Utils/Entity/buildCreatureCharacteristicGroups";
import {
    CHARACTERISTIC_PROPERTY_BADGE,
    CHARACTERISTIC_PROPERTY_DENSITY,
    CHARACTERISTIC_PROPERTY_LAYOUT,
} from "@/Utils/Entity/Constants";
import { CHARACTERISTIC_CARD_DENSITY } from "@/Utils/Entity/creatureCharacteristicGroups.manifest";
import { withCriticalThreshold } from "@/Utils/entity/creatureSheetStats";
import { injectCreatureSheetEdit } from "@/Composables/entity/creatureSheetEditContext";
import { sheetEditColumn } from "@/Utils/entity/creatureSheetEdit";
import CreatureSheetEditButton from "@/Pages/Atoms/action/CreatureSheetEditButton.vue";

const props = defineProps({
    characteristics: { type: Array, default: () => [] },
    levelEffective: { type: [Number, String], default: null },
    title: { type: String, default: "" },
    /** Kind de groupe (`abilityStack`, `db`, …) — piloté par le manifeste. */
    kind: { type: String, default: "" },
    /** Rangée pleine largeur ; items en flex-start (même rythme que les compétences). */
    spread: { type: Boolean, default: false },
    /** @deprecated Préférer density */
    compact: { type: Boolean, default: false },
    density: {
        type: String,
        default: "",
        validator: (v) => v === "" || Object.values(CHARACTERISTIC_CARD_DENSITY).includes(v),
    },
    runtime: { type: Object, default: null },
    /** Mode « Brut » : les valeurs saisies en formule ou table s'affichent telles quelles (tronquées). */
    showFormulas: { type: Boolean, default: false },
    /** Alignement des cartes (`start` par défaut, `center` sur la fiche Full). */
    align: {
        type: String,
        default: "start",
        validator: (v) => ["start", "center"].includes(v),
    },
    /** Clic droit pour modifier la colonne sur la fiche Full. */
    canEdit: { type: Boolean, default: false },
});

const isAbilityStack = computed(() => props.kind === "abilityStack");

/** Densité icon (Minimal / Line) : tooltip au survol. Densités plus riches : popover de décomposition au clic. */
const useDecompositionPopover = computed(
    () => resolvedDensity.value !== CHARACTERISTIC_CARD_DENSITY.icon,
);

const list = computed(() => (Array.isArray(props.characteristics) ? props.characteristics : []));
const sheetEdit = injectCreatureSheetEdit();

/**
 * @param {MouseEvent} event
 * @param {Object} item
 */
function onEdit(event, item) {
    if (!props.canEdit) return;
    const column = sheetEditColumn(item?.def?.key, item?.dbColumn);
    if (!column || !sheetEdit) return;
    event.preventDefault();
    sheetEdit.openColumn(column);
}

/**
 * @param {Object} item
 */
function openEdit(item) {
    if (!props.canEdit) return;
    const column = sheetEditColumn(item?.def?.key, item?.dbColumn);
    if (!column || !sheetEdit) return;
    sheetEdit.openColumn(column);
}

const resolvedDensity = computed(() => {
    if (props.density && Object.values(CHARACTERISTIC_CARD_DENSITY).includes(props.density)) {
        return props.density;
    }
    return props.compact ? CHARACTERISTIC_CARD_DENSITY.icon : CHARACTERISTIC_CARD_DENSITY.labeled;
});

const titleClass = computed(() => {
    const d = resolvedDensity.value;
    if (d === CHARACTERISTIC_CARD_DENSITY.spacious) {
        return "text-base font-semibold text-base-content";
    }
    if (d === CHARACTERISTIC_CARD_DENSITY.icon) {
        return "text-[0.65rem] font-semibold uppercase tracking-wide text-base-content/80";
    }
    return "text-sm font-semibold text-base-content/90";
});

const wrapClass = computed(() => {
    // Même écart que les compétences (gap-2 en carte) ; icon reste plus dense.
    const gap = resolvedDensity.value === CHARACTERISTIC_CARD_DENSITY.icon ? "gap-1" : "gap-2";
    if (props.spread) {
        const justify =
            resolvedDensity.value === CHARACTERISTIC_CARD_DENSITY.icon
                ? "justify-between"
                : "justify-start";
        return `characteristic-group__items flex w-full flex-wrap ${justify} ${gap}`;
    }
    return `characteristic-group__items flex flex-wrap justify-start ${gap}`;
});

const isCardLayout = computed(() => resolvedDensity.value !== CHARACTERISTIC_CARD_DENSITY.icon);

/** Cellules à largeur contenu (pas de flex-1) — aligné compétences. */
const spreadCellClass = computed(() =>
    isCardLayout.value
        ? "characteristic-group__cell flex w-auto shrink-0 items-stretch"
        : "characteristic-group__cell flex w-auto shrink-0 items-center justify-center",
);

const propertyDensity = computed(() => {
    const d = resolvedDensity.value;
    if (d === CHARACTERISTIC_CARD_DENSITY.icon) return CHARACTERISTIC_PROPERTY_DENSITY.iconOnly;
    if (d === CHARACTERISTIC_CARD_DENSITY.spacious) return CHARACTERISTIC_PROPERTY_DENSITY.medium;
    return CHARACTERISTIC_PROPERTY_DENSITY.short;
});

const propertyLayout = computed(() =>
    resolvedDensity.value === CHARACTERISTIC_CARD_DENSITY.icon
        ? CHARACTERISTIC_PROPERTY_LAYOUT.inline
        : CHARACTERISTIC_PROPERTY_LAYOUT.card,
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
    // Compétences : conserver « Nom +N (M|E) » après fusion runtime (qui sinon n’affiche que le total).
    if (item?.lockSkillDisplay && item.skillName) {
        const total = vm.total ?? vm.rawValue;
        const n = Number(total);
        const signed = Number.isFinite(n)
            ? formatCreatureSkillDisplay(n, item.skillTag || "")
            : String(item.value || vm.displayValue || "");
        // Icon / inline : tout dans la valeur (« Athl. -1 »), sans écrasement runtime.
        vm.displayValue = Number.isFinite(n)
            ? `${item.skillName} ${signed}`
            : String(item.value || "");
        vm.shortName = item.skillName;
        vm.name = item.skillName;
    } else if (item?.lockResistanceDisplay) {
        // Résistances : reconstruire fixe + palier % (sinon le merge ne garde que le fixe).
        const fixedRc = item.resistanceFixedKey
            ? characteristicAtLevel(
                props.runtime,
                props.levelEffective,
                item.resistanceFixedKey,
            )
            : null;
        const percentRc = item.resistancePercentKey
            ? characteristicAtLevel(
                props.runtime,
                props.levelEffective,
                item.resistancePercentKey,
            )
            : null;
        const fixed =
            fixedRc?.total ?? fixedRc?.value ?? item.resistanceFixedValue ?? null;
        const percent =
            percentRc?.total ?? percentRc?.value ?? item.resistancePercentValue ?? null;
        const display = formatResistanceDisplay(fixed, percent);
        if (display != null) {
            vm.displayValue = display;
            vm.rawValue = display;
        } else if (item.value) {
            vm.displayValue = String(item.value);
            vm.rawValue = item.value;
        }
    } else if (props.showFormulas && vm.totalRaw) {
        vm.displayValue = truncateFormula(vm.totalRaw);
    } else if (vm.total != null && vm.total !== "" && isLevelAwareStatInput(vm.displayValue)) {
        // Niveau choisi : ne jamais laisser une table/formule masquer le total évalué.
        vm.displayValue = String(vm.total);
    }
    const table = levelTableFromRuntime(props.runtime, key);
    if (table.length > 0) {
        vm.levelTable = table;
    }
    vm.itemContributions = itemContributionsForKey(key);
    return withCriticalThreshold(vm);
}
</script>

<template>
    <div
        class="characteristic-group"
        :class="resolvedDensity === CHARACTERISTIC_CARD_DENSITY.icon ? 'space-y-0.5' : 'space-y-2'"
    >
        <h4 v-if="title" :class="titleClass">
            {{ title }}
        </h4>
        <AbilityScoreStack
            v-if="isAbilityStack"
            :columns="list"
            :level-effective="levelEffective"
            :show-formulas="showFormulas"
            :density="resolvedDensity"
            :runtime="runtime"
        />
        <div v-else :class="wrapClass">
            <template v-for="(item, i) in list" :key="item.def?.key ?? i">
                <template
                    v-if="item.type === 'formula' && !shouldHideCharacteristicLine(item.def, formulaViewModel(item).rawValue ?? item.value)"
                >
                    <div v-if="spread" :class="[spreadCellClass, 'relative']" @contextmenu="onEdit($event, item)">
                        <CreatureSheetEditButton
                            v-if="canEdit"
                            class="absolute right-0 top-0 z-10"
                            :label="`Modifier ${formulaViewModel(item).name || 'la caractéristique'}`"
                            @edit="openEdit(item)"
                        />
                        <DegreeValueFlash :name="item.def?.key ?? String(i)" :block="isCardLayout">
                            <CharacteristicProperty
                                :view-model="formulaViewModel(item)"
                                :density="propertyDensity"
                                :layout="propertyLayout"
                                :badge="CHARACTERISTIC_PROPERTY_BADGE.none"
                                size="sm"
                                :prefer-decomposition-popover="useDecompositionPopover"
                                :align="align"
                                :fill="align === 'center'"
                            />
                        </DegreeValueFlash>
                    </div>
                    <DegreeValueFlash v-else :name="item.def?.key ?? String(i)" @contextmenu="onEdit($event, item)">
                        <CharacteristicProperty
                            :view-model="formulaViewModel(item)"
                            :density="propertyDensity"
                            :layout="propertyLayout"
                            :badge="CHARACTERISTIC_PROPERTY_BADGE.none"
                            size="sm"
                            :prefer-decomposition-popover="useDecompositionPopover"
                            :align="align"
                        />
                    </DegreeValueFlash>
                </template>
                <template v-else-if="item.type === 'boolean'">
                    <div v-if="spread" :class="spreadCellClass">
                        <CharacteristicBoolean
                            :def="item.def"
                            :value="item.value"
                            :compact="resolvedDensity === CHARACTERISTIC_CARD_DENSITY.icon"
                        />
                    </div>
                    <CharacteristicBoolean
                        v-else
                        :def="item.def"
                        :value="item.value"
                        :compact="resolvedDensity === CHARACTERISTIC_CARD_DENSITY.icon"
                    />
                </template>
                <template v-else-if="item.type === 'badges'">
                    <div v-if="spread" :class="spreadCellClass">
                        <CharacteristicBadges
                            :def="item.def"
                            :items="item.items"
                            :value="item.value"
                            :compact="resolvedDensity === CHARACTERISTIC_CARD_DENSITY.icon"
                        />
                    </div>
                    <CharacteristicBadges
                        v-else
                        :def="item.def"
                        :items="item.items"
                        :value="item.value"
                        :compact="resolvedDensity === CHARACTERISTIC_CARD_DENSITY.icon"
                    />
                </template>
            </template>
        </div>
    </div>
</template>
