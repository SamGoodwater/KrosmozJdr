/**
 * Application de dégâts, soins, bouclier et PV temporaires en séance.
 *
 * @description
 * Un montant négatif est un dégât : d’abord le bouclier, puis les PV temporaires,
 * puis les PV. Certains dégâts peuvent sauter le bouclier. Un montant
 * positif ne soigne que les PV, sans dépasser le maximum. Les PV temporaires
 * ne se cumulent pas : le plus haut reste. Le champ accepte un nombre ou une
 * formule de dés, avec un signe optionnel. Les raccourcis s’additionnent.
 * Un mode « fixer » remplace l’actuel au lieu d’ajouter ou de retrancher.
 *
 * @example
 * applyHealthDelta({ life: 10, temp: 2, shield: 3 }, -8) // { life: 7, temp: 0, shield: 0 }
 */

import { clampPool, clampVital } from "@/Utils/entity/creatureSheetStats";
import {
    DICE_FORMULA_LIMITS,
    listDiceGroups,
    parseDiceFormula,
    rollDiceFormula,
} from "@/Utils/dice/diceParser";

/**
 * @param {unknown} value
 * @returns {number}
 */
function asInt(value) {
    const n = Number(value);
    return Number.isFinite(n) ? Math.round(n) : 0;
}

/**
 * Sépare le signe et la formule d’un champ de santé.
 *
 * @param {unknown} raw
 * @returns {{ sign: 1|-1, formula: string }}
 *
 * @example
 * splitSignedHealthFormula("-2d6+1") // { sign: -1, formula: "2d6+1" }
 */
export function splitSignedHealthFormula(raw) {
    const text = String(raw ?? "").trim().replace(/\s+/g, "");
    if (text.startsWith("-")) {
        return { sign: -1, formula: text.slice(1) };
    }
    if (text.startsWith("+")) {
        return { sign: 1, formula: text.slice(1) };
    }
    return { sign: 1, formula: text };
}

/**
 * Lit un champ signé : nombre, dé ou tranche.
 *
 * @param {unknown} raw
 * @returns {{
 *   ok: boolean,
 *   sign: 1|-1,
 *   formula: string,
 *   hasDice: boolean,
 *   stats: ReturnType<typeof parseDiceFormula>|null,
 *   error: string|null,
 * }}
 *
 * @example
 * parseSignedHealthFormula("-8").ok // true
 */
export function parseSignedHealthFormula(raw) {
    const { sign, formula } = splitSignedHealthFormula(raw);
    if (!formula) {
        return { ok: false, sign, formula, hasDice: false, stats: null, error: "Formule vide" };
    }
    const stats = parseDiceFormula(formula);
    if (!stats.isValid) {
        return { ok: false, sign, formula, hasDice: false, stats, error: stats.error };
    }
    return {
        ok: true,
        sign,
        formula,
        hasDice: listDiceGroups(formula).length > 0,
        stats,
        error: null,
    };
}

/**
 * Évalue le champ. Une formule de dés est lancée ; un nombre est pris tel quel.
 *
 * @param {unknown} raw
 * @param {{ randomInt?: (min: number, max: number) => number }} [options]
 * @returns {{ ok: boolean, amount: number, breakdown: string[], error: string|null }}
 *
 * @example
 * resolveSignedHealthAmount("-8").amount // -8
 */
export function resolveSignedHealthAmount(raw, options = {}) {
    const parsed = parseSignedHealthFormula(raw);
    if (!parsed.ok) {
        return { ok: false, amount: 0, breakdown: [], error: parsed.error };
    }
    const rolled = rollDiceFormula(parsed.formula, options);
    if (!rolled.isValid) {
        return { ok: false, amount: 0, breakdown: [], error: rolled.error };
    }
    const magnitude = Math.max(0, asInt(rolled.result));
    return {
        ok: true,
        amount: parsed.sign * magnitude,
        breakdown: rolled.breakdown,
        error: null,
    };
}

/**
 * Applique un dégât (négatif) ou un soin (positif) aux réservoirs de séance.
 *
 * @param {{ life: number, temp: number, shield: number }} state
 * @param {number} amount
 * @param {{ ignoreShield?: boolean, maxLife?: number|null }} [options]
 * @returns {{ life: number, temp: number, shield: number }}
 *
 * @example
 * applyHealthDelta({ life: 10, temp: 4, shield: 5 }, -7) // { life: 10, temp: 2, shield: 0 }
 */
