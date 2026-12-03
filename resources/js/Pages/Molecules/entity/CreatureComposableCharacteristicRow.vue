<script setup>
/**
 * Ligne d’édition : total explicite + bonus contextuel pour une colonne composable.
 *
 * @description
 * Chaque champ accepte un nombre, une formule `{…}` ou une table par niveau `{1:3, 6:4}`.
 * La ligne rappelle les limites (min / défaut / max) ; le bouton « ? » ouvre le barème MJ.
 * Icône / couleur issues de la définition de caractéristique.
 */
import { computed } from "vue";
import CharacteristicFormulaField from "@/Pages/Molecules/data-input/CharacteristicFormulaField.vue";
import CharacteristicGmButton from "@/Pages/Molecules/data-display/CharacteristicGmButton.vue";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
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
});

const def = computed(
    () => getByDbColumn("creature", props.dbColumn, props.entity === "*" ? "" : props.entity) || {},
);
const label = computed(() => def.value.short_name || def.value.name || props.dbColumn);
const characteristicKey = computed(() => def.value.key || "");
const contextKey = computed(() => contextColumnForComposable(props.dbColumn));

const iconSource = computed(() =>
    normalizeCharacteristicIcon(def.value._resolvedIcon || def.value.icon || ""),
);
const colorToken = computed(() => def.value._resolvedColor || def.value.color || "");
const colorStyle = computed(() => getCharacteristicColorStyle(colorToken.value) || {});
const containerStyle = computed(() => getCharacteristicContainerStyle(colorToken.value) || {});

/** « Min -12 · Défaut 6 · Max 12 » (parties absentes omises). */
const limitsLine = computed(() => {
    const parts = [];
    const { limit_min: min, default_value: fallback, limit_max: max } = def.value;
    if (min != null && String(min) !== "") parts.push(`Min ${min}`);
    if (fallback != null && String(fallback) !== "") parts.push(`Défaut ${fallback}`);
    if (max != null && String(max) !== "") parts.push(`Max ${max}`);
    return parts.join(" · ");
});

const totalHint =
    "Total explicite : s’il est renseigné, il est affiché tel quel (priorité sur base + objets + contexte). Nombre, formule ou table par niveau ({1:3, 6:4}). Laissez vide pour composer. Les bonus d’équipement ne s’écrivent pas ici.";
const contextHint =
    "Bonus contextuel propre à ce monstre / PNJ : nombre, formule (sans fourchette ni dé) ou table par niveau ({1:0, 10:2}). Pas de bonus d’équipement : ils s’ajoutent automatiquement.";
</script>

<template>
    <div
        class="rounded-lg border border-base-300/70 bg-base-100/40 p-2 space-y-2"
        :data-composable-column="dbColumn"
        :style="containerStyle"
    >
        <div class="flex items-center justify-between gap-2">
            <div class="min-w-0 flex items-start gap-2">
                <Icon
                    v-if="iconSource"
                    :source="iconSource"
                    :alt="label"
                    size="sm"
                    class="mt-0.5 shrink-0"
                    :style="colorStyle"
                />
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-base-content" :style="colorStyle">
                        {{ label }}
                    </p>
                    <p v-if="limitsLine" class="text-xs text-base-content/70" data-cy="composable-limits">
                        {{ limitsLine }}
                    </p>
                </div>
            </div>
            <CharacteristicGmButton
                v-if="characteristicKey"
                :characteristic-key="characteristicKey"
                group="creature"
                :entity="entity"
                :label="label"
                :highlight-value="form[dbColumn]"
            />
        </div>
        <div class="grid gap-2 md:grid-cols-2">
            <CharacteristicFormulaField
                v-model="form[dbColumn]"
                label="Total explicite"
                :hint="totalHint"
                hint-as-tooltip
                compact
                :preview-variables="previewVariables"
                :suggestions="suggestions"
                allow-tables
            />
            <CharacteristicFormulaField
                v-model="form[contextKey]"
                label="Bonus contextuel"
                :hint="contextHint"
                hint-as-tooltip
                compact
                :preview-variables="previewVariables"
                :suggestions="suggestions"
                allow-tables
            />
        </div>
        <p v-if="errors[dbColumn]" class="text-xs text-error">{{ errors[dbColumn] }}</p>
        <p v-if="errors[contextKey]" class="text-xs text-error">{{ errors[contextKey] }}</p>
    </div>
</template>
