<script setup>
/**
 * Corps de la fiche d’édition d’un monstre (header + descriptif + caracs + kit).
 *
 * @description
 * Aligné sur {@link CapabilityEditFormContent} / {@link SpellEditFormContent} :
 * header compact, descriptif général, puis panneaux hors formulaire pour le corps
 * (niveau / caracs formules-tables, kit, butin, liens). Pas de paliers : le niveau et les
 * tableaux/formules jouent ce rôle.
 *
 * Grille desktop (sheet 2 cols) :
 * 1) Descriptif général (pleine largeur : image | race, taille, formule PV, boss, invocation)
 * 2) Caractéristiques (pleine largeur)
 * 3) Sorts & capacités (pleine largeur)
 * 4) Équipements & consommables (pleine largeur)
 * 5) Langues & traits | Butin
 * 6) Scénarios & campagnes | Métadonnées & droits
 *
 * Le lien `spell_invocation` se gère côté sort ; ici on affiche seulement
 * « Invocation issue de … » en lecture seule dans le descriptif (si invocation).
 *
 * Partagé entre la page Edit et une éventuelle édition embarquée.
 */
import { computed, ref } from "vue";
import { Monster } from "@/Models/Entity/Monster";
import { usePermissions } from "@/Composables/permissions/usePermissions";
import { useEntityEditEmbed } from "@/Composables/entity/useEntityEditEmbed";
import EntityEditForm from "@/Pages/Organismes/entity/EntityEditForm.vue";
import EntityRelationsManager from "@/Pages/Organismes/entity/EntityRelationsManager.vue";
import EntityLanguagesEditor from "@/Pages/Organismes/entity/EntityLanguagesEditor.vue";
import CreatureTraitsEditor from "@/Pages/Organismes/entity/CreatureTraitsEditor.vue";
import CreatureComposableCharacteristicsEditor from "@/Pages/Organismes/entity/CreatureComposableCharacteristicsEditor.vue";
import CreatureLifeDiceToolsControls from "@/Pages/Molecules/entity/CreatureLifeDiceToolsControls.vue";
import EntityEditHeader from "@/Pages/Molecules/entity/shared/EntityEditHeader.vue";
import CmsPageModal from "@/Pages/Organismes/section/CmsPageModal.vue";
import EntityEditContainer from "@/Pages/Molecules/entity/shared/EntityEditContainer.vue";
import MonsterInvokedBySpells from "@/Pages/Molecules/entity/monster/MonsterInvokedBySpells.vue";
import { readMonsterProfileSkillMasteries } from "@/Support/Creature/creatureSkillMasteryMap";
import {
    buildMonsterFormFieldsConfig,
    MONSTER_FORM_FIELD_SECTIONS_EDIT,
} from "@/Entities/monster/monster-form-config";

const props = defineProps({
    monster: { type: Object, required: true },
    availableScenarios: { type: Array, default: () => [] },
    availableCampaigns: { type: Array, default: () => [] },
    availableSpells: { type: Array, default: () => [] },
    availableCapabilities: { type: Array, default: () => [] },
    availableItems: { type: Array, default: () => [] },
    availableConsumables: { type: Array, default: () => [] },
    availableLanguages: { type: Array, default: () => [] },
    availableCreatureTraits: { type: Array, default: () => [] },
    /** Options `{ value, label }` pour le select de race. */
    availableMonsterRaces: { type: Array, default: () => [] },
    embeddedInModal: { type: Boolean, default: false },
    /**
     * @type {"stay"|"index"|"show"|"edit"|null}
     */
    redirectAfterUpdate: { type: String, default: "edit" },
});

const emit = defineEmits(["cancel", "saved"]);

const {
    embed: entityEditEmbed,
    isEmbeddedInModal,
    resolvedRedirectAfterUpdate,
} = useEntityEditEmbed(props);
const embeddedInModal = isEmbeddedInModal;
const redirectAfterUpdate = resolvedRedirectAfterUpdate;

const { canDeleteAny, isAdmin } = usePermissions();
const canDelete = computed(() => canDeleteAny("monsters") || isAdmin.value);

const fieldsConfig = computed(() =>
    buildMonsterFormFieldsConfig({
        monsterRaceOptions: props.availableMonsterRaces,
    }),
);

/** Même règle que capacités / sorts : le layout décale déjà `<main>`. */
const fixedFooterInsetClass = "left-0 right-0";

const entityEditFormRef = ref(null);
const characteristicsEditorRef = ref(null);
const creationGuideOpen = ref(false);

