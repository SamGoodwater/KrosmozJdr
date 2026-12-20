<script setup>
/**
 * CreatureLevelSelect — sélecteur de niveau en badge + dropdown coloré.
 *
 * @description
 * Trigger carré (couleur `getLevelColor`, rayon et bordure du thème) ; menu
 * Dropdown avec pastilles par niveau. « … » = saisie 1–30 ; « Brut » =
 * formules/tables brutes. Lit `provideCreatureLevelSelection`.
 *
 * @example
 * <CreatureLevelSelect size="sm" hide-label />
 */
import { computed, nextTick, ref, useId, watch } from "vue";
import Tooltip from "@/Pages/Atoms/feedback/Tooltip.vue";
import Dropdown from "@/Pages/Atoms/action/Dropdown.vue";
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
    size: { type: String, default: "sm", validator: (v) => ["xs", "sm", "md", "lg"].includes(v) },
    /** Masque le libellé « Niveau ». */
    hideLabel: { type: Boolean, default: false },
});

const injected = injectCreatureLevelSelection();
const state = computed(() => props.selection ?? injected);

const selectId = useId();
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
const levelOptions = computed(() => state.value?.options?.value ?? []);

const displayLevel = computed(() => {
    if (isBrut.value) return null;
    if (isCustom.value) return Number(customLevel.value);
    const n = Number(selected.value);
    return Number.isFinite(n) ? n : null;
});

const triggerLabel = computed(() => {
    if (isBrut.value) return "Brut";
    if (displayLevel.value != null) return String(displayLevel.value);
    return "—";
});

/**
 * @param {number|null} level
 * @returns {Record<string, string>}
 */
function badgeStyleForLevel(level) {
    const token = level == null || !Number.isFinite(level) ? "slate-700" : getLevelColor(level);
    const raw = String(token || "slate-700");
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
        backgroundImage: `linear-gradient(135deg, color-mix(in srgb, var(${cssVar}) 92%, transparent), color-mix(in srgb, var(${cssVar}) 70%, transparent))`,
        color: fg,
        borderColor: `color-mix(in srgb, var(${cssVar}) 55%, transparent)`,
    };
}

const triggerBadgeStyle = computed(() =>
    isBrut.value ? badgeStyleForLevel(null) : badgeStyleForLevel(displayLevel.value),
);

const sizeClass = computed(() => {
    if (props.size === "xs") return "creature-level-select--xs";
    if (props.size === "md") return "creature-level-select--md";
    if (props.size === "lg") return "creature-level-select--lg";
    return "creature-level-select--sm";
});

const tooltipContent = computed(() => {
    if (isBrut.value) return "Formules et tableaux tels que saisis sur la fiche";
    if (state.value?.isFormula?.value) return `Niveau : ${state.value.raw.value}`;
    if (isCustom.value) return "Niveau personnalisé (affichage seulement)";
    return displayLevel.value != null ? `Niveau ${displayLevel.value}` : "";
});

const dropdownSize = computed(() => (props.size === "md" || props.size === "lg" ? "sm" : "xs"));

watch(isCustom, async (custom) => {
    if (!custom) return;
    await nextTick();
    customInputRef.value?.focus?.();
    customInputRef.value?.select?.();
});

/**
 * @param {number|string} value
 */
function pick(value) {
    selected.value = value;
}
</script>

