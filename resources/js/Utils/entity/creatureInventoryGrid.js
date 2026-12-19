/**
 * Grille d’inventaire créature : colonnes fixes, cases jusqu’au bas du paperdoll.
 *
 * @example
 * inventoryFilledCellCount(2, 8, 9); // 72
 */

export const INVENTORY_COLS = 8;
export const INVENTORY_CELL_REM = 2.25;
export const INVENTORY_GAP_REM = 0.2;
export const INVENTORY_FALLBACK_ROWS = 8;

/**
 * Nombre total de cases (objets + vides) pour une grille rectangulaire.
 *
 * @param {number} itemCount
 * @param {number} [cols]
 * @param {number} [minRows]
 * @returns {number}
 *
 * @example
 * inventoryFilledCellCount(2, 8, 9); // 72
 */
export function inventoryFilledCellCount(itemCount, cols = INVENTORY_COLS, minRows = INVENTORY_FALLBACK_ROWS) {
    const safeCols = Math.max(1, Number(cols) || INVENTORY_COLS);
    const n = Math.max(0, Number(itemCount) || 0);
    const rowsForItems = Math.ceil(Math.max(n, 1) / safeCols);
    const rows = Math.max(Number(minRows) || 1, rowsForItems, 1);
    return rows * safeCols;
}

/**
 * Nombre de rangées pour coller à une hauteur disponible.
 *
 * @param {number} availablePx
 * @param {number} [rootFontPx]
 * @returns {number}
 *
 * @example
 * inventoryRowsForHeight(392, 16); // 10
 */
export function inventoryRowsForHeight(availablePx, rootFontPx = 16) {
    const rem = Number(rootFontPx) > 0 ? Number(rootFontPx) : 16;
    const pitch = (INVENTORY_CELL_REM + INVENTORY_GAP_REM) * rem;
    if (!(availablePx > 0) || !(pitch > 0)) return INVENTORY_FALLBACK_ROWS;
    return Math.max(1, Math.ceil(availablePx / pitch));
}
