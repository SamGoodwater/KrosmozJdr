<script setup>
/**
 * Ligne d’édition : formule affichée, une saisie (bonus ou total forcé), tableau par niveau.
 *
 * @description
 * « Modifier la valeur » ouvre un seul champ, en bonus par défaut (formule + équipement
 * restent). Cocher « Forcer le total » remplace le socle — à éviter pour garder le même
 * calcul pour toutes les créatures. Vide ou 0 en forcé : on revient à la formule.
 *
 * @example
 * <CreatureComposableCharacteristicRow :db-column="col" :form="form" :level-rows="rows" />
 */
/* eslint-disable vue/no-mutating-props -- form Inertia partagé avec l’éditeur parent */
import { computed, ref, watch } from "vue";
import CharacteristicFormulaField from "@/Pages/Molecules/data-input/CharacteristicFormulaField.vue";
import CharacteristicGmButton from "@/Pages/Molecules/data-display/CharacteristicGmButton.vue";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import Popover from "@/Pages/Atoms/feedback/Popover.vue";
import { contextColumnForComposable } from "@/Support/Creature/creatureComposableColumns";
import {
    clampSkillMasteryTier,
    profileMasteryForSkillBonus,
} from "@/Support/Creature/creatureSkillMasteryMap";
import { getByDbColumn } from "@/Composables/store/useCharacteristicsStore";
import {
    getCharacteristicColorStyle,
    getCharacteristicContainerStyle,
} from "@/Composables/entity/useCharacteristicDisplay";
import { normalizeCharacteristicIcon } from "@/Utils/Entity/characteristicTooltipLabels";

const props = defineProps({
    dbColumn: { type: String, required: true },
    form: { type: Object, required: true },
    previewVariables: { type: Object, default: () => ({}) },
    suggestions: { type: Array, default: () => [] },
    errors: { type: Object, default: () => ({}) },
    /** Entité pivot pour le panneau MJ (`*` ou `monster`). */
    entity: { type: String, default: "*" },
    /** Texte joueur de la formule générale (`mod. Int + équip.`). */
    formulaDisplay: { type: String, default: "" },
    /**
     * Totaux déjà calculés pour chaque niveau du domaine.
     * @type {Array<{ level: number|string, total: string|number }>}
     */
    levelRows: { type: Array, default: () => [] },
    /**
     * Modificateurs dérivés par niveau (6 scores seulement), lecture seule.
     * @type {Array<{ level: number|string, total: string|number }>}
     */
    modifierLevelRows: { type: Array, default: () => [] },
    /** Vrai pendant le recalcul du tableau. */
    levelRowsLoading: { type: Boolean, default: false },
    /** Niveau utilisé pour le max conseillé du barème (très fort). */
    adviceLevel: { type: Number, default: 1 },
    /**
     * Affiche le switch Rien / Maîtrise / Expertise (monstres).
     * La valeur est stockée dans `form[profileMasteryColumn]`.
     */
    showMasterySwitch: { type: Boolean, default: false },
});

const def = computed(
    () => getByDbColumn("creature", props.dbColumn, props.entity === "*" ? "" : props.entity) || {},
);
const label = computed(() => def.value.name || def.value.short_name || props.dbColumn);
const characteristicKey = computed(() => def.value.key || "");
const contextKey = computed(() => contextColumnForComposable(props.dbColumn));

const iconSource = computed(() =>
    normalizeCharacteristicIcon(def.value._resolvedIcon || def.value.icon || ""),
);
const colorToken = computed(() => def.value._resolvedColor || def.value.color || "");
const colorStyle = computed(() => getCharacteristicColorStyle(colorToken.value) || {});
const containerStyle = computed(() => getCharacteristicContainerStyle(colorToken.value) || {});

/**
 * Valeur d’un palier du barème au niveau regardé.
 *
 * @param {unknown} series
 * @returns {number|null}
 */
function advisedAtLevel(series) {
    const level = Number(props.adviceLevel);
    if (!Array.isArray(series) || !Number.isInteger(level) || level < 1) return null;
    const value = series[level - 1];
    if (value == null || value === "" || !Number.isFinite(Number(value))) return null;
    return Number(value);
}

/** Très faible : max conseillé d’une créature faible. Très fort : max d’une créature forte. */
const advisedWeak = computed(() => advisedAtLevel(def.value.advised_weak_by_level));
const advisedStrong = computed(() => advisedAtLevel(def.value.advised_max_by_level));

