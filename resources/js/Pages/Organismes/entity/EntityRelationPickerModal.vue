<script setup>
/**
 * Bibliothèque d’entités à lier : filtres, tri, grille infinie, sélection.
 *
 * @description
 * Modal universel d’ajout. L’appelant indique les types acceptés. L’en-tête
 * tient sur deux lignes : le titre avec Filtre et Trier, puis la recherche.
 * Les états restent à droite de la recherche. Les types et les autres filtres
 * s’ouvrent dans un tiroir venu du haut, un peu décollé du bord, en verre léger.
 * Le corps est une grille Minimal en scroll infini. Le pied liste la sélection
 * (croix pour retirer) avec Annuler et Valider.
 *
 * @example
 * <EntityRelationPickerModal
 *   :open="open"
 *   :entity-types="['items', 'panoplies', 'resources']"
 *   :initial-active-types="['items']"
 *   :initial-filters="{ state: ['draft', 'auto', 'playable'] }"
 *   item-label-plural="éléments"
 *   :blacklist-by-type="{ items: [1], resources: [4] }"
 *   @close="open = false"
 *   @confirm="onPicked"
 * />
 */
import { computed, inject, nextTick, onBeforeUnmount, ref, shallowRef, watch } from "vue";
import { usePage } from "@inertiajs/vue3";
import Modal from "@/Pages/Molecules/action/Modal.vue";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import InputCore from "@/Pages/Atoms/data-input/InputCore.vue";
import Dropdown from "@/Pages/Atoms/action/Dropdown.vue";
import Drawer from "@/Pages/Molecules/layout/Drawer.vue";
import TanStackTableFilters from "@/Pages/Molecules/table/TanStackTableFilters.vue";
import EntityStateFilterChips from "@/Pages/Molecules/table/EntityStateFilterChips.vue";
import { TableConfig } from "@/Utils/Entity/Configs/TableConfig.js";
import {
    getEntityConfig,
    getEntityResponseAdapter,
    normalizeEntityType,
} from "@/Entities/entity-registry";
import { getEntityConfig as getEntityVisualConfig, getEntityIconUrl } from "@/config/entities";
import { entityViewPropName } from "@/Composables/entity/useEntityTableFetch";
import { resolveEntityViewComponentSync } from "@/Utils/entity/resolveEntityViewComponent";
import { buildFetchUrl, useTableServerParams } from "@/Composables/table/useTableServerParams";
import { resolveFilterDefaultValue } from "@/Utils/table/resolveFilterDefaultValue.js";
import { tableInitialServerSort } from "@/Utils/table/tableInitialSort";
import { isTableTypingTarget } from "@/Composables/table/useTanStackTableKeyboard.js";
import {
    intersectFilterColumns,
    intersectSortableColumns,
    pickerRowKey,
    rangeSelectPickerDraft,
    selectAllPickerDraft,
    tableTypeIconKey,
    togglePickerDraft,
} from "@/Utils/entity/entityRelationPicker.js";
import { warnDev } from "@/Utils/dev-logger";
import { entityIsPublic } from "@/Utils/entity/libraryEntityTypes";

const PAGE_SIZE = 36;
const SQUARE_ENTITY_TYPES = new Set(["items", "consumables", "resources", "panoplies"]);

const props = defineProps({
    open: { type: Boolean, default: false },
    /** Clé catalogue unique (`items`, `spells`…). Conservée pour les appels à un seul type. */
    entityType: { type: String, default: "" },
    /** Types acceptés. Vide : on reprend `entityType`. */
    entityTypes: { type: Array, default: () => [] },
    itemLabel: { type: String, default: "élément" },
    itemLabelPlural: { type: String, default: "éléments" },
    /** IDs déjà liés : exclus de la liste (un seul type). */
    blacklist: { type: Array, default: () => [] },
    /** IDs déjà liés par type catalogue (`{ items: [1], resources: [2] }`). */
    blacklistByType: { type: Object, default: () => ({}) },
    /** Filtres API figés (ex. type d’objet). */
    lockedFilters: { type: Object, default: () => ({}) },
    /** Jeu local si l’API catalogue n’existe pas. */
    localItems: { type: Array, default: () => [] },
    /** Types précochés à l’ouverture. Vide : tous les types acceptés. */
    initialActiveTypes: { type: Array, default: () => [] },
    /** Filtres posés à l’ouverture, avant les défauts catalogue. */
    initialFilters: { type: Object, default: () => ({}) },
    /** Si défini, force le scope catalogue (`public` | `accessible`). */
    libraryScope: { type: String, default: "" },
});

