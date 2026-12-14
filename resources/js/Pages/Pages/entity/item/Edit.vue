<script setup>
/**
 * Item Edit Page — édition sheet + bonus/effets, recette/prix, métadonnées.
 */
import { computed, ref } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { usePageTitle } from '@/Composables/layout/usePageTitle';
import { useEntityEditEmbed } from '@/Composables/entity/useEntityEditEmbed';
import { usePermissions } from '@/Composables/permissions/usePermissions';
import { useNotificationStore } from '@/Composables/store/useNotificationStore';
import { Item } from '@/Models/Entity/Item';
import { hydrateBonusEntries } from '@/Utils/entity/itemBonusEntries.js';
import EntityEditForm from '@/Pages/Organismes/entity/EntityEditForm.vue';
import EntityRelationsManager from '@/Pages/Organismes/entity/EntityRelationsManager.vue';
import ItemBonusEffectsEditor from '@/Pages/Organismes/entity/ItemBonusEffectsEditor.vue';
import Container from '@/Pages/Atoms/data-display/Container.vue';
import EntityEditHeader from '@/Pages/Molecules/entity/shared/EntityEditHeader.vue';
import EntityEditContainer from '@/Pages/Molecules/entity/shared/EntityEditContainer.vue';
import ItemPriceEditSection from '@/Pages/Molecules/entity/item/ItemPriceEditSection.vue';
import {
    buildItemFormFieldsConfig,
    ITEM_FORM_FIELD_SECTIONS_EDIT,
} from '@/Entities/item/item-form-config';

const page = usePage();
const { setPageTitle } = usePageTitle();
const { canDeleteAny, isAdmin } = usePermissions();
const notifications = useNotificationStore();

const props = defineProps({
    item: { type: Object, required: true },
    availableResources: { type: Array, default: () => [] },
    itemTypes: { type: Array, default: () => [] },
    spellDegrees: { type: Object, default: () => ({ degrees: [], default_degree_id: null }) },
    effectFormOptions: { type: Object, default: () => ({}) },
    /** True quand la page est chargée dans EntitySurfaceHost (modal). */
    embeddedInModal: {
        type: Boolean,
        default: false,
    },
});
const { isEmbeddedInModal, resolvedRedirectAfterUpdate } = useEntityEditEmbed(props);

const item = computed(() => {
    const itemData = props.item || page.props.item || {};
    return new Item(itemData);
});

const localItemTypes = ref([...(props.itemTypes || [])]);
const bonusEntries = ref(
    hydrateBonusEntries(
        item.value.bonusEntries,
        item.value.bonus,
        item.value.effect,
    ),
);
const entityEditFormRef = ref(null);
const bonusEditorRef = ref(null);
const creatingType = ref(false);
const newTypeName = ref('');
const showTypeModal = ref(false);

const fieldsConfig = computed(() =>
    buildItemFormFieldsConfig({
        includeReadonlyMeta: true,
        itemTypes: localItemTypes.value || [],
    }),
);

const fieldSections = ITEM_FORM_FIELD_SECTIONS_EDIT;
const fixedFooterInsetClass = 'left-0 right-0';
const canDelete = computed(() => canDeleteAny('items') || isAdmin.value);

setPageTitle(`Modifier l'item : ${item.value.name || 'Nouvel item'}`);

async function beforeSubmitAsync() {
    const editor = bonusEditorRef.value;
    if (editor?.flushDegrees) {
        const ok = await editor.flushDegrees();
        if (ok === false) {
            throw new Error(
                editor?.errorMessage?.value ||
                    editor?.errorMessage ||
                    'Enregistrement des degrés impossible.',
            );
        }
    }
    return true;
}

function getExtraSubmitData() {
    const fromEditor = bonusEditorRef.value?.getEntriesForSubmit?.();
    return {
        bonus_entries: Array.isArray(fromEditor) ? fromEditor : bonusEntries.value,
    };
}

async function createItemType() {
    const name = String(newTypeName.value || '').trim();
    if (!name || creatingType.value) return;
    creatingType.value = true;
    try {
        const { data } = await axios.post(route('entities.item-types.store'), { name });
        localItemTypes.value = [...localItemTypes.value, { id: data.id, name: data.name }];
        const form = entityEditFormRef.value?.form;
        if (form) {
            form.item_type_id = data.id;
        }
        showTypeModal.value = false;
        newTypeName.value = '';
        notifications.success('Type créé et sélectionné.');
    } catch {
        notifications.error('Impossible de créer le type.');
    } finally {
        creatingType.value = false;
    }
}
</script>

