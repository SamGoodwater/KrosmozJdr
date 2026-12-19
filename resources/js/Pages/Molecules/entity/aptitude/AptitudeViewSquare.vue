<script setup>
/**
 * AptitudeViewSquare — Vue carré pour Aptitude.
 *
 * @description
 * Tuile carrée avec le pictogramme en écu (`AptitudeIcon`). Survol → `AptitudeViewMinimal`.
 *
 * @props {Aptitude} aptitude
 * @props {string} [size]
 * @example
 * <AptitudeViewSquare :aptitude="aptitude" size="lg" />
 */
import { computed, markRaw } from "vue";
import OverlayTrigger from "@/Pages/Molecules/overlay/OverlayTrigger.vue";
import AptitudeIcon from "./AptitudeIcon.vue";
import AptitudeViewMinimal from "./AptitudeViewMinimal.vue";

const SIZE_LAYOUT = Object.freeze({
    md: { wrap: "w-14", box: "h-12 w-12", icon: "xs", name: "mt-1 max-w-[3.5rem] text-[0.65rem] leading-tight", showName: true },
    lg: { wrap: "w-[4.5rem]", box: "h-16 w-16", icon: "sm", name: "mt-1 max-w-[4.5rem] text-xs leading-tight", showName: true },
});

const props = defineProps({
    aptitude: { type: Object, required: true },
    size: {
        type: String,
        default: "md",
        validator: (v) => ["md", "lg"].includes(v),
    },
    showName: { type: Boolean, default: null },
    tableMeta: { type: Object, default: () => ({}) },
    overlay: { type: Boolean, default: true },
});

const layout = computed(() => SIZE_LAYOUT[props.size] || SIZE_LAYOUT.md);
const data = computed(() => {
    const raw = props.aptitude && typeof props.aptitude === "object" ? props.aptitude : {};
    return raw._data && typeof raw._data === "object" ? raw._data : raw;
});
const entityName = computed(() => data.value?.name || "Aptitude");
const imageSrc = computed(() => data.value?.image || "");
const nameVisible = computed(() => {
    if (props.showName === true || props.showName === false) return props.showName;
    return layout.value.showName;
});
const overlayContent = computed(() => ({
    component: markRaw(AptitudeViewMinimal),
    props: {
        aptitude: props.aptitude,
        showActions: true,
        displayMode: "extended",
        ...(Object.keys(props.tableMeta || {}).length > 0 ? { tableMeta: props.tableMeta } : {}),
    },
}));
</script>

<template>
    <OverlayTrigger
        v-if="overlay"
        :content="overlayContent"
        trigger="hover"
        placement="bottom-start"
        max-width="auto"
        :interactive="true"
        :close-on-outside="true"
        :close-on-escape="true"
        :chromeless="true"
        panel-class="w-80 max-w-[min(92vw,22rem)]"
        :focus-trap="false"
    >
        <div class="entity-view-square aptitude-view-square inline-flex min-w-0 flex-col items-center" :class="layout.wrap" :title="entityName">
            <span class="relative inline-flex shrink-0 items-center justify-center" :class="layout.box">
                <AptitudeIcon :src="imageSrc" :label="entityName" :aptitude-id="data.id" :size="layout.icon" />
            </span>
            <span v-if="nameVisible" class="block truncate text-center text-base-content/80" :class="layout.name">
                {{ entityName }}
            </span>
        </div>
    </OverlayTrigger>
    <div v-else class="entity-view-square aptitude-view-square inline-flex min-w-0 flex-col items-center" :class="layout.wrap" :title="entityName">
        <span class="relative inline-flex shrink-0 items-center justify-center" :class="layout.box">
            <AptitudeIcon :src="imageSrc" :label="entityName" :aptitude-id="data.id" :size="layout.icon" />
        </span>
        <span v-if="nameVisible" class="block truncate text-center text-base-content/80" :class="layout.name">
            {{ entityName }}
        </span>
    </div>
</template>

<style scoped>
.aptitude-view-square :deep(.aptitude-icon) {
    width: 100%;
    height: 100%;
}
</style>
