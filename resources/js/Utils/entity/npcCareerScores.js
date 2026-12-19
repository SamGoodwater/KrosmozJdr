/**
 * Scores de carrière par niveau, alignés sur {@link NpcCareerResolver} côté PHP.
 *
 * @example scoresByLevel({ levels: { 1: { scores: { strong: 10 } } } })[1].strong.value
 */

export const NPC_CAREER_ABILITIES = Object.freeze([
    "strong",
    "intel",
    "agi",
    "chance",
    "sagesse",
    "vitality",
]);

/**
 * @param {object|null|undefined} career
 * @returns {Record<number, Record<string, { value: number, forced: boolean }>>}
 */
export function scoresByLevel(career) {
    const points = Object.fromEntries(NPC_CAREER_ABILITIES.map((ability) => [ability, 8]));
    const bonus = Object.fromEntries(NPC_CAREER_ABILITIES.map((ability) => [ability, 0]));
    const forced = Object.fromEntries(NPC_CAREER_ABILITIES.map((ability) => [ability, null]));
    const levels = career && typeof career === "object" && career.levels ? career.levels : {};
    /** @type {Record<number, Record<string, { value: number, forced: boolean }>>} */
    const out = {};

    for (let level = 1; level <= 20; level += 1) {
        const row = levels[level] || levels[String(level)] || {};
        applyPoints(level, row, points);
        applyStats(row, bonus, forced);
        out[level] = scoreValues(points, bonus, forced);
    }

    return out;
}

/**
 * Plus haut niveau décrit par le champ niveau (5 → 5, 1|7 → 7, liste → max).
 *
 * @param {unknown} raw
 * @param {(value: unknown, max?: number) => number[]|null} expand
 * @returns {number}
 */
export function maxDescribedLevel(raw, expand) {
    const text = String(raw ?? "").trim();
    if (text === "") return 1;
    if (/^\d+(?:\s*[,;]\s*\d+)+$/.test(text)) {
        const listed = text.split(/[,;]/).map((part) => Number(part.trim())).filter((n) => Number.isFinite(n));
        if (listed.length) {
            return Math.min(20, Math.max(...listed));
        }
    }
    const domain = typeof expand === "function" ? expand(text, 20) : null;
    if (Array.isArray(domain) && domain.length) {
        return Math.min(20, Math.max(...domain.map(Number).filter((n) => Number.isFinite(n))));
    }
    const n = Number(text);
    if (Number.isFinite(n)) {
        return Math.min(20, Math.max(1, Math.round(n)));
    }
    return 20;
}

/**
 * @param {number} level
 * @param {object} row
 * @param {Record<string, number>} points
 */
function applyPoints(level, row, points) {
    if (level === 1 && row.scores && typeof row.scores === "object") {
        for (const ability of NPC_CAREER_ABILITIES) {
            if (Object.prototype.hasOwnProperty.call(row.scores, ability)) {
                points[ability] = Number(row.scores[ability]) || 8;
            }
        }
    }
    if (row.ability?.mode === "points" && row.ability.grants) {
        for (const [ability, amount] of Object.entries(row.ability.grants)) {
            if (ability in points) {
                points[ability] += Number(amount) || 0;
            }
        }
    }
}

/**
 * @param {object} row
 * @param {Record<string, number>} bonus
 * @param {Record<string, number|null>} forced
 */
function applyStats(row, bonus, forced) {
    const stats = row.stats && typeof row.stats === "object" ? row.stats : {};
    for (const [ability, stat] of Object.entries(stats)) {
        if (!(ability in bonus) || !stat || typeof stat !== "object") continue;
        if (stat.mode === "forced") {
            forced[ability] = Number(stat.value) || 0;
        } else {
            forced[ability] = null;
            bonus[ability] += Number(stat.value) || 0;
        }
    }
}

/**
 * @param {Record<string, number>} points
 * @param {Record<string, number>} bonus
 * @param {Record<string, number|null>} forced
 */
function scoreValues(points, bonus, forced) {
    /** @type {Record<string, { value: number, forced: boolean }>} */
    const values = {};
    for (const ability of NPC_CAREER_ABILITIES) {
        if (forced[ability] !== null) {
            values[ability] = { value: Number(forced[ability]), forced: true };
        } else {
            values[ability] = { value: points[ability] + bonus[ability], forced: false };
        }
    }
    return values;
}
