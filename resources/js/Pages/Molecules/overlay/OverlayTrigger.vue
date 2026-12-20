<script setup>
import { computed, nextTick, onUnmounted, ref, useAttrs, watch } from "vue";
import { useOverlay } from "@/Composables/overlay/useOverlay";
import { OVERLAY_MAX_WIDTH_CLASS, OVERLAY_TRIGGER, OVERLAY_Z_INDEX } from "@/Composables/overlay/overlayConstants";
import { useEntityMinimalCardOverlayHold } from "@/Composables/overlay/entityMinimalCardOverlayHold";
import { provideOverlayNestHold, useOverlayNestHold } from "@/Composables/overlay/overlayNestHold";
import { sanitizeHtml } from "@/Utils/security/sanitizeHtml";

defineOptions({ inheritAttrs: false });

const props = defineProps({
    content: { type: [String, Object, Function], default: "" },
    trigger: { type: String, default: "auto" },
    placement: { type: String, default: "top" },
    maxWidth: { type: String, default: "auto" },
    interactive: { type: Boolean, default: false },
    focusTrap: { type: Boolean, default: false },
    lazy: { type: Boolean, default: true },
    cache: { type: [Boolean, Object], default: true },
    closeOnOutside: { type: Boolean, default: true },
    closeOnEscape: { type: Boolean, default: true },
    panelClass: { type: String, default: "" },
    /** Styles additionnels du panneau (ex. `--color` d’accent). */
    panelStyle: { type: Object, default: () => ({}) },
    renderer: { type: [Object, Function], default: null },
    offsetPx: { type: Number, default: 8 },
    allowFlip: { type: Boolean, default: true },
    /**
     * Sans chrome (fond, padding, bordure) : le contenu fournit déjà sa surface
     * (ex. fiche minimale d’entité, panneau d’effet chromé).
     */
    chromeless: { type: Boolean, default: false },
    /**
     * Classes sur le nœud de référence Floating UI (ex. `fixed` du parent).
     * Doivent être ici — pas sur un enfant — sinon le panneau se positionne mal.
     * Une `class` héritée (fragment : span + Teleport) est fusionnée sur ce même nœud.
     */
    triggerClass: { type: [String, Array, Object], default: "" },
});

const fallthroughAttrs = useAttrs();

const emit = defineEmits(["open", "close", "error"]);

const { service, position, trigger, a11y } = useOverlay({
    get content() {
        return props.content;
    },
    trigger: props.trigger,
    placement: props.placement,
    maxWidth: props.maxWidth,
    interactive: props.interactive,
    focusTrap: props.focusTrap,
    lazy: props.lazy,
    cache: props.cache,
    closeOnOutside: props.closeOnOutside,
    closeOnEscape: props.closeOnEscape,
    renderer: props.renderer,
    offsetPx: props.offsetPx,
    allowFlip: props.allowFlip,
});
const { triggerRef, overlayRef, floatingStyles, placement, isPositioned, teleportTarget } = position;
const { isOpen, loading, error, resolved, resolvedKind } = service;
const { triggerAttrs, panelAttrs } = a11y;

const cardOverlayHold = useEntityMinimalCardOverlayHold();
const parentNestHold = useOverlayNestHold();
const nestHoldCount = provideOverlayNestHold();
const hoverPanelHot = ref(false);
let parentHoldsAcquired = false;

/**
 * @param {boolean} open
 */
function syncParentHolds(open) {
    if (open && !parentHoldsAcquired) {
        cardOverlayHold?.acquire();
        parentNestHold?.acquire();
        parentHoldsAcquired = true;
        return;
    }
    if (!open && parentHoldsAcquired) {
        cardOverlayHold?.release();
        parentNestHold?.release();
        parentHoldsAcquired = false;
    }
}

watch(
    () => isOpen.value,
    (open) => {
        if (!open) {
            hoverPanelHot.value = false;
        }
        syncParentHolds(open);
    },
);

onUnmounted(() => {
    syncParentHolds(false);
});

function pointerIsOverThisOverlay() {
    return Boolean(triggerRef.value?.matches?.(":hover") || overlayRef.value?.matches?.(":hover"));
}

function onHoverTriggerLeave() {
    if (nestHoldCount.value > 0) {
        return;
    }
    trigger.onTriggerLeave();
}

function onHoverPanelEnter() {
    if (isHoverTrigger.value && !props.interactive) {
        hoverPanelHot.value = true;
    }
    trigger.onPanelEnter();
}

function onHoverPanelLeave() {
    hoverPanelHot.value = false;
    if (nestHoldCount.value > 0) {
        return;
    }
    trigger.onPanelLeave();
}

function onHoverTriggerFocusOut() {
    if (nestHoldCount.value > 0) {
        return;
    }
    trigger.onTriggerFocusOut();
}

watch(nestHoldCount, (count) => {
    if (count > 0) {
        trigger.clearTimers();
        return;
    }
    if (!isOpen.value) {
        return;
    }
    if (trigger.computedTrigger.value !== OVERLAY_TRIGGER.HOVER) {
        return;
    }
    if (!pointerIsOverThisOverlay()) {
        trigger.onTriggerLeave();
    }
});

const panelMaxWidthClass = computed(() => OVERLAY_MAX_WIDTH_CLASS[props.maxWidth] || "");
const triggerRootClass = computed(() => {
    const extra = props.triggerClass;
    const inherited = fallthroughAttrs.class;
    const parts = ["inline-flex min-w-0 max-w-full"];
    if (extra != null && extra !== "") {
        parts.push(extra);
    }
    if (inherited != null && inherited !== "") {
        parts.push(inherited);
    }
    return parts;
});

