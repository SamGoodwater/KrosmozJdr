/**
 * Dés de vie, épuisement et jets contre la mort en séance.
 *
 * @description
 * Les dés de vie restants partent du niveau. L’épuisement va de 0 à 6 :
 * chaque cran ajoute son malus et garde ceux d’en dessous. Les jets contre
 * la mort se notent en 3 succès et 3 échecs, sans lancer le dé ici.
 *
 * @example
 * exhaustionMalusActive(2, 1) // true
 */

import { parseDiceFormula, rollDiceFormula } from "@/Utils/dice/diceParser";

export const EXHAUSTION_MAX = 6;
export const DEATH_SAVE_MARKS = 3;

/** Malus d’épuisement, du niveau 1 au niveau 6. */
export const EXHAUSTION_MALUSES = Object.freeze([
    { level: 1, label: "Désavantage aux jets de caractéristique" },
    { level: 2, label: "PM réduits de moitié" },
    { level: 3, label: "Désavantage aux jets d’attaque et de sauvegarde" },
    { level: 4, label: "Points de vie maximum réduits de moitié" },
    { level: 5, label: "PM à 0" },
    { level: 6, label: "Mort" },
]);

/**
 * @param {unknown} value
 * @returns {number}
 */
function asInt(value) {
    const n = Number(value);
    return Number.isFinite(n) ? Math.round(n) : 0;
}

/**
 * Borne un entier entre min et max.
 *
 * @param {unknown} value
 * @param {number} min
 * @param {number} max
 * @returns {number}
 *
 * @example
 * clampInt(8, 0, 6) // 6
 */
export function clampInt(value, min, max) {
    const lo = asInt(min);
    const hi = Math.max(lo, asInt(max));
    return Math.max(lo, Math.min(hi, asInt(value)));
}

/**
 * Niveau d’épuisement entre 0 et 6.
 *
 * @param {unknown} value
 * @returns {number}
 *
 * @example
 * clampExhaustion(9) // 6
 */
export function clampExhaustion(value) {
    return clampInt(value, 0, EXHAUSTION_MAX);
}

/**
 * Trois marques de jet contre la mort, chacune vide ou pleine.
 *
 * @param {unknown} value
 * @returns {[boolean, boolean, boolean]}
 *
 * @example
 * normalizeDeathMarks([true, false, true]) // [true, false, true]
 */
export function normalizeDeathMarks(value) {
    const src = Array.isArray(value) ? value : [];
    return [Boolean(src[0]), Boolean(src[1]), Boolean(src[2])];
}

/**
 * Compteur de marques pleines, entre 0 et 3.
 *
 * @param {unknown} value
 * @returns {number}
 *
 * @example
 * countDeathMarks([true, false, true]) // 2
 */
export function countDeathMarks(value) {
    return normalizeDeathMarks(value).filter(Boolean).length;
}

/**
 * Dés de vie restants, entre 0 et le maximum.
 *
 * @param {unknown} remaining
 * @param {unknown} max
 * @returns {number}
 *
 * @example
 * clampHitDice(9, 8) // 8
 */
export function clampHitDice(remaining, max) {
    return clampInt(remaining, 0, Math.max(0, asInt(max)));
}

/**
 * Indique si le malus de ce cran s’applique au niveau actuel.
 *
 * @param {unknown} exhaustion
 * @param {unknown} malusLevel
 * @returns {boolean}
 *
 * @example
 * exhaustionMalusActive(2, 2) // true
 */
export function exhaustionMalusActive(exhaustion, malusLevel) {
    return clampExhaustion(exhaustion) >= clampInt(malusLevel, 1, EXHAUSTION_MAX);
}

/**
 * Lit le nombre de faces d’un dé de vie (`8`, `d8`, `1d8`).
 *
 * @param {unknown} raw
 * @returns {number|null}
 *
 * @example
 * parseHitDieSides("d8") // 8
 */
export function parseHitDieSides(raw) {
    if (raw == null || raw === "") return null;
    if (typeof raw === "number" && Number.isFinite(raw)) {
        const sides = Math.round(raw);
        return sides >= 2 ? sides : null;
    }
    const text = String(raw).trim().toLowerCase().replace(/\s+/g, "");
    const match = text.match(/^(?:\d+)?d(\d+)$/) || text.match(/^(\d+)$/);
    if (!match) return null;
    const sides = Number(match[1]);
    return Number.isFinite(sides) && sides >= 2 ? sides : null;
}

/**
 * Formule par défaut : autant de dés de vie que de dés dépensés.
 *
 * @param {unknown} count
 * @param {unknown} sides
 * @returns {string}
 *
 * @example
 * defaultHitDiceFormula(3, 8) // "3d8"
 */
