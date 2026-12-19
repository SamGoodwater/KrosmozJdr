<script setup>
/**
 * CapabilityViewSquare — Vue carré pour Capability.
 *
 * @description
 * Délègue à `EntityViewSquare` (survol → `CapabilityViewMinimal`).
 *
 * @props {Capability} capability
 * @props {string} [size]
 * @example
 * <CapabilityViewSquare :capability="capability" size="lg" />
 */
import { computed } from "vue";
import EntityViewSquare from "@/Pages/Molecules/entity/shared/EntityViewSquare.vue";
import CapabilityViewMinimal from "./CapabilityViewMinimal.vue";

const props = defineProps({
    capability: { type: Object, required: true },
    size: { type: String, default: "md" },
    showName: { type: Boolean, default: null },
    tableMeta: { type: Object, default: () => ({}) },
    characteristicRuntime: { type: Object, default: null },
    overlay: { type: Boolean, default: true },
});

const displayCapability = computed(() => {
    const raw = props.capability && typeof props.capability === "object" ? props.capability : {};
    const data = raw._data && typeof raw._data === "object" ? raw._data : raw;
    if (data.image || !data.id) return props.capability;
    return {
        ...data,
        image: `/storage/images/icons/capabilities/${data.id}.webp`,
    };
});
</script>

<template>
    <EntityViewSquare
        :entity="displayCapability"
        entity-prop="capability"
        :minimal-component="CapabilityViewMinimal"
        fallback-icon="fa-solid fa-hand-sparkles"
        :size="size"
        :show-name="showName"
        :table-meta="tableMeta"
        :characteristic-runtime="characteristicRuntime"
        :overlay="overlay"
    />
</template>
