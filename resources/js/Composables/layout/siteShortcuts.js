/**
 * Raccourcis réellement branchés dans l’application.
 *
 * @description
 * Source de la fenêtre « Raccourcis » du menu Compte. Les listes de catalogue
 * viennent de {@link useTanStackTableKeyboard}.
 */
import {
    TANSTACK_TABLE_KEYBOARD_SHORTCUTS,
    TANSTACK_TABLE_POINTER_SHORTCUTS,
} from "@/Composables/table/useTanStackTableKeyboard";

/**
 * @typedef {{ keys: string, action: string }} SiteShortcutRow
 * @typedef {{ id: string, title: string, note?: string, items: SiteShortcutRow[] }} SiteShortcutGroup
 */

/** @type {readonly SiteShortcutGroup[]} */
export const SITE_SHORTCUT_GROUPS = Object.freeze([
    {
        id: "navigation",
        title: "Navigation",
        items: [
            { keys: "Alt+K", action: "Ouvrir la recherche globale" },
            { keys: "Échap", action: "Fermer la recherche, une fenêtre, un menu ou replier une carte" },
            { keys: "Alt+N", action: "Ouvrir les notifications (la page, sur portable)" },
            { keys: "Alt+Shift+F", action: "Ouvrir ou fermer les favoris" },
            { keys: "Alt+G", action: "Ouvrir ou fermer le menu" },
            { keys: "Alt+H", action: "Afficher ou masquer la barre du haut (hors portable)" },
            { keys: "Alt+J", action: "Ouvrir ou fermer le journal de table" },
            { keys: "Alt+T", action: "Ouvrir le journal et placer le curseur dans la saisie" },
            { keys: "Alt+R", action: "Ouvrir le journal, focus saisie, préfixer `/r `" },
        ],
    },
    {
        id: "catalog",
        title: "Catalogues",
        note: "Le focus est dans le tableau, hors champ de saisie. Ailleurs, Page haut et Page bas font défiler l’écran.",
        items: TANSTACK_TABLE_KEYBOARD_SHORTCUTS,
    },
    {
        id: "catalog-pointer",
        title: "Souris sur un catalogue",
        items: TANSTACK_TABLE_POINTER_SHORTCUTS,
    },
    {
        id: "edit",
        title: "Édition",
        items: [
            { keys: "Ctrl+S ou Cmd+S", action: "Enregistrer la fiche ou la page en cours" },
            { keys: "Ctrl+Z ou Cmd+Z", action: "Réinitialiser le formulaire (hors champ de saisie)" },
            { keys: "Échap", action: "Annuler l’édition" },
            { keys: "Ctrl+Shift+F ou Cmd+Shift+F", action: "Mode focus de l’éditeur de texte" },
            { keys: "Échap", action: "Quitter le mode focus ou le plein écran de l’éditeur" },
        ],
    },
    {
        id: "notifications",
        title: "Liste des notifications",
        note: "Une notification est focalisée, dans la cloche ou sur la page.",
        items: [
            { keys: "↑ / ↓", action: "Notification précédente ou suivante" },
            { keys: "Suppr ou Retour arrière", action: "Supprimer la notification" },
            { keys: "Ctrl+C ou Cmd+C", action: "Copier le message" },
        ],
    },
    {
        id: "norms",
        title: "Catalogue des normes",
        items: [
            { keys: "/", action: "Placer le curseur dans la recherche de la page" },
        ],
    },
]);
