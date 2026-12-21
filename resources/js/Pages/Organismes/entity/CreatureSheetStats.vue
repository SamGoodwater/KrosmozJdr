<script setup>
/**
 * CreatureSheetStats — Assemble les blocs de caractéristiques de la fiche Full.
 *
 * @description
 * Généralité et scores en cases. Résistances, dommages et contrôle
 * reprennent l’affichage habituel des groupes. Les compétences restent
 * hors de cet assemblage (`CreatureSkillBoard`).
 *
 * @props {Object|null} entity
 * @props {Array} groups
 * @props {Object|null} runtime
 * @props {boolean} [canEditVitals]
 * @props {boolean} [inModal]
 * @props {'npc'|'monster'|string|null} [creatureKind]
 * @props {number|string|null} [hitDie]
 *
 * @example
 * <CreatureSheetStats :entity="creature" :groups="groups" :runtime="runtime" can-edit-vitals />
 */
import { computed } from "vue";
import CreatureGeneralityBoard from "@/Pages/Molecules/entity/shared/CreatureGeneralityBoard.vue";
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
</script>

<template>
    <div class="creature-sheet-stats flex w-full min-w-0 flex-col items-stretch gap-2">
        <section class="w-full min-w-0" aria-label="Généralité">
            <div class="mb-1 flex items-center justify-between gap-2">
                <h4 class="text-xs font-semibold uppercase tracking-wide text-primary-300">Généralité</h4>
            </div>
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

        <section v-if="controlGroup" class="w-full" aria-label="Contrôle">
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

        <section v-if="abilityGroup" class="w-full min-w-0" aria-label="Caractéristiques">
            <div class="mb-1 flex items-center justify-between gap-2">
                <h4 class="text-xs font-semibold uppercase tracking-wide text-primary-300">Caractéristiques</h4>
                <button
                    v-if="showCareer"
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

        <section v-if="resistanceGroup" class="w-full" aria-label="Résistances">
            <CharacteristicGroup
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
        </section>

        <section v-if="damageGroup" class="w-full" aria-label="Dommages">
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
