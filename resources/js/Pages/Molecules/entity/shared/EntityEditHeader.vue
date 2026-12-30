<script setup>
/**
 * Header compact d’édition d’entité (retour, titre, état, options, annuler, supprimer, enregistrer).
 *
 * Sur page Modifier : Teleport `body` + `position:fixed` sous le padding de
 * `#main-content` (évite overflow-x-clip qui annulait le fixed / sticky).
 * En modal : sticky local dans le scroll du dialogue.
 *
 * @example
 * <EntityEditHeader
 *   entity-type="items"
 *   :entity="item"
 *   :form-ref="entityEditFormRef"
 *   list-route-name="entities.items.index"
 *   delete-route-name="entities.items.delete"
 *   route-param-key="item"
 *   :can-delete="canDelete"
 * />
 */
import { computed } from 'vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import { ACTION } from '@/Utils/atomic-design/actionLabels';
import EntityActions from '@/Pages/Organismes/entity/EntityActions.vue';
import Btn from '@/Pages/Atoms/action/Btn.vue';
import EntityListBackButton from '@/Pages/Atoms/action/EntityListBackButton.vue';
import FormulaHelpHint from '@/Pages/Molecules/entity/FormulaHelpHint.vue';
import SelectField from '@/Pages/Molecules/data-input/SelectField.vue';
import { useEntityEditEmbed } from '@/Composables/entity/useEntityEditEmbed';
import { useEntitySurfaceStore } from '@/Composables/store/useEntitySurfaceStore';
import { useFixedToMainContent } from '@/Composables/layout/useFixedToMainContent';

const props = defineProps({
    /** Segment pluriel (ex. `spells`, `items`) pour EntityActions. */
    entityType: { type: String, required: true },
    entity: { type: Object, required: true },
    /** Instance exposée d’EntityEditForm (submit, form, stateField…). */
    formRef: { type: Object, default: null },
    title: { type: String, default: '' },
    subtitle: { type: String, default: '' },
    listRouteName: { type: String, required: true },
    deleteRouteName: { type: String, default: '' },
    /** Clé du paramètre de route (`spell`, `item`, `creatureTrait`…). */
    routeParamKey: { type: String, required: true },
    showRouteName: { type: String, default: '' },
    canDelete: { type: Boolean, default: false },
    actionsWhitelist: {
        type: Array,
        default: null,
    },
    embeddedInModal: { type: Boolean, default: false },
    showFormulaHelp: { type: Boolean, default: false },
    deleteConfirmMessage: { type: String, default: '' },
    /** Attribut data-cy du bouton Enregistrer. */
    saveDataCy: { type: String, default: 'entity-edit-save' },
    /** Attribut data-cy du header. */
    headerDataCy: { type: String, default: 'entity-edit-header' },
});

const emit = defineEmits(['cancel', 'deleted']);

const { isEmbeddedInModal, embed: entityEditEmbed } = useEntityEditEmbed(props);
const embeddedInModal = isEmbeddedInModal;

const usePageFixedHeader = computed(() => !embeddedInModal.value);
const { headerEl, spacerHeight, fixedStyle } = useFixedToMainContent(usePageFixedHeader);

const headerRootClass = computed(() => {
    const base = [
        'w-full',
        'px-3',
        'py-2',
        'bg-base-100/95',
        'bg-glass-3xl',
        'backdrop-blur-md',
        'border-glass-b-md',
        'shadow-sm',
        'sm:px-4',
    ];
    if (embeddedInModal.value) {
        base.unshift('sticky', 'top-0', 'z-40');
    }
    return base;
});

/** Réserve la place dans le flux (le barre est téléportée en fixed). */
const anchorStyle = computed(() => {
    if (!usePageFixedHeader.value) {
        return undefined;
    }
    const h = spacerHeight.value > 0 ? spacerHeight.value : 72;
    return { height: `${h}px` };
});

const headerStyle = computed(() => ({
    ...fixedStyle.value,
    '--bg-color': 'var(--color-base-100)',
}));

const resolvedActionsWhitelist = computed(() => {
    if (Array.isArray(props.actionsWhitelist) && props.actionsWhitelist.length) {
        return props.actionsWhitelist;
    }
    if (isEmbeddedInModal.value) {
        return ['edit', 'view', 'view-dofusdb', 'refresh', 'copy-to-library', 'copy-link'];
    }
    return ['view', 'view-dofusdb', 'refresh', 'copy-to-library', 'copy-link'];
});

const formApi = computed(() => props.formRef ?? null);

const headerStateField = computed(() => formApi.value?.stateField ?? null);
const headerForm = computed(() => formApi.value?.form ?? null);
const headerProcessing = computed(() => {
    const processing = formApi.value?.processing;
    if (processing && typeof processing === 'object' && 'value' in processing) {
        return Boolean(processing.value);
    }
    return Boolean(processing);
});
const headerSaveLabel = computed(
    () => formApi.value?.primarySaveLabel ?? ACTION.save.label,
);

const resolvedShowRoute = computed(
    () => props.showRouteName || `entities.${props.entityType}.show`,
);

