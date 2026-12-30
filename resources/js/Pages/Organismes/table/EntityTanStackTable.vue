<script setup>
/**
 * EntityTanStackTable (Wrapper)
 *
 * @description
 * Glue entité au-dessus de `TanStackTable` :
 * - server opt-in via `serverUrl` complet (Option A)
 * - permissions (policy-driven) pour activer/masquer certaines features/actions
 * - navigation par défaut vers la page show (via entityRouteRegistry)
 *
 * Phase 2 (squelette) :
 * - fetch serveur si `serverUrl` est fourni
 * - sinon, consomme `rows` (dataset local)
 *
 * @see docs/frontend/README.md
 */

import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import { normalizeIndexTableFilters } from "@/Composables/entity/useEntityIndexTableFilters";
import TanStackTable from "@/Pages/Organismes/table/TanStackTable.vue";
import { resolveEntityViewComponentSync } from "@/Utils/entity/resolveEntityViewComponent.js";
import { usePermissions } from "@/Composables/permissions/usePermissions";
import { useTableServerParams } from "@/Composables/table/useTableServerParams";
import { useDownloadPdf } from "@/Composables/utils/useDownloadPdf";
import { tableInitialServerSort } from "@/Utils/table/tableInitialSort";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import EntityDofusdbRefreshPanel from "@/Pages/Molecules/entity/EntityDofusdbRefreshPanel.vue";
import { useEntityActionDispatcher } from "@/Composables/entity/useEntityActionDispatcher";
import { LIBRARY_COPIED_EVENT } from "@/Composables/entity/useLibraryCatalog";

const props = defineProps({
    entityType: { type: String, required: true },
    /**
     * TanStackTableConfig (front = source of truth des colonnes/features)
     */
    config: { type: Object, required: true },
    /**
     * Dataset local (TableRow[]) — utilisé si pas de serverUrl
     */
    rows: { type: Array, default: () => [] },
    /**
     * Option A: URL complète (avec params). Si fournie -> active le fetch serveur.
     * Ignorée si serverSide=true (on utilise serverBaseUrl à la place).
     */
    serverUrl: { type: String, default: "" },
    /**
     * Mode pagination/filtres/tri côté serveur.
     * Si true : serverBaseUrl requis, les params (page, filters, sort, search) sont envoyés à l'API.
     */
    serverSide: { type: Boolean, default: false },
    /**
     * URL de base de l'API (sans query string). Requis quand serverSide=true.
     * Ex: route('api.tables.spells')
     */
    serverBaseUrl: { type: String, default: "" },
    /**
     * Clé pour forcer un refetch (ex: incrémentée après bulk edit).
     * Incluse dans l'URL comme _t pour éviter le cache.
     */
    refreshToken: { type: [Number, String], default: 0 },
    /**
     * Adapter optionnel : transforme la réponse fetch en { meta, rows } (TableResponse).
     */
    responseAdapter: { type: Function, default: null },
    /**
     * IDs sélectionnés (v-model).
     */
    selectedIds: { type: Array, default: null },
    /**
     * Filtres initiaux (query string Inertia → UI + fetch API en mode serverSide).
     */
    initialFilterValues: { type: Object, default: () => ({}) },
    /**
     * Query API additionnelle (ex. library_scope).
     */
    extraQuery: { type: Object, default: () => ({}) },
});

const emit = defineEmits([
    "row-click",
    "row-dblclick",
    // Compat: remonter aussi la forme kebab-case si certains parents l'écoutent
    "update:selectedIds",
    "update:selected-ids",
    "create-request",
    "keyboard-intent",
    "loaded",
    "refresh",
    "action", // Émis pour chaque action d'entité
]);

const permissions = usePermissions();
const { downloadPdf, isDownloading } = useDownloadPdf(props.entityType);

const isServerEnabled = computed(() => {
    if (props.serverSide) {
        return Boolean(String(props.serverBaseUrl || "").trim());
    }
    return Boolean(String(props.serverUrl || "").trim());
});

/** Params serveur (source de vérité en mode serverSide). */
const { serverParams, mergeParams, buildFetchUrl } = useTableServerParams({
    filters: normalizeIndexTableFilters(props.initialFilterValues),
    ...tableInitialServerSort(props.config),
});