/** Attributs hors `class` (déjà posée sur le nœud de référence). */
const triggerFallthroughAttrs = computed(() => {
    const { class: _class, ...rest } = fallthroughAttrs;
    return rest;
});
/**
 * Une seule surface : `chromeless` (ou `panelClass` déjà chromeless) pour les
 * fiches / panneaux qui ont leur chrome ; sinon `panelClass` fourni (Popover) ;
 * à défaut la surface tooltip par défaut.
 */
const isChromeless = computed(() => {
    if (props.chromeless) {
        return true;
    }
    return /\btooltip-floating-chromeless\b/.test(String(props.panelClass || ""));
});
const panelChromeClass = computed(() => {
    if (isChromeless.value) {
        return "tooltip-floating-chromeless";
    }
    if (String(props.panelClass || "").trim() !== "") {
        return "";
    }
    return "tooltip-floating-surface color-neutral";
});
/**
 * Survol interactif (fiche minimale) : le panneau capte tout de suite.
 * Survol lecture seule : le corps laisse passer les clics tant que le pointeur
 * n’est pas entré dans le panneau, pour ne pas voler un double-clic en dessous.
 * Le pont CSS (`::before`) reste captant et arme le panneau.
 */
const isHoverTrigger = computed(() => trigger.computedTrigger.value === OVERLAY_TRIGGER.HOVER);
const panelPointerEventsClass = computed(() => {
    if (props.interactive) {
        return "pointer-events-auto";
    }
    if (isHoverTrigger.value && hoverPanelHot.value) {
        return "pointer-events-auto";
    }
    return "pointer-events-none";
});
const panelStyle = computed(() => ({
    ...(floatingStyles?.value || {}),
    ...(props.panelStyle && typeof props.panelStyle === "object" ? props.panelStyle : {}),
    zIndex: OVERLAY_Z_INDEX.floatingPanel,
}));
/**
 * Floating UI pose d’abord `top: 0; left: 0`. Le panneau reste mesurable
 * mais invisible tant que le premier calcul n’a pas placé le survol.
 */
const isPositionReady = computed(() => Boolean(isPositioned?.value));

const panelContent = computed(() => {
    if (resolvedKind.value === "component") {
        return resolved.value || null;
    }
    return null;
});

const safeHtml = computed(() => (typeof resolved.value === "string" ? sanitizeHtml(resolved.value) : ""));

watch(
    () => isOpen.value,
    async (open) => {
        if (!open) {
            emit("close");
            return;
        }
        emit("open");
        await nextTick();
        a11y.onOpen(overlayRef.value);
    }
);

watch(
    () => error.value,
    (err) => {
        if (!err) return;
        emit("error", err);
    }
);

function handleKeydown(event) {
    a11y.onPanelKeydown(event, overlayRef.value);
}

function handleTriggerKeydown(event) {
    const target = event.target;
    // Enfant déjà interactif : ne pas voler Entrée/Espace (évite double action).
    if (
        target instanceof Element
        && target !== event.currentTarget
        && target.closest('button, a[href], input, select, textarea, [role="button"]')
    ) {
        return;
    }
    a11y.onTriggerKeydown(event, {
        open: () => service.open(),
        close: () => service.close("trigger"),
        toggle: () => service.toggle(),
        triggerMode: trigger.computedTrigger.value,
    });
}
</script>

<template>
    <span
        ref="triggerRef"
        :class="triggerRootClass"
        v-bind="{ ...triggerAttrs, ...triggerFallthroughAttrs }"
        @mouseenter="trigger.onTriggerEnter"
        @mouseleave="onHoverTriggerLeave"
        @focusin="trigger.onTriggerFocusIn"
        @focusout="onHoverTriggerFocusOut"
        @click="trigger.onTriggerClick"
        @keydown="handleTriggerKeydown"
    >
        <slot />
    </span>

    <Teleport v-if="isOpen" :to="teleportTarget">
        <div
            ref="overlayRef"
            :class="[
                panelChromeClass,
                isPositionReady && 'overlay-hover-bridge',
                isPositionReady ? panelPointerEventsClass : 'pointer-events-none',
                panelMaxWidthClass,
                panelClass,
            ]"
            :data-placement="placement"
            :style="[panelStyle, isPositionReady ? {} : { visibility: 'hidden' }]"
            :aria-hidden="!isPositionReady"
            v-bind="panelAttrs"
            @mouseenter="onHoverPanelEnter"
            @mouseleave="onHoverPanelLeave"
            @keydown="handleKeydown"
        >
            <div v-if="loading" class="flex items-center gap-2 text-xs opacity-70">
                <span class="loading loading-spinner loading-xs"></span>
                <span>Chargement...</span>
            </div>

            <component
                :is="props.renderer"
                v-else-if="props.renderer && resolvedKind === 'component'"
                v-bind="resolved?.props || {}"
            />

            <component
                :is="panelContent?.component"
                v-else-if="resolvedKind === 'component' && panelContent?.component"
                v-bind="panelContent?.props || {}"
            />

            <!-- eslint-disable vue/no-v-html -->
            <div v-else-if="resolvedKind === 'html'" class="text-sm" v-html="safeHtml"></div>
            <!-- eslint-enable vue/no-v-html -->

            <div v-else class="text-sm">
                {{ resolved }}
            </div>
        </div>
    </Teleport>
</template>

<style scoped>
.overlay-hover-bridge {
    animation: overlay-fade-in 0.14s ease-out;
}
@keyframes overlay-fade-in {
    from {
        opacity: 0;
    }
    to {
        opacity: 1;
    }
}
@media (prefers-reduced-motion: reduce) {
    .overlay-hover-bridge {
        animation: none;
    }
}
</style>