const emit = defineEmits(["close", "confirm"]);
const page = usePage();

const injectedParentPublic = inject("libraryParentIsPublic", null);

function inferredLibraryScope() {
    if (props.libraryScope === "accessible" || props.libraryScope === "public") {
        return props.libraryScope;
    }
    const injected = injectedParentPublic && typeof injectedParentPublic === "object" && "value" in injectedParentPublic
        ? injectedParentPublic.value
        : injectedParentPublic;
    if (injected === false) {
        return "accessible";
    }
    if (injected === true) {
        return "public";
    }
    const keys = ["npc", "monster", "spell", "item", "panoply", "capability", "condition", "consumable"];
    for (const key of keys) {
        const entity = page.props?.[key];
        if (entity && typeof entity === "object" && !entityIsPublic(entity)) {
            return "accessible";
        }
    }
    return "public";
}

const acceptedTypes = computed(() => {
    const raw = Array.isArray(props.entityTypes) && props.entityTypes.length
        ? props.entityTypes
        : [props.entityType];
    const seen = new Set();
    const list = [];
    for (const item of raw) {
        const key = String(normalizeEntityType(item) || "");
        if (!key || seen.has(key)) continue;
        seen.add(key);
        list.push(key);
    }
    return list;
});

const activeTypes = ref([]);
const focusedIndex = ref(-1);
const anchorIndex = ref(-1);
const resultsRef = ref(null);
const sentinelRef = ref(null);
const searchInputRef = ref(null);
const filtersOpen = ref(false);

const viewCache = new Map();

/**
 * @param {string} type
 * @param {"minimal"|"square"|"text"} view
 */
function viewComponent(type, view) {
    const cacheKey = `${type}:${view}`;
    if (!viewCache.has(cacheKey)) {
        viewCache.set(cacheKey, resolveEntityViewComponentSync(type, view));
    }
    return viewCache.get(cacheKey);
}

function buildTableConfig(type) {
    const cfg = getEntityConfig(type);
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
            id: `relation-picker-${type}`,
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
}

const tableConfigByType = computed(() => {
    const map = {};
    for (const type of acceptedTypes.value) {
        map[type] = buildTableConfig(type);
    }
    return map;
});

const activeTableConfigs = computed(() =>
    activeTypes.value.map((type) => tableConfigByType.value[type]).filter(Boolean),
);

const filterColumns = computed(() =>
    intersectFilterColumns(
        activeTableConfigs.value.map((cfg) => (Array.isArray(cfg?.columns) ? cfg.columns : [])),
    ),
);

const sortableColumns = computed(() =>
    intersectSortableColumns(
        activeTableConfigs.value.map((cfg) => (Array.isArray(cfg?.columns) ? cfg.columns : [])),
    ),
);

const primaryType = computed(() => activeTypes.value[0] || acceptedTypes.value[0] || "");

const { serverParams, mergeParams } = useTableServerParams({
    page: 1,
    pageSize: PAGE_SIZE,
    filters: {},
    search: "",
});

const loading = ref(false);
const loadingMore = ref(false);
const rows = ref([]);
const filterOptions = ref({});
const hasMore = ref(false);
/** @type {import('vue').ShallowRef<Map<string, object>>} */
const draftById = shallowRef(new Map());
const searchDraft = ref("");
let searchTimer = null;
let fetchAbort = null;
let defaultsApplied = false;
let observer = null;
let localPool = [];
/** @type {Record<string, { page: number, hasMore: boolean }>} */
let typeCursor = {};

const draftList = computed(() => Array.from(draftById.value.values()));

const title = computed(() => {
    if (acceptedTypes.value.length > 1) return "Ajouter";
    return `Ajouter des ${props.itemLabelPlural || "éléments"}`;
});

