<script setup>
/**
 * Modal de sélection d’entités à lier (filtres bibliothèque + vues texte).
 *
 * @description
 * Remplace les moteurs de recherche inline des fiches d’édition. La liste
 * utilise les mêmes filtres que le catalogue ; un clic ajoute l’entité au
 * pied de page (vue texte). Un clic sur le pied la retire. Valider renvoie
 * le lot sélectionné au parent.
 *
 * @example
 * <EntityRelationPickerModal
 *   :open="open"
 *   entity-type="items"
 *   item-label="objet"
 *   :blacklist="alreadyLinkedIds"
 *   @close="open = false"
 *   @confirm="onPicked"
 * />
 */
import { computed, ref, shallowRef, watch } from "vue";
import Modal from "@/Pages/Molecules/action/Modal.vue";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import InputCore from "@/Pages/Atoms/data-input/InputCore.vue";
import TanStackTableFilters from "@/Pages/Molecules/table/TanStackTableFilters.vue";
import TanStackTablePagination from "@/Pages/Molecules/table/TanStackTablePagination.vue";
import { TableConfig } from "@/Utils/Entity/Configs/TableConfig.js";
import {
    getEntityConfig,
    getEntityResponseAdapter,
    normalizeEntityType,
} from "@/Entities/entity-registry";
import { entityViewPropName } from "@/Composables/entity/useEntityTableFetch";
import { resolveEntityViewComponentSync } from "@/Utils/entity/resolveEntityViewComponent";
import { buildFetchUrl, useTableServerParams } from "@/Composables/table/useTableServerParams";
import { resolveFilterDefaultValue } from "@/Utils/table/resolveFilterDefaultValue.js";
import { tableInitialServerSort } from "@/Utils/table/tableInitialSort";
import { warnDev } from "@/Utils/dev-logger";

const props = defineProps({
    open: { type: Boolean, default: false },
    /** Clé catalogue (`items`, `spells`, `creature-traits`…). */
    entityType: { type: String, required: true },
    itemLabel: { type: String, default: "élément" },
    itemLabelPlural: { type: String, default: "éléments" },
    /** IDs déjà liés : exclus de la liste. */
    blacklist: { type: Array, default: () => [] },
    /** Filtres API figés (ex. type d’objet). */
    lockedFilters: { type: Object, default: () => ({}) },
    /** Jeu local si l’API catalogue n’existe pas. */
    localItems: { type: Array, default: () => [] },
});

const emit = defineEmits(["close", "confirm"]);

const entityKey = computed(() => normalizeEntityType(props.entityType));
const viewProp = computed(() => entityViewPropName(entityKey.value));
const textViewComponent = computed(() =>
    resolveEntityViewComponentSync(entityKey.value, "text"),
);

const entityConfig = computed(() => getEntityConfig(entityKey.value));
const responseAdapter = computed(() => getEntityResponseAdapter(entityKey.value));

const tableConfig = computed(() => {
    const cfg = entityConfig.value;
    if (!cfg?.getDescriptors) return null;
    const ctx = {
        capabilities: {
            viewAny: true,
            createAny: false,
            updateAny: false,
            deleteAny: false,
            manageAny: false,
        },
    };
    try {
        const descriptors = cfg.getDescriptors(ctx);
        const built = TableConfig.fromDescriptors(descriptors, ctx).build(ctx);
        return {
            ...built,
            id: `relation-picker-${entityKey.value}`,
            features: {
                ...(built.features || {}),
                selection: { enabled: false },
                export: { csv: false },
                columnVisibility: { enabled: false },
            },
            _metadata: {
                ...(built._metadata || {}),
                actions: { enabled: false, available: [], defaultVisible: [] },
            },
        };
    } catch (error) {
        warnDev("[EntityRelationPickerModal] table config", error);
        return null;
    }
});

const filterColumns = computed(() =>
    Array.isArray(tableConfig.value?.columns) ? tableConfig.value.columns : [],
);

const serverBaseUrl = computed(() => {
    if (!entityConfig.value) return "";
    try {
        return route(`api.tables.${entityKey.value}`);
    } catch {
        return "";
    }
});

const useRemote = computed(() => Boolean(serverBaseUrl.value));

