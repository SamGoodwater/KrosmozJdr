<script setup>
/**
 * Onglets de niveau d’un sort — enveloppe {@link EntityDegreeTabs}.
 *
 * @example
 * <SpellDegreeTabs v-model="activeIndex" :degrees="degrees" appearance="buttons" />
 */
import EntityDegreeTabs from "@/Pages/Molecules/entity/shared/EntityDegreeTabs.vue";
import {
    spellDegreeLevelNumber,
    spellDegreeTabLabel,
} from "@/Composables/entity/useSpellDisplayDegrees";

defineProps({
    degrees: { type: Array, default: () => [] },
    modelValue: { type: Number, default: 0 },
    size: { type: String, default: "sm" },
    appearance: { type: String, default: "tabs" },
    collapseInactive: { type: Boolean, default: false },
});

defineEmits(["update:modelValue", "change"]);
</script>

<template>
    <EntityDegreeTabs
        :degrees="degrees"
        :model-value="modelValue"
        :size="size"
        :appearance="appearance"
        :collapse-inactive="collapseInactive"
        :tab-label="spellDegreeTabLabel"
        :level-number="spellDegreeLevelNumber"
        data-cy="spell-degree-tabs"
        @update:model-value="$emit('update:modelValue', $event)"
        @change="(deg, idx) => $emit('change', deg, idx)"
    />
</template>
