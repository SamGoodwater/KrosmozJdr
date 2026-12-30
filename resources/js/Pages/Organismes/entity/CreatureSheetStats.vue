<script setup>
/**
 * CreatureSheetStats — Assemble les blocs de caractéristiques de la fiche Full.
 *
 * @description
 * Généralité et scores en cases. Résistances, dommages et contrôle
 * reprennent l’affichage habituel des groupes. Les compétences restent
 * hors de cet assemblage (`CreatureSkillBoard`).
 * `section="generality"` n’affiche que le bloc Généralité.
 * `section="details"` affiche le contrôle, les scores, les résistances
 * et les dommages. `section="all"` garde l’assemblage complet.
 * `fit` réduit le bloc à la largeur de son contenu.
 *
 * @props {Object|null} entity
 * @props {Array} groups
 * @props {Object|null} runtime
 * @props {boolean} [canEditVitals]
 * @props {boolean} [inModal]
 * @props {'npc'|'monster'|string|null} [creatureKind]
 * @props {number|string|null} [hitDie]
 * @props {number|string|null} [npcId]
 * @props {'all'|'generality'|'details'} [section]
 * @props {boolean} [fit]
 *
 * @example
 * <CreatureSheetStats :entity="creature" :groups="groups" :runtime="runtime" can-edit-vitals />
 * <CreatureSheetStats :entity="creature" :groups="groups" :runtime="runtime" section="details" fit />
 */
import { computed } from "vue";
import CreatureGeneralityBoard from "@/Pages/Molecules/entity/shared/CreatureGeneralityBoard.vue";
import CreaturePlayRestActions from "@/Pages/Organismes/entity/CreaturePlayRestActions.vue";
import CreatureAbilityCubes from "@/Pages/Molecules/entity/shared/CreatureAbilityCubes.vue";
import CharacteristicGroup from "@/Pages/Molecules/data-display/CharacteristicGroup.vue";
import { injectCreatureLevelSelection } from "@/Composables/entity/creatureLevelSelection";
import { CHARACTERISTIC_CARD_DENSITY } from "@/Utils/Entity/creatureCharacteristicGroups.manifest";
import { injectCreatureSheetEdit } from "@/Composables/entity/creatureSheetEditContext";

const props = defineProps({
    entity: { type: Object, default: null },
    groups: { type: Array, default: () => [] },
    runtime: { type: Object, default: null },
    canEditVitals: { type: Boolean, default: false },
    inModal: { type: Boolean, default: false },
    creatureKind: { type: String, default: null },
    hitDie: { type: [Number, String], default: null },
    npcId: { type: [Number, String], default: null },
    section: {
        type: String,
        default: "all",
        validator: (value) => ["all", "generality", "details"].includes(value),
    },
    fit: { type: Boolean, default: false },
});

const selection = injectCreatureLevelSelection();
const levelEffective = computed(() => selection?.levelEffective?.value ?? null);
const showFormulas = computed(() => Boolean(selection?.showFormulas?.value));
const runtime = computed(() => selection?.runtime?.value ?? props.runtime);

const groupsList = computed(() => (Array.isArray(props.groups) ? props.groups : []));

const abilityGroup = computed(() => groupsList.value.find((group) => group.kind === "abilityStack"));
const resistanceGroup = computed(() => groupsList.value.find((group) => group.kind === "resistances"));
const damageGroup = computed(() => groupsList.value.find((group) => group.kind === "damages"));
const controlGroup = computed(() =>
    groupsList.value.find((group) => group.title === "Contrôle" || group.title === "Controle"),
);

