<script setup>
/**
 * ConsumableViewFull — Vue Full pour Consumable
 *
 * @description
 * Vue complète d'un consommable avec toutes les informations affichées.
 * Layout aligné sur Resource : image + 3 lignes (nom+niveau+type / rareté+prix / description),
 * puis effet, ingrédients, bloc admin (write permission).
 *
 * @props {Consumable} consumable - Instance du modèle Consumable
 * @props {Boolean} showActions - Afficher les actions (défaut: true)
 */
import { computed } from 'vue';
import { router } from '@inertiajs/vue3';
import Badge from '@/Pages/Atoms/data-display/Badge.vue';
import Icon from '@/Pages/Atoms/data-display/Icon.vue';
import CellRenderer from '@/Pages/Atoms/data-display/CellRenderer.vue';
import Tooltip from '@/Pages/Atoms/feedback/Tooltip.vue';
import EntityActions from '@/Pages/Organismes/entity/EntityActions.vue';
import EntityViewHeader from '@/Pages/Molecules/entity/shared/EntityViewHeader.vue';
import EntityFullMetadataBlock from '@/Pages/Molecules/entity/shared/EntityFullMetadataBlock.vue';
import ImageViewer from '@/Pages/Molecules/data-display/ImageViewer.vue';
import { useCopyToClipboard } from '@/Composables/utils/useCopyToClipboard';
import { useDownloadPdf } from '@/Composables/utils/useDownloadPdf';
import { useEntityActionDispatcher } from '@/Composables/entity/useEntityActionDispatcher';
import EntityDofusdbRefreshPanel from '@/Pages/Molecules/entity/EntityDofusdbRefreshPanel.vue';
import { getEntityRouteConfig, resolveEntityRouteUrl } from '@/Composables/entity/entityRouteRegistry';
import { getConsumableFieldDescriptors } from '@/Entities/consumable/consumable-descriptors';
import { usePermissions } from '@/Composables/permissions/usePermissions';
import { getRarityConfig } from '@/Utils/Entity/SharedConstants';
import { resolveEntityFieldUi, resolveEntityBadgeUi } from '@/Utils/Entity/entity-view-ui';
import { buildKamasPriceTooltip } from '@/Utils/Entity/buildKamasPriceTooltip';
import Btn from '@/Pages/Atoms/action/Btn.vue';
import EntityFieldTooltip from '@/Pages/Molecules/entity/shared/EntityFieldTooltip.vue';
import EntityRuleNotes from '@/Pages/Molecules/entity/shared/EntityRuleNotes.vue';
import { consumableRuleNotes } from '@/Utils/Entity/consumableRuleNotes';
import ResourceIngredientsList from '@/Pages/Molecules/data-display/ResourceIngredientsList.vue';
import RichTextReadonlyView from '@/Pages/Molecules/data-display/RichTextReadonlyView.vue';
import ItemBonusEntriesDisplay from '@/Pages/Molecules/entity/item/ItemBonusEntriesDisplay.vue';
import ConsumableAccessFacts from '@/Pages/Molecules/entity/consumable/ConsumableAccessFacts.vue';
import { hydrateBonusEntries } from '@/Utils/entity/itemBonusEntries.js';

const props = defineProps({
    consumable: { type: Object, required: true },
    showActions: { type: Boolean, default: true },
    inModal: {
        type: Boolean,
        default: false,
    },
    tableMeta: { type: Object, default: () => ({}) },
});


const actionsContext = computed(() =>
    props.inModal
        ? { inPanel: false, inModal: true, surface: 'modal', viewMode: 'full', modalMode: 'view' }
        : { inPanel: false, inPage: true, surface: 'page', viewMode: 'full' },
);

const headerMode = computed(() => (props.inModal ? 'compact' : 'full'));

const emit = defineEmits(['edit', 'copy-link', 'download-pdf', 'refresh', 'view', 'quick-view', 'delete', 'action']);

const effectHtml = computed(() => {
    const raw = props.consumable?.effect ?? props.consumable?._data?.effect;
    if (raw == null || String(raw).trim() === '') return '';
    const s = String(raw);
    return s.includes('<') ? s : '';
});

