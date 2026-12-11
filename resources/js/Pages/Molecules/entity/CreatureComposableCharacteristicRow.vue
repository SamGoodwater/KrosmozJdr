<script setup>
/**
 * Ligne d’édition : formule affichée, bonus ajouté, total forcé, tableau par niveau.
 *
 * @description
 * La case « Modifier la valeur » ouvre les deux saisies. Le bonus s’ajoute à la
 * formule générale (une valeur négative se soustrait). « Forcer le total » la
 * remplace, sauf s’il est vide ou égal à 0 : la formule s’applique alors.
 * Un seul tableau, recalculé par le runtime d’édition.
 *
 * @example
 * <CreatureComposableCharacteristicRow :db-column="col" :form="form" :level-rows="rows" />
 */
import { computed, ref, watch } from "vue";
import CharacteristicFormulaField from "@/Pages/Molecules/data-input/CharacteristicFormulaField.vue";
import CharacteristicGmButton from "@/Pages/Molecules/data-display/CharacteristicGmButton.vue";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import Popover from "@/Pages/Atoms/feedback/Popover.vue";
import { contextColumnForComposable } from "@/Support/Creature/creatureComposableColumns";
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
    /** Vrai pendant le recalcul du tableau. */
    levelRowsLoading: { type: Boolean, default: false },
    /** Niveau utilisé pour le max conseillé du barème (très fort). */
    adviceLevel: { type: Number, default: 1 },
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
    "S’ajoute à la formule affichée au-dessus, pas au défaut. PA, PM, PO et invocations n’ont pas de formule : le bonus remplace le défaut, puis l’équipement s’ajoute si le monstre a au moins le niveau de l’objet. Une valeur négative se soustrait.";
const forceHint =
    "La caractéristique vaut exactement cette saisie : ni le défaut, ni la formule, ni l’équipement ne s’ajoutent. Vide ou 0 : on garde la formule (et le bonus, s’il y en a un).";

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

function syncCustomizingFromValues() {
    const bonus = String(props.form[contextKey.value] ?? "").trim();
    customizing.value = forced.value || bonus !== "";
}

syncCustomizingFromValues();

watch(
    () => [props.form[props.dbColumn], props.form[contextKey.value]],
    () => {
        if (!customizing.value) syncCustomizingFromValues();
    },
);

function onToggleCustomizing(event) {
    const next = Boolean(event.target?.checked);
    customizing.value = next;
    if (!next) {
        props.form[props.dbColumn] = "";
        props.form[contextKey.value] = "";
    }
}

const tableCaption = computed(() =>
    forced.value ? "Total forcé, par niveau" : "Formule (et bonus), par niveau",
);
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
                        </div>
                    </template>
                </Popover>
            </div>
            <div class="flex shrink-0 items-center gap-2">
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

        <p class="text-xs leading-snug text-base-content/80" data-cy="composable-formula">
            <span class="font-medium text-base-content">Formule :</span>
            <span v-if="formulaDisplay" class="font-mono"> {{ formulaDisplay }}</span>
            <span v-else-if="levelRowsLoading" class="italic text-base-content/60"> calcul…</span>
            <span v-else class="italic text-base-content/60"> aucune formule générale (défaut de la caractéristique)</span>
        </p>

        <div v-if="customizing" class="grid gap-2 md:grid-cols-2">
            <CharacteristicFormulaField
                v-model="form[contextKey]"
                label="Ajout d’un bonus"
                :hint="bonusHint"
                hint-as-tooltip
                hide-syntax-help
                compact
                :preview-variables="previewVariables"
                :suggestions="suggestions"
                allow-tables
                placeholder="1 ou {[niveau] / 2}-"
                class="rounded-md bg-primary/5 p-1.5 ring-1 ring-primary/30"
            />
            <CharacteristicFormulaField
                v-model="form[dbColumn]"
                label="Forcer le total"
                :hint="forceHint"
                hint-as-tooltip
                hide-syntax-help
                compact
                :preview-variables="previewVariables"
                :suggestions="suggestions"
                allow-tables
                placeholder="vide, ou 12"
            />
        </div>

        <div data-cy="composable-level-table">
            <p class="mb-1 text-[0.65rem] font-medium uppercase tracking-wide text-base-content/60">
                {{ tableCaption }}
                <span v-if="levelRowsLoading" class="font-normal normal-case tracking-normal">· calcul…</span>
            </p>
            <ul
                v-if="levelRows.length"
                class="flex list-none flex-wrap gap-1 p-0 m-0"
            >
                <li
                    v-for="row in levelRows"
                    :key="row.level"
                    class="rounded bg-base-200/80 px-1.5 py-0.5 font-mono text-[0.65rem] leading-tight"
                >
                    <span class="text-base-content/55">{{ row.level }}</span>
                    {{ row.total }}
                </li>
            </ul>
            <p v-else class="text-xs italic text-base-content/50">En attente du calcul.</p>
        </div>

        <p v-if="errors[dbColumn]" class="text-xs text-error">{{ errors[dbColumn] }}</p>
        <p v-if="errors[contextKey]" class="text-xs text-error">{{ errors[contextKey] }}</p>
    </div>
</template>
