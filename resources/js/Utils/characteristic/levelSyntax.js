/**
 * Formes propres au champ niveau : liste `2;4;7`, fourchette `3|5`, dé `ndX`.
 *
 * @description
 * Le tiret reste une soustraction. Une fourchette s’écrit avec `|`, une liste
 * avec `;`. Les deux côtés peuvent être un nombre ou une formule `{…}`.
 * La première borne est la plus petite. Un `1-5` (deux entiers) reste lisible.
 * Les `d` et `-` à l’intérieur d’accolades restent une formule (`{8+[1d4]}`).
 *
 * @example
 * validateLevelSyntax("3|5"); // []
 * validateLevelSyntax("{[niveau] - 1}d{[force] + 2}"); // []
 * validateLevelSyntax("5|1"); // ordre
 * expandLevelDomain("1|7"); // [1, 2, 3, 4, 5, 6, 7]
 */

import { enumerateFormulaOutcomes, validateFormulaValue } from "@/Utils/characteristic/formulaGrammar";

export const ERROR_MIXED = "Un niveau ne peut pas être à la fois un dé et une fourchette.";
export const ERROR_ORDER =
    "Dans une fourchette, la première valeur doit être inférieure ou égale à la seconde (ex. 3|5).";
export const ERROR_HYPHEN =
    "Le tiret est une soustraction. Pour une fourchette de niveau, écris 3|5 ou {formule}|{formule}.";

const MIN_LEVEL = 1;
const MAX_LEVEL = 30;

/**
 * @param {string} raw
 * @returns {string[]}
 */
export function validateLevelSyntax(raw) {
    const value = String(raw ?? "").trim();
    const kind = kindOf(value);
    if (value === "" || kind === "plain") return [];
    if (kind === "mixed") return [ERROR_MIXED];
    if (kind === "hyphen") return [ERROR_HYPHEN];

    const ops = topLevelOps(value);
    if (ops.bar > 1) return ["Une fourchette de niveau n’a qu’une seule barre verticale."];
    if (ops.dice > 1) return ["Un niveau ne peut contenir qu’un seul dé."];
    if (kind === "range") return validateRange(value);
    if (kind === "dice") return validateDice(value);

    return validateFormulaValue(value, { allowDomains: true });
}

/**
 * Niveaux jouables si le dé ou la fourchette se calcule sans variable.
 *
 * @param {string|number|null|undefined} raw
 * @param {number} [maxLevels]
 * @returns {number[]|null}
 */
export function expandLevelDomain(raw, maxLevels = 20) {
    const value = String(raw ?? "").trim();
    const kind = kindOf(value);
    if (kind === "dice") {
        const parts = splitDice(value);
        if (!parts) return null;
        const counts = numbersOf(parts.count, maxLevels);
        const faces = numbersOf(parts.faces, maxLevels);
        if (!counts?.length || !faces?.length) return null;
        const levels = new Set();
        for (const count of counts) {
            const n = Math.max(1, count);
            for (const face of faces) {
                const span = Math.max(1, face);
                for (let roll = n; roll <= n * span; roll += 1) {
                    if (roll >= MIN_LEVEL && roll <= MAX_LEVEL) levels.add(roll);
                }
            }
        }
        return [...levels].sort((a, b) => a - b).slice(0, maxLevels);
    }
    if (kind === "range") {
        const sides = splitRange(value);
        if (!sides) return null;
        const left = numbersOf(sides[0], maxLevels);
        const right = numbersOf(sides[1], maxLevels);
        if (!left?.length || !right?.length) return null;
        const from = Math.min(...left);
        const to = Math.max(...right);
        if (from > to) return null;
        const levels = [];
        for (let level = from; level <= to; level += 1) {
            if (level >= MIN_LEVEL && level <= MAX_LEVEL) levels.push(level);
        }
        return levels.slice(0, maxLevels);
    }
    return null;
}