const hasBonusDisplay = computed(() => {
    const data = props.consumable?._data || props.consumable || {};
    return hydrateBonusEntries(data.bonus_entries, data.bonus, data.effect).length > 0;
});

const spellDegreesPayload = computed(() => {
    const data = props.consumable?._data || props.consumable || {};
    return data.spellDegrees || data.spell_degrees || null;
});

const { copyToClipboard } = useCopyToClipboard();
const { dispatchEntityAction, refreshConfirm, confirmPendingRefresh, cancelPendingRefresh, submitAiConvert, submitAiInject, confirmUpdateDiffSave, confirmUpdateDiffRestore } =
    useEntityActionDispatcher('consumables', {
        onRefresh: () => router.reload(),
    });
const { downloadPdf } = useDownloadPdf('consumable');
const permissions = usePermissions();

const ctx = computed(() => ({
    capabilities: {
        viewAny: permissions.can('consumables', 'viewAny'),
        createAny: permissions.can('consumables', 'createAny'),
        updateAny: permissions.can('consumables', 'updateAny'),
        deleteAny: permissions.can('consumables', 'deleteAny'),
        manageAny: permissions.can('consumables', 'manageAny'),
    },
    meta: { capabilities: {} },
}));

const descriptors = computed(() => getConsumableFieldDescriptors(ctx.value));

/** Bloc métadonnées : visible si droit d’écriture catalogue. */
const userCanEdit = computed(
    () => permissions.can('consumables', 'updateAny') || permissions.can('consumables', 'manageAny'),
);

const autoUpdateValue = computed(() => {
    const v = props.consumable?.auto_update ?? props.consumable?._data?.auto_update;
    return typeof v === 'boolean' ? v : null;
});

const ingredients = computed(() => {
    const raw = props.consumable?.resources ?? props.consumable?._data?.resources ?? [];
    return Array.isArray(raw) ? raw : [];
});

const ruleNotes = computed(() => consumableRuleNotes(props.consumable));

const canShowField = (fieldKey) => {
    const desc = descriptors.value?.[fieldKey];
    if (!desc) return false;
    const visibleIf = desc?.permissions?.visibleIf;
    if (typeof visibleIf === 'function') {
        try {
            return Boolean(visibleIf(ctx.value));
        } catch {
            return false;
        }
    }
    return true;
};

const getFieldUi = (fieldKey) =>
    resolveEntityFieldUi({ fieldKey, descriptors: descriptors.value, tableMeta: props.tableMeta, entityType: 'consumable' });
const getFieldLabel = (fieldKey) => getFieldUi(fieldKey).label;
const getFieldTooltip = (fieldKey) => {
    if (fieldKey === 'price') {
        return buildKamasPriceTooltip({
            entityType: 'consumable',
            priceCalculated: props.consumable?.priceCalculated ?? props.consumable?._data?.price_calculated,
            priceCustom: props.consumable?.priceCustom ?? props.consumable?._data?.price_custom,
        });
    }
    return getFieldUi(fieldKey).tooltip;
};
const getFieldIcon = (fieldKey) => getFieldUi(fieldKey).icon || 'fa-solid fa-info-circle';
const getFieldIconStyle = (fieldKey) => {
    const color = getFieldUi(fieldKey).color;
    return color ? { color } : {};
};
const getFieldUnit = (fieldKey) => getFieldUi(fieldKey).characteristic?.unit ?? '';

const getCell = (fieldKey) =>
    props.consumable.toCell(fieldKey, { size: 'lg', context: 'extended' });

const getBadgeColor = (fieldKey) => {
    const colorMap = {
        consumable_type: 'info',
        level: 'warning',
        rarity: 'auto',
    };
    return resolveEntityBadgeUi({
        fieldKey,
        cell: getCell(fieldKey),
        fieldUi: getFieldUi(fieldKey),
        localColorMap: colorMap,
    }).color;
};

const getBadgeAutoParams = (fieldKey) => {
    const { autoLabel, autoScheme, autoTone } = resolveEntityBadgeUi({
        fieldKey,
        cell: getCell(fieldKey),
        fieldUi: getFieldUi(fieldKey),
    });
    return { autoLabel, autoScheme, autoTone };
};