const creatureId = computed(() => props.entity?.id ?? null);
const classicDensity = computed(() =>
    props.inModal ? CHARACTERISTIC_CARD_DENSITY.labeled : CHARACTERISTIC_CARD_DENSITY.spacious,
);
const sheetEdit = injectCreatureSheetEdit();
const canEditStats = computed(() => Boolean(sheetEdit?.canEdit?.value));
const showCareer = computed(() => canEditStats.value && sheetEdit?.kind?.value === "npc");
const showGenerality = computed(() => props.section !== "details");
const showDetails = computed(() => props.section !== "generality");
const showRestActions = computed(() =>
    Boolean(props.canEditVitals && props.creatureKind === "npc" && Number(props.npcId) > 0),
);
const rootClass = computed(() =>
    props.fit
        ? "creature-sheet-stats flex w-fit max-w-full min-w-0 flex-col items-stretch gap-2"
        : "creature-sheet-stats flex w-full min-w-0 flex-col items-stretch gap-2",
);
const sectionClass = computed(() => (props.fit ? "w-fit max-w-full min-w-0" : "w-full min-w-0"));
const blockClass = computed(() => (props.fit ? "w-fit max-w-full" : "w-full"));
</script>

<template>
    <div :class="rootClass">
        <section v-if="showGenerality" :class="sectionClass" aria-label="Généralité">
            <CreatureGeneralityBoard
                :runtime="runtime"
                :level-effective="levelEffective"
                :show-formulas="showFormulas"
                :can-edit="canEditVitals"
                :creature-id="creatureId"
                :creature-kind="creatureKind"
                :hit-die="hitDie"
            />
        </section>

        <section v-if="showDetails && controlGroup" :class="blockClass" aria-label="Contrôle">
            <CharacteristicGroup
                :title="controlGroup.title || 'Contrôle'"
                :kind="controlGroup.kind || 'db'"
                :spread="true"
                :characteristics="controlGroup.characteristics"
                :level-effective="levelEffective"
                :show-formulas="showFormulas"
                :density="classicDensity"
                :runtime="runtime"
                align="center"
                :can-edit="canEditStats"
            />
        </section>

        <section v-if="showDetails && abilityGroup" :class="sectionClass" aria-label="Caractéristiques">
            <div v-if="showCareer" class="mb-1 flex items-center justify-end gap-2">
                <button
                    type="button"
                    class="btn btn-ghost btn-xs"
                    @click="sheetEdit?.openCareer()"
                >
                    Scores de carrière
                </button>
            </div>
            <CreatureAbilityCubes
                :columns="abilityGroup.characteristics"
                :runtime="runtime"
                :level-effective="levelEffective"
                :show-formulas="showFormulas"
            />
        </section>

        <section
            v-if="showDetails && (resistanceGroup || showRestActions)"
            :class="blockClass"
            aria-label="Résistances"
        >
            <div class="flex w-fit max-w-full min-w-0 items-stretch gap-2">
                <CreaturePlayRestActions
                    :can-edit="canEditVitals"
                    :creature-kind="creatureKind"
                    :npc-id="npcId"
                    :creature-id="creatureId"
                    :runtime="runtime"
                    :level-effective="levelEffective"
                    :hit-die="hitDie"
                />
                <CharacteristicGroup
                    v-if="resistanceGroup"
                    :title="resistanceGroup.title || 'Résistances'"
                    :kind="resistanceGroup.kind || 'resistances'"
                    :spread="true"
                    :characteristics="resistanceGroup.characteristics"
                    :level-effective="levelEffective"
                    :show-formulas="showFormulas"
                    :density="classicDensity"
                    :runtime="runtime"
                    align="center"
                    :can-edit="canEditStats"
                />
            </div>
        </section>

        <section v-if="showDetails && damageGroup" :class="blockClass" aria-label="Dommages">
            <CharacteristicGroup
                :title="damageGroup.title || 'Dommages'"
                :kind="damageGroup.kind || 'damages'"
                :spread="true"
                :characteristics="damageGroup.characteristics"
                :level-effective="levelEffective"
                :show-formulas="showFormulas"
                :density="classicDensity"
                :runtime="runtime"
                align="center"
                :can-edit="canEditStats"
            />
        </section>
    </div>
</template>