/**
 * @param {string} value
 * @returns {"plain"|"mixed"|"range"|"dice"|"formula"|"hyphen"|"unknown"}
 */
function kindOf(value) {
    if (value === "" || /^-?\d+(\.\d+)?$/.test(value)) return "plain";
    if (/^\s*\d+\s*(?:[,;]\s*\d+\s*)+[,;]?\s*$/.test(value)) return "plain";
    if (/^\d+\s*[-–]\s*\d+$/.test(value)) return "range";
    const ops = topLevelOps(value);
    if ((ops.bar > 0 && ops.dice > 0) || (ops.hyphen > 0 && ops.dice > 0)) return "mixed";
    if (ops.bar > 0) return "range";
    if (ops.dice > 0) return "dice";
    if (ops.hyphen > 0) return "hyphen";
    if (value.startsWith("{")) return "formula";
    return "unknown";
}

/**
 * @param {string} value
 * @returns {string[]}
 */
function validateRange(value) {
    const sides = splitRange(value);
    if (!sides) return ["Fourchette de niveau illisible. Exemples : 3|5 ou {[agilite]}|{[force]}."];
    const errors = [];
    const numbers = [];
    sides.forEach((side, index) => {
        const label = index === 0 ? "première" : "seconde";
        if (/^-?\d+$/.test(side)) {
            const number = Number(side);
            numbers.push(number);
            if (number < MIN_LEVEL || number > MAX_LEVEL) {
                errors.push(`La ${label} borne ${number} est hors limites (${MIN_LEVEL} à ${MAX_LEVEL}).`);
            }
            return;
        }
        if (!side.startsWith("{")) {
            errors.push(`La ${label} borne doit être un nombre ou une formule entre accolades.`);
            return;
        }
        errors.push(...validateFormulaValue(side, { allowDomains: false }));
        const resolved = numbersOf(side, 20);
        if (resolved?.length) numbers.push(index === 0 ? Math.min(...resolved) : Math.max(...resolved));
    });
    if (numbers.length === 2 && numbers[0] > numbers[1]) errors.push(ERROR_ORDER);
    return [...new Set(errors)];
}

/**
 * @param {string} value
 * @returns {string[]}
 */
function validateDice(value) {
    const parts = splitDice(value);
    if (!parts) return ["Dé de niveau illisible. Exemples : 2d6 ou {[niveau] - 1}d{[force] + 2}."];
    const errors = [];
    for (const [part, label] of [
        ["count", "nombre de dés"],
        ["faces", "nombre de faces"],
    ]) {
        const side = parts[part];
        if (/^\d+$/.test(side)) {
            const n = Number(side);
            if (n < 1) errors.push(`Le ${label} doit être au moins 1.`);
            continue;
        }
        if (side.startsWith("{")) {
            errors.push(...validateFormulaValue(side, { allowDomains: false }));
            continue;
        }
        errors.push(`Le ${label} doit être un entier ou une formule entre accolades.`);
    }
    return [...new Set(errors)];
}

/**
 * @param {string} value
 * @returns {{ bar: number, dice: number, hyphen: number }}
 */
function topLevelOps(value) {
    let bar = 0;
    let dice = 0;
    let hyphen = 0;
    let depth = 0;
    for (let i = 0; i < value.length; i += 1) {
        const char = value[i];
        if (char === "{") {
            depth += 1;
            continue;
        }
        if (char === "}") {
            depth = Math.max(0, depth - 1);
            continue;
        }
        if (depth !== 0) continue;
        if (char === "|" && i > 0) {
            bar += 1;
            continue;
        }
        if ((char === "-" || char === "–") && i > 0) {
            hyphen += 1;
            continue;
        }
        if (isDiceOperatorAt(value, i)) dice += 1;
    }
    return { bar, dice, hyphen };
}

/**
 * @param {string} value
 * @returns {[string, string]|null}
 */
