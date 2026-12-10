/**
 * Palier d’effet actif pour un niveau de créature.
 *
 * @description
 * Parmi des onglets `{ creatureLevel }` ou des chips `{ required_creature_level, value_formula }`,
 * retient le seuil le plus haut encore inférieur ou égal au niveau lu.
 * Sans niveau, l’appelant garde le palier déjà choisi.
 *
 * @example
 * tierIndexForCreatureLevel([{ creatureLevel: 1 }, { creatureLevel: 5 }], 4) // 0
 * damageFormulaAtLevel([{ required_creature_level: 1, value_formula: "1d6" }, { required_creature_level: 5, value_formula: "2d6" }], 5) // "2d6"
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
 * @param {Array<{ creatureLevel?: number|null }>} tabs
 * @param {number|string|null|undefined} level
 * @returns {number|null} Index du palier, ou null si aucun niveau de lecture.
 */
export function tierIndexForCreatureLevel(tabs, level) {
    const current = asLevel(level);
    if (current === null || !Array.isArray(tabs) || tabs.length === 0) return null;
    let best = 0;
    tabs.forEach((tab, index) => {
        const required = asLevel(tab?.creatureLevel);
        if (required === null || required <= current) best = index;
    });
    return best;
}

/**
 * Formule de dés du palier de dégâts actif.
 *
 * @param {Array<{ required_creature_level?: number|null, value_formula?: string|null }>} chips
 * @param {number|string|null|undefined} level
 * @returns {string}
 */
export function damageFormulaAtLevel(chips, level) {
    if (!Array.isArray(chips) || chips.length === 0) return "";
    const dice = chips.filter((chip) => /\d+d\d+/i.test(String(chip?.value_formula ?? "")));
    if (dice.length === 0) return "";
    const current = asLevel(level);
    let best = dice[0];
    if (current !== null) {
        for (const chip of dice) {
            const required = asLevel(chip?.required_creature_level);
            const bestRequired = asLevel(best?.required_creature_level);
            if (required === null) continue;
            if (required <= current && (bestRequired === null || required >= bestRequired)) {
                best = chip;
            }
        }
    }
    return String(best.value_formula).trim();
}
