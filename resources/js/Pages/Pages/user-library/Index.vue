<script setup>
/**
 * Page Mon grimoire : onglets par type, tables du catalogue privé.
 */
import { Head } from "@inertiajs/vue3";
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import { usePageTitle } from "@/Composables/layout/usePageTitle";
import { usePermissions } from "@/Composables/permissions/usePermissions";
import EntityTanStackTable from "@/Pages/Organismes/table/EntityTanStackTable.vue";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import InputField from "@/Pages/Molecules/data-input/InputField.vue";
import { TableConfig } from "@/Utils/Entity/Configs/TableConfig.js";
import { getEntityConfig, getEntityResponseAdapter } from "@/Entities/entity-registry";
import { libraryEntityTypeKeys, libraryEntityTypeLabel } from "@/Utils/entity/libraryEntityTypes";
import { useEntityIndexSurface } from "@/Composables/entity/useEntityIndexSurface";
import {
    fetchLibraryCounts,
    LIBRARY_CATALOG_STATES,
    LIBRARY_COPIED_EVENT,
} from "@/Composables/entity/useLibraryCatalog";

const props = defineProps({
    counts: { type: Object, default: () => ({}) },
    isAdmin: { type: Boolean, default: false },
});

const { setPageTitle } = usePageTitle();
setPageTitle("Mon grimoire");

const { isAdmin } = usePermissions();
const types = libraryEntityTypeKeys();
const activeType = ref(types.find((type) => Number(props.counts?.[type] || 0) > 0) || types[0]);
const refreshToken = ref(0);
const creatorId = ref("");
const tableMeta = ref({});

const entityConfig = computed(() => getEntityConfig(activeType.value));
const tableConfig = computed(() => {
    if (!entityConfig.value) return null;
    const ctx = { capabilities: { viewAny: true } };
    const descriptors = entityConfig.value.getDescriptors(ctx);
    return TableConfig.fromDescriptors(descriptors, ctx).build(ctx);
});

const libraryCounts = ref({ ...(props.counts || {}) });

const extraQuery = computed(() => {
    const query = { library_scope: "library" };
    if ((props.isAdmin || isAdmin.value) && String(creatorId.value || "").trim() !== "") {
        query.library_creator_id = String(creatorId.value).trim();
    }
    return query;
});

const libraryTableFilters = computed(() => ({
    state: [...LIBRARY_CATALOG_STATES],
}));

const { openFullModal } = useEntityIndexSurface(activeType, {
    getTableMeta: () => tableMeta.value,
});

watch(activeType, () => {
    refreshToken.value += 1;
});

function onCreatedRefresh() {
    refreshToken.value += 1;
    void fetchLibraryCounts(true).then((counts) => {
        libraryCounts.value = counts;
    });
}

/**
 * Après une copie, le tableau se recharge via EntityTanStackTable ;
 * on met à jour les compteurs d’onglets.
 */
function onLibraryCopied() {
    void fetchLibraryCounts(true).then((counts) => {
        libraryCounts.value = counts;
    });
}

onMounted(() => {
    window.addEventListener(LIBRARY_COPIED_EVENT, onLibraryCopied);
});

onUnmounted(() => {
    window.removeEventListener(LIBRARY_COPIED_EVENT, onLibraryCopied);
});
</script>

<template>
    <Head title="Mon grimoire" />
    <div class="space-y-6 pb-8 w-full">
        <div>
            <h1 class="text-3xl font-bold text-primary-100">Mon grimoire</h1>
            <p class="text-primary-200 mt-2">Tes fiches privées, les partages et celles liées à tes campagnes.</p>
        </div>

        <div class="flex flex-wrap gap-2" role="tablist" aria-label="Types du grimoire">
            <Btn
                v-for="type in types"
                :key="type"
                size="sm"
                :variant="activeType === type ? '' : 'ghost'"
                :color="activeType === type ? 'primary' : 'neutral'"
                @click="activeType = type"
            >
                {{ libraryEntityTypeLabel(type) }}
                <span class="ml-1 opacity-70">({{ Number(libraryCounts?.[type] || 0) }})</span>
            </Btn>
        </div>

        <div v-if="props.isAdmin || isAdmin" class="max-w-xs">
            <InputField
                v-model="creatorId"
                label="Filtrer par créateur (id)"
                placeholder="Identifiant utilisateur"
            />
        </div>

        <EntityTanStackTable
            v-if="tableConfig"
            :entity-type="activeType"
            :config="tableConfig"
            server-side
            :server-base-url="route(`api.tables.${activeType}`)"
            :extra-query="extraQuery"
            :initial-filter-values="libraryTableFilters"
            :refresh-token="refreshToken"
            :response-adapter="getEntityResponseAdapter(activeType)"
            @loaded="({ meta }) => { tableMeta = meta || {}; }"
            @row-dblclick="(row) => openFullModal(row?.rowParams?.entity)"
        />
    </div>
</template>
