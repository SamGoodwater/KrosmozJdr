/**
 * Types qui peuvent vivre dans Mon grimoire (fiches privées).
 *
 * @example
 * isLibraryEntityType('spells') // true
 */

const LIBRARY_ENTITY_TYPES = new Set([
    "npcs",
    "monsters",
    "items",
    "panoplies",
    "capabilities",
    "spells",
    "conditions",
    "consumables",
]);

const LIBRARY_TYPE_LABELS = {
    npcs: "PNJ",
    monsters: "Monstres",
    items: "Équipements",
    panoplies: "Panoplies",
    capabilities: "Capacités",
    spells: "Sorts",
    conditions: "États",
    consumables: "Consommables",
};

/**
 * @param {string} entityType
 * @returns {string}
 */
export function normalizeLibraryEntityType(entityType) {
    const raw = String(entityType || "").trim();
    const map = {
        npc: "npcs",
        monster: "monsters",
        item: "items",
        panoply: "panoplies",
        capability: "capabilities",
        spell: "spells",
        condition: "conditions",
        consumable: "consumables",
    };
    return map[raw] || raw;
}

/**
 * @param {string} entityType
 * @returns {boolean}
 */
export function isLibraryEntityType(entityType) {
    return LIBRARY_ENTITY_TYPES.has(normalizeLibraryEntityType(entityType));
}

/**
 * @returns {string[]}
 */
export function libraryEntityTypeKeys() {
    return [...LIBRARY_ENTITY_TYPES];
}

/**
 * @param {string} entityType
 * @returns {string}
 */
export function libraryEntityTypeLabel(entityType) {
    const key = normalizeLibraryEntityType(entityType);
    return LIBRARY_TYPE_LABELS[key] || key;
}

/**
 * Lit `is_public` sur une fiche (modèle ou payload).
 *
 * @param {unknown} entity
 * @returns {boolean}
 */
export function entityIsPublic(entity) {
    const raw = entity && typeof entity === "object"
        ? (entity._data && typeof entity._data === "object" ? { ...entity._data, ...entity } : entity)
        : null;
    if (!raw) return true;
    if (raw.is_public === false || raw.is_public === 0 || raw.is_public === "0") {
        return false;
    }
    return true;
}
