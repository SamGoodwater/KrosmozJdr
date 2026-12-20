<script setup>
/**
 * MasteryToken — Jeton de maîtrise ou d’expertise.
 *
 * @description
 * Cercle vide sans maîtrise, demi-lune pour la maîtrise, disque plein
 * pour l’expertise. Le ton `sheet` force le noir et le blanc sur la fiche.
 *
 * @props {'none'|'mastery'|'expertise'} kind
 * @props {'current'|'sheet'} [tone]
 *
 * @example
 * <MasteryToken kind="mastery" tone="sheet" />
 */
import { computed } from "vue";

const props = defineProps({
    kind: {
        type: String,
        required: true,
        validator: (value) => value === "none" || value === "mastery" || value === "expertise",
    },
    tone: {
        type: String,
        default: "current",
        validator: (value) => value === "current" || value === "sheet",
    },
});

const label = computed(() => {
    if (props.kind === "expertise") return "Expertise";
    if (props.kind === "mastery") return "Maîtrise";
    return "Sans maîtrise";
});

const toneClass = computed(() => {
    if (props.tone !== "sheet") return "";
    if (props.kind === "none") return "mastery-token--none";
    return "mastery-token--sheet";
});
</script>

<template>
    <span
        class="mastery-token inline-block size-2.5 shrink-0 rounded-full border align-middle"
        :class="[
            kind === 'expertise' ? 'mastery-token--full bg-current' : '',
            kind === 'mastery' ? 'mastery-token--half' : '',
            kind === 'none' ? 'mastery-token--empty' : '',
            tone === 'sheet' ? 'border-current' : 'border-current',
            toneClass,
        ]"
        role="img"
        :aria-label="label"
        :title="label"
    />
</template>

<style scoped>
.mastery-token--half {
    background: linear-gradient(90deg, currentColor 50%, transparent 50%);
}
.mastery-token--empty {
    background: transparent;
}
.mastery-token--none {
    color: #000;
    background: #000;
    border-color: #fff;
}
.mastery-token--sheet {
    color: #fff;
    border-color: #fff;
}
</style>
