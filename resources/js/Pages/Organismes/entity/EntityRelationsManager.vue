<script setup>
/**
 * EntityRelationsManager Organism
 * 
 * @description
 * Composant générique pour gérer les relations many-to-many d'une entité
 * (ajout/retrait d'éléments liés)
 * 
 * @props {Array} relations - Liste des éléments actuellement liés
 * @props {Array} availableItems - Liste de tous les éléments disponibles (pour recherche)
 * @props {Number} entityId - ID de l'entité principale
 * @props {String} entityType - Type d'entité (panoply, creature, scenario, etc.)
 * @props {String} relationType - Type de relation (items, spells, resources, etc.)
 * @props {String} relationName - Nom de la relation (pour les labels et routes)
 * @props {Object} config - Configuration optionnelle (displayFields, searchFields, etc.)
 */
import { ref, computed, watch, shallowRef, defineAsyncComponent } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useNotificationStore } from '@/Composables/store/useNotificationStore';
import Btn from '@/Pages/Atoms/action/Btn.vue';
import EditActionDock from '@/Pages/Molecules/action/EditActionDock.vue';
import InputField from '@/Pages/Molecules/data-input/InputField.vue';
import Badge from '@/Pages/Atoms/data-display/Badge.vue';
import Container from '@/Pages/Atoms/data-display/Container.vue';
import Tooltip from '@/Pages/Atoms/feedback/Tooltip.vue';
import { useEntitySurfaceStore } from "@/Composables/store/useEntitySurfaceStore";
import EntityRelationPickerModal from '@/Pages/Organismes/entity/EntityRelationPickerModal.vue';
import { normalizeEntityType, getEntityResponseAdapter } from '@/Entities/entity-registry';
import { resolveEntityViewComponent } from '@/Utils/entity/resolveEntityViewComponent';
import { buildRelationSyncPayload } from '@/Utils/entity/relationSyncPayload';
import { warnDev } from '@/Utils/dev-logger';

