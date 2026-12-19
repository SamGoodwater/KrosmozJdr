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
 * Une offre de palier reste visible si elle est commune, ou si elle appartient au style choisi.
 * Sans style, le menu garde l’union des styles pour ne pas bloquer une fiche encore ouverte.
 *
 * @param {object|null|undefined} offer
 * @param {string} styleSlug
 * @returns {boolean}
 * @example offerMatchesStyle({ id: 2, style: "ombre" }, "ombre") // true
 */
export function offerMatchesStyle(offer, styleSlug) {
    const offerStyle = offer && typeof offer.style === "string" ? offer.style.trim() : "";
    if (!offerStyle) return true;
    if (!styleSlug) return true;
    return offerStyle === styleSlug;
}

/**
 * Retire des choix de palier ce qui n’appartient plus au style.
 *
 * @param {Record<string, object>} levels
 * @param {object|null|undefined} specialization
 * @param {string} styleSlug
 * @returns {Record<string, object>}
 */
export function pruneCareerLevelsForStyle(levels, specialization, styleSlug) {
    if (!levels || typeof levels !== "object" || !styleSlug || !specialization?.levels) {
        return levels;
    }
    for (const level of NPC_CAREER_SPEC_LEVELS) {
        const key = String(level);
        const row = levels[key];
        const offer = specialization.levels[level] || specialization.levels[key];
        if (!row || typeof row !== "object" || !offer || typeof offer !== "object") continue;
        row.capabilities = filterIdsForStyle(row.capabilities, offer.capabilities, styleSlug);
        row.aptitudes = filterIdsForStyle(row.aptitudes, offer.aptitudes, styleSlug);
        const allowedSkills = poolForStyle(offer.skills, offer.style_skills, styleSlug);
        if (allowedSkills.length) {
            row.skills = (row.skills || []).filter((column) => allowedSkills.includes(column));
            row.expertises = (row.expertises || []).filter((column) => allowedSkills.includes(column));
        }
        for (const kind of ["tools", "instruments", "games", "jobs"]) {
            const allowed = poolForStyle(offer[kind], offer[`style_${kind}`], styleSlug);
            if (allowed.length) {
                row[kind] = (row[kind] || []).filter((label) => allowed.includes(label));
            }
        }
        const allowedSaves = savePoolForStyle(offer, styleSlug);
        if (allowedSaves.length && Array.isArray(row.saves)) {
            row.saves = row.saves.filter((column) => allowedSaves.includes(column));
        }
    }
    return levels;
}

/**
 * @param {unknown} ids
 * @param {unknown} offers
 * @param {string} styleSlug
 * @returns {number[]}
 */
function filterIdsForStyle(ids, offers, styleSlug) {
    const allowed = new Set();
    let known = false;
    for (const offer of Array.isArray(offers) ? offers : []) {
        const id = Number(offer?.id);
        if (!Number.isFinite(id) || id <= 0) continue;
        known = true;
        if (!offerMatchesStyle(offer, styleSlug)) continue;
        allowed.add(id);
    }
    const list = Array.isArray(ids) ? ids.map(Number).filter((id) => id > 0) : [];
    if (!known) return list;
    return list.filter((id) => allowed.has(id));
}

/**
 * @param {unknown} base
 * @param {unknown} byStyle
 * @param {string} styleSlug
 * @returns {string[]}
 */
function poolForStyle(base, byStyle, styleSlug) {
    const pool = Array.isArray(base) ? [...base] : [];
    const extra = byStyle && typeof byStyle === "object" ? byStyle[styleSlug] : null;
    if (Array.isArray(extra)) pool.push(...extra);
    return [...new Set(pool.filter((item) => typeof item === "string" && item !== ""))];
}

/**
 * @param {object} offer
 * @param {string} styleSlug
 * @returns {string[]}
 */
function savePoolForStyle(offer, styleSlug) {
    const pool = [];
    if (typeof offer.save === "string" && offer.save) pool.push(offer.save);
    const extra = offer.style_saves && typeof offer.style_saves === "object"
        ? offer.style_saves[styleSlug]
        : null;
    if (typeof extra === "string" && extra) pool.push(extra);
    return [...new Set(pool)];
}

/**
 * Copie les niveaux de carrière dans un objet simple (pas un tableau).
 * PHP encode une carrière vide en `"levels": []`, ce qui casserait `ensure` et le payload.
 *
 * @param {object|null|undefined} career
 * @returns {{ levels: Record<string, object> }}
 * @example emptyCareer({ levels: [] }).levels // {}
 */
export function emptyCareer(career) {
    const raw = career && typeof career === "object" ? career.levels : null;
    /** @type {Record<string, object>} */
    const levels = {};
    if (raw && typeof raw === "object") {
        for (const [key, row] of Object.entries(raw)) {
            if (!row || typeof row !== "object" || Array.isArray(row)) continue;
            levels[key] = JSON.parse(JSON.stringify(row));
        }
    }
    return { levels };
}
