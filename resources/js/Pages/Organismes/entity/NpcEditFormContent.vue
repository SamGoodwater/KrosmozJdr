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
import { computed, ref, watch } from 'vue';
import axios from 'axios';
import { Npc } from '@/Models/Entity/Npc';
import { usePermissions } from '@/Composables/permissions/usePermissions';
import { useEntityEditEmbed } from '@/Composables/entity/useEntityEditEmbed';
import EntityEditForm from '@/Pages/Organismes/entity/EntityEditForm.vue';
import EntityRelationsManager from '@/Pages/Organismes/entity/EntityRelationsManager.vue';
import CreatureComposableCharacteristicsEditor from '@/Pages/Organismes/entity/CreatureComposableCharacteristicsEditor.vue';
import NpcCareerEditor from '@/Pages/Organismes/entity/NpcCareerEditor.vue';
import NpcStylePicker from '@/Pages/Molecules/entity/npc/NpcStylePicker.vue';
import { specializationSlugFromName } from '@/Utils/entity/specializationStyles';
import NpcKitEditor from '@/Pages/Organismes/entity/NpcKitEditor.vue';
import EntityEditHeader from '@/Pages/Molecules/entity/shared/EntityEditHeader.vue';
import EntityEditContainer from '@/Pages/Molecules/entity/shared/EntityEditContainer.vue';
import NpcCareerStatPreview from '@/Pages/Molecules/entity/npc/NpcCareerStatPreview.vue';
import NpcCareerOriginChips from '@/Pages/Molecules/entity/npc/NpcCareerOriginChips.vue';
import CmsPageModal from '@/Pages/Organismes/section/CmsPageModal.vue';
import Modal from '@/Pages/Molecules/action/Modal.vue';
import {
    buildNpcFormFieldsConfig,
    NPC_FORM_FIELD_SECTIONS_EDIT,
} from '@/Entities/npc/npc-form-config';
import { expandLevelDomain } from '@/Utils/characteristic/levelSyntax';
import { maxDescribedLevel } from '@/Utils/entity/npcCareerScores';

