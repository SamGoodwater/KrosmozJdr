/**
 * Dé de vie d’une créature : surcharge de fiche, classe, puis formule monstre.
 *
 * @description
 * Le dé affiché sur la fiche Full sert aussi aux dés de vie de séance.
 *
 * @example
 * resolveCreatureLifeDie({ lifeDice: "1d10", breedLifeDice: "1d8" }) // "1d10"
 */

const CLASS_SIDES = [6, 8, 10, 12];

/**
 * @param {unknown} raw
 * @returns {string|null}
 */
export function normalizeClassDie(raw) {
    if (raw == null) return null;
    const trimmed = String(raw).trim().toLowerCase();
    if (!trimmed) return null;
    const match = /^(?:(\d*)d)?(\d+)$/.exec(trimmed);
    if (!match) return null;
    const sides = Number(match[2]);
    if (!CLASS_SIDES.includes(sides)) return null;
    return `1d${sides}`;
}

/**
 * @param {unknown} formula
 * @returns {string|null}
 */
export function extractDieFromFormula(formula) {
    if (formula == null) return null;
    const trimmed = String(formula).trim();
    if (!trimmed) return null;
    const match = /(?:\d*)d(\d+)/i.exec(trimmed);
    if (!match) return null;
    const sides = Number(match[1]);
    if (!Number.isFinite(sides) || sides < 2) return null;
    return `1d${sides}`;
}

/**
 * @param {{
 *   lifeDice?: unknown,
 *   breedLifeDice?: unknown,
 *   lifeFormula?: unknown,
 * }} sources
 * @returns {string|null}
 */
export function resolveCreatureLifeDie(sources = {}) {
    const fromOverride = normalizeClassDie(sources.lifeDice);
    if (fromOverride) return fromOverride;
    const overrideTrim = sources.lifeDice == null ? "" : String(sources.lifeDice).trim();
    if (overrideTrim) return overrideTrim;

    const fromBreed = normalizeClassDie(sources.breedLifeDice);
    if (fromBreed) return fromBreed;
    const breedTrim = sources.breedLifeDice == null ? "" : String(sources.breedLifeDice).trim();
    if (breedTrim) return breedTrim;

    const fromFormula = extractDieFromFormula(sources.lifeFormula);
    if (fromFormula) return fromFormula;
    const formulaTrim = sources.lifeFormula == null ? "" : String(sources.lifeFormula).trim();
    return formulaTrim || null;
}

/**
 * Libellé court pour l’en-tête (`d8`).
 *
 * @param {unknown} die
 * @returns {string}
 */
export function formatLifeDieLabel(die) {
    const normalized = normalizeClassDie(die) || extractDieFromFormula(die);
    if (normalized) return normalized.replace(/^1/, "");
    const text = die == null ? "" : String(die).trim();
    return text;
}

/**
 * Recopie le dé renvoyé par le calculateur sur l’entité affichée (modal catalogue).
 *
 * @param {object|null|undefined} entity
 * @param {{ life_dice?: unknown, life_dice_total?: unknown, life_formula?: unknown }|null|undefined} payload
 * @returns {void}
 * @example
 * applyLifeDiceToEntity(npc, { life_dice: "1d10", life_dice_total: 22 })
 */
export function applyLifeDiceToEntity(entity, payload) {
    if (!entity || !payload) return;
    const root = entity._data && typeof entity._data === "object" ? entity._data : entity;
    if (payload.life_formula !== undefined) {
        root.life_formula = payload.life_formula;
    }
    const nested = root.creature;
    const creature = nested?._data && typeof nested._data === "object" ? nested._data : nested;
    if (!creature || typeof creature !== "object") return;
    if (payload.life_dice !== undefined) creature.life_dice = payload.life_dice;
    if (payload.life_dice_total !== undefined) creature.life_dice_total = payload.life_dice_total;
}
