/**
 * Store Pinia — fenêtre des raccourcis du site.
 */
import { defineStore } from "pinia";

export const useSiteShortcutsUiStore = defineStore("siteShortcutsUi", {
    state: () => ({
        isOpen: false,
    }),
    actions: {
        open() {
            this.isOpen = true;
        },
        close() {
            this.isOpen = false;
        },
    },
});