const props = defineProps({
    npc: { type: Object, required: true },
    availablePanoplies: { type: Array, default: () => [] },
    availableScenarios: { type: Array, default: () => [] },
    availableCampaigns: { type: Array, default: () => [] },
    availableSpells: { type: Array, default: () => [] },
    availableCapabilities: { type: Array, default: () => [] },
    availableAptitudes: { type: Array, default: () => [] },
    availableItems: { type: Array, default: () => [] },
    availableConsumables: { type: Array, default: () => [] },
    availableLanguages: { type: Array, default: () => [] },
    availableCreatureTraits: { type: Array, default: () => [] },
    availableBreeds: { type: Array, default: () => [] },
    availableSpecializations: { type: Array, default: () => [] },
    careerProgression: { type: Object, default: null },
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
const careerEditorRef = ref(null);
const creationGuideOpen = ref(false);
const previewModalOpen = ref(false);
const liveProgression = ref(props.careerProgression);

watch(
    () => props.careerProgression,
    (next) => {
        liveProgression.value = next;
    },
);

/** Fusionne uniquement les caracs modifiées dans le PATCH du header Enregistrer. */
function getExtraSubmitData() {
    const characteristics = characteristicsEditorRef.value?.getSubmitPayload?.({ onlyChanged: true }) ?? {};
    const career = careerEditorRef.value?.payload?.();
    return {
        ...(characteristics || {}),
        ...(career ? { career } : {}),
    };
}

const npcModel = computed(() =>
    (props.npc instanceof Npc ? props.npc : new Npc(props.npc)),
);

const liveBreedId = computed(() => {
    const formBreed = entityEditFormRef.value?.form?.breed_id;
    if (formBreed != null && formBreed !== '') return Number(formBreed);
    return npcModel.value.breed_id ?? npcModel.value._data?.breed_id ?? null;
});
const liveSpecializationId = computed(() => {
    const formSpec = entityEditFormRef.value?.form?.specialization_id;
    if (formSpec != null && formSpec !== '') return Number(formSpec);
    return npcModel.value.specialization_id ?? npcModel.value._data?.specialization_id ?? null;
});

watch([liveBreedId, liveSpecializationId], async ([breedId, specId], previous) => {
    if (!npcModel.value.id || !previous) return;
    const [prevBreed, prevSpec] = previous;
    if (Number(breedId) === Number(prevBreed) && Number(specId) === Number(prevSpec)) return;
    try {
        const { data } = await axios.get(route('entities.npcs.career-progression', npcModel.value.id), {
            params: {
                breed_id: breedId || '',
                specialization_id: specId || '',
            },
        });
        liveProgression.value = data;
        if (Number(breedId) !== Number(prevBreed)) {
            careerEditorRef.value?.clearClassChoices?.();
        }
        if (Number(specId) !== Number(prevSpec)) {
            careerEditorRef.value?.clearSpecChoices?.();
        }
    } catch {
        // Les menus restent ceux du dernier chargement réussi.
    }
});

const npcName = computed(
    () => npcModel.value.creature?.name || npcModel.value.name || 'Nouveau PNJ',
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
const creatureResources = computed(
    () =>
        npcModel.value.creature?.resources
        ?? npcModel.value._data?.creature?.resources
        ?? [],
);

const classLifeDice = computed(() => {
    const creature = npcModel.value.creature || npcModel.value._data?.creature || {};
    const breed = npcModel.value.breed || npcModel.value._data?.breed || {};
    return creature.life_dice || creature.lifeDice || breed.life_dice || breed.lifeDice || '1d8';
});

const vitalityModifier = computed(() => {
    const raw = npcModel.value.creature?.vitality;
    const score = parseInt(String(raw ?? ''), 10);
    if (!Number.isFinite(score)) return 0;
    return Math.floor((score - 10) / 2);
});

const liveLevel = computed(() => {
    const formLevel = entityEditFormRef.value?.form?.level;
    if (formLevel != null && String(formLevel).trim() !== '') {
        return formLevel;
    }
    return npcModel.value.creature?.level ?? npcModel.value._data?.creature?.level ?? 1;
});

const describedMaxLevel = computed(() => maxDescribedLevel(liveLevel.value, expandLevelDomain));

const liveCareer = computed(() => {
    const levels = careerEditorRef.value?.state?.levels;
    if (levels) return { levels };
    return npcModel.value._data?.career || npcModel.value.career || null;
});

const specStyles = computed(() => {
    const styles = liveProgression.value?.specialization?.styles;
    return Array.isArray(styles) ? styles : [];
});
const liveStyle = computed(() => {
    const fromEditor = careerEditorRef.value?.styleSlug;
    if (typeof fromEditor === 'string') return fromEditor;
    const career = liveCareer.value;
    const row = career?.levels?.[3] || career?.levels?.['3'] || {};
    if (typeof row.style === 'string' && row.style) return row.style;
    const stored = npcModel.value.specializationStyle || npcModel.value._data?.specialization_style;
    return typeof stored === 'string' ? stored : '';
});
const liveSpecializationSlug = computed(() => {
    const name =
        liveProgression.value?.specialization?.name
        || npcModel.value.specialization?.name
        || npcModel.value._data?.specialization?.name
        || '';
    return specializationSlugFromName(name);
});

/**
 * @param {string} slug
 */
function onStylePicked(slug) {
    careerEditorRef.value?.setStyle?.(slug);
}

const liveDraftOverrides = computed(() => ({
    ...(characteristicsEditorRef.value?.draftOverrides ?? {}),
    level: String(liveLevel.value ?? ""),
}));

const statOverrides = computed(
    () => npcModel.value._data?.stat_overrides || npcModel.value.statOverrides || [],
);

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
            <template #section-append-profile>
                <NpcStylePicker
                    v-if="npcModel.id && specStyles.length"
                    :styles="specStyles"
                    :model-value="liveStyle"
                    :specialization-slug="liveSpecializationSlug"
                    @update:model-value="onStylePicked"
                />
                <p
                    v-else-if="npcModel.id && liveSpecializationId && !specStyles.length"
                    class="text-xs text-base-content/60"
                >
                    Cette spécialisation n’a pas de style à choisir.
                </p>
            </template>
            <template #after-sections>
                <div class="lg:col-span-2 grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1fr)_18rem] lg:items-start">
                    <div class="min-w-0 space-y-4">
                        <EntityEditContainer
                            title="Carrière"
                            subtitle="Choix de classe, de spécialisation et de style, niveau par niveau. Le sac du niveau couvre le hors-menu."
                            icon="fa-solid fa-stairs"
                            :span="2"
                            :default-open="true"
                        >
                            <template #actions>
                                <button
                                    type="button"
                                    class="btn btn-ghost btn-xs lg:hidden"
                                    data-cy="npc-stat-preview-open"
                                    aria-label="Voir les caractéristiques"
                                    @click.stop="previewModalOpen = true"
                                >
                                    <i class="fa-solid fa-chart-simple" aria-hidden="true" />
                                </button>
                            </template>
                            <NpcCareerEditor
                                v-if="npcModel.id"
                                ref="careerEditorRef"
                                :career="npcModel._data?.career || null"
                                :progression="liveProgression"
                                :creature-level="liveLevel"
                                :max-described-level="describedMaxLevel"
                                :languages="availableLanguages"
                                :traits="availableCreatureTraits"
                                :spells="availableSpells"
                                :capabilities="availableCapabilities"
                                :aptitudes="availableAptitudes"
                            />
                            <div class="mt-3 grid gap-3 md:grid-cols-2">
                                <div v-if="(npcModel.languages || npcModel._data?.languages || []).length">
                                    <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-primary-300">Langues</p>
                                    <NpcCareerOriginChips
                                        :items="npcModel.languages || npcModel._data?.languages || []"
                                        :origins="npcModel._data?.career_sheet?.presented?.languages || []"
                                        kind="Langue"
                                    />
                                </div>
                                <div v-if="(npcModel.creature?.creatureTraits || npcModel._data?.creature?.creatureTraits || []).length">
                                    <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-primary-300">Traits</p>
                                    <NpcCareerOriginChips
                                        :items="npcModel.creature?.creatureTraits || npcModel._data?.creature?.creatureTraits || []"
                                        :origins="npcModel._data?.career_sheet?.presented?.traits || []"
                                        kind="Trait"
                                    />
                                </div>
                            </div>
                        </EntityEditContainer>

                        <EntityEditContainer
                            v-if="npcModel.creature && npcModel.id"
                            title="Caractéristiques et bonus"
                            icon="fa-solid fa-chart-simple"
                            :span="2"
                            collapsible
                            :default-open="false"
                        >
                            <template #actions>
                                <button
                                    type="button"
                                    class="btn btn-ghost btn-xs lg:hidden"
                                    aria-label="Voir les caractéristiques"
                                    @click.stop="previewModalOpen = true"
                                >
                                    <i class="fa-solid fa-chart-simple" aria-hidden="true" />
                                </button>
                            </template>
                            <CreatureComposableCharacteristicsEditor
                                ref="characteristicsEditorRef"
                                :creature="npcModel.creature"
                                :entity-id="npcModel.id"
                                update-route-name="entities.npcs.update"
                                update-route-param-name="npc"
                                characteristic-entity="npc"
                                life-dice-source="class"
                                hide-runtime-preview
                                hide-level-field
                                :class-life-dice="classLifeDice"
                                :vitality-modifier="vitalityModifier"
                            />
                        </EntityEditContainer>

                        <EntityEditContainer
                            title="Inventaire"
                            subtitle="Panoplies (ensembles) → paperdoll → grille d’inventaire"
                            icon="fa-solid fa-shield-halved"
                            :span="2"
                            collapsible
                            :default-open="false"
                        >
                            <template #actions>
                                <button
                                    type="button"
                                    class="btn btn-ghost btn-xs lg:hidden"
                                    aria-label="Voir les caractéristiques"
                                    @click.stop="previewModalOpen = true"
                                >
                                    <i class="fa-solid fa-chart-simple" aria-hidden="true" />
                                </button>
                            </template>
                            <NpcKitEditor
                                v-if="npcModel.id"
                                :entity-id="npcModel.id"
                                :creature="npcModel.creature || npcModel._data?.creature || null"
                                :breed="npcModel.breed || npcModel._data?.breed || null"
                                :panoplies="npcModel.panoplies || []"
                                :items="creatureItems"
                                :consumables="creatureConsumables"
                                :resources="creatureResources"
                                :available-panoplies="availablePanoplies"
                            />
                        </EntityEditContainer>
                    </div>

                    <aside
                        v-if="npcModel.creature"
                        class="sticky top-24 hidden lg:block"
                        data-cy="npc-stat-preview-aside"
                    >
                        <div class="rounded-box border border-base-300/70 bg-base-100/60 p-2">
                            <NpcCareerStatPreview
                                :creature="npcModel.creature"
                                :career="liveCareer"
                                :draft-overrides="liveDraftOverrides"
                                :stat-overrides="statOverrides"
                                :initial-level="describedMaxLevel"
                            />
                        </div>
                    </aside>
                </div>
            </template>

            <template #after-deferred-sections>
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

        <Modal
            :open="previewModalOpen"
            size="md"
            @close="previewModalOpen = false"
        >
            <template #header>
                <h3 class="text-lg font-bold">Caractéristiques</h3>
            </template>
            <NpcCareerStatPreview
                v-if="npcModel.creature"
                :creature="npcModel.creature"
                :career="liveCareer"
                :draft-overrides="liveDraftOverrides"
                :stat-overrides="statOverrides"
                :initial-level="describedMaxLevel"
            />
        </Modal>
    </div>
</template>
