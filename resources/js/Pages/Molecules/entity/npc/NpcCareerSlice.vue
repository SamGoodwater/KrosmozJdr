<script setup>
/**
 * Ligne condensée de la carrière active : capacités, aptitudes, maîtrises.
 *
 * @description
 * Filtre la frise calculée au niveau affiché. Chaque puce dit d’où vient le gain.
 */
import { computed } from "vue";
import Tooltip from "@/Pages/Atoms/feedback/Tooltip.vue";
import { NPC_CAREER_ORIGINS, careerRowsAtLevel } from "@/Utils/entity/npcCareer";

const props = defineProps({
    sheet: { type: Object, default: null },
    level: { type: [Number, String], default: 1 },
});

const presented = computed(() => props.sheet?.presented || null);

const chips = computed(() => {
    const source = presented.value;
    if (!source) return [];
    const level = props.level;
    const rows = [
        ...careerRowsAtLevel(source.capabilities, level).map((row) => ({ ...row, kind: "Capacité" })),
        ...careerRowsAtLevel(source.aptitudes, level).map((row) => ({ ...row, kind: "Aptitude" })),
        ...careerRowsAtLevel(source.traits, level).map((row) => ({ ...row, kind: "Trait" })),
        ...careerRowsAtLevel(source.languages, level).map((row) => ({ ...row, kind: "Langue" })),
        ...careerRowsAtLevel(source.skills, level).map((row) => ({
            ...row,
            kind: Number(row.rank) === 2 ? "Expertise" : "Maîtrise",
            name: row.name,
        })),
        ...careerRowsAtLevel(source.extras, level).map((row) => ({
            ...row,
            kind: extraKind(row.type),
            name: row.label,
        })),
        ...careerRowsAtLevel(source.creature_spells, level).map((row) => ({
            ...row,
            kind: "Sort de créature",
        })),
    ];
    return rows.filter((row) => row.name);
});

/**
 * @param {string} type
 * @returns {string}
 */
function extraKind(type) {
    if (type === "tool") return "Outil";
    if (type === "instrument") return "Instrument";
    if (type === "game") return "Jeu";
    if (type === "job") return "Métier";
    return "Maîtrise";
}

/**
 * @param {object} row
 * @returns {string}
 */
function tip(row) {
    const origin = NPC_CAREER_ORIGINS[row.origin] || "Carrière";
    return `${row.kind} · ${origin} · niveau ${row.acquired_level}`;
}
</script>

<template>
    <div v-if="chips.length" class="flex flex-wrap gap-1.5" data-cy="npc-career-slice">
        <Tooltip v-for="(chip, index) in chips" :key="`${chip.kind}-${chip.id || chip.column || chip.label}-${index}`" :content="tip(chip)" placement="top">
            <span class="badge badge-sm badge-ghost max-w-48 truncate">{{ chip.name }}</span>
        </Tooltip>
    </div>
</template>