/** Fusionne uniquement les caracs modifiées dans le PATCH du header Enregistrer. */
function getExtraSubmitData() {
    return characteristicsEditorRef.value?.getSubmitPayload?.({ onlyChanged: true }) ?? null;
}

const monsterModel = computed(() =>
    props.monster instanceof Monster ? props.monster : new Monster(props.monster),
);

/** Paliers compétence (0 / 1 / 2) sur la fiche monstre, pour l’éditeur de caracs. */
const profileSkillMasteries = computed(() =>
    readMonsterProfileSkillMasteries(monsterModel.value),
);

const monsterName = computed(
    () => monsterModel.value.creature?.name || monsterModel.value._data?.creature?.name || "Monstre",
);

/**
 * Sorts qui peuvent invoquer ce monstre (lien inverse, lecture seule).
 * @returns {Array<{ id?: number, name?: string }>}
 */
const summoningSpells = computed(() => {
    const raw =
        monsterModel.value.spellInvocations
        ?? monsterModel.value._data?.spellInvocations
        ?? [];
    return Array.isArray(raw) ? raw : [];
});

/** Sections descriptif/admin (note d’invocation = slot `#section-append-descriptif`). */
const fieldSections = MONSTER_FORM_FIELD_SECTIONS_EDIT;

const liveLifeFormula = computed(() => {
    const fromForm = entityEditFormRef.value?.form?.life_formula;
    if (fromForm != null && String(fromForm).trim() !== "") {
        return String(fromForm);
    }
    return monsterModel.value.lifeFormula || monsterModel.value._data?.life_formula || "";
});

const vitalityModifier = computed(() => {
    const raw = monsterModel.value.creature?.vitality;
    const score = parseInt(String(raw ?? ""), 10);
    if (!Number.isFinite(score)) return 0;
    return Math.floor((score - 10) / 2);
});

const creatureSpells = computed(
    () =>
        monsterModel.value.creature?.spells
        ?? monsterModel.value._data?.creature?.spells
        ?? [],
);
const creatureCapabilities = computed(
    () =>
        monsterModel.value.creature?.capabilities
        ?? monsterModel.value._data?.creature?.capabilities
        ?? [],
);
const creatureItems = computed(
    () =>
        monsterModel.value.creature?.items
        ?? monsterModel.value._data?.creature?.items
        ?? [],
);
const creatureConsumables = computed(
    () =>
        monsterModel.value.creature?.consumables
        ?? monsterModel.value._data?.creature?.consumables
        ?? [],
);
const creatureResources = computed(
    () =>
        monsterModel.value.creature?.resources
        ?? monsterModel.value._data?.creature?.resources
        ?? [],
);

function onHeaderCancel() {
    emit("cancel");
    entityEditEmbed?.onCancel?.();
}

function onFormSaved() {
    emit("saved");
    entityEditEmbed?.onSaved?.();
}

function onDeleted() {
    if (isEmbeddedInModal.value) {
        emit("cancel");
        entityEditEmbed?.onCancel?.();
    }
}
</script>