function splitRange(value) {
    if (/^\d+\s*[-–]\s*\d+$/.test(value) && !value.includes("|")) {
        const parts = value.split(/\s*[-–]\s*/);
        return parts.length === 2 ? [parts[0], parts[1]] : null;
    }
    return splitTopLevel(value, "|");
}

/**
 * @param {string} value
 * @returns {{ count: string, faces: string }|null}
 */
function splitDice(value) {
    let at = -1;
    for (let i = 0; i < value.length; i += 1) {
        if (isDiceOperatorAt(value, i)) at = i;
    }
    if (at < 0) return null;
    const count = value.slice(0, at).trim();
    const faces = readOperand(value.slice(at + 1).trimStart());
    if (faces == null) return null;
    return { count: count === "" ? "1" : count, faces };
}

/**
 * @param {string} value
 * @param {number} index
 * @returns {boolean}
 */
function isDiceOperatorAt(value, index) {
    const char = value[index];
    if ((char !== "d" && char !== "D") || depthAt(value, index) !== 0) return false;
    const before = neighbor(value, index, -1);
    const after = neighbor(value, index, 1);
    const beforeOk = before === "" || /\d/.test(before) || before === "}";
    const afterOk = after !== "" && (/\d/.test(after) || after === "{");
    return beforeOk && afterOk;
}

/**
 * @param {string} value
 * @param {number} index
 * @param {number} direction
 * @returns {string}
 */
function neighbor(value, index, direction) {
    let i = index + direction;
    while (i >= 0 && i < value.length && value[i] === " ") i += direction;
    if (i < 0 || i >= value.length) return "";
    return value[i];
}

/**
 * @param {string} value
 * @param {number} index
 * @returns {number}
 */
function depthAt(value, index) {
    let depth = 0;
    for (let i = 0; i < index; i += 1) {
        if (value[i] === "{") depth += 1;
        else if (value[i] === "}") depth = Math.max(0, depth - 1);
    }
    return depth;
}

/**
 * @param {string} rest
 * @returns {string|null}
 */
function readOperand(rest) {
    if (rest === "") return null;
    if (/^\d+$/.test(rest)) return rest;
    if (!rest.startsWith("{")) return null;
    let depth = 0;
    for (let i = 0; i < rest.length; i += 1) {
        if (rest[i] === "{") depth += 1;
        else if (rest[i] === "}") {
            depth -= 1;
            if (depth === 0) {
                let end = i + 1;
                if (end < rest.length && (rest[end] === "+" || rest[end] === "-")) end += 1;
                if (rest.slice(end).trim() !== "") return null;
                return rest.slice(0, end);
            }
        }
    }
    return null;
}

/**
 * @param {string} value
 * @param {string} separator
 * @returns {[string, string]|null}
 */
function splitTopLevel(value, separator) {
    let depth = 0;
    for (let i = 0; i < value.length; i += 1) {
        const char = value[i];
        if (char === "{") {
            depth += 1;
            continue;
        }
        if (char === "}") {
            depth = Math.max(0, depth - 1);
            continue;
        }
        if (depth === 0 && i > 0 && char === separator) {
            const left = value.slice(0, i).trim();
            const right = value.slice(i + 1).trim();
            if (left === "" || right === "") return null;
            return [left, right];
        }
    }
    return null;
}

/**
 * @param {string} side
 * @param {number} maxLevels
 * @returns {number[]|null}
 */
function numbersOf(side, maxLevels) {
    if (/^-?\d+$/.test(side)) return [Number(side)];
    if (!side.startsWith("{") || /\[[a-zA-Z_]/.test(side)) return null;
    if (validateFormulaValue(side, { allowDomains: false }).length > 0) return null;
    const outcomes = enumerateFormulaOutcomes(side, {}, maxLevels);
    if (!outcomes.length) return null;
    return outcomes.map((value) => Math.round(value));
}
