<script setup>
/**
 * CreatureLevelSelect — sélecteur de niveau style badge (couleurs par niveau).
 *
 * @description
 * Un seul contrôle : badge coloré (dégradé `getLevelColor`) qui ouvre la liste des niveaux.
 * « … » passe en saisie manuelle 1–30 (input éditable, sans libellé « Personnalisé »).
 * « Brut » affiche les formules/tables telles quelles. Lit `provideCreatureLevelSelection`.
 *
 * @example
 * <CreatureLevelSelect size="sm" hide-label />
 */
import { computed, nextTick, ref, useId, watch } from "vue";
import Tooltip from "@/Pages/Atoms/feedback/Tooltip.vue";
import {
    LEVEL_MODE_CUSTOM,
    LEVEL_MODE_FORMULA,
    injectCreatureLevelSelection,
} from "@/Composables/entity/creatureLevelSelection";
import { MAX_PLAYABLE_LEVEL, MIN_PLAYABLE_LEVEL } from "@/Utils/Entity/useCharacteristicLevel";
import { getLevelColor } from "@/Utils/Entity/SharedConstants.js";
import { getReadableTextColor, isValidColor } from "@/Utils/color/Color";

const props = defineProps({
    /** Sélection explicite (sinon injectée). */
    selection: { type: Object, default: null },
    size: { type: String, default: "sm", validator: (v) => ["xs", "sm", "md"].includes(v) },
    /** Masque le libellé « Niveau ». */
    hideLabel: { type: Boolean, default: false },
});

const injected = injectCreatureLevelSelection();
const state = computed(() => props.selection ?? injected);

const selectId = useId();
const selectRef = ref(null);
const customInputRef = ref(null);

const selected = computed({
    get: () => state.value?.selection.value ?? null,
    set: (value) => {
        if (!state.value) return;
        state.value.selection.value =
            value === LEVEL_MODE_CUSTOM || value === LEVEL_MODE_FORMULA ? value : Number(value);
    },
});

const customLevel = computed({
    get: () => state.value?.customLevel.value ?? MIN_PLAYABLE_LEVEL,
    set: (value) => {
        if (state.value) state.value.customLevel.value = value;
    },
});

const isCustom = computed(() => selected.value === LEVEL_MODE_CUSTOM);
const isBrut = computed(() => selected.value === LEVEL_MODE_FORMULA);
const showBrut = computed(() => state.value?.showBrutOption?.value ?? state.value?.isFormula?.value ?? false);

const displayLevel = computed(() => {
    if (isBrut.value) return null;
    if (isCustom.value) return Number(customLevel.value);
    const n = Number(selected.value);
    return Number.isFinite(n) ? n : null;
});

const levelColorToken = computed(() => {
    if (isBrut.value || displayLevel.value == null) return "slate-700";
    return getLevelColor(displayLevel.value);
});

const badgeStyle = computed(() => {
    const raw = String(levelColorToken.value || "slate-700");
    const [rawName, shadeStr] = raw.split("-");
    const colorName = rawName === "grey" ? "gray" : rawName;
    const cssVar = `--color-${colorName}-${shadeStr}`;
    let fg = "#ffffff";
    try {
        if (typeof window !== "undefined") {
            const bg = getComputedStyle(document.documentElement).getPropertyValue(cssVar)?.trim();
            if (bg && isValidColor(bg)) fg = getReadableTextColor(bg);
        }
    } catch {
        // ignore
    }
    return {
        backgroundColor: `var(${cssVar})`,
        color: fg,
        borderColor: `color-mix(in srgb, var(${cssVar}) 55%, transparent)`,
    };
});

const sizeClass = computed(() => {
    if (props.size === "xs") return "creature-level-select--xs";
    if (props.size === "md") return "creature-level-select--md";
    return "creature-level-select--sm";
});

const tooltipContent = computed(() => {
    if (isBrut.value) return "Formules et tableaux tels que saisis sur la fiche";
    if (state.value?.isFormula?.value) return `Niveau : ${state.value.raw.value}`;
    if (isCustom.value) return "Niveau personnalisé (affichage seulement)";
    return displayLevel.value != null ? `Niveau ${displayLevel.value}` : "";
});

