<script setup>
/**
 * Consumable Edit Page
 *
 * @description
 * Édition sheet alignée équipements : généralités (+ accès) → caractéristiques →
 * bonus / recette → métadonnées.
 * Accès (portée, zone, durée, délai) = colonnes du consommable, distinct des timings
 * d’un effet / d’une capacité liés.
 */
import { computed, ref } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import { usePageTitle } from '@/Composables/layout/usePageTitle';
import { useEntityEditEmbed } from '@/Composables/entity/useEntityEditEmbed';
import { usePermissions } from '@/Composables/permissions/usePermissions';
import { Consumable } from '@/Models/Entity/Consumable';
import { hydrateBonusEntries } from '@/Utils/entity/itemBonusEntries.js';
import EntityEditForm from '@/Pages/Organismes/entity/EntityEditForm.vue';
import ItemBonusEffectsEditor from '@/Pages/Organismes/entity/ItemBonusEffectsEditor.vue';
import EffectUsagesManager from '@/Pages/Organismes/entity/EffectUsagesManager.vue';
import ObjectEffectsManager from '@/Pages/Organismes/entity/ObjectEffectsManager.vue';
import Container from '@/Pages/Atoms/data-display/Container.vue';
import EntityEditHeader from '@/Pages/Molecules/entity/shared/EntityEditHeader.vue';
import EntityEditContainer from '@/Pages/Molecules/entity/shared/EntityEditContainer.vue';
import ItemRecipeAndPriceSection from '@/Pages/Organismes/entity/ItemRecipeAndPriceSection.vue';
import ConsumableUsageFields from '@/Pages/Molecules/entity/consumable/ConsumableUsageFields.vue';
import {
    buildConsumableFormFieldsConfig,
    CONSUMABLE_FORM_FIELD_SECTIONS_EDIT,
} from '@/Entities/consumable/consumable-form-config';

const page = usePage();
const { setPageTitle } = usePageTitle();
const { canDeleteAny, isAdmin } = usePermissions();

const props = defineProps({
    consumable: {
        type: Object,
        required: true,
    },
    availableConsumableTypes: {
        type: Array,
        default: () => [],
    },
    availableResources: {
        type: Array,
        default: () => [],
    },
    spellDegrees: { type: Object, default: () => ({ degrees: [], default_degree_id: null }) },
    effectFormOptions: { type: Object, default: () => ({}) },
    effectUsages: { type: Array, default: () => [] },
    availableEffects: { type: Array, default: () => [] },
    effectEntityType: { type: String, default: 'consumable' },
    objectEffects: { type: Array, default: () => [] },
    objectEffectCharacteristics: { type: Array, default: () => [] },
    objectEffectMonsters: { type: Array, default: () => [] },
    /** True quand la page est chargée dans EntitySurfaceHost (modal). */
    embeddedInModal: {
        type: Boolean,
        default: false,
    },
});
const { isEmbeddedInModal, resolvedRedirectAfterUpdate } = useEntityEditEmbed(props);

const consumable = computed(() => {
    const data = props.consumable || page.props.consumable || {};
    return new Consumable(data);
});

function usageFromConsumable(entity) {
    const data = entity?._data || entity || {};
    return {
        po_min: data.po_min != null && String(data.po_min).trim() !== '' ? String(data.po_min) : '0',
        po_max: data.po_max != null && String(data.po_max).trim() !== '' ? String(data.po_max) : '0',
        area: data.area != null && String(data.area).trim() !== '' ? String(data.area) : 'point',
        duration: data.duration != null ? String(data.duration) : '',
        casting_time: data.casting_time != null ? String(data.casting_time) : '',
    };
}

const bonusEntries = ref(
    hydrateBonusEntries(
        consumable.value.bonusEntries,
        consumable.value.bonus,
        consumable.value.effect,
    ),
);
const usageProperties = ref(usageFromConsumable(consumable.value));
const entityEditFormRef = ref(null);
const bonusEditorRef = ref(null);

const fieldsConfig = computed(() =>
    buildConsumableFormFieldsConfig({
        includeReadonlyMeta: true,
        consumableTypes: props.availableConsumableTypes || [],
    }),
);

const fieldSections = CONSUMABLE_FORM_FIELD_SECTIONS_EDIT;
const fixedFooterInsetClass = 'left-0 right-0';
const canDelete = computed(() => canDeleteAny('consumables') || isAdmin.value);

