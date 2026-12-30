<script setup>
/**
 * TanStackTable Organism
 *
 * @description
 * Tableau générique basé sur TanStack Table 9.
 * - Client-first: tri côté client par défaut sur dataset
 * - Serveur opt-in: géré par wrapper (EntityTanStackTable) via `serverUrl` (Phase 2)
 * - Cellules: rend `Cell{type,value,params}` via `CellRenderer`
 * - Loading: skeleton par cellule (vue colonnes) ; cartes / lignes pour Minimal et Line
 *
 * @see docs/frontend/README.md
 *
 * @example
 * <TanStackTable :config="config" :rows="rows" :loading="loading" />
 */

import { computed, ref, watch, onMounted, onUnmounted, toValue, shallowRef, nextTick } from "vue";
import {
    columnVisibilityFeature,
    createPaginatedRowModel,
    createSortedRowModel,
    rowPaginationFeature,
    rowSortingFeature,
    tableFeatures,
    useTable,
} from "@tanstack/vue-table";
import TanStackTableHeader from "@/Pages/Molecules/table/TanStackTableHeader.vue";
import TanStackTableRow from "@/Pages/Molecules/table/TanStackTableRow.vue";
import TanStackTableSkeletonBody from "@/Pages/Molecules/table/TanStackTableSkeletonBody.vue";
import EntityViewSkeleton from "@/Pages/Molecules/entity/shared/EntityViewSkeleton.vue";
import TanStackTableToolbar from "@/Pages/Molecules/table/TanStackTableToolbar.vue";
import TanStackTableFilters from "@/Pages/Molecules/table/TanStackTableFilters.vue";
import EntityStateFilterChips from "@/Pages/Molecules/table/EntityStateFilterChips.vue";
import { useDevice } from "@/Composables/layout/useDevice";
import TanStackTablePagination from "@/Pages/Molecules/table/TanStackTablePagination.vue";
import Drawer from "@/Pages/Molecules/layout/Drawer.vue";
import { LAYOUT_FIXED_BANNER_BOTTOM_OFFSET_CLASS } from "@/Composables/layout/viewport-breakpoints";
import { useTanStackTablePreferences } from "@/Composables/table/useTanStackTablePreferences";
import { useTableFilterPresets } from "@/Composables/table/useTableFilterPresets";
import { useTableSearch } from "@/Composables/table/useTableSearch";
import { useTableVirtualizer } from "@/Composables/table/useTableVirtualizer";
import { useUxFeedback } from "@/Composables/utils/useUxFeedback";
import { resolveEntityRouteHref } from "@/Composables/entity/entityRouteRegistry";
import { BREAKPOINTS } from "@/Utils/Entity/Constants.js";
import { getEntityConfig, normalizeEntityType } from "@/Entities/entity-registry.js";
import { resolveEntityViewComponentSync } from "@/Utils/entity/resolveEntityViewComponent.js";
import { getRowEntity } from "@/Utils/Entity/rowEntity";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import EntityActions from "@/Pages/Organismes/entity/EntityActions.vue";
import TanStackTableShortcutsModal from "@/Pages/Molecules/table/TanStackTableShortcutsModal.vue";
import { matchTableEnterIntent, matchTablePageIntent, isTableTypingTarget, shouldIgnoreTableRowIntent } from "@/Composables/table/useTanStackTableKeyboard.js";
import { resolveFilterDefaultValue } from "@/Utils/table/resolveFilterDefaultValue.js";
import { shouldDeriveTableFilterOptionsFromRows } from "@/Utils/table/shouldDeriveTableFilterOptions.js";
import { tableInitialSortingState } from "@/Utils/table/tableInitialSort.js";
import {
    isTableRangeActive,
    minFormulaInteger,
    rangeBoundsFromFilterOption,
} from "@/Utils/table/tableRangeFilter.js";
import { bonusNumericForKey } from "@/Utils/entity/bonusJson.js";
import { pickedRangeEntries } from "@/Utils/table/bonusFilter.js";
import { normalizeTableRowId, toSelectedIdSet, selectedSetHas } from "@/Utils/table/normalizeTableRowId.js";
import { focusTableRowById } from "@/Composables/table/useTableRowFocusRestore.js";
import {
    classifyRowPointerModifiers,
    isRowInteractiveTarget as isPointerOnInteractiveEl,
} from "@/Composables/table/useEntityTableRowPointer.js";

/** Mappe entityType → nom de prop attendu par les *ViewMinimal */
const ENTITY_PROP_MAP = {
    "resources": "resource",
    "items": "item",
    "consumables": "consumable",
    "spells": "spell",
    "monsters": "monster",
    "npcs": "npc",
    "breeds": "breed",
    "campaigns": "campaign",
    "scenarios": "scenario",
    "conditions": "condition",
    "creature-traits": "creature-trait",
    "panoplies": "panoply",
    "capabilities": "capability",
    "aptitudes": "aptitude",
    "specializations": "specialization",
    "languages": "language",
    "resource-types": "resourceType",
    "shops": "shop",
};

const props = defineProps({
    /**
     * TanStackTableConfig (spec Table v2)
     */
    config: { type: Object, required: true },
    /**
     * Dataset (TableRow[])
     */
    rows: { type: Array, default: () => [] },
    loading: { type: Boolean, default: false },
    /**
     * Options de filtres (par filterId). Permet au wrapper d'injecter des options serveur.
     */
    filterOptions: { type: Object, default: null },
    /**
     * IDs sélectionnés (mode contrôlé). Si fourni, TanStackTable se synchronise dessus.
     */
    selectedIds: { type: Array, default: null },
    /**
     * Type d'entité (pour la colonne Actions et le menu contextuel).
     */
    entityType: { type: String, default: null },
    /**
     * Afficher la colonne Actions.
     */
    showActionsColumn: { type: Boolean, default: false },
    /**
     * Mode serveur : filtres, tri et pagination gérés côté API.
     * Les rows reçues sont déjà filtrées/triées/paginées.
     */
    serverSide: { type: Boolean, default: false },
    /**
     * Meta pagination du serveur (total, perPage, currentPage, lastPage).
     */
    serverPaginationMeta: { type: Object, default: null },
    /**
     * Params actuels pour le mode serveur (sync depuis le parent).
     */
    serverParams: { type: Object, default: null },
    /**
     * Composant pour la vue Ligne (liste dense verticale).
     * Si fourni et displayMode=line, affiche ResourceLineRow ou équivalent.
     * Sinon, fallback sur Minimal en colonne unique.
     */
    lineRowComponent: { type: Object, default: null },
    /**
     * Valeurs de filtres initiales (ex. query string de l’index Inertia).
     */
    initialFilterValues: { type: Object, default: () => ({}) },
});

const emit = defineEmits([
    "row-click",
    "row-dblclick",
    "sort-change",
    "refresh",
    // Compat: selon les listeners (template) on peut avoir besoin de la forme kebab-case
    "update:selectedIds",
    "update:selected-ids",
    "update:serverParams",
    "create-request",
    "keyboard-intent",
    "action", // Émis pour chaque action d'entité
]);
const { notifySuccess, notifyError, notifyInfo } = useUxFeedback();

const columnsConfig = computed(() => Array.isArray(props.config?.columns) ? props.config.columns : []);

const IMAGE_COLUMN_RE = /\b(image|images|img|icon|icone|avatar|portrait|thumbnail|thumb|illustration|visuel)\b/;
const NAME_COLUMN_RE = /\b(name|nom|title|titre|libelle|label)\b/;

const buildColumnHaystack = (col) => {
    const id = String(col?.id || "").toLowerCase();
    const cellId = String(col?.cellId || "").toLowerCase();
    const label = String(col?.label || "").toLowerCase();
    return `${id} ${cellId} ${label}`;
};

const isImageLikeColumn = (col) => IMAGE_COLUMN_RE.test(buildColumnHaystack(col));
const isNameLikeColumn = (col) => NAME_COLUMN_RE.test(buildColumnHaystack(col));

/**
 * UI (style global du tableau).
 * @see docs/frontend/README.md
 */
const configUiSize = computed(() => String(props.config?.ui?.size || "md"));
const uiColor = computed(() => String(props.config?.ui?.color || "primary"));

const tablePrefsNamespace = computed(() => String(props.config?.id || props.entityType || "table"));

const uiSize = computed(() => configUiSize.value);

// Table variant (stripes)
const uiTableVariant = computed(() => {
    const v = props.config?.ui?.tableVariant ?? props.config?.ui?.variant ?? "zebra";
    return String(v || "zebra");
});

// Background variant (bg-glass-md, bg-soft-md, ...)
const normalizeBgVariant = (v) => {
    if (!v) return { variant: "glass", size: "md" };
    const raw = String(v);

    // Support: "outline-md" / "glass-xl" etc.
    const parts = raw.split("-");
    if (parts.length >= 2) {
        const maybeVariant = parts[0];
        const maybeSize = parts[1];
        return { variant: maybeVariant, size: maybeSize };
    }

    return { variant: raw, size: String(props.config?.ui?.bgSize ?? "md") };
};

const bgSettings = computed(() => {
    // Priorité: bgVariant explicite, sinon variant (compat)
    const v = props.config?.ui?.bgVariant ?? props.config?.ui?.variant ?? "glass";
    const { variant, size } = normalizeBgVariant(v);

    // si variant est un mode table (zebra/plain), fallback background glass
    if (["zebra", "striped", "plain", "default"].includes(variant)) {
        return { variant: "glass", size: String(props.config?.ui?.bgSize ?? "md") };
    }

    return { variant, size };
});

const bgVariant = computed(() => bgSettings.value.variant);
const bgSize = computed(() => {
    const s = String(bgSettings.value.size || "md");
    if (s === "xs") return "xs";
    if (s === "sm") return "sm";
    if (s === "lg") return "lg";
    if (s === "xl") return "xl";
    if (s === "2xl") return "2xl";
    if (s === "3xl") return "3xl";
    return "md";
});

/**
 * Couleur de fond du tableau (neutral par défaut).
 * On conserve `uiColor` pour les éléments interactifs (boutons, toggles, etc.).
 */
const bgColor = computed(() => {
    const c = String(props.config?.ui?.bgColor || "neutral");
    if (c === "primary") return "primary";
    if (c === "secondary") return "secondary";
    if (c === "accent") return "accent";
    if (c === "info") return "info";
    if (c === "success") return "success";
    if (c === "warning") return "warning";
    if (c === "error") return "error";
    return "neutral";
});

// IMPORTANT: pas de concaténation de classes Tailwind/DaisyUI.
const bgVariantSizeClass = computed(() => {
    const v = bgVariant.value;
    const s = bgSize.value;

    if (v === "glass") {
        if (s === "xs") return "bg-glass-xs";
        if (s === "sm") return "bg-glass-sm";
        if (s === "lg") return "bg-glass-lg";
        if (s === "xl") return "bg-glass-xl";
        if (s === "2xl") return "bg-glass-2xl";
        if (s === "3xl") return "bg-glass-3xl";
        return "bg-glass-md";
    }
    if (v === "ghost") {
        if (s === "xs") return "bg-ghost-xs";
        if (s === "sm") return "bg-ghost-sm";
        if (s === "lg") return "bg-ghost-lg";
        if (s === "xl") return "bg-ghost-xl";
        return "bg-ghost-md";
    }
    if (v === "soft") {
        if (s === "xs") return "bg-soft-xs";
        if (s === "sm") return "bg-soft-sm";
        if (s === "lg") return "bg-soft-lg";
        if (s === "xl") return "bg-soft-xl";
        return "bg-soft-md";
    }
    if (v === "outline") {
        if (s === "xs") return "bg-outline-xs";
        if (s === "sm") return "bg-outline-sm";
        if (s === "lg") return "bg-outline-lg";
        if (s === "xl") return "bg-outline-xl";
        return "bg-outline-md";
    }
    if (v === "dash") {
        if (s === "xs") return "bg-dash-xs";
        if (s === "sm") return "bg-dash-sm";
        if (s === "lg") return "bg-dash-lg";
        if (s === "xl") return "bg-dash-xl";
        return "bg-dash-md";
    }

    // fallback
    if (s === "xs") return "bg-glass-xs";
    if (s === "sm") return "bg-glass-sm";
    if (s === "lg") return "bg-glass-lg";
    if (s === "xl") return "bg-glass-xl";
    if (s === "2xl") return "bg-glass-2xl";
    if (s === "3xl") return "bg-glass-3xl";
    return "bg-glass-md";
});

const bgColorClass = computed(() => {
    const c = bgColor.value;
    if (c === "primary") return "bg-color-primary";
    if (c === "secondary") return "bg-color-secondary";
    if (c === "accent") return "bg-color-accent";
    if (c === "info") return "bg-color-info";
    if (c === "success") return "bg-color-success";
    if (c === "warning") return "bg-color-warning";
    if (c === "error") return "bg-color-error";
    return "bg-color-neutral";
});

const tableVariantClass = computed(() => {
    // DaisyUI: `table-zebra` (stripes) est la variante principale utilisée ici.
    if (uiTableVariant.value === "zebra" || uiTableVariant.value === "striped") return "table-zebra";
    if (uiTableVariant.value === "plain" || uiTableVariant.value === "default") return "";
    return "table-zebra";
});
const tableAriaLabel = computed(() => {
    const entity = String(props.entityType || props.config?.id || "").trim();
    if (entity) return `Tableau ${entity}`;
    return "Tableau de données";
});

const tableSizeClass = computed(() => {
    // DaisyUI table sizes: table-xs / table-sm / table-md / table-lg
    if (uiSize.value === "xs") return "table-xs";
    if (uiSize.value === "sm") return "table-sm";
    if (uiSize.value === "lg") return "table-lg";
    return "table-md";
});

