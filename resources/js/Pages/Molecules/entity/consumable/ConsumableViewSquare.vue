<script setup>
/**
 * ConsumableViewSquare — Vue carré pour Consumable.
 *
 * @description
 * Délègue à `EntityViewSquare` (survol → `ConsumableViewMinimal`).
 *
 * @props {Consumable} consumable
 * @example
 * <ConsumableViewSquare :consumable="consumable" :quantity="2" />
 */
import EntityViewSquare from "@/Pages/Molecules/entity/shared/EntityViewSquare.vue";
import ConsumableViewMinimal from "./ConsumableViewMinimal.vue";

defineProps({
    consumable: { type: Object, required: true },
    size: { type: String, default: "md" },
    showName: { type: Boolean, default: null },
    quantity: { type: [String, Number], default: null },
    tableMeta: { type: Object, default: () => ({}) },
    characteristicRuntime: { type: Object, default: null },
});
</script>

<template>
    <EntityViewSquare
        :entity="consumable"
        entity-prop="consumable"
        :minimal-component="ConsumableViewMinimal"
        fallback-icon="fa-solid fa-flask"
        :size="size"
        :show-name="showName"
        :quantity="quantity"
        :table-meta="tableMeta"
        :characteristic-runtime="characteristicRuntime"
    />
</template>
