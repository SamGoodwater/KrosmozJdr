<script setup>
/**
 * MasteryToken — Jeton de maîtrise ou d’expertise.
 *
 * @description
 * Demi-lune pour la maîtrise, disque plein pour l’expertise.
 * Les sauvegardes n’utilisent que la maîtrise.
 *
 * @props {'mastery'|'expertise'} kind
 *
 * @example
 * <MasteryToken kind="mastery" />
 */
import { computed } from "vue";

const props = defineProps({
    kind: {
        type: String,
        required: true,
        validator: (value) => value === "mastery" || value === "expertise",
    },
});

const label = computed(() => (props.kind === "expertise" ? "Expertise" : "Maîtrise"));
</script>

<template>
    <span
        class="mastery-token inline-block size-2.5 shrink-0 rounded-full border border-current align-middle"
        :class="kind === 'expertise' ? 'mastery-token--full bg-current' : 'mastery-token--half'"
        role="img"
        :aria-label="label"
        :title="label"
    />
</template>

<style scoped>
.mastery-token--half {
    background: linear-gradient(90deg, currentColor 50%, transparent 50%);
}
</style>