const bgClass = computed(() => {
    // Classes SCSS (resources/scss/src/_bg.scss) : explicites
    return `${bgVariantSizeClass.value} ${bgColorClass.value}`;
});

const rowSelectedBgClass = computed(() => {
    const c = uiColor.value;
    if (c === "primary") return "bg-primary/10";
    if (c === "secondary") return "bg-secondary/10";
    if (c === "accent") return "bg-accent/10";
    if (c === "info") return "bg-info/10";
    if (c === "success") return "bg-success/10";
    if (c === "warning") return "bg-warning/10";
    if (c === "error") return "bg-error/10";
    if (c === "neutral") return "bg-neutral/10";
    return "bg-base-200/50";
});

// Préférences (colonnes visibles + pageSize + displayMode + tri)
const prefs = useTanStackTablePreferences(props.config?.id, {
    visibleColumns: {},
    pageSize: props.config?.features?.pagination?.perPage?.default ?? 25,
    displayMode: "minimal",
    sorting: [],
});

/** Composant Minimal pour la vue grille (flex-wrap) */
const minimalViewComponent = computed(() => {
    const et = String(props.entityType || "").trim();
    if (!et) return null;
    return resolveEntityViewComponentSync(et, "minimal");
});

/** Afficher la grille Minimal (mode minimal + entityType + composant dispo) */
const showMinimalGrid = computed(() => prefs.displayMode.value === "minimal" && minimalViewComponent.value && props.entityType);

/** Afficher la vue Ligne (liste dense verticale) */
const showLineView = computed(() => prefs.displayMode.value === "line" && (props.lineRowComponent || (minimalViewComponent.value && props.entityType)));

/** Colonnes masquables : pertinent uniquement en vue tableau (colonnes). */
const effectiveColumnVisibilityEnabled = computed(
    () => Boolean(props.config?.features?.columnVisibility?.enabled) && prefs.displayMode.value === "table",
);

/** Récupère l'entité depuis une row (rowParams.entity ou fallback via Model) */
function getEntityFromRow(row, entityType) {
    const entity = getRowEntity(row);
    if (entity && entity !== row) return entity;
    const et = normalizeEntityType(entityType);
    const cfg = getEntityConfig(et);
    const Model = cfg?.model;
    if (!Model) return null;
    const data = { id: row?.id ?? row?.original?.id };
    Object.assign(data, row?.original || {}, row?.rowParams || {});
    delete data.entity;
    return new Model(data);
}

/** Nom de prop pour le composant Minimal (resource, item, spell, etc.) */
function getEntityPropName(entityType) {
    const et = normalizeEntityType(entityType);
    return ENTITY_PROP_MAP[et] ?? "entity";
}

/** Menu contextuel pour la vue Minimal */
const minimalContextMenuVisible = ref(false);
const minimalContextMenuPosition = ref({ x: 0, y: 0 });
const minimalContextMenuRow = ref(null);
const handleMinimalContextMenu = (e, row) => {
    if (!props.entityType) return;
    e.preventDefault();
    e.stopPropagation();
    minimalContextMenuPosition.value = { x: e.clientX, y: e.clientY };
    minimalContextMenuRow.value = row;
    minimalContextMenuVisible.value = true;
};
const closeMinimalContextMenu = () => {
    const rid = minimalContextMenuRow.value?.id;
    minimalContextMenuVisible.value = false;
    minimalContextMenuRow.value = null;
    nextTick(() => focusTableRowById(rid));
};
const handleMinimalContextAction = (actionKey, entity, row) => {
    closeMinimalContextMenu();
    emit("action", actionKey, entity || getEntityFromRow(row, props.entityType), row);
};
const minimalContextEntity = computed(() => (minimalContextMenuRow.value ? getEntityFromRow(minimalContextMenuRow.value, props.entityType) : null));

const filterPresets = ref([]);
const selectedPresetId = ref("");
const hasSavedPresets = computed(() => Array.isArray(filterPresets.value) && filterPresets.value.length > 0);
const presetFileInput = ref(null);
const showPresetPanel = ref(false);
const ariaLiveMessage = ref("");
const { listPresets, createPreset, updatePreset, deletePreset } = useTableFilterPresets();
const presetsLoading = ref(false);
const presetsEnabled = computed(() => {
    const fromProp = String(props.entityType || "");
    const fromConfig = String(props.config?._metadata?.entityType || props.config?.entityType || "");
    return Boolean(fromProp || fromConfig);
});
const presetEntityType = computed(() => {
    const fromProp = String(props.entityType || "").trim();
    if (fromProp) return fromProp;
    return String(props.config?._metadata?.entityType || props.config?.entityType || "").trim();
});
const activePreset = computed(() => {
    const id = String(selectedPresetId.value || "");
    if (!id) return null;
    return (filterPresets.value || []).find((preset) => preset.id === id) || null;
});
const defaultPreset = computed(() => {
    return (filterPresets.value || []).find((preset) => preset.isDefault) || null;
});
const canRestoreDefaultPreset = computed(() => {
    if (!defaultPreset.value) return false;
    if (!activePreset.value) return true;
    return defaultPreset.value.id !== activePreset.value.id;
});
const normalizeForPresetComparison = (value) => {
    if (Array.isArray(value)) {
        return value
            .map((item) => normalizeForPresetComparison(item))
            .sort((a, b) => String(a).localeCompare(String(b)));
    }
    if (value && typeof value === "object") {
        const sortedKeys = Object.keys(value).sort();
        const result = {};
        for (const key of sortedKeys) {
            result[key] = normalizeForPresetComparison(value[key]);
        }
        return result;
    }
    if (typeof value === "boolean") return value;
    if (value === null || typeof value === "undefined") return "";
    return String(value);
};
const isActivePresetDirty = computed(() => {
    if (!activePreset.value) return false;
    const presetSnapshot = {
        searchText: String(activePreset.value.searchText || ""),
        filters: normalizeForPresetComparison(activePreset.value.filters || {}),
    };
    const currentSearch = getCurrentSearch();
    const currentSnapshot = {
        searchText: currentSearch,
        filters: normalizeForPresetComparison(activeFilters.value || {}),
    };
    return JSON.stringify(presetSnapshot) !== JSON.stringify(currentSnapshot);
});

const normalizePresetPayload = (rawPresets) => {
    if (!Array.isArray(rawPresets)) return [];
    return rawPresets
        .map((preset) => {
            const id = String(preset?.id || `${Date.now()}_${Math.random()}`);
            const name = String(preset?.name || "").trim();
            if (!name) return null;
            return {
                id,
                name,
                searchText: String(preset?.searchText || ""),
                filters: typeof preset?.filters === "object" && preset?.filters !== null ? { ...preset.filters } : {},
                createdAt: Number(preset?.createdAt || Date.now()),
                isDefault: Boolean(preset?.isDefault),
            };
        })
        .filter(Boolean)
        .slice(0, 20);
};

const reloadPresetsFromApi = async () => {
    if (!presetsEnabled.value || !presetEntityType.value) {
        filterPresets.value = [];
        selectedPresetId.value = "";
        return;
    }

    presetsLoading.value = true;
    try {
        const presets = await listPresets({
            entityType: presetEntityType.value,
            tableId: tablePrefsNamespace.value,
            includeGlobal: true,
        });
        filterPresets.value = normalizePresetPayload(presets.map((preset) => ({
            id: preset.id,
            name: preset.name,
            searchText: preset.searchText,
            filters: preset.filters,
            createdAt: preset.createdAt,
            isDefault: preset.isDefault,
            tableId: preset.tableId,
            entityType: preset.entityType,
            limit: preset.limit,
        })));

        const hasSelected = selectedPresetId.value
            && filterPresets.value.some((preset) => preset.id === selectedPresetId.value);
        if (!hasSelected) {
            selectedPresetId.value = "";
        }

        // Ne pas appliquer le preset par défaut en mode serveur : l'utilisateur a pu
        // déjà taper dans la recherche ; l'auto-apply effacerait son input.
        if (!hasSelected && defaultPreset.value && !props.serverSide) {
            applyPresetById(defaultPreset.value.id);
            notifyInfo(`Preset par défaut appliqué : "${defaultPreset.value.name}".`);
        }
    } catch {
        notifyError("Impossible de charger les presets depuis la base.");
        filterPresets.value = [];
    } finally {
        presetsLoading.value = false;
    }
};

const applyPresetById = (presetId) => {
    const preset = (filterPresets.value || []).find((p) => p.id === presetId);
    if (!preset) return;
    setFilters(preset.filters || {});
    applySearchValue(preset.searchText || "");
    applyFilters();
    selectedPresetId.value = preset.id;
};

const handlePresetSelectionChange = (event) => {
    const presetId = String(event?.target?.value || "");
    selectedPresetId.value = presetId;
    if (!presetId) return;
    applyPresetById(presetId);
};

const saveCurrentPreset = () => {
    if (typeof window === "undefined" || !presetsEnabled.value || !presetEntityType.value) return;
    const name = window.prompt("Nom du preset de filtres", "")?.trim();
    if (!name) return;

    createPreset({
        entityType: presetEntityType.value,
        tableId: tablePrefsNamespace.value,
        name,
        searchText: String(searchText.value || ""),
        filters: { ...(activeFilters.value || {}) },
        limit: Number(paginationState.value?.pageSize || 25),
        isDefault: false,
    })
        .then(async (created) => {
            await reloadPresetsFromApi();
            selectedPresetId.value = created.id;
            notifySuccess(`Preset "${name}" sauvegardé.`);
        })
        .catch(() => {
            notifyError("Erreur lors de la sauvegarde du preset.");
        });
};

const deleteSelectedPreset = () => {
    const id = String(selectedPresetId.value || "");
    if (!id) return;
    const current = (filterPresets.value || []).find((p) => p.id === id);
    deletePreset(id)
        .then(async () => {
            selectedPresetId.value = "";
            await reloadPresetsFromApi();
            notifyInfo(`Preset "${current?.name || id}" supprimé.`);
        })
        .catch(() => {
            notifyError("Erreur lors de la suppression du preset.");
        });
};

const renameSelectedPreset = () => {
    const id = String(selectedPresetId.value || "");
    if (!id || typeof window === "undefined") return;
    const current = (filterPresets.value || []).find((p) => p.id === id);
    if (!current) return;
    const nextName = window.prompt("Nouveau nom du preset", current.name)?.trim();
    if (!nextName) return;
    updatePreset(id, { name: nextName })
        .then(async () => {
            await reloadPresetsFromApi();
            notifySuccess(`Preset renommé en "${nextName}".`);
        })
        .catch(() => {
            notifyError("Erreur lors du renommage du preset.");
        });
};

const setSelectedPresetAsDefault = () => {
    const id = String(selectedPresetId.value || "");
    if (!id) return;
    const current = (filterPresets.value || []).find((p) => p.id === id);
    updatePreset(id, { isDefault: true })
        .then(async () => {
            await reloadPresetsFromApi();
            notifySuccess(`Preset "${current?.name || id}" défini par défaut.`);
        })
        .catch(() => {
            notifyError("Erreur lors de la définition du preset par défaut.");
        });
};

const restoreDefaultPreset = () => {
    if (!defaultPreset.value) return;
    applyPresetById(defaultPreset.value.id);
};

const restoreActivePreset = () => {
    if (!activePreset.value) return;
    applyPresetById(activePreset.value.id);
    notifyInfo(`Retour au preset actif : "${activePreset.value.name}".`);
};

const updateActivePresetInPlace = () => {
    const active = activePreset.value;
    if (!active) return;
    updatePreset(active.id, {
        searchText: String(searchText.value || ""),
        filters: { ...(activeFilters.value || {}) },
        limit: Number(paginationState.value?.pageSize || 25),
    })
        .then(async () => {
            await reloadPresetsFromApi();
            notifySuccess(`Preset "${active.name}" mis à jour.`);
        })
        .catch(() => {
            notifyError("Erreur lors de la mise à jour du preset.");
        });
};

const exportPresetsJson = () => {
    if (!hasSavedPresets.value) return;
    const payload = {
        version: 1,
        namespace: tablePrefsNamespace.value,
        exportedAt: new Date().toISOString(),
        presets: filterPresets.value,
    };
    const blob = new Blob([JSON.stringify(payload, null, 2)], { type: "application/json" });
    const url = URL.createObjectURL(blob);
    const a = document.createElement("a");
    a.href = url;
    a.download = `table-presets-${tablePrefsNamespace.value}.json`;
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
    notifyInfo("Presets exportés en JSON.");
};

const triggerImportPresets = () => {
    presetFileInput.value?.click();
};

const togglePresetPanel = () => {
    showPresetPanel.value = !showPresetPanel.value;
};

const importPresetsFromFile = async (event) => {
    const file = event?.target?.files?.[0];
    if (!file) return;
    try {
        const text = await file.text();
        const parsed = JSON.parse(text);
        const incoming = normalizePresetPayload(parsed?.presets || parsed);
        if (!incoming.length) {
            notifyError("Aucun preset valide trouvé dans le fichier importé.");
            return;
        }

        for (const preset of incoming) {
            // Import en "upsert by name" simplifié côté client.
            const exists = (filterPresets.value || []).find((p) => p.name === preset.name);
            if (exists) {
                await updatePreset(exists.id, {
                    searchText: preset.searchText || "",
                    filters: preset.filters || {},
                    isDefault: Boolean(preset.isDefault),
                });
            } else {
                await createPreset({
                    entityType: presetEntityType.value,
                    tableId: tablePrefsNamespace.value,
                    name: preset.name,
                    searchText: preset.searchText || "",
                    filters: preset.filters || {},
                    isDefault: Boolean(preset.isDefault),
                });
            }
        }

        await reloadPresetsFromApi();
        notifySuccess(`${incoming.length} preset(s) importé(s).`);
    } catch {
        notifyError("Import JSON invalide.");
    } finally {
        if (event?.target) event.target.value = "";
    }
};

