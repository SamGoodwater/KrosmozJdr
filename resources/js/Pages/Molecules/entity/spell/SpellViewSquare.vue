<script setup>
/**
 * SpellViewSquare — Vue carré pour Spell.
 *
 * @description
 * Délègue à `EntityViewSquare` (survol → `SpellViewMinimal`).
 *
 * @props {Spell} spell
 * @props {string} [size]
 * @example
 * <SpellViewSquare :spell="spell" size="lg" />
 */
import EntityViewSquare from "@/Pages/Molecules/entity/shared/EntityViewSquare.vue";
import SpellViewMinimal from "./SpellViewMinimal.vue";

defineProps({
    spell: { type: Object, required: true },
    size: { type: String, default: "md" },
    showName: { type: Boolean, default: null },
    tableMeta: { type: Object, default: () => ({}) },
    characteristicRuntime: { type: Object, default: null },
    overlay: { type: Boolean, default: true },
});
</script>

<template>
    <EntityViewSquare
        :entity="spell"
        entity-prop="spell"
        :minimal-component="SpellViewMinimal"
        fallback-icon="fa-solid fa-wand-magic-sparkles"
        :size="size"
        :show-name="showName"
        :table-meta="tableMeta"
        :characteristic-runtime="characteristicRuntime"
        hover-width-class="w-[min(92vw,36rem)] max-w-[36rem]"
        :overlay="overlay"
    />
</template>