const { serverParams, mergeParams } = useTableServerParams({
    page: 1,
    pageSize: 40,
    filters: {},
    search: "",
    ...tableInitialServerSort(tableConfig.value || { id: "picker" }),
});

const loading = ref(false);
const rows = ref([]);
const filterOptions = ref({});
const pagination = ref({ page: 1, lastPage: 1, total: 0, perPage: 40 });
/** @type {import('vue').ShallowRef<Map<string, object>>} */
const draftById = shallowRef(new Map());
const searchDraft = ref("");
let searchTimer = null;
let fetchAbort = null;
let defaultsApplied = false;

const blacklistSet = computed(() => {
    const set = new Set();
    for (const id of props.blacklist || []) {
        const n = Number(id);
        if (Number.isFinite(n)) set.add(String(n));
    }
    return set;
});

const draftList = computed(() => Array.from(draftById.value.values()));

const title = computed(
    () => `Ajouter des ${props.itemLabelPlural || "éléments"}`,
);

/**
 * @param {unknown} raw
 * @returns {object|null}
 */
function normalizeEntity(raw) {
    if (!raw || typeof raw !== "object") return null;
    const data = raw._data && typeof raw._data === "object" ? { ...raw._data, ...raw } : { ...raw };
    const id = Number(data.id ?? data._data?.id);
    if (!Number.isFinite(id)) return null;
    return { ...data, id };
}

/**
 * @param {object} entity
 * @returns {Record<string, object>}
 */
function textProps(entity) {
    return { [viewProp.value]: entity };
}

function entityIdKey(entity) {
    const id = Number(entity?.id);
    return Number.isFinite(id) ? String(id) : "";
}

function isDraft(entity) {
    const key = entityIdKey(entity);
    return key !== "" && draftById.value.has(key);
}

function toggleDraft(entity) {
    const normalized = normalizeEntity(entity);
    if (!normalized) return;
    const key = String(normalized.id);
    const next = new Map(draftById.value);
    if (next.has(key)) {
        next.delete(key);
    } else {
        next.set(key, normalized);
    }
    draftById.value = next;
}

function removeDraft(entity) {
    const key = entityIdKey(entity);
    if (!key) return;
    const next = new Map(draftById.value);
    next.delete(key);
    draftById.value = next;
}

function applyFilterDefaults(optionsById) {
    if (defaultsApplied || !tableConfig.value) return;
    const current = { ...(serverParams.value.filters || {}) };
    let changed = false;
    for (const col of filterColumns.value) {
        const f = col?.filter;
        if (!f?.id || !f?.type) continue;
        if (Object.prototype.hasOwnProperty.call(current, f.id)) continue;
        if (Object.prototype.hasOwnProperty.call(props.lockedFilters || {}, f.id)) continue;
        const resolved = resolveFilterDefaultValue(f, optionsById?.[f.id] || []);
        if (typeof resolved === "undefined") continue;
        current[f.id] = resolved;
        changed = true;
    }
    defaultsApplied = true;
    if (changed) {
        mergeParams({ filters: current, page: 1 });
    }
}

async function fetchRemote() {
    if (!useRemote.value || !props.open) return;
    fetchAbort?.abort();
    fetchAbort = new AbortController();
    loading.value = true;
    try {
        const filters = {
            ...(serverParams.value.filters || {}),
            ...(props.lockedFilters || {}),
        };
        const url = buildFetchUrl(
            { ...serverParams.value, filters },
            serverBaseUrl.value,
            0,
        );
        const res = await fetch(url, {
            headers: { Accept: "application/json" },
            credentials: "same-origin",
            signal: fetchAbort.signal,
        });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const payload = await res.json();
        const adapter = responseAdapter.value;
        const adapted = typeof adapter === "function" ? adapter(payload) : payload;
        const adaptedRows = Array.isArray(adapted?.rows) ? adapted.rows : [];
        const entities = adaptedRows
            .map((row) => normalizeEntity(row?.rowParams?.entity || row))
            .filter((entity) => entity && !blacklistSet.value.has(String(entity.id)));
        rows.value = entities;
        const meta = adapted?.meta || payload?.meta || {};
        if (meta.filterOptions && typeof meta.filterOptions === "object") {
            filterOptions.value = meta.filterOptions;
            applyFilterDefaults(meta.filterOptions);
        }
        const pag = meta.pagination || {};
        pagination.value = {
            page: Number(pag.page || serverParams.value.page || 1),
            lastPage: Number(pag.lastPage || pag.last_page || 1),
            total: Number(pag.total || entities.length),
            perPage: Number(pag.perPage || pag.per_page || serverParams.value.pageSize || 40),
        };
    } catch (error) {
        if (error?.name === "AbortError") return;
        warnDev("[EntityRelationPickerModal] fetch", error);
        rows.value = [];
    } finally {
        loading.value = false;
    }
}