const asTextCell = (cell) => {
    if (!cell) return { type: 'text', value: '-', params: {} };
    const v = cell?.value;
    return {
        type: 'text',
        value: v === null || typeof v === 'undefined' || String(v) === '' ? '-' : String(v),
        params: cell?.params || {},
    };
};

/** Prix total affiché uniquement si &gt; 0 (kamas entiers). */
const priceKamasDisplay = computed(() => {
    const raw = props.consumable?.price ?? props.consumable?._data?.price;
    if (raw === null || raw === undefined || raw === '') {
        return null;
    }
    const n = Math.round(Number(raw));
    return Number.isFinite(n) && n > 0 ? n : null;
});

const typeDisplay = computed(() => {
    const ct = props.consumable?.consumableType ?? props.consumable?._data?.consumableType;
    return ct?.name ?? ct?.label ?? '-';
});
const rarityDisplay = computed(() => {
    const r = props.consumable?.rarity ?? props.consumable?._data?.rarity ?? 0;
    const cfg = getRarityConfig(r);
    return cfg?.label ?? '-';
});
const rarityBadgeColor = computed(() => {
    const r = props.consumable?.rarity ?? props.consumable?._data?.rarity ?? 0;
    const cfg = getRarityConfig(r);
    return cfg?.color ?? 'neutral';
});

const isPlayable = computed(() => {
    const state = props.consumable?.state ?? props.consumable?._data?.state;
    return state === 'playable';
});

const canRecalculatePrice = computed(() =>
    Boolean(props.consumable?.can?.update ?? props.consumable?._data?.can?.update) && !isPlayable.value
);

function recalculatePrice() {
    const id = props.consumable?.id ?? props.consumable?._data?.id;
    if (!id) {
        return;
    }
    router.post(route('entities.consumables.recalculatePrice', { consumable: id }), {}, { preserveScroll: true });
}

const handleAction = async (actionKey) => {
    const consumableId = props.consumable.id;
    if (!consumableId) return;
    switch (actionKey) {
        case 'view':
            router.visit(route('entities.consumables.show', { consumable: consumableId }));
            emit('view', props.consumable);
            break;
        case 'edit':
            await dispatchEntityAction("edit", props.consumable, { context: actionsContext.value });
            emit('edit', props.consumable);
            break;
        
        case 'copy-link': {
            const cfg = getEntityRouteConfig('consumable');
            const url = resolveEntityRouteUrl('consumable', 'show', consumableId, cfg);
            if (url) await copyToClipboard(`${window.location.origin}${url}`, 'Lien copié !');
            emit('copy-link', props.consumable);
            break;
        }
        case 'download-pdf':
            await downloadPdf(consumableId);
            emit('download-pdf', props.consumable);
            break;
        case 'refresh': {
            await dispatchEntityAction('refresh', props.consumable);
            break;
        }
        case 'delete':
            emit('delete', props.consumable);
            break;
        default:
            await dispatchEntityAction(actionKey, props.consumable);
    }
};
</script>

