/**
 * Bonus automatiques Frapper / Soigner (`params.auto_bonuses`).
 *
 * @description
 * Cases d’éditeur → jetons ajoutés à la formule de base (dédupliqués).
 * Absent / null = mode legacy (pas de couche structurée).
 * La base peut encore contenir des alias courts (`[intel]`) : les développer
 * côté appelant via {@link expandShortAbilityTokens} avant ou après compose.
 *
 * @example
 * composeFullFormula('1d4', defaultAutoBonuses('frapper'), 'frapper')
 */

/** @typedef {'frapper'|'soigner'} AutoBonusKind */

/** @type {readonly string[]} */
export const AUTO_BONUS_MODIFIER_KEYS = Object.freeze([
    "strength",
    "intelligence",
    "chance",
    "agility",
    "vitality",
    "wisdom",
]);

/** @type {Readonly<Record<string, string>>} */
export const AUTO_BONUS_MODIFIER_TO_FORMULA = Object.freeze({
    strength: "modifier_strength_creature",
    intelligence: "modifier_intelligence_creature",
    chance: "modifier_chance_creature",
    agility: "modifier_agility_creature",
    vitality: "modifier_vitality_creature",
    wisdom: "modifier_wisdom_creature",
});

/** @type {readonly string[]} */
export const AUTO_BONUS_DAMAGE_KEYS = Object.freeze([
    "earth",
    "neutral",
    "water",
    "fire",
    "air",
    "multiple",
]);

/** @type {readonly string[]} */
export const AUTO_BONUS_HEAL_KEYS = Object.freeze(["creature", "object", "spell"]);

/** @type {Readonly<Record<string, string>>} */
export const AUTO_BONUS_MODIFIER_LABELS = Object.freeze({
    strength: "Force",
    intelligence: "Intelligence",
    chance: "Chance",
    agility: "Agilité",
    vitality: "Vitalité",
    wisdom: "Sagesse",
});

/** @type {Readonly<Record<string, string>>} */
export const AUTO_BONUS_DAMAGE_LABELS = Object.freeze({
    earth: "Terre",
    neutral: "Neutre",
    water: "Eau",
    fire: "Feu",
    air: "Air",
    multiple: "Multiple",
});

/** @type {Readonly<Record<string, string>>} */
export const AUTO_BONUS_HEAL_LABELS = Object.freeze({
    creature: "Créature",
    object: "Équipement",
    spell: "Sort",
});

/**
 * @param {AutoBonusKind} kind
 * @returns {object}
 */
export function defaultAutoBonuses(_kind) {
    /** @type {Record<string, boolean>} */
    const modifiers = {};
    for (const key of AUTO_BONUS_MODIFIER_KEYS) {
        modifiers[key] = true;
    }
    /** @type {Record<string, boolean>} */
    const damages = {};
    for (const key of AUTO_BONUS_DAMAGE_KEYS) {
        damages[key] = true;
    }
    /** @type {Record<string, boolean>} */
    const heals = {};
    for (const key of AUTO_BONUS_HEAL_KEYS) {
        heals[key] = true;
    }
    return {
        all: true,
        modifiers,
        damages,
        heals,
        consumable: true,
    };
}

/**
 * @param {unknown} value
 * @returns {boolean}
 */
function asBool(value) {
    return value === true || value === 1 || value === "1";
}

/**
 * @param {Record<string, unknown>|null|undefined} map
 * @param {readonly string[]} keys
 * @param {boolean} fallback
 * @returns {Record<string, boolean>}
 */
function normalizeBoolMap(map, keys, fallback) {
    /** @type {Record<string, boolean>} */
    const out = {};
    const src = map && typeof map === "object" ? map : {};
    for (const key of keys) {
        out[key] = Object.prototype.hasOwnProperty.call(src, key)
            ? asBool(src[key])
            : fallback;
    }
    return out;
}

/**
 * Normalise un payload ; `null` si absent (mode legacy affichage).
 *
 * @param {unknown} raw
 * @param {AutoBonusKind} kind
 * @returns {object|null}
 */
export function normalizeAutoBonuses(raw, kind) {
    if (raw == null) {
        return null;
    }
    if (typeof raw !== "object") {
        return defaultAutoBonuses(kind);
    }
    /** @type {Record<string, unknown>} */
    const src = /** @type {Record<string, unknown>} */ (raw);
    // Clés absentes → true (raccourcis « tous » par défaut à la 1ʳᵉ ouverture).
    const modifiers = normalizeBoolMap(
        /** @type {Record<string, unknown>} */ (src.modifiers),
        AUTO_BONUS_MODIFIER_KEYS,
        true,
    );
    const damages = normalizeBoolMap(
        /** @type {Record<string, unknown>} */ (src.damages),
        AUTO_BONUS_DAMAGE_KEYS,
        true,
    );
    const heals = normalizeBoolMap(
        /** @type {Record<string, unknown>} */ (src.heals),
        AUTO_BONUS_HEAL_KEYS,
        true,
    );
    const consumable = Object.prototype.hasOwnProperty.call(src, "consumable")
        ? asBool(src.consumable)
        : true;

    const normalized = {
        all: false,
        modifiers,
        damages,
        heals,
        consumable,
    };
    normalized.all = isAutoBonusesAllOn(normalized, kind);
    return normalized;
}