function filterLocal() {
    const query = String(serverParams.value.search || "").trim().toLowerCase();
    const selected = blacklistSet.value;
    let list = (props.localItems || [])
        .map((item) => normalizeEntity(item))
        .filter((entity) => entity && !selected.has(String(entity.id)));
    if (query) {
        list = list.filter((entity) => {
            const name = String(entity.name || entity.title || "").toLowerCase();
            const description = String(entity.description || "").toLowerCase();
            return name.includes(query) || description.includes(query);
        });
    }
    const pageSize = Number(serverParams.value.pageSize || 40);
    const page = Number(serverParams.value.page || 1);
    const lastPage = Math.max(1, Math.ceil(list.length / pageSize));
    const start = (page - 1) * pageSize;
    rows.value = list.slice(start, start + pageSize);
    pagination.value = {
        page,
        lastPage,
        total: list.length,
        perPage: pageSize,
    };
    loading.value = false;
}

function refreshList() {
    if (useRemote.value) {
        fetchRemote();
    } else {
        filterLocal();
    }
}

watch(
    () => props.open,
    (open) => {
        if (!open) {
            fetchAbort?.abort();
            return;
        }
        draftById.value = new Map();
        defaultsApplied = false;
        searchDraft.value = "";
        mergeParams({
            page: 1,
            pageSize: 40,
            filters: { ...(props.lockedFilters || {}) },
            search: "",
            ...tableInitialServerSort(tableConfig.value || { id: "picker" }),
        });
        refreshList();
    },
);

watch(
    () => [
        props.open,
        serverParams.value.page,
        serverParams.value.pageSize,
        serverParams.value.search,
        JSON.stringify(serverParams.value.filters || {}),
        JSON.stringify(props.lockedFilters || {}),
        blacklistSet.value.size,
    ],
    () => {
        if (!props.open) return;
        refreshList();
    },
);

function onFiltersUpdate(next) {
    mergeParams({
        filters: { ...(next || {}), ...(props.lockedFilters || {}) },
        page: 1,
    });
}

function onSearchInput(value) {
    searchDraft.value = value;
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        mergeParams({ search: String(value || "").trim(), page: 1 });
    }, 250);
}

function close() {
    emit("close");
}

function confirm() {
    emit("confirm", draftList.value.map((entity) => ({ ...entity })));
    emit("close");
}

const pageIndex = computed(() => Math.max(0, Number(pagination.value.page || 1) - 1));
const pageCount = computed(() => Math.max(1, Number(pagination.value.lastPage || 1)));
const canPrev = computed(() => pageIndex.value > 0);
const canNext = computed(() => pageIndex.value < pageCount.value - 1);

function goPage(page) {
    mergeParams({ page: Math.max(1, Number(page) || 1) });
}
</script>

