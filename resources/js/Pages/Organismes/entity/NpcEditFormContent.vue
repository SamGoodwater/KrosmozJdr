<script setup>
/**
 * Corps de la fiche d’édition d’un PNJ (header + identité + kit).
 *
 * @description
 * Aligné sur {@link MonsterEditFormContent} : page mince + contenu partagé
 * (édition pleine page ou embarquée). Les champs créature passent par
 * `sourceKey` `creature.*` ; le kit (sorts, équipements, panoplies, liens)
 * reste hors sections descriptives.
 *
 * Partagé entre la page Edit et une éventuelle édition embarquée.
 */
import { computed, ref } from 'vue';
import { Npc } from '@/Models/Entity/Npc';
import { usePermissions } from '@/Composables/permissions/usePermissions';
import { useEntityEditEmbed } from '@/Composables/entity/useEntityEditEmbed';
import EntityEditForm from '@/Pages/Organismes/entity/EntityEditForm.vue';
import EntityRelationsManager from '@/Pages/Organismes/entity/EntityRelationsManager.vue';
import EntityLanguagesEditor from '@/Pages/Organismes/entity/EntityLanguagesEditor.vue';
import CreatureTraitsEditor from '@/Pages/Organismes/entity/CreatureTraitsEditor.vue';
import CreatureComposableCharacteristicsEditor from '@/Pages/Organismes/entity/CreatureComposableCharacteristicsEditor.vue';
import NpcClassGrimoireEditor from '@/Pages/Organismes/entity/NpcClassGrimoireEditor.vue';
import NpcSpecializationPicksEditor from '@/Pages/Organismes/entity/NpcSpecializationPicksEditor.vue';
import EntityEditHeader from '@/Pages/Molecules/entity/shared/EntityEditHeader.vue';
import EntityEditContainer from '@/Pages/Molecules/entity/shared/EntityEditContainer.vue';
import CmsPageModal from '@/Pages/Organismes/section/CmsPageModal.vue';
import {
    buildNpcFormFieldsConfig,
    NPC_FORM_FIELD_SECTIONS_EDIT,
} from '@/Entities/npc/npc-form-config';

const props = defineProps({
    npc: { type: Object, required: true },
    availablePanoplies: { type: Array, default: () => [] },
    availableScenarios: { type: Array, default: () => [] },
    availableCampaigns: { type: Array, default: () => [] },
    availableSpells: { type: Array, default: () => [] },
    availableItems: { type: Array, default: () => [] },
    availableConsumables: { type: Array, default: () => [] },
    availableLanguages: { type: Array, default: () => [] },
    availableCreatureTraits: { type: Array, default: () => [] },
    availableBreeds: { type: Array, default: () => [] },
    availableSpecializations: { type: Array, default: () => [] },
    embeddedInModal: { type: Boolean, default: false },
    /**
     * @type {"stay"|"index"|"show"|"edit"|null}
     */
    redirectAfterUpdate: { type: String, default: 'edit' },
});

const emit = defineEmits(['cancel', 'saved']);

const {
    embed: entityEditEmbed,
    isEmbeddedInModal,
    resolvedRedirectAfterUpdate,
} = useEntityEditEmbed(props);
const embeddedInModal = isEmbeddedInModal;
const redirectAfterUpdate = resolvedRedirectAfterUpdate;

const { canDeleteAny, isAdmin } = usePermissions();
const canDelete = computed(() => canDeleteAny('npcs') || isAdmin.value);

const fieldsConfig = computed(() =>
    buildNpcFormFieldsConfig({
        breeds: props.availableBreeds || [],
        specializations: props.availableSpecializations || [],
    }),
);

const fieldSections = NPC_FORM_FIELD_SECTIONS_EDIT;
/** Même règle que monstre / capacités : le layout décale déjà `<main>`. */
const fixedFooterInsetClass = 'left-0 right-0';

const entityEditFormRef = ref(null);
const characteristicsEditorRef = ref(null);
const creationGuideOpen = ref(false);

/** Fusionne uniquement les caracs modifiées dans le PATCH du header Enregistrer. */
function getExtraSubmitData() {
    return characteristicsEditorRef.value?.getSubmitPayload?.({ onlyChanged: true }) ?? null;
}

const npcModel = computed(() =>
    (props.npc instanceof Npc ? props.npc : new Npc(props.npc)),
);

const npcName = computed(
    () => npcModel.value.creature?.name || npcModel.value.name || 'Nouveau PNJ',
);

const creatureSpells = computed(
    () =>
        npcModel.value.spells
        ?? npcModel.value._data?.spells
        ?? npcModel.value.creature?.spells
        ?? npcModel.value._data?.creature?.spells
        ?? [],
);
const creatureItems = computed(
    () => npcModel.value.creature?.items ?? npcModel.value._data?.creature?.items ?? [],
);
const creatureConsumables = computed(
    () =>
        npcModel.value.creature?.consumables
        ?? npcModel.value._data?.creature?.consumables
        ?? [],
);

