/**
 * Libellés numériques pour une ligne de recette (sans suffixe « k » — utiliser KamasAmount).
 *
 * @param {number|null|undefined} unitPrice
 * @param {number} quantity
 * @returns {{ total: number|null, unit: number|null }}
 */
export function itemRecipePriceParts(unitPrice, quantity) {
    const qty = Number(quantity);
    const unit = unitPrice == null || unitPrice === '' ? null : Number(unitPrice);
    if (unit == null || !Number.isFinite(unit) || !(qty > 0)) {
        return { total: null, unit: null };
    }
    const safeUnit = Math.max(0, Math.round(unit));
    const total = Math.max(0, Math.round(safeUnit * Math.floor(qty)));
    return { total, unit: safeUnit };
}

/**
 * @deprecated Préférer {@link itemRecipePriceParts} + KamasAmount.
 * @param {number|null|undefined} unitPrice
 * @param {number} quantity
 * @returns {string}
 */
export function itemRecipePriceLabel(unitPrice, quantity) {
    const parts = itemRecipePriceParts(unitPrice, quantity);
    if (parts.total == null) return '—';
    const fmt = (n) => n.toLocaleString('fr-FR');
    return `${fmt(parts.total)} · ${fmt(parts.unit)} / u.`;
}
