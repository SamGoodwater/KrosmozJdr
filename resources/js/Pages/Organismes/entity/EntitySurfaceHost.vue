<script setup>
/**
 * EntitySurfaceHost — pile globale d’affichage / édition d’entités en modal.
 *
 * @description
 * Monté dans le layout Main. Affichage via {@link EntityModal} ; édition via
 * chargement Inertia de la page `Edit` embarquée (`entityEditEmbed`).
 */
import { computed, defineAsyncComponent, provide, reactive, shallowRef, watch } from "vue";
import { entityIsPublic } from "@/Utils/entity/libraryEntityTypes";
import { usePage } from "@inertiajs/vue3";
import Modal from "@/Pages/Molecules/action/Modal.vue";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import EntityModal from "@/Pages/Organismes/entity/EntityModal.vue";
import EntityEditEmbedBridge from "@/Pages/Organismes/entity/EntityEditEmbedBridge.vue";
import { useEntitySurfaceStore } from "@/Composables/store/useEntitySurfaceStore";
import { ENTITY_EDIT_EMBED_KEY } from "@/Composables/entity/useEntityEditEmbed";
import { resolveEntityEditHref } from "@/Utils/entity/resolveEntityEditHref";
import { fetchInertiaPage } from "@/Utils/entity/fetchInertiaPage";
import { loadInertiaPageComponent } from "@/Utils/entity/loadInertiaPageComponent";
import { fetchEntityModelById } from "@/Composables/entity/useEntityTableFetch";
import { usesCreatureSheetInlineEdit } from "@/Utils/entity/creatureSheetIdentity";

const store = useEntitySurfaceStore();
const page = usePage();
provide(
    "libraryParentIsPublic",
    computed(() => {
        const entity = store.top?.entity;
        if (!entity) return true;
        return entityIsPublic(entity);
    }),
);

const stack = computed(() => store.stack);

/** Composants Edit résolus par id de surface (éviter re-fetch au re-render). */
const editComponentById = shallowRef(/** @type {Record<string, object>} */ ({}));

/**
 * @param {string} surfaceId
 */
function embedApiFor(surfaceId) {
    return {
        embeddedInModal: true,
        onCancel: () => store.closeById(surfaceId),
        onSaved: () => {},
        onExpand: () => {
            const entry = store.stack.find((s) => s.id === surfaceId);
            if (!entry) {
                return;
            }
            while (store.top && store.top.id !== surfaceId) {
                store.closeTop();
            }
            store.expandTopEditToPage();
        },
    };
}

const embedState = reactive({
    embeddedInModal: false,
    onCancel: () => {},
    onSaved: () => {},
    onExpand: () => {},
});

watch(
    () => store.top,
    (top) => {
        if (top?.mode === "edit") {
            Object.assign(embedState, embedApiFor(top.id));
        } else {
            embedState.embeddedInModal = false;
            embedState.onCancel = () => {};
            embedState.onSaved = () => {};
            embedState.onExpand = () => {};
        }
    },
    { deep: true, immediate: true },
);

provide(ENTITY_EDIT_EMBED_KEY, embedState);

/**
 * @param {object} entry
 */
async function loadEditForEntry(entry) {
    if (!entry || entry.mode !== "edit") {
        return;
    }
    if (entry.editComponent && editComponentById.value[entry.id]) {
        return;
    }
    const href = resolveEntityEditHref(entry.entityType, entry.entityId);
    if (!href) {
        store.setEditError(entry.id, "Route d’édition introuvable pour cette entité.");
        return;
    }
    try {
        const data = await fetchInertiaPage(href, page.version);
        const component = await loadInertiaPageComponent(data.component);
        editComponentById.value = {
            ...editComponentById.value,
            [entry.id]: defineAsyncComponent(() => Promise.resolve(component)),
        };
        store.setEditPage(entry.id, {
            component: data.component,
            props: data.props || {},
        });
    } catch (e) {
        if (e?.code === "INERTIA_VERSION_MISMATCH") {
            window.location.href = href;
            return;
        }
        store.setEditError(
            entry.id,
            e?.response?.data?.message || e?.message || "Impossible de charger l’éditeur.",
        );
    }
}

/**
 * Charge la fiche si `openView` n’a reçu que le type et l’id.
 *
 * @param {object} entry
 */
async function hydrateView(entry) {
    if (!entry || entry.mode !== "view" || entry.entity || entry.viewLoading) {
        return;
    }
    entry.viewLoading = true;
    entry.viewError = "";
    try {
        const model = await fetchEntityModelById(entry.entityType, entry.entityId);
        const current = store.stack.find((row) => row.id === entry.id);
        if (!current || current.mode !== "view") {
            return;
        }
        if (model) {
            current.entity = model;
        } else {
            current.viewError = "Impossible de charger la fiche.";
        }
    } catch (error) {
        const current = store.stack.find((row) => row.id === entry.id);
        if (current && current.mode === "view") {
            current.viewError = error?.message || "Impossible de charger la fiche.";
        }
    } finally {
        const current = store.stack.find((row) => row.id === entry.id);
        if (current) {
            current.viewLoading = false;
        }
    }
}

watch(
    stack,
    (entries) => {
        for (const entry of entries) {
            if (entry.mode === "view" && !entry.entity && !entry.viewLoading && !entry.viewError) {
                hydrateView(entry);
            }
            if (entry.mode === "edit" && entry.editLoading && !entry.editError) {
                loadEditForEntry(entry);
            }
        }
        const ids = new Set(entries.map((e) => e.id));
        const next = { ...editComponentById.value };
        let changed = false;
        for (const id of Object.keys(next)) {
            if (!ids.has(id)) {
                delete next[id];
                changed = true;
            }
        }
        if (changed) {
            editComponentById.value = next;
        }
    },
    { deep: true, immediate: true },
);