setPageTitle(`Modifier le consommable : ${consumable.value.name || 'Sans nom'}`);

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
    const usage = usageProperties.value || {};
    return {
        bonus_entries: Array.isArray(fromEditor) ? fromEditor : bonusEntries.value,
        po_min: usage.po_min ?? '0',
        po_max: usage.po_max ?? '0',
        area: usage.area || 'point',
        duration: usage.duration ?? '',
        casting_time: usage.casting_time ?? '',
    };
}
</script>

<template>
    <Head :title="`Modifier le consommable : ${consumable?.name || 'Sans nom'}`" />

    <Container class="space-y-4">
        <EntityEditHeader
            entity-type="consumables"
            :entity="consumable"
            :form-ref="entityEditFormRef"
            :title="consumable.name || 'Consommable sans nom'"
            list-route-name="entities.consumables.index"
            delete-route-name="entities.consumables.delete"
            route-param-key="consumable"
            :can-delete="canDelete"
            delete-confirm-message="Supprimer ce consommable ? Il sera placé en corbeille (récupération possible côté admin)."
        />

        <EntityEditForm
            ref="entityEditFormRef"
            :entity="consumable"
            entity-type="consumable"
            :fields-config="fieldsConfig"
            :is-updating="true"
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
            <template #section-append-general>
                <ConsumableUsageFields v-model="usageProperties" />
            </template>

            <template #after-sections>
                <EntityEditContainer
                    v-if="consumable.id"
                    title="Bonus et effets"
                    subtitle="Caractéristiques, traits, capacités, sorts, textes et effets complexes (leurs propres timings)."
                    icon="fa-solid fa-sparkles"
                    :span="2"
                    collapsible
                    :default-open="true"
                    root-class="mt-3 lg:col-span-2"
                >
                    <ItemBonusEffectsEditor
                        ref="bonusEditorRef"
                        v-model="bonusEntries"
                        :bonus="consumable.bonus"
                        :effect="consumable.effect"
                        :item-id="consumable.id"
                        owner-type="consumable"
                        :spell-degrees="spellDegrees"
                        :effect-form-options="effectFormOptions"
                    />
                </EntityEditContainer>

                <EntityEditContainer
                    v-if="consumable.id"
                    title="Recette et prix"
                    subtitle="Ressources de craft et composition du prix (somme de la recette par défaut)."
                    icon="fa-solid fa-hammer"
                    :span="2"
                    collapsible
                    :default-open="true"
                    root-class="lg:col-span-2"
                >
                    <ItemRecipeAndPriceSection
                        :item-id="consumable.id"
                        :resources="consumable.resources || []"
                        :price-calculated="consumable.priceCalculated"
                        :price-custom="consumable.priceCustom"
                        :price-formula="consumable.priceFormula"
                        :price-total-forced="consumable.priceTotalForced"
                        :price-include-bonus="consumable.priceIncludeBonus"
                        :price-include-resources="consumable.priceIncludeResources"
                        :price-resources="consumable.priceResources ?? consumable.priceCalculated"
                        :show-bonus-card="false"
                        :allow-recalculate="(consumable.state ?? consumable._data?.state) !== 'playable'"
                        :update-url="route('entities.consumables.update', { consumable: consumable.id })"
                        :recalculate-url="route('entities.consumables.recalculatePrice', { consumable: consumable.id })"
                        update-resources-route-name="entities.consumables.updateResources"
                        update-resources-route-param="consumable"
                    />
                </EntityEditContainer>

                <EntityEditContainer
                    title="Effets & usages"
                    subtitle="Usages d’effets et effets d’objet (legacy)."
                    icon="fa-solid fa-wand-magic-sparkles"
                    :span="2"
                    collapsible
                    :default-open="false"
                    root-class="lg:col-span-2"
                >
                    <div class="space-y-4">
                        <EffectUsagesManager
                            :effect-usages="effectUsages"
                            :available-effects="availableEffects"
                            :entity-type="effectEntityType"
                            :entity-id="consumable.id"
                        />
                        <ObjectEffectsManager
                            :object-effects="objectEffects"
                            :object-effect-characteristics="objectEffectCharacteristics"
                            :object-effect-monsters="objectEffectMonsters"
                            :entity-type="effectEntityType"
                            :entity-id="consumable.id"
                        />
                    </div>
                </EntityEditContainer>
            </template>
        </EntityEditForm>
    </Container>
</template>
