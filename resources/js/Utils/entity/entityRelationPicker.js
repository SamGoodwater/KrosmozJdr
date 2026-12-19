/**
 * Helpers de la bibliothèque d’ajout (`EntityRelationPickerModal`).
 *
 * @description
 * Clés de sélection multi-types, clic / plage / tout sélectionner, icône
 * d’entité pour les pastilles, et intersection des filtres communs.
 *
 * @example
 * pickerRowKey({ pickerEntityType: "items", id: 12 });
 * // "items:12"
 */

import { normalizeEntityType } from "@/Entities/entity-registry";

/** @type {Readonly<Record<string, string>>} */
export const TABLE_TYPE_ICON_KEY = Object.freeze({
    items: "item",
    resources: "resource",
    consumables: "consumable",
    panoplies: "panoply",
    spells: "spell",
    monsters: "monster",
    npcs: "npc",
    breeds: "breed",
    conditions: "condition",
    capabilities: "capability",
    aptitudes: "aptitude",
    specializations: "specialization",
    "creature-traits": "creature-trait",
    languages: "language",
    shops: "shop",
    campaigns: "campaign",
    scenarios: "scenario",
    "resource-types": "resource",
});

/**
 * @param {unknown} raw
 * @returns {string}
 */
export function tableTypeIconKey(raw) {
    const key = String(normalizeEntityType(raw) || raw || "");
    return TABLE_TYPE_ICON_KEY[key] || key;
}

/**
 * @param {object|null|undefined} entity
 * @returns {string}
 */
export function pickerRowKey(entity) {
    const type = String(entity?.pickerEntityType || "");
    const id = Number(entity?.id);
    if (!type || !Number.isFinite(id)) return "";
    return `${type}:${id}`;
}

/**
 * @param {Map<string, object>} draft
 * @param {object} entity
 * @returns {Map<string, object>}
 */
export function togglePickerDraft(draft, entity) {
    const key = pickerRowKey(entity);
    const next = new Map(draft);
    if (!key) return next;
    if (next.has(key)) next.delete(key);
    else next.set(key, entity);
    return next;
}

/**
 * Sélectionne la plage visible entre l’ancre et l’index cliqué.
 *
 * @param {Map<string, object>} draft
 * @param {object[]} rows
 * @param {number} anchorIndex
 * @param {number} index
 * @returns {Map<string, object>}
 */
export function rangeSelectPickerDraft(draft, rows, anchorIndex, index) {
    const next = new Map(draft);
    if (!Array.isArray(rows) || rows.length === 0) return next;
    const start = Math.max(0, Math.min(anchorIndex, index));
    const end = Math.min(rows.length - 1, Math.max(anchorIndex, index));
    for (let i = start; i <= end; i += 1) {
        const entity = rows[i];
        const key = pickerRowKey(entity);
        if (key) next.set(key, entity);
    }
    return next;
}

/**
 * @param {object[]} rows
 * @returns {Map<string, object>}
 */
export function selectAllPickerDraft(rows) {
    const next = new Map();
    for (const entity of Array.isArray(rows) ? rows : []) {
        const key = pickerRowKey(entity);
        if (key) next.set(key, entity);
    }
    return next;
}

/**
 * Colonnes de filtre présentes sur tous les types actifs.
 *
 * @param {Array<Array<object>>} columnLists
 * @returns {object[]}
 */
export function intersectFilterColumns(columnLists) {
    const lists = (Array.isArray(columnLists) ? columnLists : []).filter(
        (list) => Array.isArray(list) && list.length > 0,
    );
    if (lists.length === 0) return [];
    if (lists.length === 1) return lists[0];
    const counts = new Map();
    for (const list of lists) {
        const seen = new Set();
        for (const col of list) {
            const id = String(col?.filter?.id || "");
            if (!id || seen.has(id)) continue;
            seen.add(id);
            counts.set(id, (counts.get(id) || 0) + 1);
        }
    }
    const shared = new Set(
        [...counts.entries()].filter(([, n]) => n === lists.length).map(([id]) => id),
    );
    return lists[0].filter((col) => shared.has(String(col?.filter?.id || "")));
}

/**
 * @param {object[]} columns
 * @returns {object[]}
 */
export function intersectSortableColumns(columnsLists) {
    const lists = (Array.isArray(columnsLists) ? columnsLists : []).filter(
        (list) => Array.isArray(list) && list.length > 0,
    );
    if (lists.length === 0) return [];
    const fieldOf = (col) => String(col?.sort?.field || col?.key || col?.id || "");
    if (lists.length === 1) {
        return lists[0].filter((col) => Boolean(col?.sort?.enabled));
    }
    const counts = new Map();
    for (const list of lists) {
        const seen = new Set();
        for (const col of list) {
            if (!col?.sort?.enabled) continue;
            const field = fieldOf(col);
            if (!field || seen.has(field)) continue;
            seen.add(field);
            counts.set(field, (counts.get(field) || 0) + 1);
        }
    }
    return lists[0].filter((col) => {
        if (!col?.sort?.enabled) return false;
        return counts.get(fieldOf(col)) === lists.length;
    });
}