export function defaultHitDiceFormula(count, sides) {
    const n = Math.max(0, asInt(count));
    const die = parseHitDieSides(sides);
    if (n <= 0 || !die) return "";
    return `${n}d${die}`;
}

/**
 * Lit une formule de récupération (consommables, dés de vie, valeur fixe).
 *
 * @param {unknown} raw
 * @returns {{ ok: boolean, formula: string, hasDice: boolean, stats: ReturnType<typeof parseDiceFormula>|null, error: string|null }}
 *
 * @example
 * parseRecoveryFormula("1d4+1d6+1d8+2").ok // true
 */
export function parseRecoveryFormula(raw) {
    const formula = String(raw ?? "").trim();
    if (!formula) {
        return { ok: false, formula, hasDice: false, stats: null, error: "Formule vide" };
    }
    const stats = parseDiceFormula(formula);
    if (!stats.isValid) {
        return { ok: false, formula, hasDice: false, stats, error: stats.error };
    }
    return {
        ok: true,
        formula,
        hasDice: /d\d+/i.test(formula.replace(/\s+/g, "")),
        stats,
        error: null,
    };
}

/**
 * Lance la formule de récupération. Un nombre est pris tel quel.
 *
 * @param {unknown} raw
 * @param {{ randomInt?: (min: number, max: number) => number }} [options]
 * @returns {{ ok: boolean, amount: number, breakdown: string[], error: string|null }}
 *
 * @example
 * rollRecoveryFormula("4").amount // 4
 */
export function rollRecoveryFormula(raw, options = {}) {
    const parsed = parseRecoveryFormula(raw);
    if (!parsed.ok) {
        return { ok: false, amount: 0, breakdown: [], error: parsed.error };
    }
    const rolled = rollDiceFormula(parsed.formula, options);
    if (!rolled.isValid) {
        return { ok: false, amount: 0, breakdown: [], error: rolled.error };
    }
    return {
        ok: true,
        amount: Math.max(0, asInt(rolled.result)),
        breakdown: rolled.breakdown,
        error: null,
    };
}

/**
 * Bascule une marque de jet contre la mort (index 0, 1 ou 2).
 *
 * @param {unknown} marks
 * @param {unknown} index
 * @returns {[boolean, boolean, boolean]}
 *
 * @example
 * toggleDeathMark([false, false, false], 1) // [false, true, false]
 */
export function toggleDeathMark(marks, index) {
    const next = normalizeDeathMarks(marks);
    const slot = clampInt(index, 0, DEATH_SAVE_MARKS - 1);
    next[slot] = !next[slot];
    return next;
}

/**
 * Remplit les premières cases vides, sans dépasser 3.
 *
 * @param {unknown} marks
 * @param {unknown} count
 * @returns {[boolean, boolean, boolean]}
 *
 * @example
 * fillDeathMarks([true, false, false], 2) // [true, true, true]
 */
export function fillDeathMarks(marks, count) {
    const next = normalizeDeathMarks(marks);
    let left = Math.max(0, asInt(count));
    for (let i = 0; i < next.length && left > 0; i += 1) {
        if (!next[i]) {
            next[i] = true;
            left -= 1;
        }
    }
    return next;
}

/**
 * Applique un jet contre la mort : 10+ succès, 1 = deux échecs, 20 = +1 PV.
 *
 * @param {unknown} successes
 * @param {unknown} failures
 * @param {{ natural?: number|null, death_success?: boolean|null, total?: number|null }} payload
 * @returns {{
 *   successes: [boolean, boolean, boolean],
 *   failures: [boolean, boolean, boolean],
 *   heal: number,
 *   revived: boolean,
 * }}
 *
 * @example
 * deathSaveOutcome([false, false, false], [false, false, false], { natural: 14, death_success: true }).successes
 */
export function deathSaveOutcome(successes, failures, payload = {}) {
    const natural = Number(payload?.natural);
    const hasNatural = Number.isFinite(natural);
    if (hasNatural && natural === 20) {
        return {
            successes: [false, false, false],
            failures: [false, false, false],
            heal: 1,
            revived: true,
        };
    }
    if (hasNatural && natural === 1) {
        return {
            successes: normalizeDeathMarks(successes),
            failures: fillDeathMarks(failures, 2),
            heal: 0,
            revived: false,
        };
    }
    const success = payload?.death_success === true
        || (!hasNatural && Number(payload?.total) >= 10)
        || (hasNatural && natural >= 10);
    if (success) {
        return {
            successes: fillDeathMarks(successes, 1),
            failures: normalizeDeathMarks(failures),
            heal: 0,
            revived: false,
        };
    }
    return {
        successes: normalizeDeathMarks(successes),
        failures: fillDeathMarks(failures, 1),
        heal: 0,
        revived: false,
    };
}