const currentSortLabel = computed(() => {
    const field = String(serverParams.value.sort || "");
    const col = sortableColumns.value.find(
        (item) => String(item?.sort?.field || item?.key || item?.id) === field
            || String(item?.key) === field,
    );
    const name = col?.header || col?.label || col?.key || "Tri";
    const dir = serverParams.value.order === "desc" ? "↓" : "↑";
    return `${name} ${dir}`;
});

const showTypeChips = computed(() => acceptedTypes.value.length > 1);

const hasPickerFilters = computed(() => {
    const filters = serverParams.value.filters || {};
    const filterActive = Object.values(filters).some((value) => {
        if (Array.isArray(value)) return value.length > 0;
        return value !== "" && value !== null && value !== undefined;
    });
    const typesNarrowed = showTypeChips.value && activeTypes.value.length < acceptedTypes.value.length;
    return filterActive || typesNarrowed;
});

/**
 * @param {string} type
 * @returns {string}
 */
function typeLabel(type) {
    return getEntityVisualConfig(tableTypeIconKey(type)).label;
}

/**
 * @param {string} type
 * @returns {string}
 */
function typeIconUrl(type) {
    return getEntityIconUrl(tableTypeIconKey(type));
}

/**
 * @param {unknown} raw
 * @param {string} type
 * @returns {object|null}
 */
function normalizeEntity(raw, type) {
    if (!raw || typeof raw !== "object") return null;
    const data = raw._data && typeof raw._data === "object" ? { ...raw._data, ...raw } : { ...raw };
    const id = Number(data.id ?? data._data?.id);
    if (!Number.isFinite(id)) return null;
    return { ...data, id, pickerEntityType: type };
}

/**
 * @param {object} entity
 * @returns {Record<string, object>}
 */
function viewProps(entity) {
    const type = entity?.pickerEntityType || primaryType.value;
    return { [entityViewPropName(type)]: entity };
}

function isDraft(entity) {
    const key = pickerRowKey(entity);
    return key !== "" && draftById.value.has(key);
}

function isBlacklisted(type, id) {
    const byType = props.blacklistByType && typeof props.blacklistByType === "object"
        ? props.blacklistByType[type]
        : null;
    const source = Array.isArray(byType) ? byType : props.blacklist;
    const n = Number(id);
    if (!Number.isFinite(n)) return false;
    return (source || []).some((item) => Number(item) === n);
}

function remoteUrl(type) {
    if (!getEntityConfig(type)) return "";
    try {
        return route(`api.tables.${type}`);
    } catch {
        return "";
    }
}

function typeHasRemote(type) {
    return Boolean(remoteUrl(type));
}

const useRemote = computed(() => activeTypes.value.some((type) => typeHasRemote(type)));

function filtersForType(type) {
    const columns = tableConfigByType.value[type]?.columns || [];
    const allowed = new Set(
        columns.map((col) => String(col?.filter?.id || "")).filter(Boolean),
    );
    const merged = {
        ...(serverParams.value.filters || {}),
        ...(props.lockedFilters || {}),
    };
    const next = {};
    for (const [key, value] of Object.entries(merged)) {
        if (allowed.has(key)) next[key] = value;
    }
    return next;
}

