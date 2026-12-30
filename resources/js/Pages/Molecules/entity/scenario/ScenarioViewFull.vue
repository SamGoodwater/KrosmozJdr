<script setup>
/**
 * ScenarioViewFull — Vue Full pour Scenario
 * 
 * @description
 * Vue complète d'un scénario avec toutes les informations affichées.
 * Utilisée dans les grandes modals ou directement dans le main.
 * 
 * @props {Scenario} scenario - Instance du modèle Scenario
 * @props {Boolean} showActions - Afficher les actions (défaut: true)
 */
import { computed } from 'vue';
import { router } from '@inertiajs/vue3';
import Icon from '@/Pages/Atoms/data-display/Icon.vue';
import CellRenderer from "@/Pages/Atoms/data-display/CellRenderer.vue";
import EntityActions from '@/Pages/Organismes/entity/EntityActions.vue';
import EntityViewHeader from "@/Pages/Molecules/entity/shared/EntityViewHeader.vue";
import EntityFullMetadataBlock from "@/Pages/Molecules/entity/shared/EntityFullMetadataBlock.vue";
import ImageViewer from "@/Pages/Molecules/data-display/ImageViewer.vue";
import { useCopyToClipboard } from '@/Composables/utils/useCopyToClipboard';
import { useDownloadPdf } from '@/Composables/utils/useDownloadPdf';
import { getEntityRouteConfig, resolveEntityRouteUrl } from '@/Composables/entity/entityRouteRegistry';
import { usePermissions } from "@/Composables/permissions/usePermissions";
import { getScenarioFieldDescriptors } from "@/Entities/scenario/scenario-descriptors";

const props = defineProps({
    scenario: {
        type: Object,
        required: true
    },
    showActions: {
        type: Boolean,
        default: true
    },

    inModal: {
        type: Boolean,
        default: false,
    },
    titleTag: {
        type: String,
        default: 'h2',
        validator: (v) => ['h1', 'h2', 'h3'].includes(v),
    },
    tableMeta: {
        type: Object,
        default: () => ({})
    }
});

const actionsContext = computed(() =>
    props.inModal
        ? { inPanel: false, inModal: true, surface: 'modal', viewMode: 'full', modalMode: 'view' }
        : { inPanel: false, inPage: true, surface: 'page', viewMode: 'full' },
);

const headerMode = computed(() => (props.inModal ? 'compact' : 'full'));

const emit = defineEmits(['edit', 'copy-link', 'download-pdf', 'refresh', 'view', 'quick-view', 'delete', 'action']);

const { copyToClipboard } = useCopyToClipboard();
const { downloadPdf } = useDownloadPdf('scenario');
const permissions = usePermissions();

const ctx = computed(() => {
    const capabilities = {
        viewAny: permissions.can('scenario', 'viewAny'),
        createAny: permissions.can('scenario', 'createAny'),
        updateAny: permissions.can('scenario', 'updateAny'),
        deleteAny: permissions.can('scenario', 'deleteAny'),
        manageAny: permissions.can('scenario', 'manageAny'),
    };
    return { capabilities, meta: { capabilities } };
});

const descriptors = computed(() => getScenarioFieldDescriptors(ctx.value));

const canShowField = (fieldKey) => {
    const desc = descriptors.value?.[fieldKey];
    if (!desc) return false;
    const visibleIf = desc?.permissions?.visibleIf;
    if (typeof visibleIf === 'function') {
        try {
            return Boolean(visibleIf(ctx.value));
        } catch (e) {
            console.warn('[ScenarioViewFull] visibleIf failed for', fieldKey, e);
            return false;
        }
    }
    return true;
};

// Champs à afficher dans la vue large
const extendedFields = computed(() => {
    const fields = [
        'name',
        'slug',
        'description',
        'keyword',
        'is_public',
    ];
    return fields.filter(canShowField);
});

const metadataFields = computed(() =>
    ['read_level', 'write_level', 'created_by', 'created_at', 'updated_at'].filter(canShowField),
);

const getFieldLabel = (fieldKey) => {
    return descriptors.value?.[fieldKey]?.general?.label || fieldKey;
};

const getFieldIcon = (fieldKey) => {
    return descriptors.value?.[fieldKey]?.general?.icon || 'fa-solid fa-info-circle';
};

const getCell = (fieldKey) => {
    return props.scenario.toCell(fieldKey, {
        size: 'lg',
        context: 'extended',
    });
};

