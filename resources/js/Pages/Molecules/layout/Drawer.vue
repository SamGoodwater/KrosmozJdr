<script setup>
defineOptions({ inheritAttrs: false });

/**
 * Drawer Molecule (DaisyUI + Custom Utility)
 *
 * @description
 * Molécule Drawer stylée DaisyUI, conforme Atomic Design et KrosmozJDR.
 * - Props : modelValue (v-model), side ('start'|'end'|'top'), overlay, id, width, closeOnOverlay, portal, overlayOnly, contained
 * - Mode `portal` + `overlayOnly` : panneau flottant téléporté sur `body` (filtres, sous-menus…)
 *   sans envelopper le contenu de page dans `.drawer-content`.
 * - `side="top"` : le panneau descend du haut. DaisyUI 5 n’a que les côtés ; le placement haut est ajouté ici.
 * - `contained` : le panneau reste dans le parent `relative` (utile dans un modal, qui est déjà en top layer).
 *
 * @see https://daisyui.com/components/drawer/
 *
 * @example
 * <Drawer v-model="open" side="end" portal overlay-only width="w-full max-w-sm">
 *   <template #sidebar>
 *     <div class="menu h-full bg-base-100 p-4">Filtres…</div>
 *   </template>
 * </Drawer>
 *
 * @slot default - Contenu principal (drawer-content) — ignoré si overlayOnly
 * @slot sidebar - Contenu du panneau latéral
 * @slot toggle - Bouton d'ouverture custom
 */
import { computed, watch } from 'vue';
import { getCommonProps, getCommonAttrs, getCustomUtilityProps, getCustomUtilityClasses, mergeClasses } from '@/Utils/atomic-design/uiHelper';

const emit = defineEmits(['update:modelValue', 'open', 'close']);
const props = defineProps({
    ...getCommonProps(),
    ...getCustomUtilityProps(),
    modelValue: { type: Boolean, default: false },
    side: { type: String, default: 'start', validator: (v) => ['start', 'end', 'top'].includes(v) },
    overlay: { type: Boolean, default: true },
    width: { type: String, default: 'w-80' },
    closeOnOverlay: { type: Boolean, default: true },
    /**
     * Téléporte le drawer sur `body` (évite les overflow parents).
     */
    portal: { type: Boolean, default: false },
    /**
     * Panneau seul (pas de wrapper autour du contenu page). Idéal pour filtres / options.
     */
    overlayOnly: { type: Boolean, default: false },
    /**
     * Ancre le panneau dans le parent plutôt que sur la fenêtre.
     */
    contained: { type: Boolean, default: false },
});

const drawerId = computed(() => props.id || `drawer-${Math.random().toString(36).substr(2, 9)}`);
const isOpen = computed({
    get: () => props.modelValue,
    set: (v) => emit('update:modelValue', v),
});

watch(() => props.modelValue, (val) => {
    if (val) emit('open');
    else emit('close');
});

const moleculeClasses = computed(() =>
    mergeClasses(
        [
            'drawer',
            props.side === 'end' && 'drawer-end',
            props.side === 'top' && 'drawer-top',
            props.modelValue && 'drawer-open',
            props.overlayOnly && 'drawer-overlay-only',
            props.portal && 'drawer-portal',
            props.contained && 'drawer-contained',
            props.class,
        ].filter(Boolean),
        getCustomUtilityClasses(props)
    )
);
const attrs = computed(() => getCommonAttrs(props));

const sidebarClasses = computed(() =>
    mergeClasses([
        'drawer-side',
        props.overlayOnly && 'z-[80]',
        props.side === 'top' ? 'drawer-side-top' : props.width,
    ])
);

const panelClasses = computed(() =>
    mergeClasses([
        'drawer-panel flex flex-col overflow-hidden',
        props.side === 'top'
            ? 'drawer-panel-top h-auto max-h-[min(86dvh,40rem)] w-full bg-transparent shadow-none'
            : `h-full min-h-full max-h-dvh bg-base-100 shadow-xl ${props.width}`,
    ])
);

function closeFromOverlay() {
    if (props.closeOnOverlay) {
        isOpen.value = false;
    }
}
</script>

<template>
    <Teleport to="body" :disabled="!portal">
        <div
            v-if="!overlayOnly || modelValue"
            :class="moleculeClasses"
            v-bind="attrs"
            v-on="$attrs"
        >
            <input
                :id="drawerId"
                type="checkbox"
                class="drawer-toggle"
                :checked="isOpen"
                @change="isOpen = !isOpen"
                style="display: none"
            />
            <slot name="toggle" />
            <div v-if="!overlayOnly" class="drawer-content">
                <slot />
            </div>
            <div v-else class="drawer-content pointer-events-none !min-h-0 !h-0 overflow-hidden" aria-hidden="true" />
            <div :class="sidebarClasses">
                <label
                    v-if="overlay"
                    :for="drawerId"
                    class="drawer-overlay"
                    tabindex="-1"
                    @click="closeFromOverlay"
                />
                <div :class="panelClasses">
                    <slot name="sidebar" />
                </div>
            </div>
        </div>
    </Teleport>
</template>

<style scoped>
.drawer-portal.drawer-overlay-only {
    position: fixed;
    inset: 0;
    z-index: 80;
    width: 100%;
    height: 100%;
    pointer-events: none;
}

.drawer-portal.drawer-overlay-only.drawer-open {
    pointer-events: auto;
}

.drawer-portal.drawer-overlay-only :deep(.drawer-side) {
    pointer-events: auto;
}

.drawer-panel {
    position: relative;
    z-index: 1;
}

.drawer-contained.drawer-overlay-only {
    position: absolute;
    inset: 0;
    z-index: 30;
    width: 100%;
    height: 100%;
    pointer-events: none;
}

.drawer-contained.drawer-overlay-only.drawer-open {
    pointer-events: auto;
}

.drawer-top :deep(.drawer-side),
.drawer-side-top {
    place-items: start stretch;
    height: 100%;
}

/* DaisyUI, dès lg, passe un drawer ouvert en panneau sticky de largeur auto. */
.drawer-overlay-only.drawer-top > :deep(.drawer-side),
.drawer-overlay-only > .drawer-side-top {
    position: fixed;
    inset: 0;
    display: grid;
    width: 100%;
    height: 100%;
    grid-template-columns: minmax(0, 1fr);
}

.drawer-portal.drawer-overlay-only.drawer-top > :deep(.drawer-side),
.drawer-contained.drawer-overlay-only > :deep(.drawer-side) {
    position: absolute;
    inset: 0;
    width: 100%;
}

.drawer-top :deep(.drawer-side > :not(.drawer-overlay)) {
    translate: 0 -100%;
}

.drawer-top.drawer-open :deep(.drawer-side > :not(.drawer-overlay)) {
    translate: 0 0;
}

.drawer-top :deep(.drawer-panel-top) {
    width: 100%;
    max-width: none;
}

.drawer-top :deep(.drawer-overlay) {
    background: color-mix(in oklab, var(--color-base-300) 42%, transparent);
}

.drawer-contained :deep(.drawer-side) {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
}
</style>