const advisedLabel = computed(() => {
    const weak = advisedWeak.value;
    const strong = advisedStrong.value;
    const level = props.adviceLevel;
    if (weak == null && strong == null) return "";
    if (weak != null && strong != null && weak !== strong) {
        return `Conseillé niv. ${level} : ${weak} (très faible) à ${strong} (très fort)`;
    }
    const only = weak ?? strong;
    const side = weak != null ? "très faible" : "très fort";
    return `Conseillé niv. ${level} : ${only} (${side})`;
});

/** « Min -12 · Défaut 6 · Max 12 · Conseillé niv. 5 : 8 (très faible) à 16 (très fort) » */
const limitsLine = computed(() => {
    const parts = [];
    const { limit_min: min, default_value: fallback, limit_max: max } = def.value;
    if (min != null && String(min) !== "") parts.push(`Min ${min}`);
    if (fallback != null && String(fallback) !== "") parts.push(`Défaut ${fallback}`);
    if (max != null && String(max) !== "") parts.push(`Max ${max}`);
    if (advisedLabel.value) parts.push(advisedLabel.value);
    return parts.join(" · ");
});

const syntaxHint =
    "Nombre (12, -3), formule {[niveau] / 3}+ (rien ou - après } = arrondi inférieur, + = supérieur), ou table {1:3, 6:4}. Les clés s’écrivent entre crochets. L’équipement ne s’écrit pas ici.";

const bonusHint =
    "S’ajoute à la formule (et à l’équipement). PA, PM, PO et invocations : le bonus remplace le défaut, puis l’équipement s’ajoute si le monstre a au moins le niveau de l’objet. Une valeur négative se soustrait.";
const forceHint =
    "Remplace la formule, le défaut et l’équipement : la caractéristique vaut exactement cette saisie. À éviter pour garder le même socle pour toutes les créatures. Vide ou 0 : on revient à la formule.";

/**
 * Un total forcé est une saisie non vide et différente de 0.
 *
 * @param {unknown} value
 * @returns {boolean}
 */
function isForcedTotal(value) {
    const text = String(value ?? "").trim();
    if (text === "") return false;
    return !(Number(text) === 0 && /^-?\d+(\.\d+)?$/.test(text));
}

const forced = computed(() => isForcedTotal(props.form[props.dbColumn]));

const customizing = ref(false);
/** Mode saisie : false = bonus (recommandé), true = total forcé. */
const forceMode = ref(false);

function syncCustomizingFromValues() {
    const bonus = String(props.form[contextKey.value] ?? "").trim();
    customizing.value = forced.value || bonus !== "";
    forceMode.value = forced.value;
}

syncCustomizingFromValues();

watch(
    () => [props.form[props.dbColumn], props.form[contextKey.value]],
    () => {
        if (!customizing.value) {
            syncCustomizingFromValues();
            return;
        }
        // Si le parent recharge un total forcé pendant l’édition, suivre le mode.
        if (forced.value && !forceMode.value) {
            forceMode.value = true;
        }
    },
);

function onToggleCustomizing(event) {
    const next = Boolean(event.target?.checked);
    customizing.value = next;
    if (!next) {
        props.form[props.dbColumn] = "";
        props.form[contextKey.value] = "";
        forceMode.value = false;
        return;
    }
    forceMode.value = forced.value;
}

/**
 * Bascule bonus ↔ total forcé en migrant la saisie active.
 *
 * @param {Event} event
 */
function onToggleForceMode(event) {
    const next = Boolean(event.target?.checked);
    if (next === forceMode.value) return;

    const bonus = String(props.form[contextKey.value] ?? "").trim();
    const total = String(props.form[props.dbColumn] ?? "").trim();

    if (next) {
        if (!isForcedTotal(total) && bonus !== "") {
            props.form[props.dbColumn] = bonus;
        }
        props.form[contextKey.value] = "";
        forceMode.value = true;
        return;
    }

    if (isForcedTotal(total)) {
        props.form[contextKey.value] = total;
    }
    props.form[props.dbColumn] = "";
    forceMode.value = false;
}

const editValue = computed({
    get: () =>
        forceMode.value
            ? (props.form[props.dbColumn] ?? "")
            : (props.form[contextKey.value] ?? ""),
    set: (value) => {
        if (forceMode.value) {
            props.form[props.dbColumn] = value;
            return;
        }
        props.form[contextKey.value] = value;
    },
});

const fieldLabel = computed(() =>
    forceMode.value ? "Total forcé" : "Bonus (recommandé)",
);
const fieldHint = computed(() => (forceMode.value ? forceHint : bonusHint));
const fieldPlaceholder = computed(() =>
    forceMode.value ? "ex. 12" : "ex. 1 ou {[niveau] / 2}-",
);
const fieldToneClass = computed(() =>
    forceMode.value
        ? "rounded-md bg-warning/10 p-1.5 ring-1 ring-warning/40"
        : "rounded-md bg-primary/5 p-1.5 ring-1 ring-primary/30",
);

