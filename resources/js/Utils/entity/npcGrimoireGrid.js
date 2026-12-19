/**
 * Grille Full du grimoire PNJ : classe / spécialisation d’abord, ajouts ensuite.
 *
 * @example
 * npcGrimoireSlots([{ id: 1 }], [{ id: 2 }]).map((row) => row.kind); // ["class", "extra"]
 */

/**
 * @param {Array<object>} granted
 * @param {Array<object>} extras
 * @param {number|string|null} [levelEffective]
 * @param {boolean} [showAllGranted] Affiche aussi les emplacements pas encore atteints.
 * @returns {Array<object>}
 */
export function npcGrimoireSlots(granted, extras, levelEffective = null, showAllGranted = false) {
    const level = Number(levelEffective);
    const reached = (row) => {
        if (!Number.isFinite(level) || level <= 0) return true;
        const acquired = Number(row?.acquired_level ?? row?.character_level ?? 1);
        return !Number.isFinite(acquired) || acquired <= level;
    };
    const grantedRows = (Array.isArray(granted) ? granted : [])
        .filter((row) => showAllGranted || reached(row))
        .map((row) => ({
            ...row,
            kind: row.kind || "class",
            inactive: !reached(row),
        }));
    const extraRows = (Array.isArray(extras) ? extras : []).filter(reached).map((row) => ({
        ...row,
        kind: row.origin === "item" || row.kind === "item" ? "item" : "extra",
        inactive: false,
    }));
    return [...grantedRows, ...extraRows];
}

/**
 * Libellé d’origine d’une tuile du grimoire.
 *
 * @param {object} row
 * @returns {string}
 *
 * @example
 * npcGrimoireOriginLabel({ origin: "addition" }); // "Manuel"
 */
export function npcGrimoireOriginLabel(row) {
    if (row?.origin_label) return String(row.origin_label);
    const origin = String(row?.origin || "");
    if (origin === "specialization" || origin === "signature") return "Spécialisation";
    if (origin === "item") {
        const source = String(row?.origin_source || "").trim();
        return source ? `Équipement · ${source}` : "Équipement";
    }
    if (origin === "addition" || row?.kind === "extra") return "Manuel";
    if (origin === "creature") return "Créature";
    return "Classe";
}

/**
 * Types précochés à l’ouverture du modal d’ajout d’inventaire.
 *
 * @param {string} tab
 * @returns {string[]}
 *
 * @example
 * inventoryPickerInitialTypes("equipment"); // ["items"]
 */
export function inventoryPickerInitialTypes(tab) {
    if (tab === "consumables") return ["consumables"];
    if (tab === "resources") return ["resources"];
    return ["items"];
}

/**
 * États précochés pour ajouter une pièce, un sort ou une capacité au kit.
 * Le MJ voit brouillon, auto et jouable ; archivé et brut restent décochés.
 *
 * @returns {{ state: string[] }}
 *
 * @example
 * kitPickerInitialFilters().state.includes("auto"); // true
 */
export function kitPickerInitialFilters() {
    return { state: ["draft", "auto", "playable"] };
}
