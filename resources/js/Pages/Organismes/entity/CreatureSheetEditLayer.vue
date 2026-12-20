<script setup>
/**
 * Branche les modals d’édition de caractéristiques sur la fiche Full.
 *
 * @description
 * Le même modal sert aux PNJ et aux monstres. Seul le PNJ a les choix
 * de carrière : caractéristiques d’un côté, compétences de l’autre.
 *
 * @example
 * <CreatureSheetEditLayer kind="npc" :entity-id="38" :can-edit="true" :level="4" @changed="refresh">
 *   …
 * </CreatureSheetEditLayer>
 */
import { computed, ref } from "vue";
import CreatureCharacteristicEditModal from "@/Pages/Organismes/entity/CreatureCharacteristicEditModal.vue";
import NpcCareerAbilityModal from "@/Pages/Organismes/entity/NpcCareerAbilityModal.vue";
import NpcCareerSkillModal from "@/Pages/Organismes/entity/NpcCareerSkillModal.vue";
import { provideCreatureSheetEdit } from "@/Composables/entity/creatureSheetEditContext";

const props = defineProps({
    kind: { type: String, default: "npc" },
    entityId: { type: [Number, String], default: null },
    canEdit: { type: Boolean, default: false },
    level: { type: [Number, String], default: 1 },
});

const emit = defineEmits(["changed"]);

const column = ref("");
const characteristicOpen = ref(false);
const careerOpen = ref(false);
const careerSkillsOpen = ref(false);

/**
 * @param {string} next
 */
function openColumn(next) {
    if (!props.canEdit || !next) return;
    column.value = next;
    characteristicOpen.value = true;
}

function openCareer() {
    if (!props.canEdit || props.kind !== "npc") return;
    careerOpen.value = true;
}

function openCareerSkills() {
    if (!props.canEdit || props.kind !== "npc") return;
    careerSkillsOpen.value = true;
}

provideCreatureSheetEdit({
    canEdit: computed(() => props.canEdit),
    openColumn,
    openCareer,
    openCareerSkills,
    kind: computed(() => props.kind),
});

/**
 * @param {object} payload
 */
function onSaved(payload) {
    emit("changed", payload);
}
</script>

<template>
    <div>
        <slot :open-career="openCareer" :open-career-skills="openCareerSkills" />
        <CreatureCharacteristicEditModal
            :open="characteristicOpen"
            :kind="kind"
            :entity-id="entityId"
            :column="column"
            :level="level"
            @close="characteristicOpen = false"
            @saved="onSaved"
        />
        <NpcCareerAbilityModal
            v-if="kind === 'npc'"
            :open="careerOpen"
            :npc-id="entityId"
            @close="careerOpen = false"
            @saved="onSaved"
        />
        <NpcCareerSkillModal
            v-if="kind === 'npc'"
            :open="careerSkillsOpen"
            :npc-id="entityId"
            @close="careerSkillsOpen = false"
            @saved="onSaved"
        />
    </div>
</template>
