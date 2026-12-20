/**
 * Tranche de carrière lue au niveau affiché, sans réécrire la fiche stockée.
 *
 * @description
 * `career_sheet.presented` contient tous les paliers. L’aperçu de niveau
 * (sélecteur, Personnalisé, fourchette) relit extras, langues, traits et
 * slots à ce niveau. Les ajouts manuels hors carrière restent visibles.
 *
 * @example
 * careerRowsAtPlayLevel([{ id: 1, acquired_level: 6 }], 4) // []
 */

import { careerRowsAtLevel } from "@/Utils/entity/npcCareer";

/**
 * @param {unknown} value
 * @returns {number}
 */
export function playLevelNumber(value) {
    const n = Number(value);
    if (!Number.isFinite(n) || n <= 0) return 1;
    return Math.max(1, Math.min(20, Math.trunc(n)));
}

/**
 * @param {Array<object>|null|undefined} rows
 * @param {number|string|null} level
 * @returns {Array<object>}
 */
export function careerRowsAtPlayLevel(rows, level) {
    return careerRowsAtLevel(rows, playLevelNumber(level));
}

/**
 * Recalcule le drapeau « pas encore atteint » des slots de langue et de métier.
 *
 * @param {object|null|undefined} masteries
 * @param {number|string|null} level
 * @returns {object}
 *
 * @example
 * careerMasterySlotsAtLevel({ language_slots: [{ level: 6 }] }, 4).language_slots[0].future // true
 */
export function careerMasterySlotsAtLevel(masteries, level) {
    const current = playLevelNumber(level);
    const source = masteries && typeof masteries === "object" ? masteries : {};
    const mapSlot = (slot) => ({
        ...slot,
        future: Number(slot?.level ?? 0) > current,
    });
    return {
        ...source,
        language_slots: (Array.isArray(source.language_slots) ? source.language_slots : []).map(mapSlot),
        job_slots: (Array.isArray(source.job_slots) ? source.job_slots : []).map(mapSlot),
    };
}

/**
 * @param {object} item
 * @returns {number|null}
 */
function itemId(item) {
    const id = Number(item?.id ?? item?._data?.id);
    return Number.isFinite(id) && id > 0 ? id : null;
}

/**
 * Fusionne les langues ou traits de carrière du niveau lu avec les ajouts manuels.
 *
 * @param {Array<object>} linked
 * @param {Array<object>} presented
 * @param {number|string|null} level
 * @returns {Array<object>}
 *
 * @example
 * mergeCareerLinkedItems([{ id: 1, name: "Commun" }], [{ id: 2, name: "Brâkmarien", acquired_level: 6 }], 6)
 */
export function mergeCareerLinkedItems(linked, presented, level) {
    const linkedList = Array.isArray(linked) ? linked : [];
    const presentedList = Array.isArray(presented) ? presented : [];
    const careerIds = new Set(presentedList.map((row) => itemId(row)).filter((id) => id != null));
    const byId = new Map();
    for (const item of linkedList) {
        const id = itemId(item);
        if (id != null) byId.set(id, item);
    }

    const out = [];
    const seen = new Set();
    for (const row of careerRowsAtPlayLevel(presentedList, level)) {
        const id = itemId(row);
        if (id == null || seen.has(id)) continue;
        seen.add(id);
        out.push(byId.get(id) || { id, name: row.name || `#${id}` });
    }
    for (const item of linkedList) {
        const id = itemId(item);
        if (id == null || careerIds.has(id) || seen.has(id)) continue;
        seen.add(id);
        out.push(item);
    }
    return out;
}