const entityId = computed(() => {
    const id = props.entity?.id;
    if (id == null || id === '') return null;
    return id;
});

const displayTitle = computed(
    () => props.title || props.entity?.name || 'Sans nom',
);

const canShowDelete = computed(
    () => Boolean(props.canDelete && props.deleteRouteName && entityId.value),
);

/**
 * URL relative Ziggy (évite cross-origin localhost ≠ 127.0.0.1).
 *
 * @param {string} name
 * @param {Record<string, unknown>} params
 * @returns {string}
 */
function relativeRoute(name, params) {
    return route(name, params, false);
}

function goToShow() {
    const id = entityId.value;
    if (!id) return;
    router.visit(relativeRoute(resolvedShowRoute.value, { [props.routeParamKey]: id }));
}

async function handleOptionsAction(actionKey) {
    // Modal d’édition : « Agrandir » (action edit) → page Modifier.
    if (actionKey === 'edit' && isEmbeddedInModal.value) {
        if (typeof entityEditEmbed?.onExpand === 'function') {
            entityEditEmbed.onExpand();
        } else {
            useEntitySurfaceStore().expandTopEditToPage();
        }
        return;
    }
    if (actionKey === 'view') {
        goToShow();
        return;
    }
    if (actionKey === 'copy-link') {
        const id = entityId.value;
        if (!id || typeof navigator?.clipboard?.writeText !== 'function') return;
        try {
            const href = relativeRoute(resolvedShowRoute.value, {
                [props.routeParamKey]: id,
            });
            await navigator.clipboard.writeText(
                new URL(href, window.location.origin).toString(),
            );
        } catch {
            // Presse-papiers indisponible (permissions / contexte non sécurisé).
        }
        return;
    }
    if (actionKey === 'refresh' || actionKey === 'view-dofusdb' || actionKey === 'copy-to-library') {
        const dispatch = formApi.value?.dispatchEntityAction;
        if (typeof dispatch === 'function') {
            await dispatch(actionKey, props.entity);
        }
    }
}

async function confirmDelete() {
    if (!canShowDelete.value) return;
    const id = entityId.value;
    const message =
        props.deleteConfirmMessage
        || 'Supprimer cette fiche ? Elle sera placée en corbeille (récupération possible côté admin).';
    if (!window.confirm(message)) return;

    // Modal : API JSON pour rester sur la liste (évite une navigation Inertia + historique cassé).
    if (isEmbeddedInModal.value) {
        try {
            await axios.delete(
                `/api/entities/${encodeURIComponent(props.entityType)}/${encodeURIComponent(String(id))}`,
                { headers: { Accept: 'application/json' } },
            );
            emit('deleted');
        } catch (error) {
            const detail =
                error?.response?.data?.message
                || Object.values(error?.response?.data?.errors || {})?.flat()?.[0]
                || 'Impossible de placer l’entité en corbeille.';
            window.alert(typeof detail === 'string' ? detail : 'Impossible de placer l’entité en corbeille.');
        }
        return;
    }

    // Page édition : replace évite « Précédent » → fiche soft-deleted → 404 « Page introuvable ».
    router.delete(relativeRoute(props.deleteRouteName, { [props.routeParamKey]: id }), {
        replace: true,
        onSuccess: () => emit('deleted'),
    });
}

function onHeaderCancel() {
    const cancel = formApi.value?.cancel;
    if (typeof cancel === 'function') {
        cancel();
        return;
    }
    emit('cancel');
}

function onHeaderReset() {
    formApi.value?.resetForm?.();
}

function onHeaderSave() {
    if (headerProcessing.value) return;
    const submit = formApi.value?.submit;
    if (typeof submit !== 'function') return;
    submit();
}
</script>

