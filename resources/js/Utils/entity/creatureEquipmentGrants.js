/**
 * Effets hors caractéristiques accordés par les pièces équipées.
 *
 * Les totaux numériques restent dans `characteristicRuntime.items.aggregated`.
 * Ici : traits, capacités, sorts, textes et degrés (`items.bonus_entries`).
 *
 * @example
 * collectEquipmentGrants([{ name: "Anneau", pivot: { equipped: true }, bonus_entries: [{ type: "text", text: "Immunisé" }] }]);
 */

import { hydrateBonusEntries } from "@/Utils/entity/itemBonusEntries";
import { isItemEquipped } from "@/Utils/entity/creatureEquipmentSlots";
import { parsePanoplyBonus } from "@/Utils/entity/panoplyBonus";

const GRANT_TYPES = Object.freeze(["trait", "capability", "spell", "text", "degree"]);

const GRANT_TYPE_LABELS = Object.freeze({
    trait: "Trait",
    capability: "Capacité",
    spell: "Sort",
    text: "Effet",
    degree: "Effet particulier",
});

/**
 * @param {object} item
 * @returns {Record<string, unknown>}
 */
function itemRaw(item) {
    if (item?._data && typeof item._data === "object") {
        return { ...item._data, ...item };
    }
    return item && typeof item === "object" ? item : {};
}

/**
 * @param {object} entry
 * @param {string} sourceName
 * @returns {string}
 */
function grantKey(entry, sourceName) {
    if (entry.type === "text") return `text:${entry.text}`;
    if (entry.type === "degree") return `degree:${entry.degree_id}:${sourceName}`;
    return `${entry.type}:${entry.entity_id}`;
}

/**
 * Liste unique des effets non numériques des pièces portées.
 *
 * @param {Array<object>} items
 * @returns {Array<{ key: string, type: string, typeLabel: string, label: string, sourceName: string, entityId: number|null, entityType: string|null, text: string|null, condition: string|null, comment: string|null }>}
 */
export function collectEquipmentGrants(items) {
    if (!Array.isArray(items)) return [];
    const grants = [];
    const seen = new Set();

    for (const item of items) {
        if (!isItemEquipped(item)) continue;
        const raw = itemRaw(item);
        const sourceName = String(raw.name || item?.name || "Équipement");
        const entries = hydrateBonusEntries(raw.bonus_entries, raw.bonus, raw.effect);
        for (const entry of entries) {
            if (!GRANT_TYPES.includes(entry.type)) continue;
            const key = grantKey(entry, sourceName);
            if (seen.has(key)) continue;
            seen.add(key);

            if (entry.type === "text") {
                grants.push({
                    key,
                    type: "text",
                    typeLabel: GRANT_TYPE_LABELS.text,
                    label: String(entry.text),
                    sourceName,
                    entityId: null,
                    entityType: null,
                    text: String(entry.text),
                    condition: entry.condition || null,
                    comment: entry.comment || null,
                });
                continue;
            }

            if (entry.type === "degree") {
                grants.push({
                    key,
                    type: "degree",
                    typeLabel: GRANT_TYPE_LABELS.degree,
                    label: `Effet de ${sourceName}`,
                    sourceName,
                    entityId: null,
                    entityType: null,
                    text: null,
                    condition: entry.condition || null,
                    comment: entry.comment || null,
                });
                continue;
            }

            const entityType =
                entry.type === "trait"
                    ? "creature-traits"
                    : entry.type === "capability"
                      ? "capabilities"
                      : "spells";
            grants.push({
                key,
                type: entry.type,
                typeLabel: GRANT_TYPE_LABELS[entry.type],
                label: String(entry.entity_name || `${GRANT_TYPE_LABELS[entry.type]} #${entry.entity_id}`),
                sourceName,
                entityId: Number(entry.entity_id),
                entityType,
                text: null,
                condition: entry.condition || null,
                comment: entry.comment || null,
            });
        }
    }

    return grants;
}

/**
 * Effets textuels d’une panoplie dont le palier est atteint.
 * Les valeurs numériques restent dans les totaux de caractéristiques.
 *
 * @param {Array<object>} panoplies
 * @param {(panoply: object) => number} wornCountFor
 * @returns {Array<{ key: string, type: string, typeLabel: string, label: string, sourceName: string, entityId: null, entityType: null, text: string, condition: null, comment: null }>}
 *
 * @example
 * collectPanoplyTextGrants([{ name: "Set", bonus: { 2: { note: "Immunisé" } } }], () => 2);
 */
export function collectPanoplyTextGrants(panoplies, wornCountFor) {
    if (!Array.isArray(panoplies) || typeof wornCountFor !== "function") return [];
    const grants = [];
    for (const panoply of panoplies) {
        const worn = Number(wornCountFor(panoply) || 0);
        if (worn < 1) continue;
        const sourceName = String(panoply?.name || panoply?._data?.name || "Panoplie");
        const bonus = panoply?.bonus ?? panoply?._data?.bonus;
        for (const tier of parsePanoplyBonus(bonus)) {
            if (tier.pieceCount > worn) continue;
            for (const row of tier.rows || []) {
                const value = String(row?.value ?? "").trim();
                if (!value || Number.isFinite(Number(value))) continue;
                const key = `panoply-text:${panoply?.id}:${tier.pieceCount}:${row.key}:${value}`;
                grants.push({
                    key,
                    type: "text",
                    typeLabel: GRANT_TYPE_LABELS.text,
                    label: value,
                    sourceName,
                    entityId: null,
                    entityType: null,
                    text: value,
                    condition: null,
                    comment: null,
                });
            }
        }
    }
    return grants;
}
