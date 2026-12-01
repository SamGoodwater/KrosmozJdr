/**
 * Filtre kit créature (sorts / capacités) selon le niveau effectif de la fiche.
 *
 * @description
 * Un élément est utilisable s’il a au moins un degré avec `required_level` vide ou ≤ niveau,
 * ou, sans degrés, si `level` (entier) est vide ou ≤ niveau. Sans niveau effectif, tout passe.
 *
 * @example
 * entityUsableAtLevel({ degrees: [{ required_level: 4 }, { required_level: 10 }] }, 6) // true
 * entityUsableAtLevel({ level: 12 }, 6) // false
 */

/**
 * @param {unknown} value
 * @returns {number|null}
 */
function asLevel(value) {
    if (value === null || value === undefined || value === "") return null;
    const n = Number.parseInt(String(value), 10);
    return Number.isFinite(n) ? n : null;
}

/**
 * @param {object|null|undefined} entity - Sort, capacité ou ligne pivot
 * @param {number|string|null|undefined} levelEffective
 * @returns {boolean}
 */
export function entityUsableAtLevel(entity, levelEffective) {
    const level = asLevel(levelEffective);
    if (level === null) return true;
    if (!entity || typeof entity !== "object") return true;

    const data = entity._data && typeof entity._data === "object" ? entity._data : entity;
    const degrees = data.degrees ?? entity.degrees;
    if (Array.isArray(degrees) && degrees.length > 0) {
        return degrees.some((degree) => {
            const required = asLevel(degree?.required_level);
            return required === null || required <= level;
        });
    }

    const entityLevel = asLevel(data.level ?? entity.level);
    return entityLevel === null || entityLevel <= level;
}

/**
 * @template T
 * @param {T[]} items
 * @param {number|string|null|undefined} levelEffective
 * @returns {T[]}
 */
export function filterEntitiesUsableAtLevel(items, levelEffective) {
    if (!Array.isArray(items) || items.length === 0) return [];
    return items.filter((item) => entityUsableAtLevel(item, levelEffective));
}
