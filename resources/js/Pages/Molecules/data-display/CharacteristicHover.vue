<script setup>
/**
 * CharacteristicHover — Survol d’une caractéristique avec la fiche joueur habituelle.
 *
 * @description
 * Enveloppe un affichage libre. Le survol ouvre `CharacteristicInfoPanel`
 * (calcul, limites, description), sans popover au clic.
 *
 * @props {Object} viewModel - View model déjà fusionné avec le runtime
 * @props {string} [placement]
 *
 * @example
 * <CharacteristicHover :view-model="vm">
 *   <span>+5</span>
 * </CharacteristicHover>
 */
import Tooltip from "@/Pages/Atoms/feedback/Tooltip.vue";
import CharacteristicInfoPanel from "@/Pages/Molecules/data-display/CharacteristicInfoPanel.vue";

defineOptions({ inheritAttrs: false });

defineProps({
    viewModel: { type: Object, required: true },
    placement: { type: String, default: "top" },
});
</script>

<template>
    <Tooltip :placement="placement" class="inline-flex max-w-full min-w-0" :class="$attrs.class">
        <template #content>
            <CharacteristicInfoPanel :model="viewModel" tone="dark" />
        </template>
        <slot />
    </Tooltip>
</template>