const props = defineProps({
    relations: {
        type: Array,
        default: () => []
    },
    availableItems: {
        type: Array,
        default: () => []
    },
    entityId: {
        type: Number,
        required: true
    },
    entityType: {
        type: String,
        required: true
    },
    relationType: {
        type: String,
        required: true
    },
    relationName: {
        type: String,
        required: true
    },
    config: {
        type: Object,
        default: () => ({
            displayFields: ['name', 'description', 'level'],
            searchFields: ['name', 'description'],
            routeName: null, // Si null, construit automatiquement : entities.{entityType}.update{RelationType}
            relatedEntityType: null, // Type de l'entité liée (fallback: relationType)
            itemLabel: 'élément',
            itemLabelPlural: 'éléments',
            pivotFields: null, // Array de champs de pivot (ex: ['quantity'] ou ['quantity', 'price', 'comment'])
            /** Surcharges par champ pivot : `{ quantity: { type: 'text', label, placeholder, help } }` (texte = envoyé tel quel). */
            pivotFieldOverrides: null,
            /** Si défini (ex: `spells`), complète la recherche locale via `api.tables.{type}`. */
            searchApiEntityType: null,
        })
    },
    /**
     * Affiche le titre interne (`relationName`). Mettre à false si le parent fournit déjà un titre de section.
     */
    showTitle: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(['update:relations']);

const notificationStore = useNotificationStore();

const relationId = (item) => {
    const n = Number(item?.id ?? item?._data?.id);
    return Number.isFinite(n) ? n : null;
};

const relationsIdsKey = (list) =>
    (Array.isArray(list) ? list : [])
        .map((item) => relationId(item))
        .filter((id) => id != null)
        .sort((a, b) => a - b)
        .join(',');

// Relations locales (copie pour modification)
const localRelations = ref([...(props.relations || [])]);
const selectedRelationIds = computed(() =>
    localRelations.value.map((item) => relationId(item)).filter((id) => id != null)
);

const pickerOpen = ref(false);

const relationEntityType = computed(() =>
    normalizeEntityType(props.config.relatedEntityType || props.relationType)
);

const relationTextViewComponent = shallowRef(null);

const ENTITY_TEXT_PROP_MAP = {
    resources: 'resource',
    'resource-types': 'resourceType',
    items: 'item',
    spells: 'spell',
    monsters: 'monster',
    npcs: 'npc',
    breeds: 'breed',
    consumables: 'consumable',
    campaigns: 'campaign',
    scenarios: 'scenario',
    conditions: 'condition',
    'creature-traits': 'creature-trait',
    panoplies: 'panoply',
    capabilities: 'capability',
    specializations: 'specialization',
    shops: 'shop',
};

const relatedEntityPropName = computed(() => {
    return ENTITY_TEXT_PROP_MAP[relationEntityType.value] || null;
});

const toRelationViewEntity = (item) => {
    const relatedType = relationEntityType.value;
    const adapter = getEntityResponseAdapter(relatedType);
    if (typeof adapter !== 'function') {
        return item;
    }
    try {
        const adapted = adapter({ entities: [item] });
        return adapted?.rows?.[0]?.rowParams?.entity || item;
    } catch (error) {
        warnDev('[EntityRelationsManager] adaptation relation impossible', { relatedType, item, error });
        return item;
    }
};

const relationEntries = computed(() =>
    localRelations.value.map((item) => ({
        item,
        viewEntity: toRelationViewEntity(item),
    }))
);

watch(
    relationEntityType,
    async (type) => {
        if (!type || !relatedEntityPropName.value) {
            relationTextViewComponent.value = null;
            return;
        }
        const component = await resolveEntityViewComponent(type, 'text');
        relationTextViewComponent.value = component
            ? defineAsyncComponent(() => Promise.resolve(component))
            : null;
    },
    { immediate: true }
);

const entitySurface = useEntitySurfaceStore();

const canConsultRelation = computed(() =>
    Boolean(relationTextViewComponent.value && relatedEntityPropName.value)
);

const openRelationModal = (viewEntity) => {
    if (!canConsultRelation.value) return;
    const id = viewEntity?.id ?? viewEntity?._data?.id;
    if (id == null || !relationEntityType.value) return;
    entitySurface.openView({
        entityType: relationEntityType.value,
        entityId: id,
        entity: viewEntity,
    });
};

const getRelationTextProps = (viewEntity) => {
    const propName = relatedEntityPropName.value;
    if (!propName) return {};
    return { [propName]: viewEntity };
};

// Valeurs de pivot pour chaque relation (item_id => { field: value })
const pivotValues = ref({});

const PIVOT_DEFAULTS = {
    character_level: '1',
    slot_index: '1',
    choice_order: '0',
};

const pivotOverride = (field) => props.config?.pivotFieldOverrides?.[field] ?? null;

const getPivotDefault = (field) => pivotOverride(field)?.default ?? PIVOT_DEFAULTS[field] ?? '';

const getPivotPlaceholder = (field) => {
    const o = pivotOverride(field);
    if (o?.placeholder !== undefined) return o.placeholder;
    if (field === 'quantity' || field === 'character_level' || field === 'slot_index') return '1';
    if (field === 'price' || field === 'choice_order') return '0';
    return '';
};

const getPivotLabel = (field) => {
    const custom = pivotOverride(field)?.label;
    if (custom) return custom;
    const map = {
        quantity: 'Quantité',
        price: 'Prix',
        comment: 'Commentaire',
        character_level: 'Niveau PJ',
        slot_index: 'Emplacement',
        choice_order: 'Ordre',
    };
    return map[field] || field;
};

const pivotInputType = (field) => {
    const customType = pivotOverride(field)?.type;
    if (customType) return customType;
    if (field === 'comment') return 'text';
    if (
        ['quantity', 'price', 'character_level', 'slot_index', 'choice_order'].includes(field)
    ) {
        return 'number';
    }
    return 'text';
};

// Initialiser les valeurs de pivot depuis les relations existantes
const initializePivotValues = () => {
    if (!props.config.pivotFields || props.config.pivotFields.length === 0) {
        return;
    }

    const pivots = {};
    props.relations.forEach((item) => {
        pivots[item.id] = {};
        props.config.pivotFields.forEach((field) => {
            const raw = item.pivot?.[field];
            if (raw !== undefined && raw !== null && raw !== '') {
                pivots[item.id][field] = String(raw);
            } else {
                pivots[item.id][field] = getPivotDefault(field);
            }
        });
    });
    pivotValues.value = pivots;
};

// Initialiser au montage
initializePivotValues();

const searchApiEntityType = computed(() => {
    const raw = props.config?.searchApiEntityType || props.config?.relatedEntityType || props.relationType;
    return raw ? normalizeEntityType(raw) : null;
});

const pickerLockedFilters = computed(() => {
    const raw = props.config?.searchApiParams;
    if (!raw || typeof raw !== 'object') return {};
    /** @type {Record<string, unknown>} */
    const out = {};
    for (const [key, value] of Object.entries(raw)) {
        if (value == null || value === '') continue;
        if (key.startsWith('filters[') || key === 'filters') {
            // Les filtres catalogue se passent déjà sous forme d’objet.
            continue;
        }
        out[key] = value;
    }
    if (raw.filters && typeof raw.filters === 'object') {
        return { ...out, ...raw.filters };
    }
    return out;
});

// Construire le nom de la route
const routeName = computed(() => {
    if (props.config.routeName) {
        return props.config.routeName;
    }
    // Construire automatiquement : entities.panoplies.updateItems
    // Pour "items" -> "Items", pour "classes" -> "Classes", etc.
    // Gérer les cas spéciaux comme "spellTypes" -> "SpellTypes"
    let relationTypeCamel = props.relationType;
    // Si le type contient plusieurs mots (camelCase), capitaliser chaque mot
    if (relationTypeCamel.includes(/([a-z])([A-Z])/)) {
        // Déjà en camelCase, juste capitaliser la première lettre
        relationTypeCamel = relationTypeCamel.charAt(0).toUpperCase() + relationTypeCamel.slice(1);
    } else {
        // Simple, juste capitaliser la première lettre
        relationTypeCamel = relationTypeCamel.charAt(0).toUpperCase() + relationTypeCamel.slice(1);
    }
    
    // Par convention dans ce projet, `entityType` est déjà au pluriel dans les usages
    // (ex: shops, scenarios, campaigns). On garde un fallback si quelqu'un passe le singulier.
    const entityTypePlural = props.entityType.endsWith('s')
        ? props.entityType
        : (props.entityType.endsWith('y') ? props.entityType.slice(0, -1) + 'ies' : props.entityType + 's');

    return `entities.${entityTypePlural}.update${relationTypeCamel}`;
});

const normalizePickedEntity = (raw) => {
    if (!raw || typeof raw !== 'object') return null;
    const data = raw._data && typeof raw._data === 'object' ? { ...raw._data, ...raw } : raw;
    const id = relationId(data);
    if (id == null) return null;
    return {
        ...data,
        id,
        name: data.name ?? data.title ?? `#${id}`,
    };
};

const addItem = (item) => {
    const normalized = normalizePickedEntity(item);
    if (!normalized) return;
    if (localRelations.value.some((i) => relationId(i) === normalized.id)) {
        return;
    }
    localRelations.value.push(normalized);

    if (props.config.pivotFields && props.config.pivotFields.length > 0) {
        if (!pivotValues.value[normalized.id]) {
            pivotValues.value[normalized.id] = {};
            props.config.pivotFields.forEach((field) => {
                pivotValues.value[normalized.id][field] = getPivotDefault(field);
            });
        }
    }

    emit('update:relations', localRelations.value);
};

/**
 * Ajoute le lot choisi dans le modal (vues texte validées).
 *
 * @param {object[]} entities
 */
const onPickerConfirm = (entities) => {
    const list = Array.isArray(entities) ? entities : [];
    let added = 0;
    for (const entity of list) {
        const before = localRelations.value.length;
        addItem(entity);
        if (localRelations.value.length > before) added += 1;
    }
    if (added > 0) {
        const label = added > 1
            ? `${added} ${props.config.itemLabelPlural}`
            : `${props.config.itemLabel} « ${list[0]?.name || ''} »`;
        notificationStore.success(`${label} ajouté${added > 1 ? 's' : ''}`, {
            duration: 3000,
            placement: 'top-center',
        });
    }
};

const removeItem = (itemId) => {
    const targetId = Number(itemId);
    const item = localRelations.value.find((i) => relationId(i) === targetId);
    if (item) {
        localRelations.value = localRelations.value.filter((i) => relationId(i) !== targetId);

        if (pivotValues.value[targetId]) {
            delete pivotValues.value[targetId];
        }

        emit('update:relations', localRelations.value);
        notificationStore.success(
            `${props.config.itemLabel.charAt(0).toUpperCase() + props.config.itemLabel.slice(1)} "${item.name || item.id}" retiré`,
            {
                duration: 3000,
                placement: 'top-center',
            }
        );
    }
};

watch(
    () => relationsIdsKey(props.relations),
    () => {
        localRelations.value = [...(props.relations || [])];
        initializePivotValues();
    }
);

const hasUnsavedRelationChanges = computed(() => {
    const pivotFields = props.config.pivotFields;
    if (!pivotFields?.length) {
        const a = [...localRelations.value].map((i) => i.id).sort((x, y) => x - y);
        const b = [...props.relations].map((i) => i.id).sort((x, y) => x - y);
        return JSON.stringify(a) !== JSON.stringify(b);
    }
    const sortById = (arr) => [...arr].sort((x, y) => x.id - y.id);
    const loc = sortById(localRelations.value);
    const orig = sortById(props.relations);
    if (loc.length !== orig.length) return true;
    for (let i = 0; i < loc.length; i++) {
        if (loc[i].id !== orig[i].id) return true;
        for (const f of pivotFields) {
            const current = String(pivotValues.value[loc[i].id]?.[f] ?? '');
            const originalVal = orig[i].pivot?.[f];
            const original =
                originalVal !== undefined && originalVal !== null && originalVal !== ''
                    ? String(originalVal)
                    : getPivotDefault(f);
            if (current !== original) return true;
        }
    }
    return false;
});

// Formulaire pour la sauvegarde
const relationsForm = useForm({
    [props.relationType]: []
});

// Sauvegarder les changements
const saveRelations = () => {
    const itemIds = localRelations.value.map(item => item.id);
    const fields = props.config.pivotFields;
    const textFields = Array.isArray(fields)
        ? fields.filter((field) => pivotOverride(field)?.type === 'text')
        : [];

    relationsForm[props.relationType] = buildRelationSyncPayload(
        itemIds,
        fields,
        pivotValues.value,
        textFields,
    );
    
    // Construire les paramètres de route (panoply pour panoplies, creature pour creatures, etc.)
    const entityParamName = props.entityType.endsWith('ies') 
        ? props.entityType.slice(0, -3) + 'y' 
        : props.entityType.replace(/s$/, '');
    const routeParams = { [entityParamName]: props.entityId };
    
    relationsForm.patch(route(routeName.value, routeParams), {
        preserveScroll: true,
        onSuccess: () => {
            notificationStore.success(
                `${props.config.itemLabelPlural.charAt(0).toUpperCase() + props.config.itemLabelPlural.slice(1)} mis à jour avec succès`,
                {
                    duration: 3000,
                    placement: 'top-right'
                }
            );
        },
        onError: (errors) => {
            notificationStore.error('Erreur lors de la mise à jour', {
                duration: 5000,
                placement: 'top-center'
            });
            warnDev('[EntityRelationsManager] Erreurs sauvegarde relations', errors);
        }
    });
};

// Afficher un champ d'un élément
const displayField = (item, field) => {
    if (field.includes('.')) {
        // Support pour les relations imbriquées (ex: 'itemType.name')
        const parts = field.split('.');
        let value = item;
        for (const part of parts) {
            value = value?.[part];
        }
        return value;
    }
    return item[field];
};
</script>

<template>
    <Container class="space-y-4">
        <div class="flex justify-between items-center">
            <h3 v-if="showTitle" class="text-lg font-semibold">{{ relationName }}</h3>
            <Badge :content="localRelations.length.toString()" color="primary" class="ml-auto" />
        </div>

        <!-- Liste liée : vues texte (+ pivots si besoin) -->
        <div v-if="localRelations.length > 0" class="space-y-3">
            <ul class="flex list-none flex-wrap gap-2 p-0 m-0">
                <li
                    v-for="entry in relationEntries"
                    :key="entry.item.id"
                    class="inline-flex max-w-full items-center gap-1 rounded-md border border-base-300/70 bg-base-100/70 px-1.5 py-1"
                >
                    <button
                        v-if="canConsultRelation"
                        type="button"
                        class="min-w-0 text-left"
                        title="Consulter"
                        @click="openRelationModal(entry.viewEntity)"
                    >
                        <component
                            :is="relationTextViewComponent"
                            v-bind="getRelationTextProps(entry.viewEntity)"
                        />
                    </button>
                    <span v-else class="text-sm font-medium">
                        {{ displayField(entry.item, config.displayFields[0] || 'name') }}
                    </span>
                    <slot name="item-actions" :item="entry.item" :view-entity="entry.viewEntity" />
                    <Tooltip :content="`Retirer cet ${config.itemLabel}`" placement="top">
                        <Btn
                            variant="ghost"
                            size="xs"
                            color="error"
                            class="shrink-0"
                            :aria-label="`Retirer cet ${config.itemLabel}`"
                            @click.stop="removeItem(entry.item.id)"
                        >
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            <span class="sr-only">Retirer</span>
                        </Btn>
                    </Tooltip>
                </li>
            </ul>

            <div
                v-if="config.pivotFields && config.pivotFields.length > 0"
                class="space-y-2 rounded-lg border border-base-300/60 bg-base-200/40 p-2"
            >
                <div
                    v-for="entry in relationEntries"
                    :key="`pivot-${entry.item.id}`"
                    class="space-y-2 border-b border-base-300/50 pb-2 last:border-0 last:pb-0"
                >
                    <p class="text-xs font-medium text-base-content/70">
                        {{ displayField(entry.item, 'name') || `#${entry.item.id}` }}
                    </p>
                    <div
                        v-for="pivotField in config.pivotFields"
                        :key="pivotField"
                        class="flex items-center gap-2"
                    >
                        <label class="w-28 shrink-0 text-xs font-medium text-base-content/70">
                            {{ getPivotLabel(pivotField) }}
                        </label>
                        <InputField
                            v-model="pivotValues[entry.item.id][pivotField]"
                            :type="pivotInputType(pivotField)"
                            :placeholder="getPivotPlaceholder(pivotField)"
                            :title="pivotOverride(pivotField)?.help || undefined"
                            size="sm"
                            class="flex-1"
                        />
                    </div>
                </div>
            </div>
        </div>
        <div v-else class="py-4 text-center text-sm text-base-content/50">
            <p>Aucun {{ config.itemLabel }} lié. Utilisez le bouton ci-dessous pour en ajouter.</p>
        </div>

        <!-- Ajout via modal (filtres bibliothèque + vues texte) -->
        <div class="border-t pt-4">
            <Btn
                type="button"
                color="primary"
                variant="outline"
                size="sm"
                class="gap-2"
                data-cy="entity-relations-open-picker"
                @click="pickerOpen = true"
            >
                <i class="fa-solid fa-plus" aria-hidden="true" />
                Ajouter des {{ config.itemLabelPlural }}
            </Btn>
            <EntityRelationPickerModal
                :open="pickerOpen"
                :entity-type="searchApiEntityType || relationEntityType"
                :item-label="config.itemLabel"
                :item-label-plural="config.itemLabelPlural"
                :blacklist="selectedRelationIds"
                :locked-filters="pickerLockedFilters"
                :local-items="availableItems"
                @close="pickerOpen = false"
                @confirm="onPickerConfirm"
            />
        </div>

        <!-- Bouton de sauvegarde -->
        <div class="flex justify-end border-t pt-4">
            <EditActionDock
                :processing="relationsForm.processing"
                :disabled="!hasUnsavedRelationChanges"
                :show-secondary="false"
                :secondary-actions="[]"
                :fixed-on-desktop="false"
                @primary="saveRelations"
            />
        </div>
    </Container>

</template>

<style scoped>
.line-clamp-1 {
    display: -webkit-box;
    -webkit-line-clamp: 1;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>

