/**
 * Emplacements du paperdoll créature (aligné sur `NpcEquipmentSlotValidator`).
 *
 * Monture et familier sont affichés, encore en cours de développement.
 *
 * @example
 * slotForDofusdbTypeId(16); // 'hat'
 * slotCapacity(SLOT_DOFUS); // 6
 */

export const SLOT_AMULET = "amulet";
export const SLOT_RING = "ring";
export const SLOT_BELT = "belt";
export const SLOT_BOOTS = "boots";
export const SLOT_HAT = "hat";
export const SLOT_CAPE = "cape";
export const SLOT_SHIELD = "shield";
export const SLOT_WEAPON = "weapon";
export const SLOT_DOFUS = "dofus";
export const SLOT_MOUNT = "mount";
export const SLOT_PET = "pet";

/** @type {Record<number, string>} */
export const DOFUSDB_TYPE_TO_SLOT = {
    1: SLOT_AMULET,
    9: SLOT_RING,
    10: SLOT_BELT,
    11: SLOT_BOOTS,
    16: SLOT_HAT,
    17: SLOT_CAPE,
    23: SLOT_DOFUS,
    82: SLOT_SHIELD,
    151: SLOT_DOFUS,
    2: SLOT_WEAPON,
    3: SLOT_WEAPON,
    4: SLOT_WEAPON,
    5: SLOT_WEAPON,
    6: SLOT_WEAPON,
    7: SLOT_WEAPON,
    8: SLOT_WEAPON,
    19: SLOT_WEAPON,
    21: SLOT_WEAPON,
    22: SLOT_WEAPON,
    114: SLOT_WEAPON,
    271: SLOT_WEAPON,
};

/** @type {Record<string, string>} */
export const SLOT_LABELS = {
    [SLOT_HAT]: "Chapeau",
    [SLOT_CAPE]: "Cape",
    [SLOT_AMULET]: "Amulette",
    [SLOT_SHIELD]: "Bouclier",
    [SLOT_RING]: "Anneau",
    [SLOT_WEAPON]: "Arme",
    [SLOT_BELT]: "Ceinture",
    [SLOT_BOOTS]: "Bottes",
    [SLOT_DOFUS]: "Dofus",
    [SLOT_MOUNT]: "Monture",
    [SLOT_PET]: "Familier",
};

/**
 * Cases du paperdoll, dans l’ordre d’affichage.
 *
 * @type {Array<{ key: string, slot: string, slotIndex: number, label: string, area: string, emptyIcon: string }>}
 */