onMounted(() => {
    const initial = normalizeIndexTableFilters(props.initialFilterValues);
    if (Object.keys(initial).length === 0) {
        return;
    }
    if (props.serverSide) {
        mergeParams({ filters: initial, page: 1 });
    }
});

watch(
    () => props.initialFilterValues,
    (next) => {
        const initial = normalizeIndexTableFilters(next);
        if (!props.serverSide || Object.keys(initial).length === 0) {
            return;
        }
        mergeParams({
            filters: { ...(serverParams.value?.filters || {}), ...initial },
            page: 1,
        });
    },
    { deep: true },
);

function appendExtraQuery(url) {
    const base = String(url || "").trim();
    if (!base) return "";
    const extra = props.extraQuery && typeof props.extraQuery === "object" ? props.extraQuery : {};
    const entries = Object.entries(extra).filter(([, value]) => value !== null && value !== undefined && value !== "");
    if (entries.length === 0) return base;
    const join = base.includes("?") ? "&" : "?";
    const qs = entries
        .map(([key, value]) => `${encodeURIComponent(key)}=${encodeURIComponent(String(value))}`)
        .join("&");
    return `${base}${join}${qs}`;
}

/** URL de fetch : statique (serverUrl) ou construite via useTableServerParams. */
const effectiveServerUrl = computed(() => {
    if (!isServerEnabled.value) return "";
    if (props.serverSide && props.serverBaseUrl) {
        return appendExtraQuery(buildFetchUrl(serverParams.value, props.serverBaseUrl, props.refreshToken));
    }
    return appendExtraQuery(String(props.serverUrl || "").trim());
});

const loading = ref(false);
const serverRows = ref([]);
const serverMeta = ref({ filterOptions: null, capabilities: null });
let fetchAbortController = null;

const activeRows = computed(() => (isServerEnabled.value ? serverRows.value : props.rows));
const activeFilterOptions = computed(() => serverMeta.value?.filterOptions || null);
const serverPaginationMeta = computed(() => serverMeta.value?.pagination || null);

const normalizeAbility = (ability) => {
    const a = String(ability || "").trim();
    if (a === "read" || a === "view") return "view";
    if (a === "readAny" || a === "viewAny" || a === "list") return "viewAny";
    if (a === "add" || a === "create") return "create";
    if (a === "addAny" || a === "createAny") return "createAny";
    if (a === "update" || a === "edit") return "update";
    if (a === "updateAny" || a === "editAny") return "updateAny";
    if (a === "delete" || a === "remove") return "delete";
    if (a === "deleteAny" || a === "removeAny") return "deleteAny";
    if (a === "manage" || a === "admin") return "manageAny";
    if (a === "manageAny" || a === "adminAny") return "manageAny";
    return a;
};

const canAbility = (ability, { entityType } = {}) => {
    const a = normalizeAbility(ability);
    const e = entityType || props.entityType;

    const local = permissions.can(e, a);
    const server = serverMeta.value?.capabilities?.[a];
    if (typeof server === "boolean") return local && server;
    return local;
};

const canViewAny = computed(() => canAbility("viewAny"));
const selectedPdfIds = computed(() => (Array.isArray(props.selectedIds) ? props.selectedIds : []));
const canDownloadSelectionPdf = computed(() => canViewAny.value && selectedPdfIds.value.length > 0);

const canManageAny = computed(() => canAbility("manageAny"));

const isColumnAllowed = (col) => {
    const rule = col?.permissions ?? col?.permission ?? null;
    if (!rule) return true;

    if (typeof rule === "function") {
        try {
            return Boolean(rule({
                permissions,
                entityType: props.entityType,
                capabilities: serverMeta.value?.capabilities || null,
            }));
        } catch (e) {
            console.warn("[EntityTanStackTable] column permissions fn failed", e);
            return false;
        }
    }

    // visibleIf : règle conditionnelle (lecture, écriture, etc.)
    const visibleIfFn = rule?.visibleIf;
    if (visibleIfFn && typeof visibleIfFn === "function") {
        try {
            const ctx = {
                permissions,
                entityType: props.entityType,
                capabilities: serverMeta.value?.capabilities || null,
                meta: { capabilities: serverMeta.value?.capabilities || null },
            };
            return Boolean(visibleIfFn(ctx));
        } catch (e) {
            console.warn("[EntityTanStackTable] column visibleIf failed", e);
            return false;
        }
    }

    // Shorthand: { ability: 'manageAny' } OR { abilities: ['viewAny','manageAny'] }
    const ability = rule?.ability;
    const abilities = Array.isArray(rule?.abilities) ? rule.abilities : null;

    if (ability) return canAbility(ability);
    if (abilities) return abilities.every((a) => canAbility(a));

    // Convenience: { manageOnly: true }
    if (rule?.manageOnly) return canManageAny.value;

    return true;
};