<template>
    <div class="space-y-3">
        <EntityViewHeader :mode="headerMode">
            <template #media>
                <div class="group relative size-24 shrink-0 sm:size-28 md:size-32">
                    <ImageViewer
                        v-if="consumable.image"
                        :src="consumable.image"
                        :alt="consumable.name || 'Consommable'"
                        :caption="consumable.name || ''"
                        preload="hover"
                        :image-props="{ size: 'lg', rounded: 'lg', fit: 'cover', class: 'w-full h-full' }"
                    />
                    <div v-else class="flex size-full items-center justify-center bg-base-200 entity-radius-box">
                        <Icon source="fa-solid fa-flask" :alt="consumable.name" size="lg" />
                    </div>
                </div>
            </template>

            <template #title>
                <h2 class="text-xl font-bold break-words text-primary-100 md:text-2xl">{{ consumable.name }}</h2>
            </template>

            <template #mainInfos>
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5">
                    <template v-if="canShowField('level')">
                        <EntityFieldTooltip
                            field-key="level"
                            entity-type="consumable"
                            :descriptors="descriptors"
                            :table-meta="tableMeta"
                        >
                            <Badge
                                :color="getBadgeColor('level')"
                                :auto-label="getBadgeAutoParams('level').autoLabel"
                                :auto-scheme="getBadgeAutoParams('level').autoScheme"
                                :auto-tone="getBadgeAutoParams('level').autoTone"
                                size="sm"
                            >
                                <CellRenderer :cell="asTextCell(getCell('level'))" ui-color="primary" />
                            </Badge>
                        </EntityFieldTooltip>
                    </template>
                    <template v-if="canShowField('consumable_type')">
                        <EntityFieldTooltip
                            field-key="consumable_type"
                            entity-type="consumable"
                            :descriptors="descriptors"
                            :table-meta="tableMeta"
                        >
                            <Badge
                                color="auto"
                                :auto-label="typeDisplay"
                                auto-scheme="labelHash"
                                auto-tone="light"
                                size="sm"
                            >
                                {{ typeDisplay }}
                            </Badge>
                        </EntityFieldTooltip>
                    </template>
                    <template v-if="canShowField('rarity')">
                        <EntityFieldTooltip
                            field-key="rarity"
                            entity-type="consumable"
                            :descriptors="descriptors"
                            :table-meta="tableMeta"
                        >
                            <Badge
                                :color="rarityBadgeColor"
                                :auto-label="String(consumable.rarity ?? 0)"
                                auto-scheme="rarity"
                                auto-tone="mid"
                                size="sm"
                            >
                                {{ rarityDisplay }}
                            </Badge>
                        </EntityFieldTooltip>
                    </template>
                    <template v-if="canShowField('price') && (priceKamasDisplay != null || canRecalculatePrice)">
                        <span class="inline-flex items-center gap-1">
                            <Tooltip :content="getFieldTooltip('price')" placement="top">
                                <span class="inline-flex items-center gap-1 text-sm" :style="getFieldIconStyle('price')">
                                    <Icon :source="getFieldIcon('price')" :alt="getFieldLabel('price')" size="xs" />
                                    <span class="font-semibold">{{ getFieldLabel('price') }}</span><span v-if="priceKamasDisplay != null"> {{ priceKamasDisplay }}{{ getFieldUnit('price') ? ` ${getFieldUnit('price')}` : '' }}</span>
                                </span>
                            </Tooltip>
                            <Tooltip v-if="canRecalculatePrice" content="Actualiser le prix automatique" placement="top">
                                <Btn
                                    type="button"
                                    variant="ghost"
                                    size="xs"
                                    circle
                                    aria-label="Actualiser le prix"
                                    @click="recalculatePrice"
                                >
                                    <i class="fa-solid fa-rotate" aria-hidden="true"></i>
                                </Btn>
                            </Tooltip>
                        </span>
                    </template>
                </div>
            </template>
            <template #subtitle>
                <p
                    v-if="consumable.description"
                    class="text-sm leading-relaxed whitespace-pre-wrap break-words text-primary-200 md:text-base"
                >
                    {{ consumable.description }}
                </p>
                <EntityRuleNotes
                    :notes="ruleNotes"
                    notes-class="mt-1.5 text-sm leading-snug text-primary-200/80"
                />
            </template>

            <template #actions>
                <div class="flex items-center gap-2">
                    <EntityActions
                        v-if="showActions"
                        entity-type="consumables"
                        :entity="consumable"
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

        <ConsumableAccessFacts :consumable="consumable" density="full" />

        <!-- Bonus et effets -->
        <div v-if="(canShowField('bonus') || canShowField('effect')) && hasBonusDisplay" class="space-y-2">
            <h3 class="text-xs font-semibold uppercase tracking-wide text-primary-300">Bonus et effets</h3>
            <div class="text-primary-200 p-3 rounded-lg bg-base-200/50 entity-radius-box">
                <ItemBonusEntriesDisplay
                    :item="consumable"
                    :spell-degrees="spellDegreesPayload"
                    density="full"
                    label-mode="full"
                    :show-entity-type-labels="true"
                />
            </div>
        </div>

        <!-- Effet texte riche legacy (hors bonus_entries) -->
        <div
            v-else-if="canShowField('effect') && effectHtml"
            class="space-y-2"
        >
            <h3 class="text-xs font-semibold uppercase tracking-wide text-primary-300">Effet</h3>
            <div class="text-primary-200 p-3 rounded-lg bg-base-200/50 entity-radius-box">
                <RichTextReadonlyView
                    :html="effectHtml"
                    :enable-rich-references="true"
                />
            </div>
        </div>

        <!-- Ingrédients -->
        <div v-if="ingredients.length > 0" class="space-y-2">
            <h3 class="text-xs font-semibold uppercase tracking-wide text-primary-300">Ingrédients</h3>
            <ResourceIngredientsList :ingredients="ingredients" />
        </div>

        <EntityFullMetadataBlock
            :show="userCanEdit && (canShowField('read_level') || canShowField('write_level') || canShowField('dofusdb_id') || canShowField('auto_update') || canShowField('created_by') || canShowField('created_at') || canShowField('updated_at'))"
            entity-type="consumables"
            :entity="consumable"
        >
            <div class="flex w-full flex-wrap gap-x-6 gap-y-2 text-xs text-primary-200/80">
                <template v-for="fieldKey in ['dofusdb_id', 'created_by', 'created_at', 'updated_at']" :key="fieldKey">
                    <Tooltip v-if="canShowField(fieldKey)" :content="getFieldTooltip(fieldKey)" placement="top">
                        <div class="inline-flex items-center gap-2 min-w-0">
                            <Icon
                                :source="getFieldIcon(fieldKey)"
                                :alt="getFieldLabel(fieldKey)"
                                size="xs"
                                class="text-primary-300 flex-shrink-0"
                                :style="getFieldIconStyle(fieldKey)"
                            />
                            <span class="uppercase tracking-wide text-primary-300">{{ getFieldLabel(fieldKey) }}</span>
                            <span class="min-w-0 break-words">
                                <CellRenderer :cell="asTextCell(getCell(fieldKey))" ui-color="primary" />
                            </span>
                        </div>
                    </Tooltip>
                </template>
                <template v-for="fieldKey in ['read_level', 'write_level']" :key="`perm-${fieldKey}`">
                    <Tooltip v-if="canShowField(fieldKey)" :content="getFieldTooltip(fieldKey)" placement="top">
                        <div class="inline-flex items-center gap-2 min-w-0">
                            <Icon
                                :source="getFieldIcon(fieldKey)"
                                :alt="getFieldLabel(fieldKey)"
                                size="xs"
                                class="text-primary-300 flex-shrink-0"
                                :style="getFieldIconStyle(fieldKey)"
                            />
                            <span class="uppercase tracking-wide text-primary-300">{{ getFieldLabel(fieldKey) }}</span>
                            <Badge
                                :color="getBadgeColor(fieldKey)"
                                :auto-label="getBadgeAutoParams(fieldKey).autoLabel"
                                :auto-scheme="getBadgeAutoParams(fieldKey).autoScheme"
                                :auto-tone="getBadgeAutoParams(fieldKey).autoTone"
                                size="sm"
                            >
                                <CellRenderer :cell="asTextCell(getCell(fieldKey))" ui-color="primary" />
                            </Badge>
                        </div>
                    </Tooltip>
                </template>
                <div v-if="canShowField('auto_update')" class="inline-flex items-center gap-2">
                    <Icon source="fa-solid fa-arrows-rotate" size="xs" class="text-primary-300" />
                    <span class="uppercase tracking-wide text-primary-300">Auto-update</span>
                    <Icon
                        v-if="autoUpdateValue !== null"
                        :source="autoUpdateValue ? 'fa-solid fa-check' : 'fa-solid fa-xmark'"
                        :alt="autoUpdateValue ? 'Oui' : 'Non'"
                        size="sm"
                        :class="autoUpdateValue ? 'text-success-800' : 'text-error-800'"
                    />
                    <span v-else>—</span>
                </div>
            </div>
        </EntityFullMetadataBlock>
    </div>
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
</template>

<style scoped>
.entity-radius-box {
    border-radius: var(--radius-box, 0.1rem);
}
</style>