// Utiliser directement le ref pour garantir la réactivité maximale
// Le ref est déjà réactif et se met à jour automatiquement
const visibleColumns = prefs.visibleColumns;
const touchedColumns = prefs.touchedColumns;

/**
 * La visibilité des colonnes a 3 sources (priorité) :
 * - choix utilisateur (prefs.visibleColumns[id] === true/false)
 * - visibilité responsive (col.defaultVisible[xs|sm|md|lg|xl])
 * - fallback (col.defaultHidden / sinon visible)
 *
 * IMPORTANT:
 * - on n'écrit PAS les defaults responsive dans localStorage, sinon ils deviennent "figés"
 *   et ne suivent plus les changements de taille d'écran.
 */
const effectiveVisibleColumns = computed(() => {
    const prefsMap = visibleColumns.value || {};
    const touched = new Set(Array.isArray(touchedColumns.value) ? touchedColumns.value : []);
    const size = currentScreenSize.value;
    const next = {};

    for (const col of columnsConfig.value || []) {
        if (!col?.id) continue;

        // Colonnes non masquables / main = toujours visibles
        if (col?.hideable === false || col?.isMain) {
            next[col.id] = true;
            continue;
        }

        // Colonnes essentielles: toujours visibles pour garder "Actions > Image > Nom"
        if (isImageLikeColumn(col) || isNameLikeColumn(col)) {
            next[col.id] = true;
            continue;
        }

        // 1) choix explicite utilisateur (uniquement si la colonne a été "touchée")
        if (touched.has(col.id) && typeof prefsMap[col.id] === "boolean") {
            next[col.id] = prefsMap[col.id];
            continue;
        }

        // 2) visibilité responsive (descriptor/table.defaultVisible)
        const dv = col?.defaultVisible;
        if (dv && typeof dv === "object" && typeof dv?.[size] === "boolean") {
            next[col.id] = dv[size];
            continue;
        }

        // 3) fallback historique: defaultHidden
        if (typeof col?.defaultHidden === "boolean") {
            next[col.id] = !col.defaultHidden;
            continue;
        }

        next[col.id] = true;
        }

    return next;
});

// Sécurité: si une colonne non-masquable est forcée à false en prefs, on la remet à true.
watch(
    () => columnsConfig.value.map((c) => `${c?.id}:${c?.hideable === false ? 1 : 0}:${c?.isMain ? 1 : 0}`).join("|"),
    () => {
        const current = prefs.visibleColumns.value || {};
        let changed = false;
        for (const col of columnsConfig.value || []) {
            if (!col?.id) continue;
            if (col?.hideable === false || col?.isMain) {
                if (current[col.id] === false) {
                    current[col.id] = true;
                    changed = true;
                }
            }
        }
        if (changed) prefs.visibleColumns.value = { ...current };
    },
    { immediate: true },
);

// Colonnes visibles (source de vérité = prefs.visibleColumns)
// On ne dépend pas de TanStack pour le rendu car on rend nos propres cellules.
const visibleColumnsFromTable = computed(() => {
    const visCols = effectiveVisibleColumns.value || {};
    const visible = (columnsConfig.value || []).filter((col) => {
        if (!col?.id || col.id === "actions") return false;
        // Colonnes non masquables / main = toujours visibles
        if (col?.hideable === false || col?.isMain) return true;
        return visCols[col.id] !== false;
    });

    const getColumnPriority = (col) => {
        // Image en priorité (juste après "actions")
        if (isImageLikeColumn(col)) {
            return 1;
        }

        // Nom/titre immédiatement après l'image
        if (isNameLikeColumn(col)) {
            return 2;
        }

        return 10;
    };

    return visible
        .map((col, index) => ({ col, index, priority: getColumnPriority(col) }))
        .sort((a, b) => {
            if (a.priority !== b.priority) return a.priority - b.priority;
            return a.index - b.index;
        })
        .map((entry) => entry.col);
});

// Colonnes sans "actions" pour les filtres (utiliser toutes les colonnes configurées)
const columnsWithoutActions = computed(() => {
    return (columnsConfig.value || []).filter((col) => col.id !== 'actions');
});

/** Colonnes triables (pour dropdown « Trier par ») */
const sortableColumns = computed(() =>
    (columnsWithoutActions.value || []).filter((col) => Boolean(col?.sort?.enabled))
);

const sortEnabled = computed(() => sortableColumns.value.length > 0);

// Search + Filters (client-first)
const searchEnabled = computed(() => Boolean(props.config?.features?.search?.enabled));
const searchPlaceholder = computed(() => props.config?.features?.search?.placeholder || "Rechercher…");
const searchDebounceMs = computed(() => Number(props.config?.features?.search?.debounceMs ?? 150));

const filtersEnabled = computed(() => Boolean(props.config?.features?.filters?.enabled));
const hasFilterableColumns = computed(() => {
    return (columnsWithoutActions.value || []).some(
        (c) => Boolean(c?.filter?.id && c?.filter?.type) && c.filter.type !== "text",
    );
});
const filterOptions = computed(() => {
    if (props.filterOptions && typeof props.filterOptions === "object") return props.filterOptions;
    return props.config?.filterOptions || {};
});

/**
 * Options de filtre résolues, par priorité :
 * - options serveur (`props.filterOptions` / `config.filterOptions`)
 * - options statiques du descriptor (`col.filter.options`), libellés inclus
 * - lignes chargées, si `optionsMode === "rows"` ou s’il n’existe aucune liste
 */
const resolvedFilterOptions = computed(() => {
    const base = (filterOptions.value && typeof filterOptions.value === "object") ? filterOptions.value : {};
    const out = { ...base };

    const shouldDerive = (col) => shouldDeriveTableFilterOptionsFromRows(col?.filter, base?.[col?.filter?.id]);

    const rows = Array.isArray(props.rows) ? props.rows : [];
    for (const col of columnsWithoutActions.value || []) {
        if (!shouldDerive(col)) continue;
        const f = col.filter;
        const id = f.id;

        const values = new Set();
        for (const row of rows) {
            const v = getFilterValueFor(row, col);
            if (v === null || typeof v === "undefined") continue;
            const s = typeof v === "boolean" ? (v ? "1" : "0") : String(v);
            if (!s) continue;
            values.add(s);
        }

        const arr = Array.from(values);
        const numeric = arr.every((x) => x !== "" && Number.isFinite(Number(x)));
        arr.sort((a, b) => numeric ? (Number(a) - Number(b)) : a.localeCompare(b, "fr"));

        const max = Number(f?.ui?.maxOptions ?? 250);
        const sliced = Number.isFinite(max) && max > 0 ? arr.slice(0, max) : arr;

        out[id] = sliced.map((v) => ({ value: v, label: v }));
    }

    return out;
});
const activeFilters = ref({});

/**
 * Clone les valeurs de filtre pour ne pas partager les tableaux avec les props
 * (sinon un deep watch parent/enfant se déclenche à chaque mutation).
 *
 * @param {unknown} value
 * @returns {unknown}
 */
function cloneFilterValue(value) {
    if (Array.isArray(value)) {
        return value.map((item) => item);
    }
    if (value && typeof value === "object") {
        return { ...value };
    }
    return value;
}

/**
 * Signature stable des filtres (ignore l’identité des objets / tableaux).
 *
 * @param {unknown} source
 * @returns {string}
 */
function serializeFilterValues(source) {
    const raw = source && typeof source === "object" ? source : {};
    const normalized = {};
    for (const key of Object.keys(raw).sort()) {
        const value = raw[key];
        if (value === null || typeof value === "undefined" || value === "") {
            continue;
        }
        normalized[key] = Array.isArray(value) ? value.map((item) => String(item)) : value;
    }
    return JSON.stringify(normalized);
}

/**
 * Applique les filtres initiaux (query / défauts page) sans écraser
 * les autres clés déjà saisies par l’utilisateur.
 *
 * @param {unknown} source
 */
function applyInitialFilterValues(source) {
    const initial = source && typeof source === "object" ? source : {};
    const incoming = {};
    for (const [key, value] of Object.entries(initial)) {
        if (value === null || typeof value === "undefined" || value === "") {
            continue;
        }
        incoming[key] = cloneFilterValue(value);
    }
    if (Object.keys(incoming).length === 0) {
        return;
    }

    const current = activeFilters.value || {};
    const next = { ...current };
    let changed = false;
    for (const [key, value] of Object.entries(incoming)) {
        if (serializeFilterValues({ [key]: next[key] }) === serializeFilterValues({ [key]: value })) {
            continue;
        }
        next[key] = value;
        changed = true;
    }
    if (changed) {
        activeFilters.value = next;
    }
}

applyInitialFilterValues(props.initialFilterValues);

watch(
    () => serializeFilterValues(props.initialFilterValues),
    () => {
        applyInitialFilterValues(props.initialFilterValues);
    },
);

const tableSearch = useTableSearch({
    serverSide: computed(() => props.serverSide),
    activeFilters,
    debounceMs: searchDebounceMs,
    onServerParamsChange: (params) => emit("update:serverParams", params),
});

const {
    searchText,
    effectiveSearchDisplayValue,
    handleSearchInput,
    applySearchValue,
    clearSearch,
    getCurrentSearch,
    searchDisplayValue,
} = tableSearch;

watch(
    () => props.serverParams?.search,
    (s) => {
        if (!props.serverSide) return;
        const next = String(s ?? "");
        if (searchDisplayValue.value !== next) {
            searchDisplayValue.value = next;
        }
    },
);

const hasActiveFilters = computed(() => {
    const filters = activeFilters.value || {};
    const cols = columnsWithoutActions.value || [];
    return Object.entries(filters).some(([key, value]) => {
        if (Array.isArray(value)) return value.length > 0;
        if (value === null || typeof value === "undefined") return false;
        if (typeof value === "boolean") return value;
        if (typeof value === "object") {
            const col = cols.find((c) => c?.filter?.id === key);
            if (col?.filter?.type === "picked-range") {
                return pickedRangeEntries(value).length > 0;
            }
            const bounds = rangeBoundsFromFilterOption(
                filterOptions.value?.[key],
                { min: 0, max: 20 },
                col?.filter?.ui || {},
            );
            return isTableRangeActive(value, bounds);
        }
        return String(value).trim() !== "";
    });
});

/**
 * Appliquer des filtres par défaut (déclaratifs) si fournis sur les colonnes.
 * Exemple d'usage dans un descriptor:
 * table: { filterable: { id: 'item_type_id', type: 'multi', defaultByLabel: ['Amulette'] } }
 *
 * Règle: on ne remplace jamais un filtre déjà défini (même vide) par le user.
 * @returns {boolean}
 */
const applyDefaultFilters = () => {
    const current = activeFilters.value || {};
    const next = { ...current };
    let changed = false;
    const optionsById = resolvedFilterOptions.value || {};

    for (const col of columnsWithoutActions.value || []) {
        const f = col?.filter;
        if (!f?.id || !f?.type) continue;
        if (Object.prototype.hasOwnProperty.call(next, f.id)) continue;
        const resolved = resolveFilterDefaultValue(f, optionsById[f.id] || []);
        if (typeof resolved === "undefined") continue;
        next[f.id] = resolved;
        changed = true;
    }

    if (!changed) return false;
    activeFilters.value = next;
    return true;
};

const clearAllQueryState = () => {
    resetFilters();
    clearSearch();
};

const normalize = (s) => {
    const v = String(s ?? "").toLowerCase();
    // simple diacritics-insensitive
    return v.normalize("NFD").replace(/\p{Diacritic}/gu, "");
};

// Taille "réactive" basée sur la largeur du conteneur du tableau (pas la fenêtre).
// But: dans un layout avec panneau latéral, la fenêtre peut être XL mais le tableau est "md".
const currentScreenSize = ref("md");
const tableContainerEl = ref(null);
const tableContainerWidth = ref(null);

const resolveScreenSizeFromWidth = (width) => {
    const w = Number(width);
    if (!Number.isFinite(w) || w <= 0) return "md";
    if (w < BREAKPOINTS.sm) return "xs";
    if (w < BREAKPOINTS.md) return "sm";
    if (w < BREAKPOINTS.lg) return "md";
    if (w < BREAKPOINTS.xl) return "lg";
    return "xl";
};

const updateScreenSize = (forcedWidth = null) => {
    const w = forcedWidth
        ?? tableContainerEl.value?.clientWidth
        ?? (typeof window !== "undefined" ? window.innerWidth : null);
    tableContainerWidth.value = (typeof w === "number" && Number.isFinite(w)) ? w : null;
    currentScreenSize.value = resolveScreenSizeFromWidth(w);
};

onMounted(() => {
    if (typeof document !== "undefined") document.addEventListener("click", closeMinimalContextMenu);
    tableHostedInModal.value = Boolean(
        tableRootRef.value?.closest?.("dialog, [role='dialog'], .modal, [data-entity-surface]"),
    );
    reloadPresetsFromApi();

    if (typeof window !== "undefined") {
        // Fallback : si ResizeObserver non supporté, on suit le resize fenêtre.
        window.addEventListener("resize", () => updateScreenSize());
        updateScreenSize();

        // Source de vérité: largeur du conteneur du tableau.
        if (typeof ResizeObserver !== "undefined") {
            const ro = new ResizeObserver((entries) => {
                const entry = entries?.[0];
                const w = entry?.contentRect?.width;
                updateScreenSize(typeof w === "number" ? w : null);
            });
            if (tableContainerEl.value) ro.observe(tableContainerEl.value);
            // stocker sur l'élément pour cleanup
            tableContainerEl.value.__krosmozResizeObserver = ro;
        }
    }
});

