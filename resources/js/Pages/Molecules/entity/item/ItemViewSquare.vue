<script setup>
/**
 * ItemViewSquare — Vue carré pour Item.
 *
 * @description
 * Délègue à `EntityViewSquare` (survol → `ItemViewMinimal`).
 *
 * @props {Item} item
 * @props {string} [size]
 * @example
 * <ItemViewSquare :item="item" size="md" />
 */
import EntityViewSquare from "@/Pages/Molecules/entity/shared/EntityViewSquare.vue";
import ItemViewMinimal from "./ItemViewMinimal.vue";

defineProps({
    item: { type: Object, required: true },
    size: { type: String, default: "md" },
    showName: { type: Boolean, default: null },
    quantity: { type: [String, Number], default: null },
    equipped: { type: Boolean, default: false },
    tableMeta: { type: Object, default: () => ({}) },
    characteristicRuntime: { type: Object, default: null },
});
</script>

<template>
    <EntityViewSquare
        :entity="item"
        entity-prop="item"
        :minimal-component="ItemViewMinimal"
        fallback-icon="fa-solid fa-shield-halved"
        :size="size"
        :show-name="showName"
        :quantity="quantity"
        :equipped="equipped"
        :table-meta="tableMeta"
        :characteristic-runtime="characteristicRuntime"
    />
</template>
