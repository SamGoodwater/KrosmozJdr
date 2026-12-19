<script setup>
/**
 * ResourceViewSquare — Vue carré pour Resource.
 *
 * @description
 * Délègue à `EntityViewSquare`. En petite taille, le nom est masqué et la
 * quantité s’affiche à côté de la tuile.
 *
 * @props {Resource} resource
 * @example
 * <ResourceViewSquare :resource="resource" size="sm" quantity="1d3" quantity-beside />
 */
import EntityViewSquare from "@/Pages/Molecules/entity/shared/EntityViewSquare.vue";
import ResourceViewMinimal from "./ResourceViewMinimal.vue";

defineProps({
    resource: { type: Object, required: true },
    size: { type: String, default: "sm" },
    showName: { type: Boolean, default: false },
    quantity: { type: [String, Number], default: null },
    quantityBeside: { type: Boolean, default: true },
    tableMeta: { type: Object, default: () => ({}) },
    characteristicRuntime: { type: Object, default: null },
});
</script>

<template>
    <EntityViewSquare
        :entity="resource"
        entity-prop="resource"
        :minimal-component="ResourceViewMinimal"
        fallback-icon="fa-solid fa-gem"
        :size="size"
        :show-name="showName"
        :quantity="quantity"
        :quantity-beside="quantityBeside"
        :table-meta="tableMeta"
        :characteristic-runtime="characteristicRuntime"
    />
</template>
