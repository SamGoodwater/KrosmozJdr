<script setup>
/**
 * Champ de saisie pour un total explicite ou un bonus contextuel (nombre ou formule `{...}`).
 *
 * @description
 * Validation live via la grammaire JS (miroir de FormulaExpressionParser), aperçu des valeurs
 * par niveau, et aide de syntaxe dans un Popover.
 *
 * @example
 * <CharacteristicFormulaField v-model="form.ca_context" label="Bonus contextuel CA" allow-domains />
 */
import { computed } from "vue";
import Popover from "@/Pages/Atoms/feedback/Popover.vue";
import Tooltip from "@/Pages/Atoms/feedback/Tooltip.vue";
import FormulaExpressionInput from "@/Pages/Molecules/data-input/FormulaExpressionInput.vue";
import {
    enumerateFormulaOutcomes,
    validateFormulaValue,
} from "@/Utils/characteristic/formulaGrammar";
import { expandLevelDomain, validateLevelSyntax } from "@/Utils/characteristic/levelSyntax";
import { decodeFormulaConfig, describeLevelInput } from "@/Utils/characteristic/formulaConfig";
import {
    MAX_PLAYABLE_LEVEL,
    MIN_PLAYABLE_LEVEL,
    parseLevelList,
} from "@/Utils/Entity/useCharacteristicLevel";

const props = defineProps({
    modelValue: { type: [String, Number], default: "" },
    label: { type: String, default: "" },
    hint: { type: String, default: "" },
    /** Affiche `hint` au survol du libellé au lieu d’un paragraphe sous le label. */
    hintAsTooltip: { type: Boolean, default: false },
    /** Champ plus bas (lignes d’édition créature). */
    compact: { type: Boolean, default: false },
    /** Autorise fourchettes / dés (uniquement pour le niveau). */
    allowDomains: { type: Boolean, default: false },
    /** Masque le bouton « ? » quand l’aide de syntaxe est déjà affichée à côté. */
    hideSyntaxHelp: { type: Boolean, default: false },
    /** Variables pour l'aperçu (ex. { level: 5 }). */
    previewVariables: { type: Object, default: () => ({}) },
    /** Suggestions d'autocomplétion [{ id, name?, short_name? }]. */
    suggestions: { type: Array, default: () => [] },
    disabled: { type: Boolean, default: false },
    placeholder: { type: String, default: "12 ou {[niveau] / 3}+" },
    /** Accepte une table par niveau (`{1:3, 6:4}`), pour les totaux et bonus créature. */
    allowTables: { type: Boolean, default: false },
});

const emit = defineEmits(["update:modelValue"]);

const raw = computed({
    get: () => (props.modelValue == null ? "" : String(props.modelValue)),
    set: (v) => emit("update:modelValue", v),
});

const table = computed(() => (props.allowTables ? decodeFormulaConfig(raw.value) : null));
const isTable = computed(() => table.value?.type === "table");

/** Champ niveau : liste explicite `1,2,5` acceptée en plus des domaines. */
const levelList = computed(() => (props.allowDomains ? parseLevelList(raw.value) : null));

const errors = computed(() => {
    if (levelList.value !== null) {
        const outOfRange = String(raw.value)
            .split(",")
            .map((part) => part.trim())
            .filter((part) => part !== "" && !levelList.value.includes(parseInt(part, 10)));
        return outOfRange.length
            ? [`Niveaux hors limites (${MIN_PLAYABLE_LEVEL} à ${MAX_PLAYABLE_LEVEL}) : ${outOfRange.join(", ")}.`]
            : [];
    }
    if (props.allowDomains) return validateLevelSyntax(raw.value);
    if (!isTable.value) return validateFormulaValue(raw.value, { allowDomains: false });
    const out = [];
    if (!["level", "level_creature"].includes(table.value.characteristic)) {
        out.push("Une table doit dépendre du niveau (ex. {1:3, 6:4}).");
    }
    for (const entry of table.value.entries) {
        if (entry.from < 1 || entry.from > 30) out.push(`Seuil de niveau ${entry.from} hors limites (1 à 30).`);
    }
    return out;
});

/**
 * Une fourchette consécutive se lit « 1 à 7 », pas comme une soustraction.
 *
 * @param {number[]} values
 * @returns {string[]}
 */
function formatLevelPreview(values) {
    const sorted = [...values].sort((a, b) => a - b);
    const consecutive = sorted.every((level, index) => index === 0 || level === sorted[index - 1] + 1);
    if (consecutive && sorted.length > 1) return [`${sorted[0]} à ${sorted[sorted.length - 1]}`];
    return sorted.map(String);
}

