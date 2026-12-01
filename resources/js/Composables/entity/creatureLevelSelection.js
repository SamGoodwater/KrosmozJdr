/**
 * Sélection du niveau de lecture d'une créature (fiche monstre).
 *
 * @description
 * Une seule sélection par fiche, partagée par l'en-tête (badge + select) et toutes les
 * `CharacteristicsCard` descendantes via provide / inject.
 *
 * Choix possibles :
 * - un niveau du domaine (`1,2,5`, `[5-8]`, `1d4`…) ; défaut = le plus petit ;
 * - « Personnalisé » : n'importe quel niveau 1–30, calculé à la volée (`resolved-stats?level=N`),
 *   sans rien enregistrer ;
 * - « Formule » (si le niveau est une formule) : les valeurs saisies en formule ou en table
 *   s'affichent telles quelles, tronquées, la formule complète restant dans l'infobulle.
 *
 * @example
 * const selection = useCreatureLevelSelection({ levelRaw, creatureId, baseRuntime });
 * provideCreatureLevelSelection(selection);
 */
import { computed, inject, provide, ref, toValue, watch } from "vue";
import { useCharacteristicRuntimeFetch } from "@/Composables/entity/useCharacteristicRuntimeFetch";
import {
    MAX_PLAYABLE_LEVEL,
    MIN_PLAYABLE_LEVEL,
    isLevelFormula,
    useCharacteristicLevel,
} from "@/Utils/Entity/useCharacteristicLevel";

export const CREATURE_LEVEL_SELECTION_KEY = Symbol("creatureLevelSelection");

export const LEVEL_MODE_CUSTOM = "custom";
export const LEVEL_MODE_FORMULA = "formula";

/** Longueur au-delà de laquelle une formule est tronquée dans le select et les cartes. */
export const FORMULA_LABEL_MAX = 24;

/**
 * @param {string|number|null|undefined} raw
 * @param {number} [max]
 * @returns {string}
 */
export function truncateFormula(raw, max = FORMULA_LABEL_MAX) {
    const text = String(raw ?? "").trim();
    return text.length > max ? `${text.slice(0, max - 1)}…` : text;
}

/**
 * @param {unknown} value
 * @returns {number}
 */
export function clampPlayableLevel(value) {
    const n = Math.trunc(Number(value));
    if (!Number.isFinite(n)) return MIN_PLAYABLE_LEVEL;
    return Math.min(MAX_PLAYABLE_LEVEL, Math.max(MIN_PLAYABLE_LEVEL, n));
}

/**
 * Ajoute au runtime de base la ligne d'un niveau calculé à part (niveau personnalisé).
 *
 * @param {object|null} base
 * @param {object|null} extra - payload `resolved-stats?level=N`
 * @returns {object|null}
 */
export function mergeRuntimeLevels(base, extra) {
    const row = extra?.levels?.[0];
    if (!base || !row) return base;
    const levels = Array.isArray(base.levels) ? base.levels : [];
    if (levels.some((entry) => Number(entry.level) === Number(row.level))) return base;

    return { ...base, levels: [...levels, row] };
}

/**
 * @param {{
 *   levelRaw: import('vue').MaybeRefOrGetter<string|number|null>,
 *   creatureId: import('vue').MaybeRefOrGetter<number|string|null>,
 *   baseRuntime: import('vue').MaybeRefOrGetter<object|null>,
 *   entity?: import('vue').MaybeRefOrGetter<string>,
 * }} options
 */
export function useCreatureLevelSelection({ levelRaw, creatureId, baseRuntime, entity = "monster" }) {
    const raw = computed(() => String(toValue(levelRaw) ?? "").trim());
    const domain = computed(() => useCharacteristicLevel(raw.value));
    const options = computed(() => domain.value.options);
    const isFormula = computed(() => isLevelFormula(raw.value));
    const formulaLabel = computed(() => truncateFormula(raw.value));

    /** Niveau du domaine, ou LEVEL_MODE_CUSTOM / LEVEL_MODE_FORMULA. */
    const selection = ref(null);
    const customLevel = ref(MIN_PLAYABLE_LEVEL);

    watch(
        options,
        (next) => {
            const current = selection.value;
            if (current === LEVEL_MODE_CUSTOM || (current === LEVEL_MODE_FORMULA && isFormula.value)) return;
            if (current === null || !next.includes(Number(current))) {
                selection.value = domain.value.defaultLevel;
                customLevel.value = domain.value.defaultLevel ?? MIN_PLAYABLE_LEVEL;
            }
        },
        { immediate: true },
    );

    const levelEffective = computed(() => {
        if (selection.value === LEVEL_MODE_CUSTOM) return clampPlayableLevel(customLevel.value);
        if (selection.value === LEVEL_MODE_FORMULA) return domain.value.defaultLevel;
        return selection.value;
    });

    const showFormulas = computed(() => selection.value === LEVEL_MODE_FORMULA);

    const extraLevelUrl = computed(() => {
        if (selection.value !== LEVEL_MODE_CUSTOM) return null;
        const id = toValue(creatureId);
        const level = levelEffective.value;
        if (id == null || id === "" || options.value.includes(level)) return null;
        const base = route("entities.creatures.resolvedStats", { creature: id });
        return `${base}?entity=${encodeURIComponent(toValue(entity) || "monster")}&level=${level}`;
    });
    const { runtime: extraRuntime, loading } = useCharacteristicRuntimeFetch(extraLevelUrl);

    const runtime = computed(() => mergeRuntimeLevels(toValue(baseRuntime) ?? null, extraRuntime.value));

    return {
        raw,
        options,
        isFormula,
        formulaLabel,
        selection,
        customLevel,
        levelEffective,
        showFormulas,
        runtime,
        loading,
    };
}

/**
 * @param {ReturnType<typeof useCreatureLevelSelection>} selection
 */
export function provideCreatureLevelSelection(selection) {
    provide(CREATURE_LEVEL_SELECTION_KEY, selection);
}

/**
 * @returns {ReturnType<typeof useCreatureLevelSelection>|null}
 */
export function injectCreatureLevelSelection() {
    return inject(CREATURE_LEVEL_SELECTION_KEY, null);
}