const classLifeDice = computed(() => {
    const breed = npcModel.value.breed || npcModel.value._data?.breed || {};
    return breed.life_dice || breed.lifeDice || '1d8';
});

const vitalityModifier = computed(() => {
    const raw = npcModel.value.creature?.vitality;
    const score = parseInt(String(raw ?? ''), 10);
    if (!Number.isFinite(score)) return 0;
    return Math.floor((score - 10) / 2);
});

function onHeaderCancel() {
    emit('cancel');
    entityEditEmbed?.onCancel?.();
}

function onFormSaved() {
    emit('saved');
    entityEditEmbed?.onSaved?.();
}

function onDeleted() {
    if (isEmbeddedInModal.value) {
        emit('cancel');
        entityEditEmbed?.onCancel?.();
    }
}
</script>

<template>
    <div class="npc-edit-form-content space-y-4" data-cy="npc-edit-form-content">
        <EntityEditHeader
            entity-type="npcs"
            :entity="npcModel"
            :form-ref="entityEditFormRef"
            :title="npcName"
            list-route-name="entities.npcs.index"
            delete-route-name="entities.npcs.delete"
            route-param-key="npc"
            :can-delete="canDelete"
            :embedded-in-modal="embeddedInModal"
            save-data-cy="npc-edit-save"
            header-data-cy="npc-edit-header"
            delete-confirm-message="Supprimer ce PNJ ? Il sera placé en corbeille (récupération possible côté admin)."
            @cancel="onHeaderCancel"
            @deleted="onDeleted"
        >
            <template #subtitle>
                Édition · #{{ npcModel.id }}
                <span v-if="npcModel.creature">
                    · Créature : {{ npcModel.creature.name }}
                </span>
                <button
                    type="button"
                    class="link link-primary ml-2 text-xs font-normal"
                    data-cy="npc-creation-guide"
                    @click="creationGuideOpen = true"
                >
                    Aide à la création
                </button>
            </template>
        </EntityEditHeader>

        <CmsPageModal
            :open="creationGuideOpen"
            page-slug="creation-pnj"
            @close="creationGuideOpen = false"
        />

        <EntityEditForm
            ref="entityEditFormRef"
            :entity="npcModel"
            entity-type="npc"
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
            :floating-save-button="false"
            :embedded-in-modal="embeddedInModal"
            :redirect-after-update="redirectAfterUpdate || undefined"
            :shortcuts-active="!embeddedInModal"
            :get-extra-submit-data="getExtraSubmitData"
            @cancel="onHeaderCancel"
            @submit="onFormSaved"
        >
            <template #after-sections>
                <EntityEditContainer
                    v-if="npcModel.creature && npcModel.id"
                    title="Caractéristiques (totaux & contexte)"
                    icon="fa-solid fa-chart-simple"
                    :span="2"
                    collapsible
                    :default-open="false"
                    root-class="mt-3 lg:col-span-2"
                >
                    <CreatureComposableCharacteristicsEditor
                        ref="characteristicsEditorRef"
                        :creature="npcModel.creature"
                        :entity-id="npcModel.id"
                        update-route-name="entities.npcs.update"
                        update-route-param-name="npc"
                        characteristic-entity="npc"
                        life-dice-source="class"
                        :class-life-dice="classLifeDice"
                        :vitality-modifier="vitalityModifier"
                    />
                </EntityEditContainer>

                <EntityEditContainer
                    title="Langues & traits"
                    icon="fa-solid fa-comments"
                    :span="2"
                    collapsible
                    :default-open="false"
                    :root-class="
                        npcModel.creature && npcModel.id ? 'lg:col-span-2' : 'mt-3 lg:col-span-2'
                    "
                >
                    <div class="space-y-4">
                        <EntityLanguagesEditor
                            v-if="npcModel.id"
                            entity-type="npc"
                            :relations="npcModel.languages || []"
                            :available-items="availableLanguages"
                            :entity-id="npcModel.id"
                        />
                        <CreatureTraitsEditor
                            v-if="npcModel.id"
                            :relations="npcModel.creature?.creatureTraits || []"
                            :available-items="availableCreatureTraits"
                            :entity-id="npcModel.id"
                            route-name="entities.npcs.updateCreatureTraits"
                            route-param-name="npc"
                            title="Traits du PNJ"
                            help="Traits innés du PNJ, attachés à sa créature."
                        />
                    </div>
                </EntityEditContainer>

                <EntityEditContainer
                    title="Grimoire de classe"
                    subtitle="Une variante choisie par emplacement (npc_spell), jamais le kit bestiaire."
                    icon="fa-solid fa-wand-sparkles"
                    :span="2"
                    collapsible
                    :default-open="false"
                    root-class="lg:col-span-2"
                >
                    <NpcClassGrimoireEditor
                        v-if="npcModel.id"
                        :entity-id="npcModel.id"
                        :breed="npcModel.breed || npcModel._data?.breed || null"
                        :selected-spells="creatureSpells"
                        :creature-level="npcModel.creature?.level ?? npcModel._data?.creature?.level ?? null"
                    />
                </EntityEditContainer>

                <EntityEditContainer
                    title="Spécialisation — choix"
                    subtitle="Style (niv. ≥ 3) et options retenues parmi les capacités / aptitudes de la fiche."
                    icon="fa-solid fa-graduation-cap"
                    :span="2"
                    collapsible
                    :default-open="false"
                    root-class="lg:col-span-2"
                >
                    <NpcSpecializationPicksEditor
                        v-if="npcModel.id"
                        :entity-id="npcModel.id"
                        :specialization="npcModel.specialization || npcModel._data?.specialization || null"
                        :creature-level="npcModel.creature?.level ?? npcModel._data?.creature?.level ?? null"
                        :style="npcModel.specializationStyle || npcModel._data?.specialization_style || null"
                        :picks="npcModel.specializationPicks || npcModel._data?.specialization_picks || null"
                    />
                </EntityEditContainer>

                <EntityEditContainer
                    title="Équipements &amp; consommables"
                    icon="fa-solid fa-shield-halved"
                    :span="2"
                    collapsible
                    :default-open="false"
                    root-class="lg:col-span-2"
                >
                    <div class="space-y-4">
                        <EntityRelationsManager
                            :relations="creatureItems"
                            :available-items="availableItems"
                            :entity-id="npcModel.id"
                            entity-type="npcs"
                            relation-type="items"
                            relation-name="Équipement porté"
                            :config="{
                                displayFields: ['name', 'description', 'level'],
                                searchFields: ['name', 'description'],
                                routeName: 'entities.npcs.updateItems',
                                itemLabel: 'objet',
                                itemLabelPlural: 'objets',
                                relatedEntityType: 'items',
                                searchApiEntityType: 'items',
                            }"
                        />
                        <p class="text-xs text-base-content/60">
                            Un objet par emplacement (deux anneaux). Les types hors équipement sont refusés.
                        </p>
                        <EntityRelationsManager
                            :relations="creatureConsumables"
                            :available-items="availableConsumables"
                            :entity-id="npcModel.id"
                            entity-type="npcs"
                            relation-type="consumables"
                            relation-name="Consommables"
                            :config="{
                                displayFields: ['name', 'description', 'level'],
                                searchFields: ['name', 'description'],
                                routeName: 'entities.npcs.updateConsumables',
                                itemLabel: 'consommable',
                                itemLabelPlural: 'consommables',
                                relatedEntityType: 'consumables',
                                searchApiEntityType: 'consumables',
                                pivotFields: ['quantity'],
                            }"
                        />
                    </div>
                </EntityEditContainer>

                <EntityEditContainer
                    title="Panoplies"
                    icon="fa-solid fa-layer-group"
                    :span="2"
                    collapsible
                    :default-open="false"
                    root-class="lg:col-span-2"
                >
                    <EntityRelationsManager
                        :relations="npcModel.panoplies || []"
                        :available-items="availablePanoplies"
                        :entity-id="npcModel.id"
                        entity-type="npcs"
                        relation-type="panoplies"
                        relation-name="Panoplies du PNJ"
                        :config="{
                            displayFields: ['name', 'description'],
                            searchFields: ['name', 'description'],
                            itemLabel: 'panoplie',
                            itemLabelPlural: 'panoplies',
                            searchApiEntityType: 'panoplies',
                        }"
                    />
                </EntityEditContainer>

                <EntityEditContainer
                    title="Scénarios & campagnes"
                    icon="fa-solid fa-map"
                    :span="2"
                    collapsible
                    :default-open="false"
                    root-class="lg:col-span-2"
                >
                    <div class="space-y-4">
                        <EntityRelationsManager
                            :relations="npcModel.scenarios || []"
                            :available-items="availableScenarios"
                            :entity-id="npcModel.id"
                            entity-type="npcs"
                            relation-type="scenarios"
                            relation-name="Scénarios du PNJ"
                            :config="{
                                displayFields: ['name', 'description'],
                                searchFields: ['name', 'description'],
                                itemLabel: 'scénario',
                                itemLabelPlural: 'scénarios',
                                searchApiEntityType: 'scenarios',
                            }"
                        />

                        <EntityRelationsManager
                            :relations="npcModel.campaigns || []"
                            :available-items="availableCampaigns"
                            :entity-id="npcModel.id"
                            entity-type="npcs"
                            relation-type="campaigns"
                            relation-name="Campagnes du PNJ"
                            :config="{
                                displayFields: ['name', 'description'],
                                searchFields: ['name', 'description'],
                                itemLabel: 'campagne',
                                itemLabelPlural: 'campagnes',
                                searchApiEntityType: 'campaigns',
                            }"
                        />
                    </div>
                </EntityEditContainer>
            </template>
        </EntityEditForm>
    </div>
</template>