const tableCaption = computed(() =>
    forceMode.value || forced.value
        ? "Total forcé, par niveau"
        : "Formule (et bonus), par niveau",
);

const showModifierRow = computed(
    () => Array.isArray(props.modifierLevelRows) && props.modifierLevelRows.length > 0,
);

const activeError = computed(() => {
    if (forceMode.value) {
        return props.errors[props.dbColumn] || "";
    }
    return props.errors[contextKey.value] || "";
});

const profileMasteryColumn = computed(() => profileMasteryForSkillBonus(props.dbColumn));

const masterySwitchVisible = computed(
    () => props.showMasterySwitch && Boolean(profileMasteryColumn.value),
);

const masteryTier = computed(() =>
    clampSkillMasteryTier(
        profileMasteryColumn.value ? props.form[profileMasteryColumn.value] : 0,
    ),
);

/**
 * @param {0|1|2} tier
 */
function setMasteryTier(tier) {
    const column = profileMasteryColumn.value;
    if (!column) return;
    props.form[column] = clampSkillMasteryTier(tier);
}

const masteryOptions = Object.freeze([
    { tier: 0, label: "Rien", title: "Sans maîtrise : pas de bonus de maîtrise" },
    { tier: 1, label: "Maîtrise", title: "Ajoute une fois le bonus de maîtrise" },
    { tier: 2, label: "Expertise", title: "Ajoute deux fois le bonus de maîtrise" },
]);
</script>