function applyFilterDefaults(optionsById) {
    if (defaultsApplied) return;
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

function mergeFilterOptions(incoming) {
    if (!incoming || typeof incoming !== "object") return;
    const next = { ...filterOptions.value };
    for (const [key, options] of Object.entries(incoming)) {
        if (!Array.isArray(options)) continue;
        const prev = Array.isArray(next[key]) ? next[key] : [];
        const seen = new Set(prev.map((opt) => String(opt?.value)));
        const merged = [...prev];
        for (const opt of options) {
            const value = String(opt?.value);
            if (seen.has(value)) continue;
            seen.add(value);
            merged.push(opt);
        }
        next[key] = merged;
    }
    filterOptions.value = next;
}

function mergeRows(incoming, append) {
    const seen = new Set(append ? rows.value.map((row) => pickerRowKey(row)) : []);
    const next = append ? [...rows.value] : [];
    for (const entity of incoming) {
        const key = pickerRowKey(entity);
        if (!key || seen.has(key)) continue;
        seen.add(key);
        next.push(entity);
    }
    rows.value = next;
}

function sortValue(entity, field) {
    if (field === "name" || field === "title") {
        return String(entity?.name || entity?.title || "").toLowerCase();
    }
    const value = entity?.[field];
    if (typeof value === "number") return value;
    if (value == null) return "";
    return String(value).toLowerCase();
}

function sortLoadedRows() {
    const field = String(serverParams.value.sort || "");
    if (!field || activeTypes.value.length < 2) return;
    const dir = serverParams.value.order === "desc" ? -1 : 1;
    rows.value = [...rows.value].sort((a, b) => {
        const left = sortValue(a, field);
        const right = sortValue(b, field);
        if (left < right) return -1 * dir;
        if (left > right) return 1 * dir;
        return String(a.pickerEntityType).localeCompare(String(b.pickerEntityType));
    });
}

async function fetchRemoteTypePage(type, page, signal) {
    const urlBase = remoteUrl(type);
    if (!urlBase) return { entities: [], lastPage: page, filterOptions: null };
    const url = buildFetchUrl(
        {
            ...serverParams.value,
            filters: filtersForType(type),
            page,
            pageSize: PAGE_SIZE,
        },
        urlBase,
        0,
    );
    const scopedUrl = `${url}${url.includes("?") ? "&" : "?"}library_scope=${encodeURIComponent(inferredLibraryScope())}`;
    const res = await fetch(scopedUrl, {
        headers: { Accept: "application/json" },
        credentials: "same-origin",
        signal,
    });
    if (!res.ok) throw new Error(`HTTP ${res.status}`);
    const payload = await res.json();
    const adapter = getEntityResponseAdapter(type);
    const adapted = typeof adapter === "function" ? adapter(payload) : payload;
    const adaptedRows = Array.isArray(adapted?.rows) ? adapted.rows : [];
    const entities = adaptedRows
        .map((row) => normalizeEntity(row?.rowParams?.entity || row, type))
        .filter((entity) => entity && !isBlacklisted(type, entity.id));
    const meta = adapted?.meta || payload?.meta || {};
    const pag = meta.pagination || {};
    const lastPage = Number(pag.lastPage || pag.last_page || page);
    return {
        entities,
        lastPage,
        filterOptions: meta.filterOptions && typeof meta.filterOptions === "object"
            ? meta.filterOptions
            : null,
    };
}

async function fetchRemoteRound(append) {
    if (!useRemote.value || !props.open) return { added: 0 };
    fetchAbort?.abort();
    fetchAbort = new AbortController();
    const signal = fetchAbort.signal;
    if (append) loadingMore.value = true;
    else loading.value = true;
    const before = rows.value.length;
    try {
        const jobs = activeTypes.value
            .filter((type) => typeHasRemote(type) && (!append || typeCursor[type]?.hasMore))
            .map(async (type) => {
                const page = append ? (typeCursor[type]?.page || 1) : 1;
                const result = await fetchRemoteTypePage(type, page, signal);
                typeCursor[type] = {
                    page: page + 1,
                    hasMore: page < result.lastPage,
                };
                return result;
            });
        const results = await Promise.all(jobs);
        const incoming = results.flatMap((result) => result.entities);
        for (const result of results) mergeFilterOptions(result.filterOptions);
        mergeRows(incoming, append);
        applyFilterDefaults(filterOptions.value);
        sortLoadedRows();
        hasMore.value = activeTypes.value.some((type) => typeCursor[type]?.hasMore);
        return { added: rows.value.length - (append ? before : 0) };
    } catch (error) {
        if (error?.name === "AbortError") return { added: 0 };
        warnDev("[EntityRelationPickerModal] fetch", error);
        if (!append) rows.value = [];
        hasMore.value = false;
        return { added: 0 };
    } finally {
        loading.value = false;
        loadingMore.value = false;
    }
}

function buildLocalPool() {
    const type = primaryType.value;
    const query = String(serverParams.value.search || "").trim().toLowerCase();
    let list = (props.localItems || [])
        .map((item) => normalizeEntity(item, type))
        .filter((entity) => entity && !isBlacklisted(type, entity.id));
    if (query) {
        list = list.filter((entity) => {
            const name = String(entity.name || entity.title || "").toLowerCase();
            const description = String(entity.description || "").toLowerCase();
            return name.includes(query) || description.includes(query);
        });
    }
    localPool = list;
}

function appendLocal(page, append) {
    const start = (page - 1) * PAGE_SIZE;
    const slice = localPool.slice(start, start + PAGE_SIZE);
    mergeRows(slice, append);
    hasMore.value = start + PAGE_SIZE < localPool.length;
    typeCursor.local = { page: page + 1, hasMore: hasMore.value };
    loading.value = false;
    loadingMore.value = false;
}

async function loadRound(append) {
    if (useRemote.value) {
        let extra = 0;
        let result = await fetchRemoteRound(append);
        while (result.added < 8 && hasMore.value && extra < 4 && props.open) {
            extra += 1;
            result = await fetchRemoteRound(true);
        }
        return;
    }
    if (!append) buildLocalPool();
    const page = append ? (typeCursor.local?.page || 1) : 1;
    appendLocal(page, append);
}

async function resetAndLoad() {
    rows.value = [];
    hasMore.value = false;
    typeCursor = {};
    focusedIndex.value = -1;
    await loadRound(false);
    await nextTick();
    bindObserver();
}

async function loadMore() {
    if (!props.open || loading.value || loadingMore.value || !hasMore.value) return;
    await loadRound(true);
}

function bindObserver() {
    observer?.disconnect();
    if (!sentinelRef.value || !resultsRef.value) return;
    observer = new IntersectionObserver(
        (entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
                loadMore();
            }
        },
        { root: resultsRef.value, rootMargin: "120px", threshold: 0 },
    );
    observer.observe(sentinelRef.value);
}