/**
 * @param {object} autoBonuses
 * @param {AutoBonusKind} kind
 * @returns {boolean}
 */
export function isAutoBonusesAllOn(autoBonuses, kind) {
    if (!autoBonuses || typeof autoBonuses !== "object") return false;
    for (const key of AUTO_BONUS_MODIFIER_KEYS) {
        if (!autoBonuses.modifiers?.[key]) return false;
    }
    if (kind === "frapper") {
        for (const key of AUTO_BONUS_DAMAGE_KEYS) {
            if (!autoBonuses.damages?.[key]) return false;
        }
    } else {
        for (const key of AUTO_BONUS_HEAL_KEYS) {
            if (!autoBonuses.heals?.[key]) return false;
        }
    }
    return Boolean(autoBonuses.consumable);
}

/**
 * @param {object} autoBonuses
 * @param {AutoBonusKind} kind
 * @param {boolean} next
 * @returns {object}
 */
export function setAutoBonusesAll(autoBonuses, kind, next) {
    const base = normalizeAutoBonuses(autoBonuses, kind) || defaultAutoBonuses(kind);
    const on = Boolean(next);
    /** @type {Record<string, boolean>} */
    const modifiers = {};
    for (const key of AUTO_BONUS_MODIFIER_KEYS) modifiers[key] = on;
    /** @type {Record<string, boolean>} */
    const damages = {};
    for (const key of AUTO_BONUS_DAMAGE_KEYS) damages[key] = on;
    /** @type {Record<string, boolean>} */
    const heals = {};
    for (const key of AUTO_BONUS_HEAL_KEYS) heals[key] = on;
    return {
        all: on,
        modifiers,
        damages: kind === "frapper" ? damages : base.damages,
        heals: kind === "soigner" ? heals : base.heals,
        consumable: on,
    };
}

/**
 * @param {string} element
 * @param {boolean} consumable
 * @returns {string[]}
 */
function damageTokensForElement(element, consumable) {
    if (element === "multiple") {
        // Pas de variante consommable / sort pour le DO multiple.
        return ["fixed_damage_multiple_creature", "fixed_damage_multiple_object"];
    }
    const keys = [
        `fixed_damage_${element}_creature`,
        `fixed_damage_${element}_object`,
        `fixed_damage_${element}_spell`,
    ];
    if (consumable) {
        keys.push(`fixed_damage_${element}_consumable`);
    }
    return keys;
}

/**
 * @param {object} autoBonuses
 * @param {AutoBonusKind} kind
 * @returns {string[]}
 */
export function tokensForAutoBonuses(autoBonuses, kind) {
    const flags = normalizeAutoBonuses(autoBonuses, kind);
    if (!flags) return [];

    /** @type {string[]} */
    const tokens = [];
    for (const key of AUTO_BONUS_MODIFIER_KEYS) {
        if (flags.modifiers[key]) {
            tokens.push(AUTO_BONUS_MODIFIER_TO_FORMULA[key]);
        }
    }

    if (kind === "frapper") {
        for (const el of AUTO_BONUS_DAMAGE_KEYS) {
            if (!flags.damages[el]) continue;
            tokens.push(...damageTokensForElement(el, flags.consumable));
        }
    } else {
        if (flags.heals.creature) tokens.push("heal_bonus_creature");
        if (flags.heals.object) tokens.push("heal_bonus_object");
        if (flags.heals.spell) tokens.push("heal_bonus_spell");
        if (flags.consumable) tokens.push("heal_bonus_consumable");
    }

    return [...new Set(tokens)];
}

/**
 * @param {string} formula
 * @param {string} key
 * @returns {boolean}
 */
function formulaHasToken(formula, key) {
    return formula.includes(`[${key}]`);
}

/**
 * Compose la formule complète (base + bonus auto, dédupliqués).
 *
 * @param {string|null|undefined} baseFormula
 * @param {object|null|undefined} autoBonuses
 * @param {AutoBonusKind} kind
 * @returns {string}
 */
export function composeFullFormula(baseFormula, autoBonuses, kind) {
    const base = baseFormula != null ? String(baseFormula).trim() : "";
    const flags = normalizeAutoBonuses(autoBonuses, kind);
    if (!flags) {
        return base;
    }
    const tokens = tokensForAutoBonuses(flags, kind);
    if (!tokens.length) {
        return base;
    }
    let out = base;
    for (const key of tokens) {
        if (formulaHasToken(out, key)) continue;
        out = out ? `${out} + [${key}]` : `[${key}]`;
    }
    return out;
}

/**
 * @param {string|null|undefined} slug
 * @returns {AutoBonusKind|null}
 */
export function autoBonusKindFromSlug(slug) {
    const s = String(slug ?? "")
        .trim()
        .toLowerCase();
    if (s === "frapper" || s === "damage") return "frapper";
    if (s === "soigner" || s === "heal") return "soigner";
    return null;
}