watch(
    () => `${presetEntityType.value}|${tablePrefsNamespace.value}`,
    () => {
        reloadPresetsFromApi();
    },
);

onUnmounted(() => {
    if (typeof document !== "undefined") document.removeEventListener("click", closeMinimalContextMenu);
    if (typeof window !== "undefined") {
        window.removeEventListener("resize", () => updateScreenSize());
        try {
            const ro = tableContainerEl.value?.__krosmozResizeObserver;
            if (ro && typeof ro.disconnect === "function") ro.disconnect();
        } catch {
            // ignore
        }
    }
});

const getCellFor = (row, col) => {
    const cellId = col?.cellId || col?.id;
    
    // Génération à la volée pour Resource (et autres entités avec modèles)
    // IMPORTANT: Ne pas utiliser row.cells car cela peut causer des problèmes de réactivité
    // et de partage de données entre les lignes. Chaque cellule doit être générée à la volée.
    const entity = row?.rowParams?.entity;
    if (entity && typeof entity.toCell === "function") {
        // Récupérer la configuration de la colonne pour le format
        const colFormat = col?.format?.[currentScreenSize.value] || col?.format?.md || {};
        const entityId = row?.id;
        let fallbackHref = "";
        if (
            props.entityType
            && entityId !== null
            && typeof entityId !== "undefined"
            && !col?.cell?.href
        ) {
            fallbackHref = resolveEntityRouteHref(props.entityType, "show", entityId);
            if (!fallbackHref) {
                const entityTypePath = String(props.entityType || "").trim();
                fallbackHref = entityTypePath ? `/entities/${entityTypePath}/${entityId}` : "";
            }
        }
        
        // Récupérer les descriptors avec le contexte complet stocké dans _metadata
        const context = props.config?._metadata?.context || {};
        const descriptors = props.entityType ? getEntityConfig(props.entityType)?.getDescriptors?.(context) : {};
        // Aligner le contexte UI (chips taille / hostilité : icon-only en ligne ou grille minimal)
        const displayMode = prefs.displayMode.value;
        const cellUiContext =
            displayMode === "line" ? "line" : displayMode === "minimal" ? "minimal" : "table";
        // Générer la cellule via entity.toCell()
        const cell = entity.toCell(cellId, {
            size: currentScreenSize.value,
            context: cellUiContext,
            format: colFormat,
            href: col?.cell?.href || fallbackHref, // fallback show route par entité si aucun href explicite
            ctx: context, // Contexte complet (meta serveur inclus: capabilities, filterOptions, characteristics, etc.)
            config: descriptors, // Passer les descriptors pour que BaseModel puisse utiliser display.cell
        });
        
        if (cell) {
            // Mettre en cache la cellule générée pour éviter de la régénérer
            // IMPORTANT: Ne pas muter directement row.cells car cela peut causer des problèmes de réactivité
            // On retourne directement la cellule, le cache sera géré par le modèle lui-même
            return cell;
        }
    }

    // Note: buildCell a été supprimé, on utilise directement entity.toCell() ci-dessus

    // Convenience: colonne "id" sans cellule dédiée (le row.id existe toujours)
    if (cellId === "id" && (row?.id !== null && typeof row?.id !== "undefined")) {
        const v = row.id;
        return { type: "text", value: v, params: { sortValue: v, searchValue: String(v) } };
    }

    // Fallback final : cellule vide
    return { type: "text", value: "—", params: { sortValue: "", searchValue: "" } };
};

const getFilterValueFor = (row, col) => {
    if (typeof col?.filter?.filterValue === "function") {
        try {
            return col.filter.filterValue(row);
        } catch {
            // fallback
        }
    }
    const cell = getCellFor(row, col);
    if (typeof cell?.params?.filterValue !== "undefined") return cell.params.filterValue;

    // Fallback important: certains filtres portent sur un champ "technique" (ex: *_id)
    // alors que la cellule affiche un label (ex: "Type"). Dans ce cas on utilise
    // la valeur brute du backend quand elle est disponible dans rowParams.entity.
    const filterId = col?.filter?.id;
    const entity = row?.rowParams?.entity;
    // `entity` est une instance de modèle (BaseModel). Les valeurs brutes sont dans `_data`.
    // On évite hasOwnProperty(entity, ...) qui ne marche pas avec les getters.
    if (filterId && entity && typeof entity === "object") {
        const raw = entity?._data;
        if (raw && typeof raw === "object" && Object.prototype.hasOwnProperty.call(raw, filterId)) {
            const v = raw?.[filterId];
        if (typeof v !== "undefined") return v;
        }
    }

    return cell?.value ?? null;
};

const passesFilter = (row, col) => {
    const f = col?.filter;
    if (!f?.id || !f?.type) return true;
    const raw = activeFilters.value?.[f.id];
    if (raw === null || typeof raw === "undefined" || raw === "") return true;
    if (Array.isArray(raw) && raw.length === 0) return true;

    const rowValue = getFilterValueFor(row, col);

    const toComparable = (v) => {
        if (v === null || typeof v === "undefined") return "";
        if (typeof v === "boolean") return v ? "1" : "0";
        return String(v);
    };

    if (f.type === "boolean") {
        const want = String(raw) === "1" || String(raw).toLowerCase() === "true";

        // Important: éviter Boolean("0") === true
        const rowBool = (() => {
            if (typeof rowValue === "boolean") return rowValue;
            const s = String(rowValue ?? "").toLowerCase();
            if (s === "1" || s === "true" || s === "yes" || s === "oui") return true;
            if (s === "0" || s === "false" || s === "no" || s === "non") return false;
            return Boolean(rowValue);
        })();

        return rowBool === want;
    }

    if (f.type === "toggle") {
        // raw === true => actif (filtrer sur true), sinon pas de filtre (déjà géré en amont)
        if (raw !== true) return true;
        const rowBool = (() => {
            if (typeof rowValue === "boolean") return rowValue;
            const s = String(rowValue ?? "").toLowerCase();
            if (s === "1" || s === "true" || s === "yes" || s === "oui") return true;
            if (s === "0" || s === "false" || s === "no" || s === "non") return false;
            return Boolean(rowValue);
        })();
        return rowBool === true;
    }

    if (f.type === "text") {
        return normalize(rowValue).includes(normalize(raw));
    }

    if (f.type === "range") {
        const bounds = rangeBoundsFromFilterOption(
            filterOptions.value?.[f.id],
            { min: 0, max: 20 },
            f.ui || {},
        );
        if (!isTableRangeActive(raw, bounds)) return true;
        const n = minFormulaInteger(rowValue);
        if (n === null) return false;
        const min = Number(raw.min);
        const max = Number(raw.max);
        if (Number.isFinite(min) && n < min) return false;
        if (Number.isFinite(max) && n > max) return false;
        return true;
    }

    if (f.type === "picked-range") {
        const entries = pickedRangeEntries(raw);
        if (entries.length === 0) return true;
        const entity = getRowEntity(row);
        const bonusRaw = entity?._data?.bonus ?? entity?.bonus ?? getFilterValueFor(row, col);
        for (const entry of entries) {
            const n = bonusNumericForKey(bonusRaw, entry.key);
            if (n === null) return false;
            if (!entry.bounds) continue;
            if (entry.bounds.min !== null && n < entry.bounds.min) return false;
            if (entry.bounds.max !== null && n > entry.bounds.max) return false;
        }
        return true;
    }

    // multi
    if (Array.isArray(raw)) {
        const selected = new Set(raw.map((v) => toComparable(v)).filter((s) => s !== ""));
        if (selected.size === 0) return true;
        if (Array.isArray(rowValue)) {
            const rowSet = new Set(rowValue.map((v) => toComparable(v)));
            return [...selected].some((s) => rowSet.has(s));
        }
        return selected.has(toComparable(rowValue));
    }

    // select (default)
    return toComparable(rowValue) === toComparable(raw);
};

const getSearchValueFor = (row, col) => {
    if (typeof col?.search?.searchValue === "function") {
        try {
            return col.search.searchValue(row);
        } catch {
            // fallback
        }
    }
    const cell = getCellFor(row, col);
    if (typeof cell?.params?.searchValue !== "undefined") return cell.params.searchValue;
    return cell?.value ?? "";
};

const rowMatchesClientSearch = (row, search) => {
    const haystacks = [];
    const entity = getRowEntity(row);
    if (entity && typeof entity === "object") {
        haystacks.push(entity.name, entity.title, entity.description);
    }
    const searchableCols = columnsWithoutActions.value.filter((c) => c?.search?.enabled);
    const cols = searchableCols.length > 0 ? searchableCols : columnsWithoutActions.value;
    for (const col of cols) {
        haystacks.push(getSearchValueFor(row, col));
    }
    return haystacks.some((v) => normalize(String(v ?? "")).includes(search));
};

const filteredRows = computed(() => {
    if (props.serverSide) {
        return props.rows || [];
    }
    const rows = props.rows || [];
    const search = normalize(searchText.value);

    return rows.filter((row) => {
        // filters
        if (filtersEnabled.value) {
            for (const col of columnsWithoutActions.value) {
                if (!passesFilter(row, col)) return false;
            }
        }

        // search
        if (!searchEnabled.value || !search) return true;
        return rowMatchesClientSearch(row, search);
    });
});
const emptyState = computed(() => {
    const totalRows = Array.isArray(props.rows) ? props.rows.length : 0;
    const hasSearch = getCurrentSearch().length > 0;
    const hasFilters = hasActiveFilters.value;

    if (totalRows === 0) {
        return {
            title: "Aucune donnée disponible",
            description: "Aucun enregistrement n'est encore disponible pour cette vue.",
            canReset: false,
        };
    }
    if (hasSearch || hasFilters) {
        return {
            title: "Aucun résultat avec les filtres actuels",
            description: "Essaie d'élargir la recherche ou de réinitialiser les filtres.",
            canReset: true,
        };
    }
    return {
        title: "Aucun résultat",
        description: "La liste ne contient aucun élément visible pour le moment.",
        canReset: false,
    };
});

// État de tri : utiliser directement le format TanStack Table
const sortingState = ref([]);

/** Hydratation unique depuis les prefs (colonnes triables connues). */
let didHydrateSortFromPrefs = false;

const getSortValue = (row, col) => {
    const cell = getCellFor(row, col);
    const v = cell?.params?.sortValue;
    if (typeof v !== "undefined") return v;
    return cell?.value ?? null;
};

// Utiliser shallowRef pour les colonnes TanStack pour garantir la réactivité
const tanstackColumnsRef = shallowRef([]);

// Fonction pour mettre à jour les colonnes TanStack
const updateTanStackColumns = () => {
    tanstackColumnsRef.value = columnsWithoutActions.value.map((col) => {
        const canSort = Boolean(col?.sort?.enabled);

        const def = {
            id: col.id,
            accessorFn: (row) => {
                if (typeof col?.sort?.sortValue === "function") {
                    try {
                        return col.sort.sortValue(row);
                    } catch {
                        return getSortValue(row, col);
                    }
                }
                return getSortValue(row, col);
            },
            enableSorting: canSort,
        };
        // IMPORTANT: ne pas passer sortFn si ce n'est pas une fonction.
        // Sinon TanStack peut tenter de l'appeler directement et crasher (sortFn is not a function).
        if (typeof col?.sort?.sortingFn === "function") {
            def.sortFn = col.sort.sortingFn;
        }
        return def;
    });
};

// Watch pour mettre à jour les colonnes TanStack quand columnsWithoutActions change
watch(
    () => columnsWithoutActions.value.map((c) => c.id).join(","),
    () => {
        updateTanStackColumns();
    },
    { immediate: true }
);

const setFilters = (v) => {
    activeFilters.value = v || {};
    if (props.serverSide) {
        scheduleServerFilterApply();
    }
};
const resetFilters = () => {
    if (_filterApplyTimeout) {
        clearTimeout(_filterApplyTimeout);
        _filterApplyTimeout = null;
    }
    activeFilters.value = {};
    applyDefaultFilters();
    paginationState.value = { ...paginationState.value, pageIndex: 0 };
    if (props.serverSide) {
        emit("update:serverParams", {
            filters: { ...(activeFilters.value || {}) },
            page: 1,
        });
    }
};
let _filterApplyTimeout = null;
const scheduleServerFilterApply = () => {
    if (_filterApplyTimeout) clearTimeout(_filterApplyTimeout);
    _filterApplyTimeout = setTimeout(() => {
        _filterApplyTimeout = null;
        applyFilters();
    }, 200);
};
const applyFilters = () => {
    paginationState.value = { ...paginationState.value, pageIndex: 0 };
    if (props.serverSide) {
        emit("update:serverParams", {
            filters: { ...(activeFilters.value || {}) },
            page: 1,
        });
    }
};

watch(
    () =>
        columnsWithoutActions.value
            .map((c) => `${c?.id}:${c?.filter?.id || ""}:${c?.filter?.type || ""}:${typeof c?.filter?.defaultValue !== "undefined" || c?.filter?.defaultByLabel || c?.filter?.defaultByDofusTypeId ? "1" : "0"}`)
            .join("|"),
    () => {
        if (applyDefaultFilters() && props.serverSide) {
            scheduleServerFilterApply();
        }
    },
    { immediate: true },
);

watch(
    () =>
        columnsWithoutActions.value
            .filter((col) => {
                const f = col?.filter;
                if (!f?.id) return false;
                return (
                    typeof f.defaultValue !== "undefined"
                    || Boolean(f.defaultByLabel)
                    || Boolean(f.defaultByDofusTypeId)
                );
            })
            .map((col) => {
                const id = col.filter.id;
                const opts = resolvedFilterOptions.value?.[id];
                return `${id}:${Array.isArray(opts) ? opts.length : 0}`;
            })
            .join("|"),
    () => {
        if (applyDefaultFilters() && props.serverSide) {
            scheduleServerFilterApply();
        }
    },
);