export function applyHealthDelta(state, amount, options = {}) {
    const maxLife = options.maxLife;
    let life = clampVital(state?.life, maxLife);
    let temp = clampPool(state?.temp);
    let shield = clampPool(state?.shield);
    const delta = asInt(amount);

    if (delta > 0) {
        return {
            life: clampVital(life + delta, maxLife),
            temp,
            shield,
        };
    }
    if (delta === 0) {
        return { life, temp, shield };
    }

    let remaining = Math.abs(delta);
    if (!options.ignoreShield && shield > 0) {
        const absorbed = Math.min(shield, remaining);
        shield -= absorbed;
        remaining -= absorbed;
    }
    if (remaining > 0 && temp > 0) {
        const absorbed = Math.min(temp, remaining);
        temp -= absorbed;
        remaining -= absorbed;
    }
    if (remaining > 0) {
        life = clampVital(life - remaining, maxLife);
    }

    return { life, temp, shield };
}

/**
 * Pose des PV temporaires : le plus haut des deux reste.
 *
 * @param {unknown} current
 * @param {unknown} incoming
 * @returns {number}
 *
 * @example
 * keepHigherTemp(4, 7) // 7
 */
export function keepHigherTemp(current, incoming) {
    return Math.max(clampPool(current), clampPool(Math.max(0, asInt(incoming))));
}

/**
 * Ajoute des points de bouclier.
 *
 * @param {unknown} current
 * @param {unknown} incoming
 * @returns {number}
 *
 * @example
 * addShieldPoints(3, 5) // 8
 */
export function addShieldPoints(current, incoming) {
    return clampPool(clampPool(current) + Math.max(0, asInt(incoming)));
}

/**
 * Remplace les PV actuels, bornés entre 0 et le maximum.
 *
 * @param {unknown} incoming
 * @param {unknown} maxLife
 * @returns {number}
 *
 * @example
 * setLifeValue(7, 10) // 7
 */
export function setLifeValue(incoming, maxLife) {
    return clampVital(Math.max(0, asInt(incoming)), maxLife);
}

/**
 * Remplace un réservoir de PV temporaires ou de bouclier.
 *
 * @param {unknown} incoming
 * @returns {number}
 *
 * @example
 * setPoolValue(3) // 3
 */
export function setPoolValue(incoming) {
    return clampPool(Math.max(0, asInt(incoming)));
}

/**
 * Indique si le champ est un entier simple, éventuellement précédé d’un signe.
 *
 * @param {unknown} raw
 * @returns {boolean}
 *
 * @example
 * isPlainHealthNumber("-12") // true
 */
export function isPlainHealthNumber(raw) {
    const text = String(raw ?? "").trim().replace(/\s+/g, "");
    return text === "" || text === "+" || text === "-" || /^[+-]?\d+$/.test(text);
}

/**
 * Lit un champ simple comme un entier signé. Vide ou signe seul = 0.
 *
 * @param {unknown} raw
 * @returns {number}
 *
 * @example
 * plainHealthNumber("-") // 0
 */
function plainHealthNumber(raw) {
    const text = String(raw ?? "").trim().replace(/\s+/g, "");
    if (!text || text === "+" || text === "-") {
        return 0;
    }
    if (text.startsWith("+")) {
        return asInt(text.slice(1));
    }
    return asInt(text);
}

/**
 * Ajoute un cran au champ. Un nombre s’additionne ; une formule reçoit ±n.
 *
 * @param {unknown} raw
 * @param {number} delta
 * @param {{ signed?: boolean, emptySign?: 1|-1 }} [options]
 * @returns {string}
 *
 * @example
 * adjustHealthField("-1", -1, { signed: true }) // "-2"
 * adjustHealthField("10", 10) // "20"
 * adjustHealthField("-2d6+1", -1, { signed: true }) // "-2d6+1-1"
 */
export function adjustHealthField(raw, delta, options = {}) {
    const signed = Boolean(options.signed);
    const emptySign = options.emptySign === 1 ? 1 : -1;
    const step = asInt(delta);
    const text = String(raw ?? "").trim().replace(/\s+/g, "");

    if (isPlainHealthNumber(text)) {
        const next = plainHealthNumber(text) + step;
        if (signed) {
            if (next === 0) {
                const currentSign = text.startsWith("+") ? 1 : text.startsWith("-") || !text
                    ? -1
                    : emptySign;
                return currentSign < 0 ? "-" : "+";
            }
            return next < 0 ? String(next) : `+${next}`;
        }
        return String(next);
    }

    const suffix = step < 0 ? String(step) : `+${step}`;
    const next = `${text}${suffix}`;
    const unsigned = splitSignedHealthFormula(next).formula;
    if (unsigned.length > DICE_FORMULA_LIMITS.MAX_FORMULA_LENGTH) {
        return text;
    }
    return next;
}
