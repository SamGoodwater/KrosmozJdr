/**
 * Store Pinia — métadonnées caractéristiques (API /api/characteristics).
 *
 * @description
 * Chargement unique par session ; fallback sur props Inertia legacy si présentes.
 *
 * @example
 * const store = useCharacteristicsPiniaStore();
 * await store.fetchOnce();
 */
import { defineStore } from "pinia";
import { usePage } from "@inertiajs/vue3";
import axios from "axios";

export const useCharacteristicsPiniaStore = defineStore("characteristics", {
    state: () => ({
        /** @type {Record<string, object>|null} */
        data: null,
        loading: false,
        error: null,
        fetched: false,
    }),

    getters: {
        /**
         * @returns {Record<string, object>}
         */
        characteristics(state) {
            if (state.data && typeof state.data === "object") {
                return state.data;
            }

            try {
                const page = usePage();
                const legacy = page?.props?.characteristics;
                return legacy && typeof legacy === "object" ? legacy : {};
            } catch {
                return {};
            }
        },
    },

    actions: {
        /**
         * Indique si le catalogue imbriqué contient au moins une meta créature.
         *
         * @param {unknown} catalog
         * @returns {boolean}
         */
        isCatalogPopulated(catalog) {
            const byDb = catalog?.creature?.byDbColumn;
            return Boolean(byDb && typeof byDb === "object" && Object.keys(byDb).length > 0);
        },

        /**
         * Charge les métadonnées une fois par session (idempotent).
         *
         * @param {{ force?: boolean }} [opts]
         * @returns {Promise<Record<string, object>>}
         */
        async fetchOnce(opts = {}) {
            const force = Boolean(opts?.force);

            if (!force && this.fetched && this.data && this.isCatalogPopulated(this.data)) {
                return this.data;
            }

            if (this.loading) {
                return new Promise((resolve) => {
                    const stop = this.$subscribe(() => {
                        if (!this.loading) {
                            stop();
                            resolve(this.data ?? {});
                        }
                    });
                });
            }

            if (!force) {
                try {
                    const page = usePage();
                    const legacy = page?.props?.characteristics;
                    if (legacy && typeof legacy === "object" && this.isCatalogPopulated(legacy)) {
                        this.data = legacy;
                        this.fetched = true;

                        return legacy;
                    }
                } catch {
                    // hors contexte Inertia
                }
            }

            this.loading = true;
            this.error = null;

            try {
                const { data } = await axios.get("/api/characteristics");
                this.data = data && typeof data === "object" ? data : {};
                this.fetched = true;

                return this.data;
            } catch (err) {
                this.error = err;
                this.data = {};

                throw err;
            } finally {
                this.loading = false;
            }
        },
    },
});