onUnmounted(() => {
    if (_filterApplyTimeout) {
        clearTimeout(_filterApplyTimeout);
        _filterApplyTimeout = null;
    }
});

const paginationState = ref({
    pageIndex: 0,
    pageSize: prefs.pageSize.value || (props.config?.features?.pagination?.perPage?.default ?? 25),
});

watch(
    () => paginationState.value.pageSize,
    (n) => prefs.setPageSize(n),
);

watch(
    () => [searchText.value, JSON.stringify(activeFilters.value), columnsWithoutActions.value.map((c) => c.id).join(",")].join("|"),
    () => {
        if (!props.serverSide) {
            // Reset page quand le dataset change (client-side uniquement)
            paginationState.value = { ...paginationState.value, pageIndex: 0 };
        }
    },
);

// En mode serveur : garder paginationState en sync avec serverParams.
// La recherche est contrôlée via effectiveSearchDisplayValue (serverParams.search), plus de sync searchText.
watch(
    () => [props.serverSide, props.serverParams?.page, props.serverParams?.pageSize],
    () => {
        if (props.serverSide && props.serverParams) {
            const p = props.serverParams;
            const page = Math.max(1, p?.page ?? 1);
            const pageSize = Number(p?.pageSize ?? 25) || 25;
            paginationState.value = { pageIndex: page - 1, pageSize };
        }
    },
    { immediate: true },
);

// Clé réactive pour forcer le re-render du tableau quand les colonnes changent
const columnsKey = ref(0);

// Watch pour incrémenter la clé quand:
// - la liste des colonnes change (nouvelle config / permissions)
// - la visibilité change (prefs visibleColumns)
// But: certains sous-composants utilisent du memo/caching; on force un repaint du <table>.
watch(
    () => [
        columnsWithoutActions.value.map((c) => c.id).join(","),
        JSON.stringify(visibleColumns.value || {}),
    ].join("|"),
    () => {
        // Incrémenter la clé pour forcer le re-render du tableau
        columnsKey.value++;
    },
);

// État de visibilité des colonnes pour TanStack Table
const columnVisibilityState = computed(() => {
    const visCols = visibleColumns.value || {};
    const state = {};
    for (const col of columnsConfig.value || []) {
        if (!col?.id) continue;
        // Colonnes non masquables / main = toujours visibles
        if (col?.hideable === false || col?.isMain) {
            state[col.id] = true;
        } else {
            // Utiliser la préférence utilisateur, ou true par défaut
            state[col.id] = visCols[col.id] !== false;
        }
    }
    return state;
});

const tableFeaturesConfig = tableFeatures({
    columnVisibilityFeature,
    rowSortingFeature,
    rowPaginationFeature,
    ...(props.serverSide
        ? {}
        : {
            sortedRowModel: createSortedRowModel(),
            paginatedRowModel: createPaginatedRowModel(),
        }),
});

// Utiliser directement les refs/computed pour TanStack Table
// TanStack Table détecte mieux les changements avec des refs/computed directs
const table = useTable({
    features: tableFeaturesConfig,
    get data() {
        return filteredRows.value;
    },
    get columns() {
        return tanstackColumnsRef.value;
    },
    manualPagination: props.serverSide,
    manualSorting: props.serverSide,
    isMultiSortEvent: (e) => Boolean(e?.shiftKey),
    maxMultiSortColCount: 8,
    pageCount: props.serverSide ? (props.serverPaginationMeta?.lastPage ?? 1) : undefined,
    state: {
        get sorting() {
            return sortingState.value;
        },
        get pagination() {
            return toValue(paginationState);
        },
        get columnVisibility() {
            return columnVisibilityState.value;
        },
    },
    onSortingChange: (updater) => {
        const next = typeof updater === "function" ? updater(sortingState.value) : updater;
        sortingState.value = next;
        prefs.setSorting(Array.isArray(next) ? next : []);
        if (props.serverSide) {
            const firstSort = Array.isArray(next) && next.length > 0 ? next[0] : null;
            const sortsPayload = Array.isArray(next)
                ? next.map((s) => {
                    const col = (columnsWithoutActions.value || []).find((c) => c.id === s.id);
                    return {
                        field: col?.sort?.field || s.id,
                        dir: s.desc ? "desc" : "asc",
                    };
                })
                : [];
            emit("update:serverParams", {
                sorts: sortsPayload,
                sort: sortsPayload[0]?.field || firstSort?.id || "id",
                order: firstSort?.desc ? "desc" : "asc",
                page: 1,
            });
        }
        const firstSort = Array.isArray(next) && next.length > 0 ? next[0] : null;
        if (firstSort) {
            emit("sort-change", { sortBy: firstSort.id, sortOrder: firstSort.desc ? "desc" : "asc" });
        } else {
            emit("sort-change", { sortBy: "", sortOrder: "asc" });
        }
    },
    onPaginationChange: (updater) => {
        const next = typeof updater === "function" ? updater(paginationState.value) : updater;
        paginationState.value = next;
        if (props.serverSide) {
            emit("update:serverParams", {
                page: (next?.pageIndex ?? 0) + 1,
                pageSize: next?.pageSize ?? 25,
            });
        }
    },
    onColumnVisibilityChange: (updater) => {
        const next = typeof updater === "function" ? updater(columnVisibilityState.value) : updater;
        // Mettre à jour les préférences utilisateur
        for (const [colId, isVisible] of Object.entries(next)) {
            prefs.setColumnVisible(colId, isVisible);
        }
    },
});

watch(
    () => sortableColumns.value.map((c) => c.id).join(","),
    () => {
        if (didHydrateSortFromPrefs || !sortableColumns.value.length) return;
        const allowed = new Set(sortableColumns.value.map((c) => c.id));
        const raw = prefs.sorting.value || [];
        let merged = raw.filter((s) => s && allowed.has(s.id)).map((s) => ({ id: s.id, desc: Boolean(s.desc) }));
        didHydrateSortFromPrefs = true;
        if (!merged.length) {
            merged = tableInitialSortingState(props.config, allowed);
        }
        if (!merged.length) return;
        sortingState.value = merged;
        nextTick(() => {
            try {
                table.setSorting(merged);
            } catch {
                /* table pas prêt */
            }
        });
    },
    { immediate: true },
);

const rowsToRender = computed(() => {
    return table.getRowModel().rows.map((r) => r.original);
});

// Virtualisation (optionnel, pour tableaux client avec 500+ lignes)
const virtualizationConfig = computed(() => props.config?.features?.virtualization ?? {});
const virtualizationEnabled = computed(
    () => Boolean(virtualizationConfig.value?.enabled) && !props.serverSide,
);
const virtualizationMinRows = computed(
    () => Number(virtualizationConfig.value?.minRows ?? 500) || 500,
);
const shouldVirtualize = computed(
    () => virtualizationEnabled.value && rowsToRender.value.length >= virtualizationMinRows.value,
);

// tableContainerEl sert de scroll parent pour la virtualisation
const { virtualItems, totalSize, isEnabled: virtualizationActive } = useTableVirtualizer({
    parentRef: tableContainerEl,
    rowCount: computed(() => rowsToRender.value.length),
    rowHeight: Number(virtualizationConfig.value?.rowHeight ?? 48) || 48,
    enabled: shouldVirtualize,
});

const handleSort = (col) => {
    if (!col?.sort?.enabled) return;
    // Utiliser l'API TanStack Table pour le tri
    const currentSort = sortingState.value.find((s) => s.id === col.id);
    if (currentSort) {
        // Inverser l'ordre si déjà trié
        const newSort = currentSort.desc ? [] : [{ id: col.id, desc: true }];
        table.setSorting(newSort);
    } else {
        // Nouveau tri
        table.setSorting([{ id: col.id, desc: false }]);
    }
};

/**
 * Applique le tri depuis le panneau multi-critères (toolbar).
 * @param {Array<{ id: string, desc: boolean }>} next
 */
const applySortingFromPanel = (next) => {
    const list = Array.isArray(next) ? next : [];
    table.setSorting(list);
};

const skeletonRows = computed(() => Number(props.config?.ui?.skeletonRows ?? 8));

/** Visible seulement sur la carte minimale déployée (ou si déjà cochée). */
const MINIMAL_SELECTION_CHECKBOX_CLASS =
    "absolute top-2 left-2 z-[110] flex items-center justify-center opacity-0 pointer-events-none group-hover/minrow:opacity-100 group-hover/minrow:pointer-events-auto group-focus-within/minrow:opacity-100 group-focus-within/minrow:pointer-events-auto group-has-[.entity-minimal-card--expanded]/minrow:opacity-100 group-has-[.entity-minimal-card--expanded]/minrow:pointer-events-auto";

// Pagination config
const paginationEnabled = computed(() => Boolean(props.config?.features?.pagination?.enabled));
const perPageOptions = computed(() => props.config?.features?.pagination?.perPage?.options || [10, 25, 50, 100]);

// En mode serveur, utiliser la meta pagination pour l'UI
// (pageCount n'est pas réactif dans TanStack Table Vue, donc on ne peut pas se fier à getCanNextPage etc.)
const paginationPageCount = computed(() => {
    if (props.serverSide && props.serverPaginationMeta?.lastPage != null) {
        return Number(props.serverPaginationMeta.lastPage) || 1;
    }
    return table?.getPageCount?.() ?? 1;
});
const paginationTotalRows = computed(() => {
    if (props.serverSide && props.serverPaginationMeta?.total != null) {
        return Number(props.serverPaginationMeta.total) || 0;
    }
    return filteredRows.value.length;
});
const paginationCanPrev = computed(() => {
    if (props.serverSide) {
        const page = Math.max(1, props.serverParams?.page ?? 1);
        return page > 1;
    }
    return table?.getCanPreviousPage?.() ?? false;
});
const paginationCanNext = computed(() => {
    if (props.serverSide) {
        const page = Math.max(1, props.serverParams?.page ?? 1);
        const lastPage = paginationPageCount.value;
        return page < lastPage;
    }
    return table?.getCanNextPage?.() ?? false;
});

// Selection
const selectionEnabled = computed(() => Boolean(props.config?.features?.selection?.enabled));

const checkboxMode = computed(() => props.config?.features?.selection?.checkboxMode || "auto");
const clickToSelect = computed(() => Boolean(props.config?.features?.selection?.clickToSelect));
const selectedIds = ref(new Set());

// Sync contrôlé (selectedIds prop -> internal Set)
watch(
    () => props.selectedIds,
    (next) => {
        if (!Array.isArray(next)) return;
        selectedIds.value = toSelectedIdSet(next);
    },
    { immediate: true },
);

const emitSelection = () => {
    const next = Array.from(selectedIds.value);
    emit("update:selectedIds", next);
    emit("update:selected-ids", next);
};

const selectedCount = computed(() => selectedIds.value.size);
const showSelectionCheckboxes = computed(() => {
    if (!selectionEnabled.value) return false;
    if (checkboxMode.value === "none") return false;
    return true;
});

const pageRows = computed(() => table.getRowModel().rows.map((r) => r.original));

const isSelected = (row) => selectedSetHas(selectedIds.value, row?.id);

const allSelectedOnPage = computed(() => {
    const rows = pageRows.value || [];
    if (!rows.length) return false;
    return rows.every((r) => isSelected(r));
});

const someSelectedOnPage = computed(() => {
    const rows = pageRows.value || [];
    if (!rows.length) return false;
    const count = rows.filter((r) => isSelected(r)).length;
    return count > 0 && count < rows.length;
});

const toggleRow = (row, checked) => {
    const id = normalizeTableRowId(row?.id);
    if (id === null) return;
    const next = new Set(selectedIds.value);
    if (checked) next.add(id);
    else next.delete(id);
    selectedIds.value = next;
    emitSelection();
};

const toggleAllOnPage = (checked) => {
    const rows = pageRows.value || [];
    const next = new Set(selectedIds.value);
    for (const r of rows) {
        const id = normalizeTableRowId(r?.id);
        if (id === null) continue;
        if (checked) next.add(id);
        else next.delete(id);
    }
    selectedIds.value = next;
    emitSelection();
};

const clearSelection = () => {
    selectedIds.value = new Set();
    emitSelection();
};

const handleRefresh = async () => {
    emit("refresh");
    applyFilters();
    await reloadPresetsFromApi();
    notifyInfo("Table actualisée.");
};

watch(
    () => selectedCount.value,
    (count, prev) => {
        if (count === prev) return;
        ariaLiveMessage.value = `${count} élément${count > 1 ? "s" : ""} sélectionné${count > 1 ? "s" : ""}.`;
    },
    { immediate: true },
);

const handleRowClick = (row) => {
    emit("row-click", row);
    if (!selectionEnabled.value || !clickToSelect.value) return;
    const willSelect = !isSelected(row);
    toggleRow(row, willSelect);
};

/**
 * Clic ligne : Ctrl/Méta → page entité, Alt → édition, sinon sélection (toggle si `clickToSelect`).
 * @param {object} row
 * @param {MouseEvent} [event]
 */
const handleRowPointer = (row, event) => {
    if (event && isPointerOnInteractiveEl(event)) return;
    const mod = classifyRowPointerModifiers(event);
    if (mod === "page") {
        event?.preventDefault?.();
        emit("keyboard-intent", { type: "open-show-page", row });
        return;
    }
    if (mod === "edit") {
        event?.preventDefault?.();
        emit("keyboard-intent", { type: "open-edit", row });
        return;
    }
    handleRowClick(row);
};