<template>
    <div
        v-if="state"
        class="creature-level-select inline-flex items-center gap-1"
        :class="sizeClass"
        data-cy="creature-level-select"
    >
        <span v-if="!hideLabel" class="text-xs font-medium opacity-90">Niveau</span>

        <!-- Personnalisé : input + menu pour revenir à un niveau / Brut -->
        <div
            v-if="isCustom"
            class="creature-level-select__control inline-flex items-center"
            :style="triggerBadgeStyle"
        >
            <input
                :id="selectId"
                ref="customInputRef"
                v-model.number="customLevel"
                type="number"
                :min="MIN_PLAYABLE_LEVEL"
                :max="MAX_PLAYABLE_LEVEL"
                step="1"
                name="creature-level-custom"
                autocomplete="off"
                autocorrect="off"
                autocapitalize="off"
                spellcheck="false"
                inputmode="numeric"
                data-1p-ignore
                data-lpignore="true"
                data-form-type="other"
                class="creature-level-select__input"
                aria-label="Niveau personnalisé (1 à 30)"
                data-cy="creature-level-custom"
            />
            <Dropdown
                placement="bottom-end"
                :size="dropdownSize"
                variant="glass"
                color="neutral"
                :offset="6"
                aria-label="Choisir un niveau"
            >
                <template #trigger>
                    <button
                        type="button"
                        class="creature-level-select__chevron"
                        aria-label="Ouvrir la liste des niveaux"
                    >
                        <i class="fa-solid fa-caret-down creature-level-select__caret" aria-hidden="true" />
                    </button>
                </template>
                <template #content>
                    <div class="creature-level-select__menu" role="listbox" aria-label="Niveaux">
                        <button
                            v-for="opt in levelOptions"
                            :key="opt"
                            type="button"
                            role="option"
                            class="creature-level-select__chip"
                            :class="{ 'is-active': Number(selected) === Number(opt) }"
                            :style="badgeStyleForLevel(opt)"
                            :aria-selected="Number(selected) === Number(opt)"
                            @click="pick(opt)"
                        >
                            {{ opt }}
                        </button>
                        <button
                            type="button"
                            role="option"
                            class="creature-level-select__chip creature-level-select__chip--meta is-active"
                            :style="badgeStyleForLevel(null)"
                            aria-selected="true"
                            @click="pick(LEVEL_MODE_CUSTOM)"
                        >
                            …
                        </button>
                        <button
                            v-if="showBrut"
                            type="button"
                            role="option"
                            class="creature-level-select__chip creature-level-select__chip--meta"
                            :class="{ 'is-active': isBrut }"
                            :style="badgeStyleForLevel(null)"
                            :aria-selected="isBrut"
                            @click="pick(LEVEL_MODE_FORMULA)"
                        >
                            Brut
                        </button>
                    </div>
                </template>
            </Dropdown>
        </div>

        <!-- Liste : badge trigger + pastilles colorées -->
        <Tooltip v-else :content="tooltipContent" placement="top">
            <Dropdown
                placement="bottom-end"
                :size="dropdownSize"
                variant="glass"
                color="neutral"
                :offset="6"
                aria-label="Niveau"
            >
                <template #trigger>
                    <button
                        :id="selectId"
                        type="button"
                        class="creature-level-select__control creature-level-select__trigger"
                        :style="triggerBadgeStyle"
                        data-cy="creature-level-trigger"
                    >
                        <span>{{ triggerLabel }}</span>
                    </button>
                </template>
                <template #content>
                    <div class="creature-level-select__menu" role="listbox" aria-label="Niveaux">
                        <button
                            v-for="opt in levelOptions"
                            :key="opt"
                            type="button"
                            role="option"
                            class="creature-level-select__chip"
                            :class="{ 'is-active': Number(selected) === Number(opt) }"
                            :style="badgeStyleForLevel(opt)"
                            :aria-selected="Number(selected) === Number(opt)"
                            @click="pick(opt)"
                        >
                            {{ opt }}
                        </button>
                        <button
                            type="button"
                            role="option"
                            class="creature-level-select__chip creature-level-select__chip--meta"
                            :style="badgeStyleForLevel(null)"
                            aria-selected="false"
                            title="Niveau personnalisé"
                            @click="pick(LEVEL_MODE_CUSTOM)"
                        >
                            …
                        </button>
                        <button
                            v-if="showBrut"
                            type="button"
                            role="option"
                            class="creature-level-select__chip creature-level-select__chip--meta"
                            :class="{ 'is-active': isBrut }"
                            :style="badgeStyleForLevel(null)"
                            :aria-selected="isBrut"
                            @click="pick(LEVEL_MODE_FORMULA)"
                        >
                            Brut
                        </button>
                    </div>
                </template>
            </Dropdown>
        </Tooltip>
    </div>
</template>

<style scoped>
.creature-level-select__control {
    border-radius: var(--radius-box, 0.125rem);
    border-width: 1px;
    border-style: solid;
    font-weight: 700;
    line-height: 1;
    box-shadow: none;
}

.creature-level-select--xs .creature-level-select__control {
    min-width: 1.25rem;
    min-height: 1.25rem;
    font-size: 0.7rem;
}
.creature-level-select--sm .creature-level-select__control {
    min-width: 1.5rem;
    min-height: 1.5rem;
    font-size: 0.8rem;
}
.creature-level-select--md .creature-level-select__control {
    min-width: 1.75rem;
    min-height: 1.75rem;
    font-size: 0.875rem;
}
.creature-level-select--lg .creature-level-select__control {
    min-width: 2.15rem;
    min-height: 2.15rem;
    font-size: 1.2rem;
}

.creature-level-select__trigger {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.15rem 0.4rem;
    color: inherit;
    cursor: pointer;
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

.creature-level-select__caret {
    font-size: 0.55em;
    opacity: 0.35;
}

.creature-level-select__chevron {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0 0.28rem 0 0.05rem;
    color: inherit;
    opacity: 0.45;
    cursor: pointer;
    background: transparent;
    border: 0;
}
.creature-level-select__chevron:hover {
    opacity: 0.75;
}

.creature-level-select__menu {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 0.35rem;
    padding: 0.5rem;
    min-width: 11rem;
    max-width: 14rem;
    max-height: min(50vh, 16rem);
    overflow-y: auto;
}

.creature-level-select__chip {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 1.6rem;
    padding: 0.2rem 0.35rem;
    border-radius: var(--radius-box, 0.125rem);
    border: 1px solid transparent;
    font-size: 0.75rem;
    font-weight: 700;
    line-height: 1;
    cursor: pointer;
    box-shadow: 0 1px 2px rgb(0 0 0 / 0.18);
}
.creature-level-select__chip:hover {
    filter: brightness(1.08);
}
.creature-level-select__chip.is-active {
    outline: 2px solid color-mix(in srgb, #fff 70%, transparent);
    outline-offset: 1px;
}
.creature-level-select__chip--meta {
    grid-column: span 1;
}
</style>
