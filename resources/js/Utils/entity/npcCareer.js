/**
 * Aide à lire la carrière d’un PNJ (niveaux 1–20).
 */

export const NPC_CAREER_LEVELS = Object.freeze([
    1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20,
]);

export const NPC_CAREER_SPEC_LEVELS = Object.freeze([1, 3, 6, 9, 12, 15, 20]);

export const NPC_CAREER_ABILITY_LEVELS = Object.freeze([1, 4, 10, 16]);

/** @type {Record<string, string>} */
export const NPC_CAREER_ORIGINS = Object.freeze({
    class: "Classe",
    specialization: "Spécialisation",
    signature: "Signature",
    passive: "Passif",
    addition: "Ajustement",
});

/**
 * @param {Array<object>|null|undefined} rows
 * @param {number} level
 * @returns {Array<object>}
 */
export function careerRowsAtLevel(rows, level) {
    const current = Number(level) || 1;
    return (Array.isArray(rows) ? rows : []).filter((row) => {
        const acquired = Number(row?.acquired_level ?? 1);
        const removed = row?.removed_at;
        return acquired <= current && (removed == null || Number(removed) > current);
    });
}

/**
 * @param {unknown} value
 * @returns {Array<object>}
 */
export function asCatalogList(value) {
    if (Array.isArray(value)) return value;
    if (value && Array.isArray(value.data)) return value.data;
    return [];
}

/**
 * @param {object|null|undefined} career
 * @returns {object}
 */
export function emptyCareer(career) {
    const levels = career && typeof career === "object" && career.levels && typeof career.levels === "object"
        ? structuredClone(career.levels)
        : {};
    return { levels };
}