const tableRootRef = ref(null);
const shortcutsModalOpen = ref(false);
/** Tiroir des filtres (portable ou tableau dans un modal). */
const filtersDrawerOpen = ref(false);
/** Panneau repliable des filtres, sous la recherche, en page large. */
const filtersPanelOpen = ref(false);
/** Tableau rendu dans un modal (`dialog`, surface d’entité…). */
const tableHostedInModal = ref(false);
const { isMobile } = useDevice();
/** Tiroir sur portable et dans un modal ; collapse inline sinon. */
const filtersUseDrawer = computed(() => Boolean(isMobile.value || tableHostedInModal.value));

/**
 * Ouvre ou ferme les filtres : tiroir (portable / modal) ou panneau sous la recherche.
 */
const toggleFiltersUi = () => {
    if (filtersUseDrawer.value) {
        filtersDrawerOpen.value = !filtersDrawerOpen.value;
        filtersPanelOpen.value = false;
        return;
    }
    filtersPanelOpen.value = !filtersPanelOpen.value;
    filtersDrawerOpen.value = false;
};

watch(filtersUseDrawer, (useDrawer) => {
    if (useDrawer) {
        filtersPanelOpen.value = false;
        return;
    }
    filtersDrawerOpen.value = false;
});
const selectionBarBottomClass = LAYOUT_FIXED_BANNER_BOTTOM_OFFSET_CLASS;

/**
 * Déplace le focus entre les blocs `[data-table-row-focus]` (ligne tableau ou carte ligne/minimal).
 * @param {KeyboardEvent} e
 * @param {HTMLElement|null} root
 */
function moveRowFocusInTable(e, root) {
    if (!root) return false;
    const key = String(e.key || "").toLowerCase();
    if (key !== "arrowdown" && key !== "arrowup") return false;
    const typing = isTableTypingTarget(e.target);
    if (typing) return false;
    const nodes = [...root.querySelectorAll("[data-table-row-focus]")];
    if (!nodes.length) return false;
    const rowEl = e.target?.closest?.("[data-table-row-focus]");
    let idx = rowEl ? nodes.indexOf(rowEl) : -1;
    if (idx < 0) {
        idx = key === "arrowdown" ? -1 : nodes.length;
    }
    const nextIdx =
        key === "arrowdown"
            ? Math.min(nodes.length - 1, idx + 1)
            : Math.max(0, idx - 1);
    e.preventDefault();
    e.stopPropagation();
    nodes[nextIdx]?.focus?.();
    return true;
}

/**
 * Clavier sur le bloc ligne (vues ligne / minimal) : Espace, Entrée, flèches.
 * @param {KeyboardEvent} e
 * @param {object} row
 */
function handleLineRowBlockKeydown(e, row) {
    const root = tableRootRef.value;
    if (!root) return;
    if (!root.contains(e.target)) return;
    if (shouldIgnoreTableRowIntent(e)) return;

    const key = String(e.key || "").toLowerCase();

    if (key === " " || e.code === "Space") {
        e.preventDefault();
        e.stopPropagation();
        if (selectionEnabled.value && clickToSelect.value) {
            toggleRow(row, !isSelected(row));
        }
        return;
    }

    const enterIntent = matchTableEnterIntent(e);
    if (enterIntent) {
        e.preventDefault();
        e.stopPropagation();
        emit("keyboard-intent", { type: enterIntent, row });
        return;
    }

    if (key === "arrowdown" || key === "arrowup") {
        moveRowFocusInTable(e, root);
    }
}

const goPaginationNext = () => {
    if (!paginationEnabled.value) return;
    if (props.serverSide) {
        emit("update:serverParams", {
            page: Math.min(paginationPageCount.value, (props.serverParams?.page ?? 1) + 1),
        });
    } else {
        table.nextPage();
    }
};

const goPaginationPrev = () => {
    if (!paginationEnabled.value) return;
    if (props.serverSide) {
        emit("update:serverParams", { page: Math.max(1, (props.serverParams?.page ?? 1) - 1) });
    } else {
        table.previousPage();
    }
};

function findRowFromTableFocus() {
    let el = document.activeElement;
    const root = tableRootRef.value;
    if (!root) return null;
    while (el && el !== root) {
        const id = el?.dataset?.rowId;
        if (id !== undefined && id !== "") {
            return pageRows.value.find((r) => String(r?.id) === String(id)) ?? null;
        }
        el = el.parentElement;
    }
    return null;
}

/**
 * Ouvre le menu actions (équivalent clic droit) pour une ligne — utilisé par Alt+O.
 *
 * @param {object} row
 */
function openRowActionsContextMenu(row) {
    const idRaw = row?.id;
    if (idRaw === undefined || idRaw === null) return;
    const root = tableRootRef.value;
    if (!root) return;
    const safeId = String(idRaw);
    const host = root.querySelector(
        `[data-table-row-focus][data-row-id="${typeof CSS !== "undefined" && CSS.escape ? CSS.escape(safeId) : safeId.replace(/"/g, "")}"]`,
    );
    if (!host) return;
    const target = host.querySelector("[data-row-contextmenu-target]") || host;
    const r = target.getBoundingClientRect();
    const x = r.left + Math.min(120, Math.max(24, r.width * 0.45));
    const y = r.top + Math.min(48, Math.max(16, r.height * 0.35));
    target.dispatchEvent(
        new MouseEvent("contextmenu", {
            bubbles: true,
            cancelable: true,
            clientX: x,
            clientY: y,
            view: typeof window !== "undefined" ? window : undefined,
            button: 2,
        }),
    );
}

/**
 * Raccourcis lorsque le focus est dans la zone tableau (tabindex sur le conteneur).
 */
function handleTableKeydown(e) {
    const root = tableRootRef.value;
    if (!root) return;
    if (!root.contains(e.target) && e.target !== root) return;

    const typing = isTableTypingTarget(e.target);
    const rowIntentBlocked = shouldIgnoreTableRowIntent(e);
    const key = String(e.key || "").toLowerCase();

    if (typing) {
        return;
    }

    const pageIntent = matchTablePageIntent(e);
    if (pageIntent === "next") {
        e.preventDefault();
        goPaginationNext();
        return;
    }
    if (pageIntent === "prev") {
        e.preventDefault();
        goPaginationPrev();
        return;
    }
    if ((e.ctrlKey || e.metaKey) && e.shiftKey && key === "a") {
        e.preventDefault();
        if (selectionEnabled.value) {
            if (allSelectedOnPage.value) {
                toggleAllOnPage(false);
            } else {
                toggleAllOnPage(true);
            }
        }
        return;
    }
    if ((e.ctrlKey || e.metaKey) && !e.shiftKey && key === "a") {
        e.preventDefault();
        if (selectionEnabled.value) toggleAllOnPage(true);
        return;
    }
    if ((e.ctrlKey || e.metaKey) && !e.shiftKey && key === "d") {
        e.preventDefault();
        if (selectionEnabled.value) clearSelection();
        return;
    }

    if (rowIntentBlocked) {
        return;
    }

    if (e.altKey && !e.ctrlKey && !e.metaKey && (key === "o" || e.code === "KeyO")) {
        e.preventDefault();
        const row = findRowFromTableFocus();
        if (row) openRowActionsContextMenu(row);
        return;
    }

    if (key === " " || e.code === "Space") {
        const row = findRowFromTableFocus();
        if (!row || !selectionEnabled.value || !clickToSelect.value) return;
        e.preventDefault();
        toggleRow(row, !isSelected(row));
        return;
    }

    if (key === "enter") {
        const row = findRowFromTableFocus();
        if (!row) return;
        const intent = matchTableEnterIntent(e);
        if (intent) {
            e.preventDefault();
            emit("keyboard-intent", { type: intent, row });
        }
        return;
    }

    if (key === "e" && e.altKey && !e.ctrlKey && !e.metaKey) {
        e.preventDefault();
        const row = findRowFromTableFocus();
        if (row) emit("keyboard-intent", { type: "open-edit", row });
        return;
    }

    if (key === "arrowdown" || key === "arrowup") {
        moveRowFocusInTable(e, root);
    }
}

const toggleColumnVisibility = (col, forcedVisible = null) => {
    if (!col?.id) return;
    if (col?.hideable === false || col?.isMain) {
        prefs.setColumnVisible(col.id, true);
        // Forcer la mise à jour via TanStack Table
        table.setColumnVisibility((prev) => ({ ...prev, [col.id]: true }));
        return;
    }
    // Mode déterministe si la toolbar fournit la valeur
    let newVisibility = null;
    if (typeof forcedVisible === "boolean") {
        newVisibility = forcedVisible;
    } else {
        // Fallback: toggle
    const currentValue = visibleColumns.value?.[col.id];
    const isCurrentlyVisible = currentValue !== false; // undefined ou true = visible
        newVisibility = !isCurrentlyVisible;
    }
    prefs.setColumnVisible(col.id, newVisibility);
    // Mettre à jour via TanStack Table
    table.setColumnVisibility((prev) => ({ ...prev, [col.id]: newVisibility }));
};

const resetColumnsToDefaults = () => {
    prefs.resetColumns();
    try {
        table.setColumnVisibility({});
    } catch {
        // ignore
    }
};

// CSV export (Phase 1: export rows filtrées/triées, ou sélection si active)
const exportEnabled = computed(() => Boolean(props.config?.features?.export?.csv));
const exportFilename = computed(() => props.config?.features?.export?.filename || `${props.config?.id || "table"}.csv`);

