/**
 * Store Pinia — pile de surfaces entité (affichage / édition en modal).
 *
 * @description
 * Monté via {@link EntitySurfaceHost} dans le layout Main (persistant).
 * - Minimal / Line : `openView` / `openEdit` empilent.
 * - Modal affichage → Éditer : `replaceTopWithEdit`.
 * - Modal édition → Agrandir : `expandTopEditToPage`.
 */
import { defineStore } from "pinia";
import { router } from "@inertiajs/vue3";
import { normalizeEntityType } from "@/Entities/entity-registry";
import { resolveEntityEditHref } from "@/Utils/entity/resolveEntityEditHref";
import { pagePropsForEntityEmbed } from "@/Utils/entity/fetchInertiaPage";
import { usesCreatureSheetInlineEdit } from "@/Utils/entity/creatureSheetIdentity";

let surfaceSeq = 0;

function nextSurfaceId() {
    surfaceSeq += 1;
    return `entity-surface-${surfaceSeq}`;
}

/**
 * @typedef {'view'|'edit'} EntitySurfaceMode
 *
 * @typedef {Object} EntitySurfaceEntry
 * @property {string} id
 * @property {EntitySurfaceMode} mode
 * @property {string} entityType - pluriel normalisé
 * @property {number|string} entityId
 * @property {object|null} entity
 * @property {object} tableMeta
 * @property {boolean} viewLoading
 * @property {string} viewError
 * @property {boolean} editLoading
 * @property {string} editError
 * @property {string|null} editComponent
 * @property {Record<string, unknown>|null} editProps
 * @property {boolean} sheetEditing
 */