export const PAPERDOLL_SLOTS = [
    { key: "hat", slot: SLOT_HAT, slotIndex: 0, label: "Chapeau", area: "hat", emptyIcon: "fa-solid fa-hat-wizard" },
    { key: "cape", slot: SLOT_CAPE, slotIndex: 0, label: "Cape", area: "cape", emptyIcon: "fa-solid fa-shirt" },
    { key: "amulet", slot: SLOT_AMULET, slotIndex: 0, label: "Amulette", area: "amulet", emptyIcon: "fa-solid fa-gem" },
    { key: "shield", slot: SLOT_SHIELD, slotIndex: 0, label: "Bouclier", area: "shield", emptyIcon: "fa-solid fa-shield-halved" },
    { key: "ring-0", slot: SLOT_RING, slotIndex: 0, label: "Anneau", area: "ring0", emptyIcon: "fa-solid fa-ring" },
    { key: "ring-1", slot: SLOT_RING, slotIndex: 1, label: "Anneau", area: "ring1", emptyIcon: "fa-solid fa-ring" },
    { key: "weapon", slot: SLOT_WEAPON, slotIndex: 0, label: "Arme", area: "weapon", emptyIcon: "fa-solid fa-gavel" },
    { key: "belt", slot: SLOT_BELT, slotIndex: 0, label: "Ceinture", area: "belt", emptyIcon: "fa-solid fa-minus" },
    { key: "boots", slot: SLOT_BOOTS, slotIndex: 0, label: "Bottes", area: "boots", emptyIcon: "fa-solid fa-shoe-prints" },
    { key: "pet", slot: SLOT_PET, slotIndex: 0, label: "Familier", area: "pet", emptyIcon: "fa-solid fa-paw" },
    { key: "mount", slot: SLOT_MOUNT, slotIndex: 0, label: "Monture", area: "mount", emptyIcon: "fa-solid fa-horse" },
    { key: "dofus-0", slot: SLOT_DOFUS, slotIndex: 0, label: "Dofus 1", area: "dofus0", emptyIcon: "fa-solid fa-egg" },
    { key: "dofus-1", slot: SLOT_DOFUS, slotIndex: 1, label: "Dofus 2", area: "dofus1", emptyIcon: "fa-solid fa-egg" },
    { key: "dofus-2", slot: SLOT_DOFUS, slotIndex: 2, label: "Dofus 3", area: "dofus2", emptyIcon: "fa-solid fa-egg" },
    { key: "dofus-3", slot: SLOT_DOFUS, slotIndex: 3, label: "Dofus 4", area: "dofus3", emptyIcon: "fa-solid fa-egg" },
    { key: "dofus-4", slot: SLOT_DOFUS, slotIndex: 4, label: "Dofus 5", area: "dofus4", emptyIcon: "fa-solid fa-egg" },
    { key: "dofus-5", slot: SLOT_DOFUS, slotIndex: 5, label: "Dofus 6", area: "dofus5", emptyIcon: "fa-solid fa-egg" },
];

/**
 * Nombre de pièces simultanées pour un emplacement.
 *
 * @param {string} slot
 * @returns {number}
 */
export function slotCapacity(slot) {
    if (slot === SLOT_RING) return 2;
    if (slot === SLOT_DOFUS) return 6;
    return 1;
}

/**
 * Emplacement encore en chantier : visible, non équipable.
 *
 * @param {string|null|undefined} slot
 * @returns {boolean}
 */
export function isPlaceholderSlot(slot) {
    return slot === SLOT_MOUNT || slot === SLOT_PET;
}

/**
 * L’équipement se pose sur un index précis (anneau, Dofus).
 *
 * @param {string|null|undefined} slot
 * @returns {boolean}
 */
export function slotUsesIndex(slot) {
    return slotCapacity(slot) > 1;
}

/**
 * @param {number|string|null|undefined} typeId
 * @returns {string|null}
 */
export function slotForDofusdbTypeId(typeId) {
    const n = Number(typeId);
    if (!Number.isFinite(n)) return null;
    return DOFUSDB_TYPE_TO_SLOT[n] ?? null;
}

/**
 * @param {object} item
 * @returns {string|null}
 */
export function slotForItem(item) {
    const type =
        item?.itemType
        ?? item?._data?.itemType
        ?? item?.item_type
        ?? item?._data?.item_type
        ?? null;
    const typeId = type?.dofusdb_type_id ?? type?.dofusdbTypeId ?? null;
    return slotForDofusdbTypeId(typeId);
}

/**
 * @param {object} item
 * @returns {boolean}
 */
export function isItemEquipped(item) {
    const flag = item?.pivot?.equipped ?? item?._data?.pivot?.equipped;
    if (flag === undefined || flag === null) return true;
    return flag === true || flag === 1 || flag === "1";
}

/**
 * @param {object} item
 * @returns {{ slot: string|null, slotIndex: number }}
 */
export function equippedPlacement(item) {
    const pivot = item?.pivot ?? item?._data?.pivot ?? {};
    const slot = pivot.slot || slotForItem(item);
    const slotIndex = Number(pivot.slot_index ?? 0);
    return {
        slot: slot || null,
        slotIndex: Number.isFinite(slotIndex) ? slotIndex : 0,
    };
}