const toCsvCell = (value) => {
    const v = value === null || typeof value === "undefined" ? "" : String(value);
    if (/[",\n]/.test(v)) return `"${v.replaceAll('"', '""')}"`;
    return v;
};

const downloadCsv = (filename, csvText) => {
    const blob = new Blob([csvText], { type: "text/csv;charset=utf-8" });
    const url = URL.createObjectURL(blob);
    const a = document.createElement("a");
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
};

const handleExport = () => {
    if (!exportEnabled.value) return;

    const cols = columnsWithoutActions.value;
    const headers = cols.map((c) => toCsvCell(c.label || c.id)).join(",");

    const allSorted = table.getPrePaginatedRowModel().rows.map((r) => r.original);
    const selected = selectedCount.value
        ? allSorted.filter((r) => selectedIds.value.has(r.id))
        : allSorted;

    const lines = selected.map((row) => {
        return cols.map((col) => {
            const cell = getCellFor(row, col);
            return toCsvCell(cell?.value ?? "");
        }).join(",");
    });

    downloadCsv(exportFilename.value, [headers, ...lines].join("\n"));
};
</script>

<template>
    <div
        ref="tableRootRef"
        class="@container/table space-y-2 outline-none"
        tabindex="-1"
        @keydown="handleTableKeydown"
    >
        <div class="sr-only" aria-live="polite" aria-atomic="true">{{ ariaLiveMessage }}</div>
        <!-- Toolbar (Header) -->
        <div class="relative px-3 py-2" :class="[bgClass]">
            <TanStackTableToolbar
                :search-enabled="searchEnabled"
                :search-value="effectiveSearchDisplayValue"
                :search-placeholder="searchPlaceholder"
                :ui-size="uiSize"
                :ui-color="uiColor"
                :column-visibility-enabled="effectiveColumnVisibilityEnabled"
                :columns="columnsConfig"
                :visible-columns="effectiveVisibleColumns"
                :sort-enabled="sortEnabled"
                :sortable-columns="sortableColumns"
                :sorting="sortingState"
                :export-enabled="exportEnabled"
                :refresh-enabled="true"
                :selection-count="selectedCount"
                @update:search="handleSearchInput"
                @toggle-column="toggleColumnVisibility"
                @reset-columns="resetColumnsToDefaults"
                @update:sorting="applySortingFromPanel"
                @export="handleExport"
                @refresh="handleRefresh"
                @clear-selection="clearSelection"
            >
                <template #search-trailing>
                    <EntityStateFilterChips
                        v-if="filtersEnabled && hasFilterableColumns"
                        :columns="columnsWithoutActions"
                        :filter-values="activeFilters"
                        :filter-options="resolvedFilterOptions"
                        @update:filters="setFilters"
                    />
                </template>
                <template #leading>
                    <Btn
                        v-if="filtersEnabled && hasFilterableColumns"
                        size="xs"
                        variant="outline"
                        :color="uiColor"
                        class="gap-2"
                        aria-label="Ouvrir les filtres"
                        :aria-expanded="filtersUseDrawer ? filtersDrawerOpen : filtersPanelOpen"
                        @click="toggleFiltersUi"
                    >
                        <Icon source="fa-solid fa-filter" size="sm" alt="" />
                        <span>Filtre</span>
                        <span
                            v-if="hasActiveFilters"
                            class="badge badge-sm badge-primary"
                            aria-hidden="true"
                        >●</span>
                    </Btn>
                </template>
                <template #trailing>
                    <span class="hidden text-xs text-base-content/70 @md/table:inline">Vue</span>
                    <Btn
                        size="xs"
                        :variant="prefs.displayMode.value === 'line' ? 'glass' : 'ghost'"
                        :color="uiColor"
                        title="Vue ligne (liste dense verticale)"
                        aria-label="Vue ligne"
                        @click="prefs.setDisplayMode('line')"
                    >
                        <i class="fa-solid fa-list-ul @md/table:mr-1" aria-hidden></i>
                        <span class="hidden @md/table:inline">Ligne</span>
                    </Btn>
                    <Btn
                        size="xs"
                        :variant="prefs.displayMode.value === 'minimal' ? 'glass' : 'ghost'"
                        :color="uiColor"
                        title="Vue minimal (grille de cartes)"
                        aria-label="Vue minimal"
                        @click="prefs.setDisplayMode('minimal')"
                    >
                        <i class="fa-solid fa-grip @md/table:mr-1" aria-hidden></i>
                        <span class="hidden @md/table:inline">Minimal</span>
                    </Btn>
                    <Btn
                        size="xs"
                        :variant="prefs.displayMode.value === 'table' ? 'glass' : 'ghost'"
                        :color="uiColor"
                        title="Vue tableau (colonnes)"
                        aria-label="Vue colonnes"
                        @click="prefs.setDisplayMode('table')"
                    >
                        <i class="fa-solid fa-table-columns @md/table:mr-1" aria-hidden></i>
                        <span class="hidden @md/table:inline">Colonne</span>
                    </Btn>
                    <Btn
                        v-if="presetsEnabled"
                        size="xs"
                        :variant="showPresetPanel ? 'glass' : 'ghost'"
                        :color="uiColor"
                        class="relative gap-1"
                        :title="showPresetPanel ? 'Masquer les presets' : 'Afficher les presets'"
                        :aria-label="showPresetPanel ? 'Masquer les presets' : 'Afficher les presets'"
                        :aria-pressed="showPresetPanel"
                        @click="togglePresetPanel"
                    >
                        <Icon source="fa-solid fa-bookmark" size="sm" alt="" />
                        <span
                            v-if="isActivePresetDirty"
                            class="absolute -top-1 -right-1 h-2 w-2 rounded-full bg-warning ring-1 ring-base-100"
                        />
                    </Btn>
                    <Btn
                        size="xs"
                        variant="ghost"
                        :color="uiColor"
                        class="gap-1"
                        title="Aide — raccourcis clavier et clics"
                        aria-label="Aide raccourcis tableau"
                        @click="shortcutsModalOpen = true"
                    >
                        <Icon source="fa-solid fa-keyboard" size="sm" alt="" />
                    </Btn>
                    <Btn
                        v-if="filtersEnabled && hasFilterableColumns"
                        size="xs"
                        variant="outline"
                        :color="uiColor"
                        title="Appliquer les filtres"
                        aria-label="Appliquer les filtres"
                        @click="applyFilters"
                    >
                        <Icon source="fa-solid fa-check" size="sm" alt="" />
                        <span class="hidden @md/table:inline">Appliquer</span>
                    </Btn>
                    <Btn
                        v-if="filtersEnabled && hasFilterableColumns"
                        size="xs"
                        variant="ghost"
                        :color="uiColor"
                        title="Réinitialiser les filtres"
                        aria-label="Réinitialiser les filtres"
                        @click="resetFilters"
                    >
                        <Icon source="fa-solid fa-rotate-left" size="sm" alt="" />
                        <span class="hidden @md/table:inline">Réinitialiser</span>
                    </Btn>
                </template>
            </TanStackTableToolbar>
        </div>

        <TanStackTableShortcutsModal
            :open="shortcutsModalOpen"
            :ui-size="uiSize"
            :ui-color="uiColor"
            @close="shortcutsModalOpen = false"
        />

        <!-- Presets de filtres. Les filtres eux-mêmes s’ouvrent dans le tiroir. -->
        <div
            v-if="presetsEnabled && showPresetPanel && filtersEnabled && hasFilterableColumns"
            class="relative px-3 py-2"
            :class="[bgClass]"
        >
            <div v-if="presetsEnabled && showPresetPanel && activePreset" class="mb-2 flex items-center justify-between gap-2">
                <div class="inline-flex items-center gap-2 text-xs">
                    <span class="badge badge-soft badge-primary">
                        Preset actif: {{ activePreset.name }}
                    </span>
                    <span v-if="activePreset.isDefault" class="badge badge-soft badge-info">
                        Défaut
                    </span>
                    <span v-if="isActivePresetDirty" class="badge badge-soft badge-warning">
                        Non sauvegardé
                    </span>
                </div>
                <div class="flex items-center gap-2">
                    <Btn
                        v-if="defaultPreset"
                        size="xs"
                        variant="ghost"
                        :color="uiColor"
                        :disabled="!canRestoreDefaultPreset"
                        title="Revenir au preset par défaut"
                        @click="restoreDefaultPreset"
                    >
                        Revenir au défaut
                    </Btn>
                    <Btn
                        v-if="isActivePresetDirty"
                        size="xs"
                        variant="ghost"
                        :color="uiColor"
                        title="Annuler les changements et revenir au preset actif"
                        @click="restoreActivePreset"
                    >
                        Revenir au preset actif
                    </Btn>
                    <Btn
                        v-if="isActivePresetDirty"
                        size="xs"
                        variant="outline"
                        :color="uiColor"
                        title="Mettre à jour ce preset avec les filtres/recherche actuels"
                        @click="updateActivePresetInPlace"
                    >
                        Mettre à jour ce preset
                    </Btn>
                </div>
            </div>
            <div v-if="presetsEnabled && showPresetPanel" class="mb-2 flex flex-wrap items-center justify-end gap-2">
                <span v-if="presetsLoading" class="text-xs text-base-content/70">Chargement des presets...</span>
                <Btn
                    size="xs"
                    variant="outline"
                    :color="uiColor"
                    title="Sauvegarder un preset avec filtres et recherche"
                    @click="saveCurrentPreset"
                >
                    Sauver preset
                </Btn>
                <select
                    class="select select-xs select-bordered"
                    :value="selectedPresetId"
                    aria-label="Sélectionner un preset de filtres"
                    @change="handlePresetSelectionChange"
                >
                    <option value="">Presets de filtres</option>
                    <option
                        v-for="preset in filterPresets"
                        :key="preset.id"
                        :value="preset.id"
                    >
                        {{ preset.isDefault ? `★ ${preset.name}` : preset.name }}
                    </option>
                </select>
                <Btn
                    v-if="hasSavedPresets"
                    size="xs"
                    variant="ghost"
                    :color="uiColor"
                    :disabled="!selectedPresetId"
                    title="Renommer le preset sélectionné"
                    @click="renameSelectedPreset"
                >
                    Renommer
                </Btn>
                <Btn
                    v-if="hasSavedPresets"
                    size="xs"
                    variant="ghost"
                    :color="uiColor"
                    :disabled="!selectedPresetId"
                    title="Définir ce preset par défaut"
                    @click="setSelectedPresetAsDefault"
                >
                    Par défaut
                </Btn>
                <Btn
                    v-if="hasSavedPresets"
                    size="xs"
                    variant="ghost"
                    :color="uiColor"
                    title="Exporter les presets en JSON"
                    @click="exportPresetsJson"
                >
                    Export JSON
                </Btn>
                <Btn
                    size="xs"
                    variant="ghost"
                    :color="uiColor"
                    title="Importer des presets JSON"
                    @click="triggerImportPresets"
                >
                    Import JSON
                </Btn>
                <input
                    ref="presetFileInput"
                    type="file"
                    class="hidden"
                    accept="application/json,.json"
                    @change="importPresetsFromFile"
                >
                <Btn
                    v-if="hasSavedPresets"
                    size="xs"
                    variant="ghost"
                    :color="uiColor"
                    :disabled="!selectedPresetId"
                    @click="deleteSelectedPreset"
                >
                    Supprimer preset
                </Btn>
            </div>
        </div>

        <!-- Filtres en collapse, sous la recherche (page large hors modal) -->
        <div
            v-if="filtersEnabled && hasFilterableColumns && !filtersUseDrawer && filtersPanelOpen"
            class="relative rounded-box border border-base-content/10 px-5 py-5 bd-glass-sm bg-base-100/45"
        >
            <TanStackTableFilters
                :columns="columnsWithoutActions"
                :filter-values="activeFilters"
                :filter-options="resolvedFilterOptions"
                :ui-color="uiColor"
                :entity-type="entityType"
                :show-state-filter="false"
                @update:filters="setFilters"
                @reset="resetFilters"
            />
        </div>

        <!-- Drawer filtres, depuis le haut (portable ou modal) -->
        <Drawer
            v-if="filtersEnabled && hasFilterableColumns && filtersUseDrawer"
            v-model="filtersDrawerOpen"
            side="top"
            portal
            overlay-only
            aria-label="Filtres du tableau"
        >
            <template #sidebar>
                <div class="w-full px-4 pb-4 pt-[max(1.15rem,env(safe-area-inset-top,0px))]">
                    <div class="flex max-h-[min(78dvh,36rem)] min-h-0 w-full flex-col overflow-hidden rounded-box border border-base-content/10 bg-base-100/50 shadow-xl bd-glass-sm">
                    <div class="flex shrink-0 items-center justify-between gap-2 border-b border-base-content/10 px-4 py-3">
                        <h2 class="text-sm font-semibold">Filtres</h2>
                        <div class="flex items-center gap-1">
                            <Btn
                                v-if="presetsEnabled"
                                size="xs"
                                :variant="showPresetPanel ? 'glass' : 'ghost'"
                                :color="uiColor"
                                class="relative"
                                :title="showPresetPanel ? 'Masquer les presets' : 'Afficher les presets'"
                                :aria-label="showPresetPanel ? 'Masquer les presets' : 'Afficher les presets'"
                                :aria-pressed="showPresetPanel"
                                @click="togglePresetPanel"
                            >
                                <Icon source="fa-solid fa-bookmark" size="sm" alt="" />
                                <span
                                    v-if="isActivePresetDirty"
                                    class="absolute -top-1 -right-1 h-2 w-2 rounded-full bg-warning ring-1 ring-base-100"
                                />
                            </Btn>
                            <Btn
                                size="xs"
                                variant="ghost"
                                square
                                aria-label="Fermer les filtres"
                                @click="filtersDrawerOpen = false"
                            >
                                <Icon source="fa-solid fa-xmark" size="sm" alt="" />
                            </Btn>
                        </div>
                    </div>
                    <div class="min-h-0 flex-1 overflow-y-auto px-4 py-4 pb-[calc(1.25rem+env(safe-area-inset-bottom,0px))]">
                        <div v-if="presetsEnabled && showPresetPanel" class="mb-3 space-y-2">
                            <div v-if="activePreset" class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="badge badge-soft badge-primary">
                                    Preset: {{ activePreset.name }}
                                </span>
                                <span v-if="isActivePresetDirty" class="badge badge-soft badge-warning">
                                    Non sauvegardé
                                </span>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <Btn size="xs" variant="outline" :color="uiColor" @click="saveCurrentPreset">
                                    Sauver
                                </Btn>
                                <select
                                    class="select select-xs select-bordered min-w-0 flex-1"
                                    :value="selectedPresetId"
                                    aria-label="Sélectionner un preset"
                                    @change="handlePresetSelectionChange"
                                >
                                    <option value="">Presets…</option>
                                    <option
                                        v-for="preset in filterPresets"
                                        :key="`d-${preset.id}`"
                                        :value="preset.id"
                                    >
                                        {{ preset.isDefault ? `★ ${preset.name}` : preset.name }}
                                    </option>
                                </select>
                            </div>
                        </div>
                        <TanStackTableFilters
                            :columns="columnsWithoutActions"
                            :filter-values="activeFilters"
                            :filter-options="resolvedFilterOptions"
                            :ui-color="uiColor"
                            :entity-type="entityType"
                            :show-heading="false"
                            :show-state-filter="false"
                            @update:filters="setFilters"
                            @reset="resetFilters"
                        />
                    </div>
                    <div class="flex shrink-0 gap-2 border-t border-base-content/10 px-4 py-3">
                        <Btn
                            size="sm"
                            variant="ghost"
                            class="flex-1"
                            :color="uiColor"
                            @click="resetFilters"
                        >
                            Réinitialiser
                        </Btn>
                        <Btn
                            size="sm"
                            variant="glass"
                            class="flex-1"
                            :color="uiColor"
                            @click="filtersDrawerOpen = false"
                        >
                            Voir résultats
                        </Btn>
                    </div>
                    </div>
                </div>
            </template>
        </Drawer>

        <div
            v-if="selectedCount > 0"
            class="sticky z-20 rounded-box border border-base-300 px-3 py-2 shadow-md flex flex-wrap items-center justify-between gap-2"
            :class="[bgClass, selectionBarBottomClass]"
        >
            <div class="text-sm font-medium">
                {{ selectedCount }} élément(s) sélectionné(s)
            </div>
            <div class="flex items-center gap-2">
                <Btn size="xs" variant="outline" :color="uiColor" @click="handleExport">
                    Export sélection
                </Btn>
                <Btn size="xs" variant="ghost" :color="uiColor" @click="clearSelection">
                    Vider sélection
                </Btn>
            </div>
        </div>

        <!-- Vue Ligne (liste dense verticale : ResourceLineRow ou Minimal en colonne unique) -->
        <div
            v-if="showLineView"
            class="relative overflow-hidden p-1 w-full"
            :class="[bgClass]"
        >
            <div ref="tableContainerEl" class="w-full overflow-y-auto max-h-[70vh]">
                <EntityViewSkeleton
                    v-if="loading"
                    variant="line"
                    :count="skeletonRows"
                />
                <template v-else-if="rowsToRender.length">
                    <div class="space-y-2 p-2" :class="lineRowComponent ? '' : 'flex flex-col gap-3'">
                        <template v-if="lineRowComponent">
                            <div
                                v-for="row in rowsToRender"
                                :key="row.id"
                                data-table-row-focus
                                data-row-contextmenu-target
                                :data-row-id="String(row.id)"
                                tabindex="0"
                                class="rounded-box transition-shadow duration-200 hover:shadow-md outline-none"
                                @keydown="(e) => handleLineRowBlockKeydown(e, row)"
                                @contextmenu="handleMinimalContextMenu($event, row)"
                            >
                            <component
                                :is="lineRowComponent"
                                :row="row"
                                :entity-type="entityType"
                                :get-cell-for="getCellFor"
                                :columns="columnsWithoutActions"
                                :table-meta="config?._metadata?.context || {}"
                                :show-selection="showSelectionCheckboxes"
                                :is-selected="isSelected(row)"
                                :show-actions="showActionsColumn"
                                :ui-color="uiColor"
                                @row-click="handleRowPointer"
                                @row-dblclick="(r) => emit('row-dblclick', r)"
                                @toggle-select="(r, checked) => toggleRow(r, checked)"
                                @action="(actionKey, entity) => emit('action', actionKey, entity, row)"
                            />
                            </div>
                        </template>
                        <template v-else>
                            <div
                                v-for="row in rowsToRender"
                                :key="row.id"
                                data-table-row-focus
                                :data-row-id="String(row.id)"
                                tabindex="0"
                                class="group/minrow relative z-0 w-full rounded-box transition-shadow duration-200 hover:z-30 hover:shadow-md focus-within:z-30 outline-none [&:has(.entity-minimal-card--expanded)]:z-40"
                                :class="{ 'ring-2 ring-primary/50': isSelected(row) }"
                                @keydown="(e) => handleLineRowBlockKeydown(e, row)"
                            >
                                <div
                                    v-if="showSelectionCheckboxes"
                                    :class="[MINIMAL_SELECTION_CHECKBOX_CLASS, isSelected(row) ? 'opacity-100 pointer-events-auto' : '']"
                                    @click.stop="toggleRow(row, !isSelected(row))"
                                >
                                    <input
                                        type="checkbox"
                                        class="checkbox checkbox-sm checkbox-primary"
                                        :checked="isSelected(row)"
                                        :aria-label="`Sélectionner la ligne ${row.id}`"
                                    />
                                </div>
                                <div
                                    class="cursor-pointer w-full"
                                    data-row-contextmenu-target
                                    @click="(e) => handleRowPointer(row, e)"
                                    @contextmenu="handleMinimalContextMenu($event, row)"
                                    @dblclick="emit('row-dblclick', row)"
                                >
                                    <component
                                        v-if="getEntityFromRow(row, entityType)"
                                        :is="minimalViewComponent"
                                        :[getEntityPropName(entityType)]="getEntityFromRow(row, entityType)"
                                        :show-actions="showActionsColumn"
                                        display-mode="hover"
                                        :table-meta="config?._metadata?.context || {}"
                                        @action="(actionKey, entity) => emit('action', actionKey, entity, row)"
                                    />
                                </div>
                            </div>
                        </template>
                    </div>
                </template>
                <div
                    v-else
                    class="text-center py-8 text-base-content/60 rounded-box border border-dashed border-base-300"
                >
                    <div class="flex flex-col items-center gap-2">
                        <div class="font-medium text-base-content/80">{{ emptyState.title }}</div>
                        <div class="text-sm text-base-content/60">{{ emptyState.description }}</div>
                        <Btn
                            v-if="emptyState.canReset"
                            size="xs"
                            variant="outline"
                            :color="uiColor"
                            @click="clearAllQueryState"
                        >
                            Réinitialiser filtres et recherche
                        </Btn>
                    </div>
                </div>
                <Teleport to="body">
                    <EntityActions
                        v-if="entityType && minimalContextMenuVisible && minimalContextEntity"
                        :entity-type="entityType"
                        :entity="minimalContextEntity"
                        format="context"
                        display="icon-text"
                        size="sm"
                        color="primary"
                        :context="{ inPanel: false, inMinimal: true }"
                        :context-position="minimalContextMenuPosition"
                        :context-visible="minimalContextMenuVisible"
                        @close="closeMinimalContextMenu"
                        @action="(k) => handleMinimalContextAction(k, minimalContextEntity, minimalContextMenuRow)"
                    />
                </Teleport>
            </div>
        </div>

        <!-- Vue grille Minimal : colonnes égales (auto-fill). La dernière carte reste sur une colonne. -->
        <div
            v-else-if="showMinimalGrid"
            class="relative overflow-hidden p-1 w-full"
            :class="[bgClass]"
        >
            <div ref="tableContainerEl" class="w-full overflow-y-auto max-h-[70vh]">
                <EntityViewSkeleton
                    v-if="loading"
                    variant="compact"
                    :count="skeletonRows"
                />
                <template v-else-if="rowsToRender.length">
                    <div class="grid grid-cols-1 gap-3 p-2 @sm/table:grid-cols-[repeat(auto-fill,minmax(15rem,1fr))] @md/table:grid-cols-[repeat(auto-fill,minmax(17.5rem,1fr))]">
                        <div
                            v-for="row in rowsToRender"
                            :key="row.id"
                            data-table-row-focus
                            :data-row-id="String(row.id)"
                            tabindex="0"
                            class="group/minrow relative z-0 h-full min-w-0 w-full rounded-box transition-shadow duration-200 hover:z-30 hover:shadow-md focus-within:z-30 outline-none [&:has(.entity-minimal-card--expanded)]:z-40"
                            :class="{ 'ring-2 ring-primary/50': isSelected(row) }"
                            @keydown="(e) => handleLineRowBlockKeydown(e, row)"
                        >
                            <div
                                v-if="showSelectionCheckboxes"
                                :class="[MINIMAL_SELECTION_CHECKBOX_CLASS, isSelected(row) ? 'opacity-100 pointer-events-auto' : '']"
                                @click.stop="toggleRow(row, !isSelected(row))"
                            >
                                <input
                                    type="checkbox"
                                    class="checkbox checkbox-sm checkbox-primary"
                                    :checked="isSelected(row)"
                                    :aria-label="`Sélectionner la ligne ${row.id}`"
                                />
                            </div>
                            <div
                                class="cursor-pointer h-full"
                                data-row-contextmenu-target
                                @click="(e) => handleRowPointer(row, e)"
                                @contextmenu="handleMinimalContextMenu($event, row)"
                                @dblclick="emit('row-dblclick', row)"
                            >
                                <component
                                    v-if="getEntityFromRow(row, entityType)"
                                    :is="minimalViewComponent"
                                    :[getEntityPropName(entityType)]="getEntityFromRow(row, entityType)"
                                    :show-actions="showActionsColumn"
                                    display-mode="hover"
                                    :table-meta="config?._metadata?.context || {}"
                                    @action="(actionKey, entity) => emit('action', actionKey, entity, row)"
                                />
                            </div>
                        </div>
                    </div>
                </template>
                <div
                    v-else
                    class="text-center py-8 text-base-content/60 rounded-box border border-dashed border-base-300"
                >
                    <div class="flex flex-col items-center gap-2">
                        <div class="font-medium text-base-content/80">{{ emptyState.title }}</div>
                        <div class="text-sm text-base-content/60">{{ emptyState.description }}</div>
                        <Btn
                            v-if="emptyState.canReset"
                            size="xs"
                            variant="outline"
                            :color="uiColor"
                            @click="clearAllQueryState"
                        >
                            Réinitialiser filtres et recherche
                        </Btn>
                    </div>
                </div>
            </div>
            <Teleport to="body">
                <EntityActions
                    v-if="entityType && minimalContextMenuVisible && minimalContextEntity"
                    :entity-type="entityType"
                    :entity="minimalContextEntity"
                    format="context"
                    display="icon-text"
                    size="sm"
                    color="primary"
                    :context="{ inPanel: false, inMinimal: true }"
                    :context-position="minimalContextMenuPosition"
                    :context-visible="minimalContextMenuVisible"
                    @close="closeMinimalContextMenu"
                    @action="(k) => handleMinimalContextAction(k, minimalContextEntity, minimalContextMenuRow)"
                />
            </Teleport>
        </div>

        <!-- Table (vue colonnes) -->
        <div
            v-else
            class="relative overflow-hidden p-1 w-full"
            :class="[bgClass]"
        >
            <div
                ref="tableContainerEl"
                class="w-full overflow-x-auto"
                :class="{ 'overflow-y-auto max-h-[70vh]': shouldVirtualize }"
            >
                <table
                    :key="columnsKey"
                    class="table w-full tanstack-table-force-full"
                    :class="[tableVariantClass, tableSizeClass]"
                    :aria-label="tableAriaLabel"
                    :aria-busy="loading ? 'true' : 'false'"
                >
                <TanStackTableHeader
                    :columns="visibleColumnsFromTable"
                    :sort-by="sortingState.length > 0 ? sortingState[0].id : ''"
                    :sort-order="sortingState.length > 0 && sortingState[0].desc ? 'desc' : 'asc'"
                    @sort="handleSort"
                    :show-selection="showSelectionCheckboxes"
                    :all-selected="allSelectedOnPage"
                    :some-selected="someSelectedOnPage"
                    :ui-color="uiColor"
                    :show-actions-column="showActionsColumn"
                    @toggle-all="toggleAllOnPage"
                />

                <TanStackTableSkeletonBody
                    v-if="loading"
                    :columns="visibleColumnsFromTable"
                    :rows-count="skeletonRows"
                    :show-selection="showSelectionCheckboxes"
                    :show-actions-column="showActionsColumn"
                />

                <tbody v-else-if="rowsToRender.length">
                    <!-- Virtualisation : spacers + lignes visibles uniquement -->
                    <template v-if="virtualizationActive && virtualItems.length">
                        <tr v-if="virtualItems[0]?.start > 0" role="presentation">
                            <td
                                :colspan="visibleColumnsFromTable.length + (showSelectionCheckboxes ? 1 : 0) + (showActionsColumn ? 1 : 0)"
                                :style="{ height: virtualItems[0].start + 'px' }"
                            />
                        </tr>
                        <TanStackTableRow
                            v-for="vi in virtualItems"
                            :key="rowsToRender[vi.index]?.id ?? vi.key"
                            :row="rowsToRender[vi.index]"
                            :columns="visibleColumnsFromTable"
                            :show-selection="showSelectionCheckboxes"
                            :is-selected="isSelected(rowsToRender[vi.index])"
                            :selected-bg-class="rowSelectedBgClass"
                            :ui-color="uiColor"
                            :entity-type="entityType"
                            :show-actions-column="showActionsColumn"
                            :get-cell-for="getCellFor"
                            @toggle-select="(r, checked) => toggleRow(r, checked)"
                            @row-click="handleRowPointer"
                            @row-dblclick="(r) => emit('row-dblclick', r)"
                            @action="(actionKey, entity, row) => emit('action', actionKey, entity, row)"
                        />
                        <tr v-if="totalSize > (virtualItems[virtualItems.length - 1]?.end ?? 0)" role="presentation">
                            <td
                                :colspan="visibleColumnsFromTable.length + (showSelectionCheckboxes ? 1 : 0) + (showActionsColumn ? 1 : 0)"
                                :style="{ height: (totalSize - (virtualItems[virtualItems.length - 1]?.end ?? 0)) + 'px' }"
                            />
                        </tr>
                    </template>
                    <!-- Rendu normal (sans virtualisation) -->
                    <template v-else>
                        <TanStackTableRow
                            v-for="row in rowsToRender"
                            :key="row.id"
                            :row="row"
                            :columns="visibleColumnsFromTable"
                            :show-selection="showSelectionCheckboxes"
                            :is-selected="isSelected(row)"
                            :selected-bg-class="rowSelectedBgClass"
                            :ui-color="uiColor"
                            :entity-type="entityType"
                            :show-actions-column="showActionsColumn"
                            :get-cell-for="getCellFor"
                            @toggle-select="(r, checked) => toggleRow(r, checked)"
                            @row-click="handleRowPointer"
                            @row-dblclick="(r) => emit('row-dblclick', r)"
                            @action="(actionKey, entity, row) => emit('action', actionKey, entity, row)"
                        />
                    </template>
                </tbody>

                <tbody v-else>
                    <tr>
                        <td :colspan="visibleColumnsFromTable.length + (showSelectionCheckboxes ? 1 : 0) + (showActionsColumn ? 1 : 0)" class="text-center py-8 text-base-content/60">
                            <div class="flex flex-col items-center gap-2">
                                <div class="font-medium text-base-content/80">
                                    {{ emptyState.title }}
                                </div>
                                <div class="text-sm text-base-content/60">
                                    {{ emptyState.description }}
                                </div>
                                <Btn
                                    v-if="emptyState.canReset"
                                    size="xs"
                                    variant="outline"
                                    :color="uiColor"
                                    @click="clearAllQueryState"
                                >
                                    Réinitialiser filtres et recherche
                                </Btn>
                            </div>
                        </td>
                    </tr>
                </tbody>
                </table>
            </div>
        </div>

        <!-- Pagination -->
        <div v-if="paginationEnabled" class="relative px-2 py-1 " :class="[bgClass]">
            <TanStackTablePagination
                :page-index="serverSide ? Math.max(0, (serverParams?.page ?? 1) - 1) : paginationState.pageIndex"
                :page-count="paginationPageCount"
                :page-size="paginationState.pageSize"
                :total-rows="paginationTotalRows"
                :per-page-options="perPageOptions"
                :can-prev="paginationCanPrev"
                :can-next="paginationCanNext"
                :ui-size="uiSize"
                :ui-color="uiColor"
                @first="() => (serverSide ? emit('update:serverParams', { page: 1 }) : table.setPageIndex(0))"
                @prev="() => (serverSide ? emit('update:serverParams', { page: Math.max(1, (serverParams?.page ?? 1) - 1) }) : table.previousPage())"
                @go="(i) => (serverSide ? emit('update:serverParams', { page: Number(i) + 1 }) : table.setPageIndex(Number(i)))"
                @next="() => (serverSide ? emit('update:serverParams', { page: Math.min(paginationPageCount, (serverParams?.page ?? 1) + 1) }) : table.nextPage())"
                @last="() => (serverSide ? emit('update:serverParams', { page: paginationPageCount }) : table.setPageIndex(Math.max(0, table.getPageCount() - 1)))"
                @set-page-size="(n) => table.setPageSize(Number(n))"
            />
        </div>

    </div>
</template>


<style scoped lang="scss">
.tanstack-table-force-full {
    min-width: 100%;
    width: fit-content;
    table-layout: auto;
}
</style>
