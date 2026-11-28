/**
 * Raccourci global des favoris : Alt+Shift+F.
 *
 * @description
 * Alt+F ouvre le menu de Chrome et d’Edge. Ctrl+Shift+F est le mode focus
 * de l’éditeur. Alt+Shift+F garde la lettre F sans les recouvrir.
 */

/**
 * @param {KeyboardEvent|null|undefined} event
 * @returns {boolean}
 * @example
 * matchesFavoritesShortcut({ key: "f", code: "KeyF", altKey: true, shiftKey: true, ctrlKey: false, metaKey: false, repeat: false });
 */
export function matchesFavoritesShortcut(event) {
    if (!event || event.repeat) {
        return false;
    }
    if (!event.altKey || !event.shiftKey || event.ctrlKey || event.metaKey) {
        return false;
    }
    const key = String(event.key || "").toLowerCase();
    return key === "f" || event.code === "KeyF";
}
