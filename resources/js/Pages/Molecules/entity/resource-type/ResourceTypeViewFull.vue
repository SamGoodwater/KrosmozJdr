<script setup>
/**
 * ResourceTypeViewFull — Vue Full pour ResourceType
 * 
 * @description
 * Vue complète d'un type de ressource avec toutes les informations affichées.
 * Utilisée dans les grandes modals ou directement dans le main.
 * 
 * @props {ResourceType} resourceType - Instance du modèle ResourceType
 * @props {Boolean} showActions - Afficher les actions (défaut: true)
 * @emit edit - Événement émis pour éditer le type de ressource
 * @emit copy-link - Événement émis pour copier le lien
 * @emit refresh - Événement émis pour rafraîchir les données
 */
import { computed } from 'vue';
import { router } from '@inertiajs/vue3';
import Icon from '@/Pages/Atoms/data-display/Icon.vue';
import CellRenderer from "@/Pages/Atoms/data-display/CellRenderer.vue";
import EntityActions from '@/Pages/Organismes/entity/EntityActions.vue';
import EntityViewHeader from "@/Pages/Molecules/entity/shared/EntityViewHeader.vue";
import EntityFullMetadataBlock from "@/Pages/Molecules/entity/shared/EntityFullMetadataBlock.vue";
import { useCopyToClipboard } from '@/Composables/utils/useCopyToClipboard';
import { getEntityRouteConfig, resolveEntityRouteUrl } from '@/Composables/entity/entityRouteRegistry';
import { usePermissions } from "@/Composables/permissions/usePermissions";
import { getResourceTypeFieldDescriptors } from "@/Entities/resource-type/resource-type-descriptors";

const props = defineProps({
    resourceType: {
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

const emit = defineEmits([
    'edit',
    'copy-link',
    'refresh',
    'view',
    'quick-view',
    'delete',
    'action',
]);

const { copyToClipboard } = useCopyToClipboard();
const permissions = usePermissions();

const ctx = computed(() => {
    const capabilities = {
        viewAny: permissions.can('resourceType', 'viewAny'),
        createAny: permissions.can('resourceType', 'createAny'),
        updateAny: permissions.can('resourceType', 'updateAny'),
        deleteAny: permissions.can('resourceType', 'deleteAny'),
        manageAny: permissions.can('resourceType', 'manageAny'),
    };
    return { capabilities, meta: { capabilities } };
});

const descriptors = computed(() => getResourceTypeFieldDescriptors(ctx.value));

const canShowField = (fieldKey) => {
    const desc = descriptors.value?.[fieldKey];
    if (!desc) return false;
    const visibleIf = desc?.permissions?.visibleIf;
    if (typeof visibleIf === 'function') {
        try {
            return Boolean(visibleIf(ctx.value));
        } catch (e) {
            console.warn('[ResourceTypeViewFull] visibleIf failed for', fieldKey, e);
            return false;
        }
    }
    return true;
};

// Champs à afficher dans la vue large
const extendedFields = computed(() => {
    const fields = [
        'decision',
        'resources_count',
        'dofusdb_type_id',
        'seen_count',
        'last_seen_at',
    ];

    return fields.filter(canShowField);
});

const metadataFields = computed(() =>
    ['read_level', 'write_level', 'created_by', 'created_at', 'updated_at'].filter(canShowField),
);

// Handlers pour les actions
const handleAction = async (actionKey) => {
    const resourceTypeId = props.resourceType.id;
    if (!resourceTypeId) return;

    switch (actionKey) {
        case 'view':
            router.visit(route('entities.resource-types.show', { resourceType: resourceTypeId }));
            emit('view', props.resourceType);
            break;

        case 'quick-view':
            emit('quick-view', props.resourceType);
            break;

        case 'edit':
            router.visit(route('entities.resource-types.edit', { resourceType: resourceTypeId }));
            emit('edit', props.resourceType);
            break;

        

        case 'copy-link': {
            const cfg = getEntityRouteConfig('resource-type');
            const url = resolveEntityRouteUrl('resource-type', 'show', resourceTypeId, cfg);
            if (url) {
                await copyToClipboard(`${window.location.origin}${url}`, "Lien du type de ressource copié !");
            }
            emit('copy-link', props.resourceType);
            break;
        }

        case 'refresh':
            router.reload({ only: ['resourceTypes'] });
            emit('refresh', props.resourceType);
            break;

        case 'delete':
            emit('delete', props.resourceType);
            break;
    }
};

// Helpers pour les labels et icônes
const getFieldLabel = (fieldKey) => {
    return descriptors.value?.[fieldKey]?.general?.label || fieldKey;
};

const getFieldIcon = (fieldKey) => {
    return descriptors.value?.[fieldKey]?.general?.icon || 'fa-solid fa-info-circle';
};

// Génère une cellule pour un champ
const getCell = (fieldKey) => {
    return props.resourceType.toCell(fieldKey, {
        size: 'lg',
        context: 'extended',
    });
};
</script>

<template>
    <div class="space-y-4">
        <EntityViewHeader :mode="headerMode">
            <template #media>
                <div class="flex size-24 items-center justify-center bg-base-200 entity-radius-box sm:size-28 md:size-32">
                    <Icon source="fa-solid fa-cubes" :alt="resourceType.name || 'Type de ressource'" size="lg" />
                </div>
            </template>

            <template #title>
                <component :is="titleTag" class="text-2xl font-bold text-primary-100 break-words">
                    {{ resourceType.name }}
                </component>
            </template>

            <template #actions>
                <div v-if="showActions">
                    <EntityActions
                        entity-type="resource-type"
                        :entity="resourceType"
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