function onViewClose(surfaceId) {
    const entry = store.stack.find((s) => s.id === surfaceId);
    // Ignorer un @close fantôme du dialog d’affichage pendant le switch view→edit
    // (démontage du <dialog> encore ouvert).
    if (!entry || entry.mode !== "view") {
        return;
    }
    store.closeById(surfaceId);
}

function onViewEdit(surfaceId) {
    const entry = store.stack.find((s) => s.id === surfaceId);
    if (!entry || entry.mode === "edit") {
        return;
    }
    while (store.top && store.top.id !== surfaceId) {
        store.closeTop();
    }
    if (usesCreatureSheetInlineEdit(entry.entityType)) {
        entry.sheetEditing = true;
        return;
    }
    store.replaceTopWithEdit();
}

/**
 * @param {string} surfaceId
 */
async function onViewSheetSaved(surfaceId) {
    const entry = store.stack.find((s) => s.id === surfaceId);
    if (!entry || entry.mode !== "view") {
        return;
    }
    entry.sheetEditing = false;
    try {
        const model = await fetchEntityModelById(entry.entityType, entry.entityId);
        const current = store.stack.find((row) => row.id === surfaceId);
        if (current && current.mode === "view" && model) {
            current.entity = model;
        }
    } catch {
        // La fiche reste ouverte ; un rechargement manuel reste possible.
    }
}

/**
 * @param {string} surfaceId
 */
function onViewSheetCancel(surfaceId) {
    const entry = store.stack.find((s) => s.id === surfaceId);
    if (entry && entry.mode === "view") {
        entry.sheetEditing = false;
    }
}

function onViewExpand(surfaceId) {
    store.closeById(surfaceId);
}

function entityLabel(entry) {
    const e = entry?.entity;
    if (!e) {
        return "Entité";
    }
    return e.name || e.title || e._data?.name || e._data?.title || "Entité";
}
</script>

<template>
    <template v-for="(entry, index) in stack" :key="entry.id">
        <!-- Affichage -->
        <EntityModal
            v-if="entry.mode === 'view' && entry.entity"
            :entity="entry.entity"
            :entity-type="entry.entityType"
            view="full"
            :open="true"
            :use-stored-format="false"
            :table-meta="entry.tableMeta"
            :sheet-editing="Boolean(entry.sheetEditing)"
            @close="onViewClose(entry.id)"
            @edit="onViewEdit(entry.id)"
            @expand="onViewExpand(entry.id)"
            @sheet-saved="onViewSheetSaved(entry.id)"
            @sheet-cancel="onViewSheetCancel(entry.id)"
            @sheet-deleted="onViewClose(entry.id)"
        />

        <Modal
            v-else-if="entry.mode === 'view'"
            :open="true"
            size="sm"
            placement="middle-center"
            close-on-esc
            @close="store.closeById(entry.id)"
        >
            <p v-if="entry.viewError" class="text-sm text-error">{{ entry.viewError }}</p>
            <p v-else class="text-sm text-base-content/70">Chargement de la fiche…</p>
        </Modal>

        <!-- Édition -->
        <Modal
            v-else-if="entry.mode === 'edit'"
            :open="true"
            size="full"
            placement="middle-center"
            close-on-esc
            :close-on-outside-click="false"
            :draggable="false"
            :style="{ zIndex: 80 + index }"
            @close="store.closeById(entry.id)"
        >
            <template #header>
                <div class="flex flex-wrap items-center justify-between gap-2 pr-8">
                    <h3 class="text-xl font-bold text-primary-100">
                        Modifier
                        <span class="text-base font-semibold text-base-content/80">
                            : {{ entityLabel(entry) }}
                        </span>
                    </h3>
                    <div class="flex min-w-0 flex-1 items-center justify-end gap-2">
                        <div
                            v-if="store.top?.id === entry.id"
                            id="entity-edit-modal-tools"
                            class="min-w-0 flex-1"
                        />
                        <Btn
                            color="primary"
                            variant="ghost"
                            size="sm"
                            type="button"
                            @click="embedApiFor(entry.id).onExpand()"
                        >
                            <i class="fa-solid fa-expand mr-1" aria-hidden="true" />
                            Agrandir
                        </Btn>
                        <Btn
                            color="neutral"
                            variant="ghost"
                            size="sm"
                            type="button"
                            @click="store.closeById(entry.id)"
                        >
                            Fermer
                        </Btn>
                    </div>
                </div>
            </template>

            <div class="max-h-[min(85vh,920px)] overflow-y-auto pr-1 pb-4 md:pb-6">
                <div
                    v-if="entry.editLoading"
                    class="py-12 text-center text-sm text-base-content/70"
                >
                    Chargement de l’éditeur…
                </div>
                <div
                    v-else-if="entry.editError"
                    class="rounded-lg border border-error/40 bg-error/10 px-4 py-3 text-sm text-error"
                >
                    {{ entry.editError }}
                </div>
                <EntityEditEmbedBridge
                    v-else-if="editComponentById[entry.id] && entry.editProps"
                    :on-cancel="embedApiFor(entry.id).onCancel"
                    :on-saved="embedApiFor(entry.id).onSaved"
                    :on-expand="embedApiFor(entry.id).onExpand"
                >
                    <component
                        :is="editComponentById[entry.id]"
                        v-bind="entry.editProps"
                        :embedded-in-modal="true"
                    />
                </EntityEditEmbedBridge>
            </div>
        </Modal>
    </template>
</template>