export const useEntitySurfaceStore = defineStore("entitySurface", {
    state: () => ({
        /** @type {EntitySurfaceEntry[]} */
        stack: [],
    }),

    getters: {
        /** @returns {EntitySurfaceEntry|null} */
        top(state) {
            return state.stack.length ? state.stack[state.stack.length - 1] : null;
        },
        hasOpen: (state) => state.stack.length > 0,
    },

    actions: {
        /**
         * @param {{ entityType: string, entityId: number|string, entity?: object|null, tableMeta?: object }} payload
         */
        openView(payload) {
            const entityType = normalizeEntityType(payload.entityType);
            const entityId = payload.entityId ?? payload.entity?.id ?? payload.entity?._data?.id;
            if (!entityType || entityId == null || entityId === "") {
                return;
            }
            const sameEntity = (entry) =>
                entry
                && entry.entityType === entityType
                && String(entry.entityId) === String(entityId);

            // Ne pas recouvrir un éditeur déjà ouvert pour la même fiche
            // (sinon le dialog d’affichage passe au-dessus via la top layer).
            const existingEdit = this.stack.find((s) => s.mode === "edit" && sameEntity(s));
            if (existingEdit) {
                if (payload.entity && !existingEdit.entity) {
                    existingEdit.entity = payload.entity;
                }
                return;
            }

            const top = this.top;
            if (top && top.mode === "view" && sameEntity(top)) {
                if (payload.entity && !top.entity) {
                    top.entity = payload.entity;
                }
                return;
            }
            /** @type {EntitySurfaceEntry} */
            const entry = {
                id: nextSurfaceId(),
                mode: "view",
                entityType,
                entityId,
                entity: payload.entity ?? null,
                tableMeta: payload.tableMeta || {},
                viewLoading: false,
                viewError: "",
                editLoading: false,
                editError: "",
                editComponent: null,
                editProps: null,
                sheetEditing: false,
            };
            this.stack.push(entry);
        },

        /**
         * @param {{ entityType: string, entityId: number|string, entity?: object|null, tableMeta?: object }} payload
         */
        openEdit(payload) {
            const entityType = normalizeEntityType(payload.entityType);
            const entityId = payload.entityId ?? payload.entity?.id ?? payload.entity?._data?.id;
            if (!entityType || entityId == null || entityId === "") {
                return;
            }
            const sameEntity = (entry) =>
                entry
                && entry.entityType === entityType
                && String(entry.entityId) === String(entityId);

            const top = this.top;
            if (top && top.mode === "edit" && sameEntity(top)) {
                return;
            }

            // PNJ / monstre : rester sur la fiche Full, avec les champs.
            if (usesCreatureSheetInlineEdit(entityType)) {
                if (top && top.mode === "view" && sameEntity(top)) {
                    if (payload.entity) {
                        top.entity = payload.entity;
                    }
                    if (payload.tableMeta) {
                        top.tableMeta = payload.tableMeta;
                    }
                    top.sheetEditing = true;
                    return;
                }
                this.stack = this.stack.filter((s) => !(s.mode === "view" && sameEntity(s)));
                this.openView({
                    entityType,
                    entityId,
                    entity: payload.entity ?? null,
                    tableMeta: payload.tableMeta || {},
                });
                if (this.top) {
                    this.top.sheetEditing = true;
                }
                return;
            }

            // Affichage de la même fiche au sommet → remplacer (pas empiler sous/dessus).
            if (top && top.mode === "view" && sameEntity(top)) {
                if (payload.entity) {
                    top.entity = payload.entity;
                }
                if (payload.tableMeta) {
                    top.tableMeta = payload.tableMeta;
                }
                this.replaceTopWithEdit();
                return;
            }

            // Retirer tout affichage de cette fiche encore dans la pile.
            this.stack = this.stack.filter((s) => !(s.mode === "view" && sameEntity(s)));

            if (this.top && this.top.mode === "edit" && sameEntity(this.top)) {
                return;
            }

            /** @type {EntitySurfaceEntry} */
            const entry = {
                id: nextSurfaceId(),
                mode: "edit",
                entityType,
                entityId,
                entity: payload.entity ?? null,
                tableMeta: payload.tableMeta || {},
                editLoading: true,
                editError: "",
                editComponent: null,
                editProps: null,
                sheetEditing: false,
            };
            this.stack.push(entry);
        },

        /** Transforme le sommet (affichage) en édition. */
        replaceTopWithEdit() {
            const top = this.top;
            if (!top) {
                return;
            }
            if (usesCreatureSheetInlineEdit(top.entityType) && top.mode === "view") {
                top.sheetEditing = true;
                return;
            }
            if (top.mode === "edit" && top.editLoading) {
                return;
            }
            top.mode = "edit";
            top.editLoading = true;
            top.editError = "";
            top.editComponent = null;
            top.editProps = null;
        },

        /**
         * @param {string} surfaceId
         * @param {{ component: string, props: Record<string, unknown> }} page
         */
        setEditPage(surfaceId, page) {
            const entry = this.stack.find((s) => s.id === surfaceId);
            if (!entry) {
                return;
            }
            entry.editComponent = page.component;
            // Déjà filtré par fetchInertiaPage ; re-filtre si props brutes.
            entry.editProps = pagePropsForEntityEmbed(page.props);
            entry.editLoading = false;
            entry.editError = "";
            if (!entry.entity && page.props) {
                const guess =
                    page.props.spell
                    || page.props.capability
                    || page.props.breed
                    || page.props.monster
                    || page.props.item
                    || page.props.resource
                    || page.props.consumable
                    || page.props.npc
                    || page.props.entity
                    || null;
                if (guess) {
                    entry.entity = guess;
                }
            }
        },

        /**
         * @param {string} surfaceId
         * @param {string} message
         */
        setEditError(surfaceId, message) {
            const entry = this.stack.find((s) => s.id === surfaceId);
            if (!entry) {
                return;
            }
            entry.editLoading = false;
            entry.editError = message || "Impossible de charger l’éditeur.";
        },

        closeTop() {
            if (!this.stack.length) {
                return;
            }
            this.stack.pop();
        },

        /**
         * @param {string} surfaceId
         */
        closeById(surfaceId) {
            const idx = this.stack.findIndex((s) => s.id === surfaceId);
            if (idx >= 0) {
                this.stack.splice(idx, 1);
            }
        },

        closeAll() {
            this.stack = [];
        },

        /** Vide la pile et ouvre la page d’édition Inertia. */
        expandTopEditToPage() {
            const top = this.top;
            if (!top) {
                return;
            }
            const href = resolveEntityEditHref(top.entityType, top.entityId);
            this.closeAll();
            if (href) {
                router.visit(href);
            }
        },
    },
});