const lineRowComponent = computed(() => {
    const et = String(props.entityType || "").trim();
    if (!et) return null;
    return resolveEntityViewComponentSync(et, "line");
});

const resolvedConfig = computed(() => {
    const cfg = props.config || {};
    const filteredColumns = Array.isArray(cfg.columns) ? cfg.columns.filter(isColumnAllowed) : [];
    
    // Ajouter automatiquement la colonne Actions au début si elle n'existe pas déjà
    const hasActionsColumn = filteredColumns.some((col) => col.id === "actions");
    const columnsWithActions = hasActionsColumn
        ? filteredColumns
        : [
              {
                  id: "actions",
                  label: "", // Pas de label (colonne sans nom)
                  hideable: false,
                  isMain: false,
                  sort: { enabled: false },
                  search: { enabled: false },
                  cell: { type: "custom" }, // Type custom pour le rendu spécial
              },
              ...filteredColumns,
          ];

    // Contexte fusionné : meta serveur (characteristics, filterOptions, etc.) pour les cellules
    const mergedContext = {
        ...(cfg._metadata?.context || {}),
        ...serverMeta.value,
        capabilities: serverMeta.value?.capabilities || cfg._metadata?.context?.capabilities || {},
    };

    // Gating minimal, policy-driven (évite d'afficher sélection/bulk quand pas de droits)
    return {
        ...cfg,
        columns: columnsWithActions,
        features: {
            ...(cfg.features || {}),
            selection: {
                ...((cfg.features || {}).selection || {}),
                enabled: (cfg.features || {}).selection?.enabled ? canViewAny.value : false,
            },
            export: {
                ...((cfg.features || {}).export || {}),
                csv: (cfg.features || {}).export?.csv ? canViewAny.value : false,
            },
        },
        _metadata: {
            ...(cfg._metadata || {}),
            context: mergedContext,
        },
    };
});

async function fetchServer() {
    if (!isServerEnabled.value) return;
    const url = effectiveServerUrl.value;
    if (!url) return;

    fetchAbortController?.abort();
    fetchAbortController = new AbortController();

    loading.value = true;
    try {
        const res = await fetch(url, {
            method: "GET",
            headers: { Accept: "application/json" },
            credentials: "same-origin",
            signal: fetchAbortController.signal,
        });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const payload = await res.json();
        const adapted = typeof props.responseAdapter === "function"
            ? props.responseAdapter(payload)
            : payload;

        serverRows.value = Array.isArray(adapted?.rows) ? adapted.rows : [];
        serverMeta.value = adapted?.meta || {};
        
        emit("loaded", { rows: serverRows.value, meta: serverMeta.value });
    } catch (e) {
        if (e?.name === "AbortError") return;
        console.error("[EntityTanStackTable] fetch failed", e);
        serverRows.value = [];
        serverMeta.value = {};
        emit("loaded", { rows: serverRows.value, meta: serverMeta.value });
    } finally {
        loading.value = false;
    }
}

watch(
    () => (isServerEnabled.value ? effectiveServerUrl.value : props.serverUrl),
    () => fetchServer(),
    { immediate: true },
);

const handleServerParamsChange = (params) => {
    if (!props.serverSide || !params) return;
    mergeParams(params);
};

const handleRowClick = (row) => {
    // Le comportement par défaut est volontairement neutre :
    // - la navigation se fait via les cellules `type=route` (ex: colonne "name")
    // - la sélection peut être activée via config.features.selection.clickToSelect
    emit("row-click", row);
};

const handleRefresh = async () => {
    if (isServerEnabled.value) {
        await fetchServer();
    }
    emit("refresh");
};