<template>
    <div class="monster-edit-form-content space-y-4" data-cy="monster-edit-form-content">
        <EntityEditHeader
            entity-type="monsters"
            :entity="monsterModel"
            :form-ref="entityEditFormRef"
            :title="monsterName"
            list-route-name="entities.monsters.index"
            delete-route-name="entities.monsters.delete"
            route-param-key="monster"
            :can-delete="canDelete"
            :embedded-in-modal="embeddedInModal"
            :show-formula-help="true"
            save-data-cy="monster-edit-save"
            header-data-cy="monster-edit-header"
            delete-confirm-message="Supprimer ce monstre ? Il sera placé en corbeille (récupération possible côté admin)."
            @cancel="onHeaderCancel"
            @deleted="onDeleted"
        >
            <template #subtitle>
                Édition · #{{ monsterModel.id }}
                <span v-if="monsterModel.creature">
                    · Créature : {{ monsterModel.creature.name }}
                </span>
                <button
                    type="button"
                    class="link link-primary ml-2 text-xs font-normal"
                    data-cy="monster-creation-guide"
                    @click="creationGuideOpen = true"
                >
                    Aide à la création
                </button>
            </template>
        </EntityEditHeader>

        <CmsPageModal
            :open="creationGuideOpen"
            page-slug="creation-monstres"
            @close="creationGuideOpen = false"
        />

        <EntityEditForm
            ref="entityEditFormRef"
            :entity="monsterModel"
            entity-type="monster"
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
            <template #field-aside-life_formula>
                <div id="monster-life-dice-tools" class="shrink-0 pb-5">
                    <CreatureLifeDiceToolsControls use-bridge />
                </div>
            </template>

            <template #section-append-descriptif>
                <MonsterInvokedBySpells
                    v-if="summoningSpells.length"
                    :spells="summoningSpells"
                    label="Invocation issue de"
                    hint="Lien inverse (éditable sur le sort). Lecture seule ici."
                    heading-class="text-xs font-semibold text-base-content/80"
                />
            </template>

            <template #after-sections>
                <!-- Caracs (pleine largeur) -->
                <section
                    v-if="monsterModel.creature && monsterModel.id"
                    class="space-y-3 rounded-xl border border-base-300/60 bg-glass-2xl p-4 lg:col-span-2"
                    data-cy="monster-characteristics-editor"
                    aria-label="Caractéristiques"
                >
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h2 class="flex items-center gap-2 text-base font-semibold text-primary">
                                <i class="fa-solid fa-chart-simple text-sm" aria-hidden="true" />
                                Caractéristiques
                            </h2>
                            <p class="mt-0.5 text-xs text-base-content/70">
                                Une catégorie à la fois, sur toute la largeur du bloc. L’œil ouvre
                                la vue minimale par-dessus, elle suit la saisie.
                                Inclus dans le bouton Enregistrer du haut de page.
                            </p>
                        </div>
                    </div>
                    <CreatureComposableCharacteristicsEditor
                        ref="characteristicsEditorRef"
                        :creature="monsterModel.creature"
                        :entity-id="monsterModel.id"
                        update-route-name="entities.monsters.update"
                        update-route-param-name="monster"
                        characteristic-entity="monster"
                        life-dice-source="formula"
                        relocate-life-dice-tools
                        :life-formula="liveLifeFormula"
                        :vitality-modifier="vitalityModifier"
                        :profile-masteries="profileSkillMasteries"
                    />
                </section>

                <template v-if="monsterModel.id">
                    <!-- Ligne 3 : sorts & capacités -->
                    <EntityEditContainer
                        v-if="monsterModel.creature"
                        title="Sorts &amp; capacités"
                        subtitle="Kit de la créature. Sur la fiche, seuls ceux utilisables au niveau choisi (required_level) sont listés. Un effet d’invocation se configure sur le sort, pas ici."
                        icon="fa-solid fa-wand-magic-sparkles"
                        :span="2"
                        collapsible
                        :default-open="false"
                        root-class="lg:col-span-2"
                    >
                        <div class="space-y-4">
                            <EntityRelationsManager
                                :relations="creatureSpells"
                                :available-items="availableSpells"
                                :entity-id="monsterModel.id"
                                entity-type="monsters"
                                relation-type="spells"
                                relation-name="Sorts du monstre"
                                :config="{
                                    displayFields: ['name', 'description', 'level'],
                                    searchFields: ['name', 'description'],
                                    routeName: 'entities.monsters.updateSpells',
                                    itemLabel: 'sort',
                                    itemLabelPlural: 'sorts',
                                    relatedEntityType: 'spells',
                                    searchApiEntityType: 'spells',
                                }"
                            />
                            <EntityRelationsManager
                                :relations="creatureCapabilities"
                                :available-items="availableCapabilities"
                                :entity-id="monsterModel.id"
                                entity-type="monsters"
                                relation-type="capabilities"
                                relation-name="Capacités du monstre"
                                :config="{
                                    displayFields: ['name', 'description', 'level'],
                                    searchFields: ['name', 'description'],
                                    routeName: 'entities.monsters.updateCapabilities',
                                    itemLabel: 'capacité',
                                    itemLabelPlural: 'capacités',
                                    relatedEntityType: 'capabilities',
                                    searchApiEntityType: 'capabilities',
                                }"
                            />
                        </div>
                    </EntityEditContainer>

                    <!-- Ligne 4 : équipements & consommables -->
                    <EntityEditContainer
                        v-if="monsterModel.creature"
                        title="Équipements &amp; consommables"
                        subtitle="Kit porté rare chez les monstres ; utile aussi pour réutiliser cette interface sur les PNJ."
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
                                :entity-id="monsterModel.id"
                                entity-type="monsters"
                                relation-type="items"
                                relation-name="Équipement porté"
                                :config="{
                                    displayFields: ['name', 'description', 'level'],
                                    searchFields: ['name', 'description'],
                                    routeName: 'entities.monsters.updateItems',
                                    itemLabel: 'objet',
                                    itemLabelPlural: 'objets',
                                    relatedEntityType: 'items',
                                    searchApiEntityType: 'items',
                                }"
                            />
                            <EntityRelationsManager
                                :relations="creatureConsumables"
                                :available-items="availableConsumables"
                                :entity-id="monsterModel.id"
                                entity-type="monsters"
                                relation-type="consumables"
                                relation-name="Consommables"
                                :config="{
                                    displayFields: ['name', 'description', 'level'],
                                    searchFields: ['name', 'description'],
                                    routeName: 'entities.monsters.updateConsumables',
                                    itemLabel: 'consommable',
                                    itemLabelPlural: 'consommables',
                                    relatedEntityType: 'consumables',
                                    searchApiEntityType: 'consumables',
                                    pivotFields: ['quantity'],
                                }"
                            />
                        </div>
                    </EntityEditContainer>

                    <!-- Ligne 5 : langues & traits | butin -->
                    <EntityEditContainer
                        title="Langues &amp; traits"
                        icon="fa-solid fa-comments"
                        :span="1"
                        collapsible
                        :default-open="false"
                    >
                        <div class="space-y-4">
                            <EntityLanguagesEditor
                                entity-type="monster"
                                :relations="monsterModel.languages || []"
                                :available-items="availableLanguages"
                                :entity-id="monsterModel.id"
                            />
                            <CreatureTraitsEditor
                                :relations="
                                    monsterModel.creature?.creatureTraits
                                        || monsterModel.creatureTraits
                                        || []
                                "
                                :available-items="availableCreatureTraits"
                                :entity-id="monsterModel.id"
                                route-name="entities.monsters.updateCreatureTraits"
                                route-param-name="monster"
                                title="Traits du monstre"
                                help="Traits innés du monstre. Ces traits sont attachés directement à sa créature et n'ont pas de niveau d'activation."
                            />
                        </div>
                    </EntityEditContainer>

                    <EntityEditContainer
                        v-if="monsterModel.creature"
                        title="Butin (ressources)"
                        subtitle="Quantité ndX (1d3) et chance de drop (25 ou 1d20)."
                        icon="fa-solid fa-gem"
                        :span="1"
                        collapsible
                        :default-open="false"
                    >
                        <EntityRelationsManager
                            :relations="creatureResources"
                            :available-items="[]"
                            :entity-id="monsterModel.id"
                            entity-type="monsters"
                            relation-type="resources"
                            relation-name="Ressources que le monstre peut laisser"
                            :config="{
                                displayFields: ['name', 'level'],
                                searchFields: ['name'],
                                routeName: 'entities.monsters.updateResources',
                                itemLabel: 'ressource',
                                itemLabelPlural: 'ressources',
                                relatedEntityType: 'resources',
                                searchApiEntityType: 'resources',
                                pivotFields: ['quantity', 'drop_rate'],
                                pivotFieldOverrides: {
                                    quantity: {
                                        type: 'text',
                                        label: 'Quantité (ndX)',
                                        placeholder: '1 ou 1d3',
                                        default: '1',
                                    },
                                    drop_rate: {
                                        type: 'text',
                                        label: 'Chance de drop',
                                        placeholder: '25 ou 1d4',
                                        help: 'Pourcentage (0–100) ou dé (1d20 = 5 %)',
                                    },
                                },
                            }"
                        />
                    </EntityEditContainer>

                    <!-- Ligne 6 col. 1 : scénarios & campagnes (métadonnées = afterSlot du form) -->
                    <EntityEditContainer
                        title="Scénarios &amp; campagnes"
                        icon="fa-solid fa-map"
                        :span="1"
                        collapsible
                        :default-open="false"
                    >
                        <div class="space-y-4">
                            <EntityRelationsManager
                                :relations="monsterModel.scenarios || []"
                                :available-items="availableScenarios"
                                :entity-id="monsterModel.id"
                                entity-type="monsters"
                                relation-type="scenarios"
                                relation-name="Scénarios du monstre"
                                :config="{
                                    displayFields: ['name', 'description'],
                                    searchFields: ['name', 'description'],
                                    itemLabel: 'scénario',
                                    itemLabelPlural: 'scénarios',
                                    searchApiEntityType: 'scenarios',
                                }"
                            />
                            <EntityRelationsManager
                                :relations="monsterModel.campaigns || []"
                                :available-items="availableCampaigns"
                                :entity-id="monsterModel.id"
                                entity-type="monsters"
                                relation-type="campaigns"
                                relation-name="Campagnes du monstre"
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
            </template>
        </EntityEditForm>
    </div>
</template>
