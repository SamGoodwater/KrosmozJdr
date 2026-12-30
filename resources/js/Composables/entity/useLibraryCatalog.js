/**
 * Catalogue Public / Mon grimoire : compteurs, bascule, query API.
 *
 * @example
 * const catalog = useLibraryCatalog('spells');
 */
import { computed, onMounted, ref, unref, watch } from "vue";
import axios from "axios";
import { usePage } from "@inertiajs/vue3";
import { isLibraryEntityType, normalizeLibraryEntityType } from "@/Utils/entity/libraryEntityTypes";
import { usePermissions } from "@/Composables/permissions/usePermissions";

const countsCache = ref(/** @type {Record<string, number>} */ ({}));
let countsPromise = null;

/** Événement fenêtre après une copie réussie vers Mon grimoire. */
export const LIBRARY_COPIED_EVENT = "krosmoz:library-copied";

/** États visibles par défaut dans Mon grimoire (les créations restent en brouillon). */
export const LIBRARY_CATALOG_STATES = ["raw", "draft", "auto", "playable"];

/** États du catalogue Public (aligné sur le défaut des tables). */
export const PUBLIC_CATALOG_STATES = ["playable"];

/**
 * @returns {Promise<Record<string, number>>}
 */
export async function fetchLibraryCounts(force = false) {
    if (!force && countsPromise) {
        return countsPromise;
    }
    countsPromise = axios
        .get(route("api.entities.library.summary"), { headers: { Accept: "application/json" } })
        .then((response) => {
            const counts = response?.data?.counts && typeof response.data.counts === "object"
                ? response.data.counts
                : {};
            countsCache.value = counts;
            return counts;
        })
        .catch(() => {
            countsCache.value = {};
            return {};
        });
    return countsPromise;
}

/**
 * @param {string} entityType
 */
export function useLibraryCatalog(entityType) {
    const page = usePage();
    const { isAdmin, isAuthenticated } = usePermissions();
    const type = computed(() => normalizeLibraryEntityType(unref(entityType)));
    const libraryScope = ref("public");
    const creatorId = ref("");
    const counts = countsCache;

    const typeCount = computed(() => Number(counts.value?.[type.value] || 0));
    const showToggle = computed(() => {
        if (!isAuthenticated.value || !isLibraryEntityType(type.value)) {
            return false;
        }
        if (isAdmin.value && typeCount.value === 0) {
            return false;
        }
        return typeCount.value > 0;
    });

    const extraQuery = computed(() => {
        const query = { library_scope: libraryScope.value };
        if (isAdmin.value && libraryScope.value === "library" && String(creatorId.value || "").trim() !== "") {
            query.library_creator_id = String(creatorId.value).trim();
        }
        return query;
    });

    /**
     * Filtre d’état du catalogue : Public = Jouable ; grimoire = brouillons inclus.
     *
     * @example
     * catalog.scopeTableFilters.value.state // ['playable']
     */
    const scopeTableFilters = computed(() => ({
        state: libraryScope.value === "library" ? [...LIBRARY_CATALOG_STATES] : [...PUBLIC_CATALOG_STATES],
    }));

    function setScope(scope) {
        libraryScope.value = scope === "library" ? "library" : "public";
    }

    /**
     * Après création privée depuis l’onglet Public : bascule vers le grimoire.
     *
     * @param {{ is_public?: boolean }|null} created
     */
    function afterCreated(created) {
        const isPublic = created?.is_public;
        if (isPublic === false || isPublic === 0) {
            libraryScope.value = "library";
        }
        void fetchLibraryCounts(true);
    }

    onMounted(() => {
        if (page.props?.auth?.isLogged || isAuthenticated.value) {
            void fetchLibraryCounts();
        }
    });

    watch(libraryScope, () => {
        void fetchLibraryCounts();
    });

    return {
        libraryScope,
        creatorId,
        showToggle,
        extraQuery,
        scopeTableFilters,
        typeCount,
        setScope,
        afterCreated,
        isAdmin,
    };
}