const handleAction = async (actionKey) => {
    const scenarioId = props.scenario.id;
    if (!scenarioId) return;

    switch (actionKey) {
        case 'view':
            router.visit(route('entities.scenarios.show', { scenario: props.scenario.slug || scenarioId }));
            emit('view', props.scenario);
            break;
        case 'edit':
            router.visit(route('entities.scenarios.edit', { scenario: scenarioId }));
            emit('edit', props.scenario);
            break;
        
        case 'copy-link': {
            const cfg = getEntityRouteConfig('scenario');
            const url = resolveEntityRouteUrl('scenario', 'show', props.scenario.slug || scenarioId, cfg);
            if (url) {
                await copyToClipboard(`${window.location.origin}${url}`, "Lien du scénario copié !");
            }
            emit('copy-link', props.scenario);
            break;
        }
        case 'download-pdf':
            await downloadPdf(scenarioId);
            emit('download-pdf', props.scenario);
            break;
        case 'refresh':
            router.reload({ only: ['scenarios'] });
            emit('refresh', props.scenario);
            break;
        case 'delete':
            emit('delete', props.scenario);
            break;
    }
};
</script>

<template>
    <div class="space-y-4">
        <EntityViewHeader :mode="headerMode">
            <template #media>
                <div class="group relative w-36 h-36 md:w-48 md:h-48 lg:w-56 lg:h-56">
                    <ImageViewer
                        v-if="scenario.image"
                        :src="scenario.image"
                        :alt="scenario.name || 'Scenario'"
                        :caption="scenario.name || ''"
                        preload="hover"
                        :image-props="{
                            size: 'xl',
                            rounded: 'lg',
                            fit: 'cover',
                            class: 'w-full h-full',
                        }"
                    />
                    <div v-else class="w-full h-full flex items-center justify-center bg-base-200 entity-radius-box">
                        <Icon source="fa-solid fa-scroll" :alt="scenario.name || 'Scenario'" size="xl" />
                    </div>
                </div>
            </template>

            <template #title>
                <component :is="titleTag" class="text-2xl font-bold text-primary-100 break-words">
                    <CellRenderer :cell="getCell('name')" ui-color="primary" />
                </component>
            </template>

            <template v-if="scenario.description" #subtitle>
                <p class="text-primary-300 mt-2 break-words">
                    {{ scenario.description }}
                </p>
            </template>

            <template #actions>
                <div v-if="showActions">
                    <EntityActions
                        entity-type="scenario"
                        :entity="scenario"
                        format="buttons"
                        display="icon-only"
                        size="sm"
                        color="primary"
                        :context="actionsContext"
                        @action="handleAction"
                    />
                </div>
            </template>
        </EntityViewHeader>

        <!-- Informations principales -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <div
                v-for="fieldKey in extendedFields"
                :key="fieldKey"
                class="p-3 bg-base-200 entity-radius-box"
            >
                <div class="flex flex-col gap-1">
                    <div class="flex items-center gap-2">
                        <Icon
                            :source="getFieldIcon(fieldKey)"
                            :alt="getFieldLabel(fieldKey)"
                            size="xs"
                            class="text-primary-400"
                        />
                        <span class="text-xs text-primary-400 uppercase font-semibold">
                            {{ getFieldLabel(fieldKey) }}
                        </span>
                    </div>
                    <div class="text-primary-100 break-words">
                        <CellRenderer
                            :cell="getCell(fieldKey)"
                            ui-color="primary"
                        />
                    </div>
                </div>
            </div>
        </div>

        <EntityFullMetadataBlock :show="metadataFields.length > 0">
            <div class="grid w-full grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                <div
                    v-for="fieldKey in metadataFields"
                    :key="fieldKey"
                    class="p-3 bg-base-200 entity-radius-box"
                >
                    <div class="flex flex-col gap-1">
                        <div class="flex items-center gap-2">
                            <Icon
                                :source="getFieldIcon(fieldKey)"
                                :alt="getFieldLabel(fieldKey)"
                                size="xs"
                                class="text-primary-400"
                            />
                            <span class="text-xs text-primary-400 uppercase font-semibold">
                                {{ getFieldLabel(fieldKey) }}
                            </span>
                        </div>
                        <div class="text-primary-100 break-words">
                            <CellRenderer
                                :cell="getCell(fieldKey)"
                                ui-color="primary"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </EntityFullMetadataBlock>
    </div>
</template>

<style scoped>
.entity-radius-box {
    border-radius: var(--radius-box, 0.1rem);
}
</style>