<template>
    <Modal
        :open="open"
        size="wide"
        variant="glass"
        placement="middle-center"
        :close-on-esc="true"
        :draggable="false"
        @close="close"
    >
        <template #header>
            <h3 class="text-lg font-semibold">{{ title }}</h3>
            <p class="text-xs text-base-content/70">
                Cliquez une vue texte pour la préparer. Cliquez-la dans le pied pour l’enlever.
            </p>
        </template>

        <div class="flex max-h-[min(70vh,40rem)] flex-col gap-3">
            <div v-if="filterColumns.length" class="shrink-0">
                <TanStackTableFilters
                    :columns="filterColumns"
                    :filter-values="serverParams.filters || {}"
                    :filter-options="filterOptions"
                    :entity-type="entityKey"
                    ui-color="primary"
                    @update:filters="onFiltersUpdate"
                    @reset="onFiltersUpdate({})"
                    @apply="refreshList"
                />
            </div>

            <div class="shrink-0">
                <InputCore
                    :model-value="searchDraft"
                    type="search"
                    size="sm"
                    :placeholder="`Rechercher un ${itemLabel}…`"
                    @update:model-value="onSearchInput"
                />
            </div>

            <div
                class="min-h-0 flex-1 overflow-y-auto rounded-lg border border-base-300/70 bg-base-100/40 p-3"
                data-cy="entity-relation-picker-results"
            >
                <p v-if="loading" class="text-sm text-base-content/60">Chargement…</p>
                <p
                    v-else-if="rows.length === 0"
                    class="text-sm italic text-base-content/50"
                >
                    Aucun {{ itemLabel }} trouvé.
                </p>
                <ul v-else class="flex list-none flex-wrap gap-2 p-0 m-0">
                    <li v-for="entity in rows" :key="entity.id">
                        <button
                            type="button"
                            class="rounded-md border px-1.5 py-1 text-left transition-colors"
                            :class="
                                isDraft(entity)
                                    ? 'border-primary bg-primary/15 ring-1 ring-primary/40'
                                    : 'border-base-300/80 bg-base-100/80 hover:border-primary/50 hover:bg-base-200/80'
                            "
                            :aria-pressed="isDraft(entity)"
                            :title="isDraft(entity) ? 'Retirer de la sélection' : 'Ajouter à la sélection'"
                            @click="toggleDraft(entity)"
                        >
                            <component
                                :is="textViewComponent"
                                v-if="textViewComponent"
                                v-bind="textProps(entity)"
                            />
                            <span v-else class="text-sm font-medium">
                                {{ entity.name || entity.title || `#${entity.id}` }}
                            </span>
                        </button>
                    </li>
                </ul>
            </div>

            <TanStackTablePagination
                class="shrink-0"
                :page-index="pageIndex"
                :page-count="pageCount"
                :page-size="pagination.perPage"
                :total-rows="pagination.total"
                :can-prev="canPrev"
                :can-next="canNext"
                ui-size="sm"
                @prev="goPage(pagination.page - 1)"
                @next="goPage(pagination.page + 1)"
                @first="goPage(1)"
                @last="goPage(pageCount)"
                @go="goPage($event + 1)"
                @set-page-size="mergeParams({ pageSize: $event, page: 1 })"
            />
        </div>

        <template #actions>
            <div class="flex w-full flex-col gap-3">
                <div
                    v-if="draftList.length"
                    class="rounded-lg border border-primary/30 bg-primary/5 p-2"
                    data-cy="entity-relation-picker-footer"
                >
                    <p class="mb-1.5 text-[0.65rem] font-medium uppercase tracking-wide text-base-content/60">
                        À ajouter ({{ draftList.length }}) — clic pour retirer
                    </p>
                    <ul class="flex list-none flex-wrap gap-1.5 p-0 m-0">
                        <li v-for="entity in draftList" :key="`draft-${entity.id}`">
                            <button
                                type="button"
                                class="rounded-md border border-primary/40 bg-base-100 px-1.5 py-1 hover:border-error hover:bg-error/10"
                                title="Retirer"
                                @click="removeDraft(entity)"
                            >
                                <component
                                    :is="textViewComponent"
                                    v-if="textViewComponent"
                                    v-bind="textProps(entity)"
                                />
                                <span v-else class="text-sm">
                                    {{ entity.name || `#${entity.id}` }}
                                </span>
                            </button>
                        </li>
                    </ul>
                </div>
                <div class="flex flex-wrap items-center justify-end gap-2">
                    <Btn type="button" variant="ghost" size="sm" @click="close">
                        Annuler
                    </Btn>
                    <Btn
                        type="button"
                        color="primary"
                        size="sm"
                        :disabled="draftList.length === 0"
                        data-cy="entity-relation-picker-confirm"
                        @click="confirm"
                    >
                        Ajouter{{ draftList.length ? ` (${draftList.length})` : "" }}
                    </Btn>
                </div>
            </div>
        </template>
    </Modal>
</template>