function resetActiveTypes() {
    const wanted = (Array.isArray(props.initialActiveTypes) ? props.initialActiveTypes : [])
        .map((item) => String(normalizeEntityType(item) || ""))
        .filter((key) => key && acceptedTypes.value.includes(key));
    activeTypes.value = wanted.length ? [...new Set(wanted)] : [...acceptedTypes.value];
}

function applyOpenDefaults() {
    draftById.value = new Map();
    defaultsApplied = false;
    searchDraft.value = "";
    filterOptions.value = {};
    resetActiveTypes();
    const initial = tableInitialServerSort(tableConfigByType.value[acceptedTypes.value[0]] || { id: "picker" });
    mergeParams({
        page: 1,
        pageSize: PAGE_SIZE,
        filters: {
            ...(props.initialFilters && typeof props.initialFilters === "object" ? props.initialFilters : {}),
            ...(props.lockedFilters || {}),
        },
        search: "",
        ...initial,
    });
}

watch(
    () => props.open,
    async (open) => {
        if (!open) {
            filtersOpen.value = false;
            fetchAbort?.abort();
            observer?.disconnect();
            return;
        }
        filtersOpen.value = false;
        applyOpenDefaults();
        await nextTick();
        const searchRoot = searchInputRef.value?.$el || searchInputRef.value;
        searchRoot?.querySelector?.("input")?.focus?.();
        searchRoot?.focus?.();
    },
);