const { dispatchEntityAction, refreshConfirm, confirmPendingRefresh, cancelPendingRefresh, submitAiConvert, submitAiInject, confirmUpdateDiffSave, confirmUpdateDiffRestore } =
    useEntityActionDispatcher(
        computed(() => props.entityType),
        { onRefresh: () => handleRefresh() },
    );

const handleAction = (actionKey, entity, row) => {
    if (actionKey === "refresh") {
        dispatchEntityAction("refresh", entity);
        return;
    }
    if (actionKey === "copy-to-library") {
        void dispatchEntityAction("copy-to-library", entity);
        return;
    }
    emit("action", actionKey, entity, row);
};

/**
 * Recharge le tableau après une copie vers le grimoire (minimal, modal, header).
 */
const onLibraryCopied = () => {
    void handleRefresh();
};

onMounted(() => {
    window.addEventListener(LIBRARY_COPIED_EVENT, onLibraryCopied);
});

onUnmounted(() => {
    window.removeEventListener(LIBRARY_COPIED_EVENT, onLibraryCopied);
});

const handleDownloadSelectionPdf = async () => {
    if (!canDownloadSelectionPdf.value) return;
    await downloadPdf(selectedPdfIds.value);
};
</script>

<template>
    <div v-if="!canViewAny" class="text-sm text-base-content/60 py-6">
        Accès refusé.
    </div>

    <div v-else class="space-y-2">
        <div v-if="canDownloadSelectionPdf" class="flex justify-end">
            <Btn
                size="xs"
                color="primary"
                variant="outline"
                class="gap-2"
                :disabled="isDownloading"
                type="button"
                @click="handleDownloadSelectionPdf"
            >
                <i class="fa-solid fa-file-pdf" aria-hidden="true"></i>
                PDF sélection ({{ selectedPdfIds.length }})
            </Btn>
        </div>
        <TanStackTable
            :config="resolvedConfig"
            :line-row-component="lineRowComponent"
            :rows="activeRows"
            :loading="loading"
            :filter-options="activeFilterOptions"
            :selected-ids="selectedIds"
            :entity-type="entityType"
            :show-actions-column="true"
            :server-side="serverSide"
            :server-pagination-meta="serverPaginationMeta"
            :server-params="serverParams"
            :initial-filter-values="initialFilterValues"
            @update:server-params="handleServerParamsChange"
            @update:selected-ids="(ids) => { emit('update:selectedIds', ids); emit('update:selected-ids', ids); }"
            @create-request="() => emit('create-request')"
            @keyboard-intent="(p) => emit('keyboard-intent', p)"
            @row-click="handleRowClick"
            @row-dblclick="(row) => emit('row-dblclick', row)"
            @refresh="handleRefresh"
            @action="handleAction"
        />
        <EntityDofusdbRefreshPanel
            :open="refreshConfirm.open"
            :loading="refreshConfirm.loading"
            :applying="refreshConfirm.applying"
            :preview="refreshConfirm.preview"
            :error="refreshConfirm.error"
            :playable="refreshConfirm.playable"
            :entity-label="refreshConfirm.entityLabel"
            :entity-type="refreshConfirm.entityType"
            :show-dofusdb="refreshConfirm.showDofusdb"
            :show-ai="refreshConfirm.showAi"
            :show-json="refreshConfirm.showJson"
            :ai-brief="refreshConfirm.aiBrief"
            :ai-submitting="refreshConfirm.aiSubmitting"
            :ai-error="refreshConfirm.aiError"
            :ai-success="refreshConfirm.aiSuccess"
            :ai-estimate="refreshConfirm.aiEstimate"
            :ai-usage="refreshConfirm.aiUsage"
            :ai-action-label="refreshConfirm.aiActionLabel"
            :diff="refreshConfirm.diff"
            :diff-busy="refreshConfirm.diffBusy"
            @confirm="confirmPendingRefresh"
            @save-diff="confirmUpdateDiffSave"
            @restore-diff="confirmUpdateDiffRestore"
            @close="cancelPendingRefresh"
            @update:ai-brief="(v) => (refreshConfirm.aiBrief = v)"
            @convert="submitAiConvert"
            @inject="submitAiInject"
        />
    </div>
</template>


