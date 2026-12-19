/**
 * Regroupe les maîtrises d’une créature hors compétences et sauvegardes.
 *
 * @description
 * Langues, traits, outils, instruments, jeux, métiers, catégories libres
 * et notes de maîtrise. Les paliers pas encore atteints restent hors liste
 * d’extras ; les slots de carrière, eux, peuvent anticiper un palier.
 *
 * @example
 * creatureMasteryGroups({
 *   languages: [{ id: 1, name: "Commun" }],
 *   extras: [{ type: "tool", label: "orbe", acquired_level: 3 }],
 *   level: 4,
 * })
 */

import { careerRowsAtLevel } from "@/Utils/entity/npcCareer";

/** @type {ReadonlyArray<{ key: string, title: string, extraType?: string }>} */
export const CREATURE_MASTERY_SECTIONS = Object.freeze([
    { key: "languages", title: "Langues" },
    { key: "traits", title: "Traits" },
    { key: "tools", title: "Outils", extraType: "tool" },
    { key: "instruments", title: "Instruments", extraType: "instrument" },
    { key: "games", title: "Jeux", extraType: "game" },
    { key: "jobs", title: "Métiers", extraType: "job" },
    { key: "notes", title: "Notes" },
]);

export const JOB_LIMIT = 6;

/**
 * @param {unknown} value
 * @returns {Array<object>}
 */
function listOf(value) {
    return Array.isArray(value) ? value : [];
}

/**
 * @param {object} item
 * @returns {string}
 */
export function masteryItemName(item) {
    return String(item?.name || item?._data?.name || item?.label || item?.text || "").trim();
}

/**
 * @param {Array<object>} items
 * @returns {Array<object>}
 */
function uniqueNamed(items) {
    const seen = new Set();
    const out = [];
    for (const item of items) {
        const name = masteryItemName(item);
        if (!name) continue;
        const key = item?.id != null
            ? `id:${item.id}`
            : `name:${name.toLowerCase()}|${String(item?.text || "").toLowerCase()}|${String(item?.category || "").toLowerCase()}`;
        if (seen.has(key)) continue;
        seen.add(key);
        out.push(item);
    }
    return out;
}

/**
 * @param {{
 *   languages?: Array<object>,
 *   traits?: Array<object>,
 *   extras?: Array<object>,
 *   notes?: Array<object|string>,
 *   languageSlots?: Array<object>,
 *   jobSlots?: Array<object>,
 *   level?: number|string|null,
 *   includeFutureSlots?: boolean,
 * }} input
 * @returns {Array<{ key: string, title: string, items: Array<object>, slots?: Array<object>, overLimit?: boolean }>}
 */
export function creatureMasteryGroups(input = {}) {
    const level = Number(input.level) || 1;
    const extras = careerRowsAtLevel(listOf(input.extras), level);
    const notes = listOf(input.notes)
        .map((note) => (typeof note === "string" ? { label: note } : note))
        .filter((note) => masteryItemName(note));
    const languageSlots = listOf(input.languageSlots).filter((slot) => input.includeFutureSlots || !slot?.future);
    const jobSlots = listOf(input.jobSlots).filter((slot) => input.includeFutureSlots || !slot?.future);

    const buckets = {
        languages: uniqueNamed(listOf(input.languages)),
        traits: uniqueNamed(listOf(input.traits)),
        tools: uniqueNamed(extras.filter((row) => row?.type === "tool")),
        instruments: uniqueNamed(extras.filter((row) => row?.type === "instrument")),
        games: uniqueNamed(extras.filter((row) => row?.type === "game")),
        jobs: uniqueNamed(extras.filter((row) => row?.type === "job")),
        notes: uniqueNamed(notes),
    };

    const customGroups = [];
    const customSeen = new Set();
    for (const row of extras.filter((item) => item?.type === "custom")) {
        const title = String(row.category || "Autre").trim() || "Autre";
        const key = `custom:${title.toLowerCase()}`;
        if (!customSeen.has(key)) {
            customSeen.add(key);
            customGroups.push({ key, title, items: [] });
        }
        customGroups.find((group) => group.key === key)?.items.push(row);
    }

    const groups = CREATURE_MASTERY_SECTIONS
        .map((section) => {
            const items = buckets[section.key] || [];
            const slots = section.key === "languages"
                ? languageSlots
                : section.key === "jobs"
                    ? jobSlots
                    : [];
            return {
                key: section.key,
                title: section.title,
                items,
                slots,
                overLimit: section.key === "jobs" && items.length > JOB_LIMIT,
            };
        })
        .filter((section) => section.items.length > 0 || section.slots.length > 0);

    return [...groups, ...customGroups.filter((group) => group.items.length > 0)];
}

/**
 * Métiers déjà pris, pour marquer le dépassement de la limite.
 *
 * @param {Array<object>} extras
 * @param {Array<object>} jobSlots
 * @param {number} limit
 * @returns {boolean}
 */
export function jobsExceedLimit(extras = [], jobSlots = [], limit = JOB_LIMIT) {
    const names = new Set();
    for (const row of listOf(extras)) {
        if (row?.type === "job" && masteryItemName(row)) {
            names.add(masteryItemName(row).toLowerCase());
        }
    }
    for (const slot of listOf(jobSlots)) {
        if (slot?.name) names.add(String(slot.name).toLowerCase());
    }
    return names.size > limit;
}