watch(isCustom, async (custom) => {
    if (!custom) return;
    await nextTick();
    customInputRef.value?.focus?.();
    customInputRef.value?.select?.();
});

function openSelectFromCustom() {
    const opts = state.value?.options?.value ?? [];
    selected.value = opts[0] ?? MIN_PLAYABLE_LEVEL;
    nextTick(() => selectRef.value?.focus?.());
}
</script>

<template>
    <div
        v-if="state"
        class="creature-level-select inline-flex items-center gap-1"
        :class="sizeClass"
        data-cy="creature-level-select"
    >
        <label v-if="!hideLabel" :for="selectId" class="text-xs font-medium opacity-90">Niveau</label>

        <Tooltip :content="tooltipContent" placement="top">
            <div class="creature-level-select__control inline-flex items-center" :style="badgeStyle">
                <!-- Mode personnalisé : input éditable (pas de libellé long) -->
                <template v-if="isCustom">
                    <input
                        :id="selectId"
                        ref="customInputRef"
                        v-model.number="customLevel"
                        type="number"
                        :min="MIN_PLAYABLE_LEVEL"
                        :max="MAX_PLAYABLE_LEVEL"
                        step="1"
                        class="creature-level-select__input"
                        aria-label="Niveau personnalisé (1 à 30)"
                        data-cy="creature-level-custom"
                    />
                    <button
                        type="button"
                        class="creature-level-select__chevron"
                        aria-label="Choisir un niveau de la liste"
                        @click="openSelectFromCustom"
                    >
                        <i class="fa-solid fa-caret-down text-[0.65em]" aria-hidden="true" />
                    </button>
                </template>

                <!-- Liste : badge coloré + options courtes (… / Brut) -->
                <select
                    v-else
                    :id="selectId"
                    ref="selectRef"
                    v-model="selected"
                    class="creature-level-select__select"
                    aria-label="Niveau"
                >
                    <option v-for="opt in state.options.value" :key="opt" :value="opt">{{ opt }}</option>
                    <option :value="LEVEL_MODE_CUSTOM">…</option>
                    <option v-if="showBrut" :value="LEVEL_MODE_FORMULA">Brut</option>
                </select>
            </div>
        </Tooltip>
    </div>
</template>

<style scoped>
.creature-level-select__control {
    border-radius: var(--radius-selector, 0.5rem);
    border-width: 1px;
    border-style: solid;
    font-weight: 700;
    line-height: 1;
    box-shadow: 0 1px 2px rgb(0 0 0 / 0.2);
    overflow: hidden;
}

.creature-level-select--xs .creature-level-select__control {
    min-height: 1.25rem;
    font-size: 0.7rem;
}
.creature-level-select--sm .creature-level-select__control {
    min-height: 1.5rem;
    font-size: 0.8rem;
}
.creature-level-select--md .creature-level-select__control {
    min-height: 1.75rem;
    font-size: 0.875rem;
}

.creature-level-select__select {
    appearance: none;
    background: transparent;
    border: 0;
    color: inherit;
    font: inherit;
    font-weight: 700;
    cursor: pointer;
    padding: 0.15rem 1.15rem 0.15rem 0.45rem;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 8'%3E%3Cpath fill='white' d='M1 1l5 5 5-5'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 0.35rem center;
    background-size: 0.55rem;
    max-width: 4.5rem;
}

.creature-level-select__input {
    width: 2.25rem;
    background: transparent;
    border: 0;
    color: inherit;
    font: inherit;
    font-weight: 700;
    text-align: center;
    padding: 0.15rem 0.1rem 0.15rem 0.35rem;
    -moz-appearance: textfield;
}
.creature-level-select__input::-webkit-outer-spin-button,
.creature-level-select__input::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}

.creature-level-select__chevron {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0 0.35rem 0 0.1rem;
    color: inherit;
    opacity: 0.9;
    cursor: pointer;
    background: transparent;
    border: 0;
}
.creature-level-select__chevron:hover {
    opacity: 1;
}
</style>