<template>
    <!-- Spacer in-flow : conserve la hauteur quand la barre est en Teleport/fixed. -->
    <div
        class="entity-edit-header-anchor w-full shrink-0"
        :style="anchorStyle"
        aria-hidden="true"
    />
    <Teleport to="body" :disabled="embeddedInModal">
    <div
        ref="headerEl"
        :class="headerRootClass"
        :style="headerStyle"
        :data-cy="headerDataCy"
    >
        <div
            class="mx-auto flex w-full min-w-0 max-w-full flex-col gap-3 lg:flex-row lg:items-center lg:justify-between lg:gap-4"
        >
            <div class="flex min-w-0 flex-1 flex-wrap items-center gap-2 lg:gap-3">
                <EntityListBackButton
                    v-if="!embeddedInModal"
                    :route-name="listRouteName"
                />
                <slot name="left" />

                <div class="min-w-0 flex-1">
                    <slot name="title">
                        <button
                            type="button"
                            class="block max-w-full truncate text-left text-md font-bold text-base-content hover:underline sm:text-lg"
                            @click="goToShow"
                        >
                            {{ displayTitle }}
                        </button>
                    </slot>
                    <p class="mt-0.5 truncate text-xs text-base-content/70">
                        <slot name="subtitle">
                            Édition · #{{ entityId }}
                            <span v-if="subtitle"> · {{ subtitle }}</span>
                        </slot>
                    </p>
                </div>
            </div>

            <div
                class="flex min-w-0 flex-wrap items-center gap-2 lg:shrink-0 lg:justify-end"
            >
                <slot name="right-extra" />

                <div
                    v-if="showFormulaHelp"
                    class="rounded-(--radius-field) border border-base-300 bg-base-100/60 px-2 py-1.5"
                >
                    <FormulaHelpHint placement="bottom-end" />
                </div>

                <div
                    v-if="headerStateField?.config && headerForm"
                    class="state-field w-[9.5rem] shrink-0"
                    :class="{ 'pointer-events-none opacity-60': formApi?.statePending }"
                >
                    <SelectField
                        v-model="headerForm[headerStateField.key]"
                        :label="
                            formApi?.getFieldLabel?.(
                                headerStateField.key,
                                headerStateField.config,
                            ) || headerStateField.config.label || 'État'
                        "
                        :options="headerStateField.config.options || []"
                        :option-badge="headerStateField.config.optionBadge || null"
                        :required="headerStateField.config.required"
                        :validation="
                            formApi?.getFieldValidation?.(headerStateField.key) || null
                        "
                        :searchable="false"
                        @update:model-value="
                            (value) => formApi?.markDirty?.(headerStateField.key, value)
                        "
                    />
                </div>

                <Teleport v-if="embeddedInModal" to="#entity-edit-modal-tools">
                    <div class="flex w-full min-w-0 items-center gap-1">
                        <EntityActions
                            class="min-w-0 flex-1"
                            :entity-type="entityType"
                            :entity="entity"
                            format="buttons"
                            display="icon-only"
                            size="sm"
                            color="neutral"
                            :whitelist="resolvedActionsWhitelist"
                            :context="{ inModal: true, modalMode: 'edit' }"
                            @action="handleOptionsAction"
                        />
                        <Btn
                            color="primary"
                            size="sm"
                            type="button"
                            class="btn-square shrink-0"
                            :title="headerProcessing ? ACTION.save.processing : ACTION.save.label"
                            :aria-label="headerProcessing ? ACTION.save.processing : ACTION.save.label"
                            :disabled="headerProcessing || !formApi"
                            data-cy="entity-edit-save-icon"
                            @click="onHeaderSave"
                        >
                            <i
                                :class="headerProcessing ? 'fa-solid fa-spinner fa-spin' : ACTION.save.icon"
                                aria-hidden="true"
                            />
                        </Btn>
                    </div>
                </Teleport>
                <div v-else class="flex items-center gap-1">
                    <span class="text-xs text-base-content/70 sr-only sm:not-sr-only">Options</span>
                    <EntityActions
                        :entity-type="entityType"
                        :entity="entity"
                        format="dropdown"
                        display="icon-text"
                        size="sm"
                        color="neutral"
                        :whitelist="resolvedActionsWhitelist"
                        :context="{ inPage: true, pageMode: 'edit' }"
                        @action="handleOptionsAction"
                    />
                    <Btn
                        color="primary"
                        size="sm"
                        type="button"
                        class="btn-square shrink-0"
                        :title="headerProcessing ? ACTION.save.processing : ACTION.save.label"
                        :aria-label="headerProcessing ? ACTION.save.processing : ACTION.save.label"
                        :disabled="headerProcessing || !formApi"
                        data-cy="entity-edit-save-icon"
                        @click="onHeaderSave"
                    >
                        <i
                            :class="headerProcessing ? 'fa-solid fa-spinner fa-spin' : ACTION.save.icon"
                            aria-hidden="true"
                        />
                    </Btn>
                </div>

                <div class="flex flex-col gap-1">
                    <Btn
                        color="neutral"
                        variant="outline"
                        size="xs"
                        type="button"
                        class="gap-1"
                        @click="onHeaderCancel"
                    >
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        Annuler
                    </Btn>
                    <Btn
                        color="neutral"
                        variant="outline"
                        size="xs"
                        type="button"
                        class="gap-1"
                        @click="onHeaderReset"
                    >
                        <i :class="ACTION.discard.icon" aria-hidden="true"></i>
                        Annuler les modifications
                    </Btn>
                </div>

                <Btn
                    v-if="canShowDelete"
                    color="error"
                    variant="outline"
                    size="xs"
                    type="button"
                    class="gap-1.5"
                    data-cy="entity-edit-delete"
                    @click="confirmDelete"
                >
                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                    Supprimer
                </Btn>

                <Btn
                    color="primary"
                    size="sm"
                    type="button"
                    class="gap-1.5"
                    :disabled="headerProcessing || !formApi"
                    :data-cy="saveDataCy"
                    @click="onHeaderSave"
                >
                    <i :class="ACTION.save.icon" aria-hidden="true"></i>
                    {{ headerProcessing ? ACTION.save.processing : headerSaveLabel }}
                </Btn>
            </div>
        </div>
    </div>
    </Teleport>
</template>
