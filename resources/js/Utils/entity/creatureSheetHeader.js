/**
 * En-tête condensé de la fiche Full créature.
 *
 * @description
 * L’historique se replie dès qu’il dépasse la hauteur d’aperçu.
 *
 * @see docs/frontend/entity-views/README.md
 */

/** Hauteur d’aperçu de l’historique, en pixels. */
export const CREATURE_HISTORY_COLLAPSED_PX = 72;

/**
 * L’historique dépasse l’aperçu et doit proposer un repli.
 *
 * @description
 * Un léger dépassement (4 px) est ignoré pour éviter un repli trop nerveux.
 *
 * @param {unknown} scrollHeight - Hauteur réelle du contenu.
 * @param {number} [collapsedPx=72] - Hauteur d’aperçu.
 * @returns {boolean}
 *
 * @example
 * creatureHistoryNeedsCollapse(120) // true
 */
export function creatureHistoryNeedsCollapse(scrollHeight, collapsedPx = CREATURE_HISTORY_COLLAPSED_PX) {
    const height = Number(scrollHeight);
    const limit = Number(collapsedPx);
    if (!Number.isFinite(height) || !Number.isFinite(limit) || limit <= 0) return false;
    return height > limit + 4;
}

/**
 * Affiche « - » à la place d’une valeur indéterminée.
 *
 * @description
 * Les fiches PNJ stockent parfois « Indéterminé » pour l’âge, le poids ou la taille.
 *
 * @param {unknown} value - Valeur brute.
 * @returns {string}
 *
 * @example
 * creatureHeaderUnknownToDash("Indéterminé") // "-"
 */
export function creatureHeaderUnknownToDash(value) {
    const text = String(value ?? "").trim();
    if (!text) return "";
    if (/^indéterminé(e)?$/i.test(text)) return "-";
    return text;
}