const preview = computed(() => {
    if (errors.value.length > 0 || String(raw.value).trim() === "") return [];
    if (isTable.value) return [describeLevelInput(raw.value)];
    if (props.allowDomains) {
        if (levelList.value !== null) return formatLevelPreview(levelList.value);
        const expanded = expandLevelDomain(raw.value);
        if (expanded?.length) return formatLevelPreview(expanded);
    }
    return enumerateFormulaOutcomes(raw.value, props.previewVariables, 12);
});

/** Masque l’aperçu quand il ne fait que répéter la saisie (ex. niveau fixe `1`). */
const showPreview = computed(() => {
    if (preview.value.length === 0) return false;
    const rawTrim = String(raw.value).trim();
    if (preview.value.length === 1 && preview.value[0] === rawTrim) return false;
    if (levelList.value !== null && preview.value.join(",") === levelList.value.join(",")) {
        return false;
    }
    return true;
});

/** Le champ niveau n’a pas besoin du catalogue de clés de caractéristiques. */
const browseable = computed(() => !props.allowDomains && props.suggestions.length > 0);
</script>

<template>
    <div class="characteristic-formula-field" :class="compact ? 'space-y-0.5' : 'space-y-1'">
        <div class="flex items-center gap-1.5">
            <Tooltip
                v-if="label && hintAsTooltip && hint"
                :content="hint"
                placement="top"
            >
                <label :class="compact ? 'text-xs font-medium' : 'text-sm font-medium'">{{ label }}</label>
            </Tooltip>
            <label
                v-else-if="label"
                :class="compact ? 'text-xs font-medium' : 'text-sm font-medium'"
            >{{ label }}</label>
            <Popover v-if="!hideSyntaxHelp" placement="bottom-start" max-width="md">
                <button
                    type="button"
                    class="btn btn-ghost btn-xs btn-circle"
                    aria-label="Aide de syntaxe des formules"
                >
                    ?
                </button>
                <template #content>
                    <div class="max-w-xs space-y-2 text-sm">
                        <p class="font-semibold">Syntaxe des formules</p>
                        <ul class="list-disc space-y-1 pl-4 text-xs opacity-90">
                            <li>Nombre simple : <code>12</code>, <code>-3</code></li>
                            <li>Formule : <code>{[niveau] / 3}+</code></li>
                            <li v-if="allowTables">
                                Arrondi après <code>}</code> :
                                rien ou <code>-</code> = inférieur, <code>+</code> = supérieur
                            </li>
                            <li v-else>
                                Arrondi après <code>}</code> :
                                rien = normal, <code>+</code> = supérieur, <code>-</code> = inférieur
                            </li>
                            <li>Référence : <code>[cle]</code> (ex. <code>[vitalite]</code>, <code>[level]</code>)</li>
                            <li v-if="allowTables">
                                Table par niveau : <code>{1:3, 6:4}</code> = 3 du niveau 1 au 5, puis 4 dès le
                                niveau 6. Résultat arrondi à l’inférieur.
                            </li>
                            <li v-if="allowDomains">
                                Niveau : liste <code>2;4;5;7</code>, fourchette
                                <code>1|7</code> ou <code>{[agilite]}|{[force]}</code> (la première borne
                                est la plus petite ; le tiret reste une soustraction), dé
                                <code>2d6</code> ou <code>{[niveau] - 1}d{[force] + 2}</code>.
                                Pas un dé et une fourchette en même temps. Formule simple
                                <code>{[invocateur]/2}</code>.
                            </li>
                            <li v-else>Fourchettes et dés réservés au champ niveau.</li>
                        </ul>
                        <p class="text-xs text-warning">
                            Par défaut on ajoute un bonus (formule + équipement restent).
                            Forcer le total remplace le tout — à éviter pour garder le même socle
                            (vide ou 0 : on revient à la formule).
                        </p>
                        <p class="text-xs opacity-70">
                            Doc : features/characteristics/COMPUTED_VALUES.md
                        </p>
                    </div>
                </template>
            </Popover>
        </div>
        <p v-if="hint && !hintAsTooltip" class="text-xs opacity-70">{{ hint }}</p>
        <FormulaExpressionInput
            v-model="raw"
            :suggestions="browseable ? suggestions : []"
            :browseable="browseable"
            :disabled="disabled"
            :placeholder="placeholder"
            :use-brackets="true"
            :input-class="compact
                ? 'input input-bordered input-xs w-full min-w-0 font-mono text-xs'
                : 'input input-bordered input-sm w-full min-w-0 font-mono text-sm'"
        />
        <p v-for="(err, i) in errors" :key="i" class="text-xs text-error">{{ err }}</p>
        <p v-if="showPreview" class="text-xs opacity-80">
            Aperçu :
            <span class="font-mono">{{ preview.join(", ") }}</span>
        </p>
    </div>
</template>