watch(
    () => [
        props.open,
        serverParams.value.search,
        serverParams.value.sort,
        serverParams.value.order,
        JSON.stringify(serverParams.value.sorts || []),
        JSON.stringify(serverParams.value.filters || {}),
        JSON.stringify(props.lockedFilters || {}),
        JSON.stringify(props.blacklistByType || {}),
        (props.blacklist || []).length,
        activeTypes.value.join(","),
    ],
    () => {
        if (!props.open) return;
        resetAndLoad();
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

function toggleActiveType(type) {
    const current = activeTypes.value;
    if (current.includes(type)) {
        if (current.length === 1) return;
        activeTypes.value = current.filter((item) => item !== type);
        return;
    }
    activeTypes.value = acceptedTypes.value.filter(
        (item) => item === type || current.includes(item),
    );
}

/**
 * @param {object} col
 */
function applySort(col) {
    const field = String(col?.sort?.field || col?.key || col?.id || "");
    if (!field) return;
    const currentField = String(serverParams.value.sort || "");
    const nextDir =
        currentField === field && serverParams.value.order !== "desc" ? "desc" : "asc";
    mergeParams({
        sort: field,
        order: nextDir,
        sorts: [{ field, dir: nextDir }],
        page: 1,
    });
}

function onRowClick(event, entity, index) {
    if (event?.target?.closest?.("a[href], [data-entity-actions]")) return;
    focusedIndex.value = index;
    if (event?.shiftKey && anchorIndex.value >= 0) {
        draftById.value = rangeSelectPickerDraft(
            draftById.value,
            rows.value,
            anchorIndex.value,
            index,
        );
        return;
    }
    draftById.value = togglePickerDraft(draftById.value, entity);
    anchorIndex.value = index;
}

function removeDraft(entity) {
    const key = pickerRowKey(entity);
    if (!key) return;
    const next = new Map(draftById.value);
    next.delete(key);
    draftById.value = next;
}

function focusRow(index) {
    const root = resultsRef.value;
    if (!root) return;
    const cards = root.querySelectorAll("[data-picker-row]");
    const card = cards[index];
    if (card instanceof HTMLElement) card.focus();
}

function onPickerKeydown(event) {
    if (!props.open) return;
    const typing = isTableTypingTarget(event.target);
    const key = event.key;
    const meta = event.ctrlKey || event.metaKey;

    if (meta && String(key).toLowerCase() === "a" && !typing) {
        event.preventDefault();
        draftById.value = selectAllPickerDraft(rows.value);
        return;
    }
    if (meta && String(key).toLowerCase() === "d" && !typing) {
        event.preventDefault();
        draftById.value = new Map();
        return;
    }
    if (key === "Enter" && !typing && draftList.value.length > 0) {
        event.preventDefault();
        confirm();
        return;
    }
    if (typing) return;

    if (key === "ArrowDown" || key === "ArrowRight") {
        event.preventDefault();
        const next = Math.min(rows.value.length - 1, Math.max(0, focusedIndex.value + 1));
        focusedIndex.value = next;
        if (event.shiftKey && anchorIndex.value >= 0) {
            draftById.value = rangeSelectPickerDraft(
                draftById.value,
                rows.value,
                anchorIndex.value,
                next,
            );
        }
        focusRow(next);
        return;
    }
    if (key === "ArrowUp" || key === "ArrowLeft") {
        event.preventDefault();
        const next = Math.max(0, focusedIndex.value <= 0 ? 0 : focusedIndex.value - 1);
        focusedIndex.value = next;
        if (event.shiftKey && anchorIndex.value >= 0) {
            draftById.value = rangeSelectPickerDraft(
                draftById.value,
                rows.value,
                anchorIndex.value,
                next,
            );
        }
        focusRow(next);
        return;
    }
    if (key === " " && focusedIndex.value >= 0) {
        event.preventDefault();
        const entity = rows.value[focusedIndex.value];
        if (!entity) return;
        draftById.value = togglePickerDraft(draftById.value, entity);
        anchorIndex.value = focusedIndex.value;
    }
}

function close() {
    emit("close");
}

function confirm() {
    emit("confirm", draftList.value.map((entity) => ({ ...entity })));
    emit("close");
}

onBeforeUnmount(() => {
    fetchAbort?.abort();
    observer?.disconnect();
    if (searchTimer) clearTimeout(searchTimer);
});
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
            <div class="flex flex-col gap-2 pr-6" @keydown="onPickerKeydown">
                <div class="flex min-w-0 items-center gap-2">
                    <h3 class="mr-auto min-w-0 truncate text-lg font-semibold">{{ title }}</h3>
                    <Btn
                        type="button"
                        size="sm"
                        variant="ghost"
                        class="relative shrink-0"
                        data-cy="entity-relation-picker-filter"
                        :aria-expanded="filtersOpen ? 'true' : 'false'"
                        aria-controls="entity-relation-picker-filter-drawer"
                        @click="filtersOpen = !filtersOpen"
                    >
                        <Icon source="fa-solid fa-filter" alt="" size="xs" />
                        <span class="ml-1">Filtre</span>
                        <span
                            v-if="hasPickerFilters"
                            class="absolute -right-0.5 -top-0.5 h-2 w-2 rounded-full bg-primary"
                            aria-hidden="true"
                        />
                    </Btn>
                    <Dropdown v-if="sortableColumns.length" placement="bottom-end">
                        <template #trigger>
                            <Btn type="button" size="sm" variant="ghost" class="shrink-0" data-cy="entity-relation-picker-sort">
                                <Icon source="fa-solid fa-arrow-down-wide-short" alt="" size="xs" />
                                <span class="ml-1">Trier</span>
                            </Btn>
                        </template>
                        <template #content>
                            <div class="min-w-44 p-1">
                                <button
                                    v-for="col in sortableColumns"
                                    :key="col.key || col.id"
                                    type="button"
                                    class="flex w-full items-center rounded-md px-2 py-1.5 text-left text-sm hover:bg-base-content/10"
                                    @click="applySort(col)"
                                >
                                    {{ col.header || col.label || col.key }}
                                </button>
                            </div>
                        </template>
                    </Dropdown>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <InputCore
                        ref="searchInputRef"
                        :model-value="searchDraft"
                        type="search"
                        size="sm"
                        class="min-w-[12rem] flex-1"
                        placeholder="Rechercher…"
                        data-cy="entity-relation-picker-search"
                        @update:model-value="onSearchInput"
                    />
                    <EntityStateFilterChips
                        v-if="filterColumns.length"
                        class="sm:shrink-0"
                        :columns="filterColumns"
                        :filter-values="serverParams.filters || {}"
                        :filter-options="filterOptions"
                        @update:filters="onFiltersUpdate"
                    />
                </div>
            </div>
        </template>

        <div class="relative">
        <div
            ref="resultsRef"
            class="h-[min(62vh,36rem)] overflow-y-auto rounded-lg border border-base-300/70 bg-base-100/40 p-3"
            data-cy="entity-relation-picker-results"
            tabindex="0"
            @keydown="onPickerKeydown"
        >
            <p v-if="loading && rows.length === 0" class="text-sm text-base-content/60">Chargement…</p>
            <p
                v-else-if="!loading && rows.length === 0"
                class="text-sm italic text-base-content/50"
            >
                Aucun {{ itemLabel }} trouvé.
            </p>
            <div
                v-else
                class="grid grid-cols-[repeat(auto-fill,minmax(13.5rem,1fr))] gap-2"
                role="listbox"
                aria-multiselectable="true"
            >
                <div
                    v-for="(entity, index) in rows"
                    :key="pickerRowKey(entity)"
                    data-picker-row
                    role="option"
                    tabindex="0"
                    class="rounded-lg border p-1.5 text-left transition-colors outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                    :class="
                        isDraft(entity)
                            ? 'border-primary bg-primary/15 ring-1 ring-primary/40'
                            : 'border-base-300/80 bg-base-100/80 hover:border-primary/50 hover:bg-base-200/80'
                    "
                    :aria-selected="isDraft(entity)"
                    :title="isDraft(entity) ? 'Retirer de la sélection' : 'Ajouter à la sélection'"
                    @click="onRowClick($event, entity, index)"
                    @keydown="onPickerKeydown"
                >
                    <component
                        :is="viewComponent(entity.pickerEntityType, 'minimal')"
                        v-if="viewComponent(entity.pickerEntityType, 'minimal')"
                        v-bind="viewProps(entity)"
                        display-mode="hover"
                        :show-actions="false"
                    />
                    <span v-else class="text-sm font-medium">
                        {{ entity.name || entity.title || `#${entity.id}` }}
                    </span>
                </div>
            </div>
            <div ref="sentinelRef" class="h-4" aria-hidden="true" />
            <p v-if="loadingMore" class="pt-2 text-center text-xs text-base-content/50">
                Chargement…
            </p>
        </div>

        <Drawer
            id="entity-relation-picker-filter-drawer"
            v-model="filtersOpen"
            side="top"
            overlay-only
            contained
            aria-label="Filtres de la bibliothèque"
        >
            <template #sidebar>
                <div class="w-full p-4">
                    <div
                        class="flex max-h-[min(78dvh,36rem)] min-h-0 w-full flex-col overflow-hidden rounded-box border border-base-content/10 bg-base-100/50 shadow-xl bd-glass-sm"
                        data-cy="entity-relation-picker-filter-panel"
                        @keydown="onPickerKeydown"
                    >
                    <div class="flex shrink-0 items-center justify-between gap-2 border-b border-base-content/10 px-4 py-3">
                        <h2 class="text-sm font-semibold">Filtres</h2>
                        <Btn
                            type="button"
                            size="xs"
                            variant="ghost"
                            square
                            aria-label="Fermer les filtres"
                            @click="filtersOpen = false"
                        >
                            <Icon source="fa-solid fa-xmark" size="sm" alt="" />
                        </Btn>
                    </div>
                    <div class="min-h-0 flex-1 overflow-y-auto px-4 py-4">
                        <div
                            v-if="showTypeChips"
                            class="mb-3 flex flex-wrap items-center gap-1"
                            role="group"
                            aria-label="Types d’entités"
                            data-cy="entity-relation-picker-types"
                        >
                            <button
                                v-for="type in acceptedTypes"
                                :key="type"
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-medium transition-colors"
                                :class="
                                    activeTypes.includes(type)
                                        ? 'bg-primary/30 text-base-content'
                                        : 'bg-base-300/55 text-base-content/75 hover:bg-base-300/80'
                                "
                                :aria-pressed="activeTypes.includes(type)"
                                :title="typeLabel(type)"
                                @click="toggleActiveType(type)"
                            >
                                <img
                                    :src="typeIconUrl(type)"
                                    alt=""
                                    class="h-3.5 w-3.5 shrink-0 object-contain"
                                >
                                <span>{{ typeLabel(type) }}</span>
                            </button>
                        </div>
                        <TanStackTableFilters
                            v-if="filterColumns.length"
                            :columns="filterColumns"
                            :filter-values="serverParams.filters || {}"
                            :filter-options="filterOptions"
                            :entity-type="primaryType"
                            :show-heading="false"
                            :show-state-filter="false"
                            ui-color="primary"
                            @update:filters="onFiltersUpdate"
                            @reset="onFiltersUpdate({})"
                        />
                    </div>
                    <div class="flex shrink-0 justify-end border-t border-base-content/10 px-4 py-3">
                        <Btn
                            type="button"
                            size="sm"
                            variant="glass"
                            color="primary"
                            @click="filtersOpen = false"
                        >
                            Voir résultats
                        </Btn>
                    </div>
                    </div>
                </div>
            </template>
        </Drawer>
        </div>

        <template #actions>
            <div class="flex w-full items-center gap-2" @keydown="onPickerKeydown">
                <div
                    class="flex min-h-10 min-w-0 flex-1 items-center gap-1.5 overflow-x-auto"
                    data-cy="entity-relation-picker-footer"
                >
                    <div
                        v-for="entity in draftList"
                        :key="`draft-${pickerRowKey(entity)}`"
                        class="relative shrink-0"
                    >
                        <component
                            :is="viewComponent(entity.pickerEntityType, 'square')"
                            v-if="SQUARE_ENTITY_TYPES.has(entity.pickerEntityType)"
                            v-bind="viewProps(entity)"
                            size="sm"
                        />
                        <component
                            :is="viewComponent(entity.pickerEntityType, 'text')"
                            v-else-if="viewComponent(entity.pickerEntityType, 'text')"
                            v-bind="viewProps(entity)"
                        />
                        <span v-else class="px-2 text-sm">
                            {{ entity.name || `#${entity.id}` }}
                        </span>
                        <button
                            type="button"
                            class="btn btn-circle btn-xs absolute -right-1 -top-1 border border-base-300 bg-base-100"
                            title="Retirer de la sélection"
                            :aria-label="`Retirer ${entity.name || entity.id}`"
                            @click="removeDraft(entity)"
                        >
                            <Icon source="fa-solid fa-xmark" alt="" size="xs" />
                        </button>
                    </div>
                </div>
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
                    Valider{{ draftList.length ? ` (${draftList.length})` : "" }}
                </Btn>
            </div>
        </template>
    </Modal>
</template>