<template>
    <div
        class="rounded-lg border border-base-300/70 bg-base-100/40 p-2 space-y-2"
        :data-composable-column="dbColumn"
        :style="containerStyle"
    >
        <div class="flex items-center justify-between gap-2">
            <div class="min-w-0 flex items-center gap-2">
                <Icon
                    v-if="iconSource"
                    :source="iconSource"
                    :alt="label"
                    size="sm"
                    class="shrink-0"
                    :style="colorStyle"
                />
                <p class="min-w-0 text-sm font-semibold text-base-content" :style="colorStyle">
                    {{ label }}<span
                        v-if="limitsLine"
                        class="font-normal text-base-content/70"
                        data-cy="composable-limits"
                        :title="advisedLabel ? `Le max conseillé dépend de la puissance : très faible ${advisedWeak ?? '—'}, très fort ${advisedStrong ?? '—'}. Le bouton à droite ouvre les courbes.` : undefined"
                    > — {{ limitsLine }}</span>
                </p>
                <Popover placement="bottom-start" max-width="md">
                    <button
                        type="button"
                        class="btn btn-ghost btn-xs btn-circle"
                        aria-label="Aide pour écrire une formule"
                    >
                        ?
                    </button>
                    <template #content>
                        <div class="max-w-xs space-y-1 text-sm">
                            <p class="font-semibold">Écrire une valeur</p>
                            <p class="text-xs opacity-90">{{ syntaxHint }}</p>
                            <p class="text-xs opacity-90">
                                Par défaut on ajoute un <strong>bonus</strong> (formule + équipement
                                restent). <strong>Forcer le total</strong> remplace tout — à éviter
                                pour garder le même socle.
                            </p>
                        </div>
                    </template>
                </Popover>
            </div>
            <div class="flex shrink-0 flex-wrap items-center justify-end gap-2">
                <div
                    v-if="masterySwitchVisible"
                    class="join join-horizontal"
                    role="radiogroup"
                    :aria-label="`Maîtrise — ${label}`"
                    data-cy="composable-mastery-switch"
                >
                    <button
                        v-for="option in masteryOptions"
                        :key="option.tier"
                        type="button"
                        class="btn btn-xs join-item"
                        :class="masteryTier === option.tier ? 'btn-primary' : 'btn-ghost'"
                        :aria-checked="masteryTier === option.tier"
                        role="radio"
                        :title="option.title"
                        :data-cy="`composable-mastery-${option.tier}`"
                        @click="setMasteryTier(option.tier)"
                    >
                        {{ option.label }}
                    </button>
                </div>
                <label class="flex items-center gap-1.5 text-xs text-base-content/80">
                    <input
                        type="checkbox"
                        class="checkbox checkbox-xs checkbox-primary"
                        data-cy="composable-customize"
                        :checked="customizing"
                        @change="onToggleCustomizing"
                    />
                    Modifier la valeur
                </label>
                <CharacteristicGmButton
                    v-if="characteristicKey"
                    :characteristic-key="characteristicKey"
                    group="creature"
                    :entity="entity"
                    :label="label"
                    :highlight-value="form[dbColumn]"
                />
            </div>
        </div>
        <p
            v-if="masterySwitchVisible && profileMasteryColumn && errors[profileMasteryColumn]"
            class="text-xs text-error"
        >
            {{ errors[profileMasteryColumn] }}
        </p>

        <p class="text-xs leading-snug text-base-content/80" data-cy="composable-formula">
            <span class="font-medium text-base-content">Formule :</span>
            <span v-if="formulaDisplay" class="font-mono"> {{ formulaDisplay }}</span>
            <span v-else-if="levelRowsLoading" class="italic text-base-content/60"> calcul…</span>
            <span v-else class="italic text-base-content/60"> aucune formule générale (défaut de la caractéristique)</span>
        </p>

        <div v-if="customizing" class="space-y-2">
            <label class="flex items-start gap-2 text-xs text-base-content/80">
                <input
                    type="checkbox"
                    class="checkbox checkbox-xs checkbox-warning mt-0.5"
                    data-cy="composable-force-total"
                    :checked="forceMode"
                    @change="onToggleForceMode"
                />
                <span>
                    <span class="font-medium text-base-content">Forcer le total</span>
                    <span class="block text-base-content/65">
                        Remplace formule et équipement. Préférer un bonus pour garder le même socle.
                    </span>
                </span>
            </label>

            <CharacteristicFormulaField
                v-model="editValue"
                :label="fieldLabel"
                :hint="fieldHint"
                hint-as-tooltip
                hide-syntax-help
                compact
                :preview-variables="previewVariables"
                :suggestions="suggestions"
                allow-tables
                :placeholder="fieldPlaceholder"
                :class="fieldToneClass"
                data-cy="composable-value-input"
            />
        </div>

        <div data-cy="composable-level-table" class="space-y-1.5">
            <p class="mb-0 text-[0.65rem] font-medium uppercase tracking-wide text-base-content/60">
                {{ tableCaption }}
                <span v-if="levelRowsLoading" class="font-normal normal-case tracking-normal">· calcul…</span>
            </p>
            <template v-if="levelRows.length">
                <div class="flex flex-wrap items-start gap-x-2 gap-y-1">
                    <span
                        v-if="showModifierRow"
                        class="w-12 shrink-0 pt-0.5 text-[0.65rem] font-medium text-base-content/55"
                    >Valeur</span>
                    <ul class="m-0 flex min-w-0 flex-1 list-none flex-wrap gap-1 p-0">
                        <li
                            v-for="row in levelRows"
                            :key="`val-${row.level}`"
                            class="rounded bg-base-200/80 px-1.5 py-0.5 font-mono text-[0.65rem] leading-tight"
                        >
                            <span class="text-base-content/55">{{ row.level }}</span>
                            {{ row.total }}
                        </li>
                    </ul>
                </div>
                <div
                    v-if="showModifierRow"
                    class="flex flex-wrap items-start gap-x-2 gap-y-1"
                    data-cy="composable-modifier-level-table"
                >
                    <span
                        class="w-12 shrink-0 pt-0.5 text-[0.65rem] font-medium text-base-content/55"
                        title="Dérivé du score (non modifiable ici)"
                    >Mod.</span>
                    <ul class="m-0 flex min-w-0 flex-1 list-none flex-wrap gap-1 p-0">
                        <li
                            v-for="row in modifierLevelRows"
                            :key="`mod-${row.level}`"
                            class="rounded bg-base-200/50 px-1.5 py-0.5 font-mono text-[0.65rem] leading-tight text-base-content/85"
                            :title="`Niveau ${row.level} : modificateur ${row.total}`"
                        >
                            <span class="text-base-content/45">{{ row.level }}</span>
                            {{ row.total }}
                        </li>
                    </ul>
                </div>
                <p
                    v-if="showModifierRow"
                    class="text-[0.65rem] leading-snug text-base-content/55"
                >
                    Mod. : dérivé du score (non modifiable ici).
                </p>
            </template>
            <p v-else class="text-xs italic text-base-content/50">En attente du calcul.</p>
        </div>

        <p v-if="activeError" class="text-xs text-error">{{ activeError }}</p>
        <p
            v-if="!forceMode && errors[dbColumn]"
            class="text-xs text-error"
        >
            {{ errors[dbColumn] }}
        </p>
        <p
            v-if="forceMode && errors[contextKey]"
            class="text-xs text-error"
        >
            {{ errors[contextKey] }}
        </p>
    </div>
</template>