<template>
    <Head :title="`Modifier l'item : ${item?.name || 'Nouvel item'}`" />

    <Container class="space-y-4">
        <EntityEditHeader
            entity-type="items"
            :entity="item"
            :form-ref="entityEditFormRef"
            :title="item.name || 'Équipement sans nom'"
            list-route-name="entities.items.index"
            delete-route-name="entities.items.delete"
            route-param-key="item"
            :can-delete="canDelete"
            delete-confirm-message="Supprimer cet équipement ? Il sera placé en corbeille (récupération possible côté admin)."
        />

        <EntityEditForm
            ref="entityEditFormRef"
            :entity="item"
            entity-type="item"
            :fields-config="fieldsConfig"
            :is-updating="true"
            :hidden-field-keys="['dofus_version']"
            :field-sections="fieldSections"
            :show-state-toolbar="true"
            :show-access-levels-in-footer="false"
            layout-profile="sheet"
            :hide-top-toolbar="true"
            :hide-action-dock="true"
            :fixed-footer-actions="false"
            :fixed-footer-inset-class="fixedFooterInsetClass"
            :compact-access-levels="true"
            :embedded-in-modal="isEmbeddedInModal"
            :redirect-after-update="resolvedRedirectAfterUpdate"
            :before-submit-async="beforeSubmitAsync"
            :get-extra-submit-data="getExtraSubmitData"
        >
            <template #field-aside-item_type_id>
                <button
                    v-if="isAdmin"
                    type="button"
                    class="btn btn-outline btn-sm"
                    @click="showTypeModal = true"
                >
                    Ajouter un type
                </button>
            </template>

            <template #after-sections>
                <EntityEditContainer
                    v-if="item.id"
                    title="Bonus et effets"
                    subtitle="Caractéristiques, traits, capacités, sorts, textes et degrés."
                    icon="fa-solid fa-sparkles"
                    :span="2"
                    collapsible
                    :default-open="true"
                    root-class="mt-3 lg:col-span-2"
                >
                    <ItemBonusEffectsEditor
                        ref="bonusEditorRef"
                        v-model="bonusEntries"
                        :bonus="item.bonus"
                        :effect="item.effect"
                        :item-id="item.id"
                        :spell-degrees="spellDegrees"
                        :effect-form-options="effectFormOptions"
                    />
                </EntityEditContainer>

                <EntityEditContainer
                    title="Recette et prix"
                    subtitle="Ressources de craft et formule de prix."
                    icon="fa-solid fa-hammer"
                    :span="2"
                    collapsible
                    :default-open="true"
                    root-class="lg:col-span-2"
                >
                    <div class="space-y-4">
                        <EntityRelationsManager
                            :relations="item.resources || []"
                            :available-items="availableResources"
                            :entity-id="item.id"
                            entity-type="items"
                            relation-type="resources"
                            relation-name="Ressources nécessaires (recette de craft)"
                            :config="{
                                displayFields: ['name', 'description', 'level'],
                                searchFields: ['name', 'description'],
                                pivotFields: ['quantity'],
                                itemLabel: 'ressource',
                                itemLabelPlural: 'ressources',
                            }"
                        />
                        <ItemPriceEditSection
                            :update-url="route('entities.items.update', { item: item.id })"
                            :recalculate-url="route('entities.items.recalculatePrice', { item: item.id })"
                            :price-calculated="item.priceCalculated"
                            :price-custom="item.priceCustom"
                            :price-formula="item.priceFormula"
                            :price-total-forced="item.priceTotalForced"
                            formula-hint="Bonus de caractéristiques + 150 kamas × niveau + 200 kamas × rareté. Variable [calculated_price]."
                        />
                    </div>
                </EntityEditContainer>
            </template>
        </EntityEditForm>

        <dialog v-if="showTypeModal" class="modal modal-open">
            <div class="modal-box space-y-3">
                <h3 class="font-bold text-lg">Nouveau type d’objet</h3>
                <input
                    v-model="newTypeName"
                    type="text"
                    class="input input-bordered w-full"
                    placeholder="Nom du type"
                    @keydown.enter.prevent="createItemType"
                />
                <div class="modal-action">
                    <button type="button" class="btn btn-ghost" @click="showTypeModal = false">
                        Annuler
                    </button>
                    <button
                        type="button"
                        class="btn btn-primary"
                        :disabled="creatingType || !newTypeName.trim()"
                        @click="createItemType"
                    >
                        Créer
                    </button>
                </div>
            </div>
            <form method="dialog" class="modal-backdrop" @submit.prevent="showTypeModal = false">
                <button type="submit">close</button>
            </form>
        </dialog>
    </Container>
</template>
