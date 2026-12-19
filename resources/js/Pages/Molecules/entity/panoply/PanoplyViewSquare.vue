<script setup>
/**
 * PanoplyViewSquare — Vue carré pour Panoply.
 *
 * @description
 * Vignette carrée (images des pièces, sinon initiales). Survol → `PanoplyViewMinimal`.
 * `complete` : pastille verte. `effectsActive` : un palier est déjà atteint.
 * Sans palier atteint, la tuile est grisée.
 *
 * @props {Panoply} panoply
 * @example
 * <PanoplyViewSquare :panoply="panoply" size="sm" />
 */
import { computed, markRaw } from "vue";
import OverlayTrigger from "@/Pages/Molecules/overlay/OverlayTrigger.vue";
import PanoplyThumb from "@/Pages/Molecules/entity/panoply/PanoplyThumb.vue";
import PanoplyViewMinimal from "./PanoplyViewMinimal.vue";

const SIZE_CLASS = Object.freeze({
    sm: "h-8 w-8",
    md: "h-12 w-12",
    lg: "h-16 w-16",
});

const props = defineProps({
    panoply: { type: Object, required: true },
    size: {
        type: String,
        default: "sm",
        validator: (v) => ["sm", "md", "lg"].includes(v),
    },
    complete: { type: Boolean, default: false },
    effectsActive: { type: Boolean, default: false },
    tableMeta: { type: Object, default: () => ({}) },
});

const items = computed(() => {
    const raw = props.panoply?.items ?? props.panoply?._data?.items;
    return Array.isArray(raw) ? raw : [];
});

const label = computed(() => props.panoply?.name || "Panoplie");

const muted = computed(() => !props.complete && !props.effectsActive);

const title = computed(() => {
    if (props.complete) return label.value;
    if (props.effectsActive) return `${label.value} — incomplète, paliers atteints`;
    return `${label.value} — incomplète, aucun palier atteint`;
});

const overlayContent = computed(() => ({
    component: markRaw(PanoplyViewMinimal),
    props: {
        panoply: props.panoply,
        showActions: true,
        displayMode: "extended",
        ...(Object.keys(props.tableMeta || {}).length > 0 ? { tableMeta: props.tableMeta } : {}),
    },
}));
</script>

<template>
    <OverlayTrigger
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
        <div
            class="panoply-view-square relative inline-flex items-center justify-center"
            :class="[
                SIZE_CLASS[size] || SIZE_CLASS.sm,
                muted ? 'panoply-view-square--incomplete opacity-45 grayscale' : '',
            ]"
            :title="title"
        >
            <PanoplyThumb :items="items" :label="label" size="fill" />
            <span
                v-if="complete"
                class="absolute left-0 top-0 h-1.5 w-1.5 rounded-full bg-success"
                aria-hidden="true"
            />
        </div>
    </OverlayTrigger>
</template>
