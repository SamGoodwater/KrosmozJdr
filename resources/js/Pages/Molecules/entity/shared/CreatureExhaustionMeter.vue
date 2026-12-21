<script setup>
/**
 * CreatureExhaustionMeter — Niveau d’épuisement et malus au survol.
 *
 * @description
 * Affiche le cran actuel sur 6. Clic gauche −1, clic droit +1.
 * Au survol, un panneau liste les six malus, centré sous la case
 * ou au-dessus s’il manque de place. Il ne recouvre pas le bloc,
 * pour pouvoir encore changer le niveau. Les malus hors cran restent
 * visibles, en grisé.
 *
 * @props {number} level
 * @props {boolean} [canEdit]
 *
 * @example
 * <CreatureExhaustionMeter :level="2" can-edit @nudge="onNudge" />
 */
import { computed, nextTick, onBeforeUnmount, ref } from "vue";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import { EXHAUSTION_MALUSES, exhaustionMalusActive } from "@/Utils/entity/creaturePlaySurvival";

const PANEL_GAP_PX = 8;
const VIEWPORT_PAD_PX = 8;

const props = defineProps({
    level: { type: Number, default: 0 },
    canEdit: { type: Boolean, default: false },
});

const emit = defineEmits(["nudge"]);

const expanded = ref(false);
const rootRef = ref(null);
const panelRef = ref(null);
const panelStyle = ref({ top: "0px", left: "0px", visibility: "hidden" });

const current = computed(() => Math.max(0, Math.min(6, Math.round(Number(props.level) || 0))));

/**
 * Place le panneau centré sous la case, ou au-dessus si le bas manque.
 */
function updatePanelPosition() {
    const root = rootRef.value;
    const panel = panelRef.value;
    if (!root || !panel || typeof window === "undefined") return;

    const trigger = root.getBoundingClientRect();
    const box = panel.getBoundingClientRect();
    const spaceBelow = window.innerHeight - trigger.bottom - VIEWPORT_PAD_PX;
    const spaceAbove = trigger.top - VIEWPORT_PAD_PX;
    const fitsBelow = spaceBelow >= box.height + PANEL_GAP_PX;
    const placeBelow = fitsBelow || spaceBelow >= spaceAbove;

    let top = placeBelow
        ? trigger.bottom + PANEL_GAP_PX
        : trigger.top - box.height - PANEL_GAP_PX;
    top = Math.max(VIEWPORT_PAD_PX, Math.min(top, window.innerHeight - box.height - VIEWPORT_PAD_PX));

    let left = trigger.left + trigger.width / 2 - box.width / 2;
    left = Math.max(VIEWPORT_PAD_PX, Math.min(left, window.innerWidth - box.width - VIEWPORT_PAD_PX));

    panelStyle.value = {
        top: `${Math.round(top)}px`,
        left: `${Math.round(left)}px`,
        visibility: "visible",
    };
}

function bindPositionListeners() {
    window.addEventListener("resize", updatePanelPosition);
    window.addEventListener("scroll", updatePanelPosition, true);
}

function unbindPositionListeners() {
    window.removeEventListener("resize", updatePanelPosition);
    window.removeEventListener("scroll", updatePanelPosition, true);
}

async function openPanel() {
    expanded.value = true;
    panelStyle.value = { top: "0px", left: "0px", visibility: "hidden" };
    await nextTick();
    updatePanelPosition();
    bindPositionListeners();
}

function closePanel() {
    expanded.value = false;
    unbindPositionListeners();
}

onBeforeUnmount(() => {
    unbindPositionListeners();
});

/**
 * @param {MouseEvent} event
 */
function onClick(event) {
    event.preventDefault();
    if (!props.canEdit) return;
    emit("nudge", -1);
}

/**
 * @param {MouseEvent} event
 */
function onContext(event) {
    event.preventDefault();
    event.stopPropagation();
    if (!props.canEdit) return;
    emit("nudge", 1);
}

/**
 * @param {KeyboardEvent} event
 */
function onKey(event) {
    if (!props.canEdit) return;
    if (event.key === "ArrowUp" || (event.key === "Enter" && event.shiftKey)) {
        event.preventDefault();
        emit("nudge", 1);
        return;
    }
    if (event.key === "ArrowDown") {
        event.preventDefault();
        emit("nudge", -1);
    }
}
</script>

<template>
    <div
        ref="rootRef"
        class="creature-exhaustion relative min-h-[3.75rem]"
        @mouseenter="openPanel"
        @mouseleave="closePanel"
        @focusin="openPanel"
        @focusout="closePanel"
    >
        <button
            type="button"
            class="flex h-full min-h-[3.75rem] w-full flex-col items-center justify-center rounded-box border border-base-300 bg-base-200/35 px-1"
            :aria-label="`Épuisement ${current} sur 6`"
            :aria-expanded="expanded"
            @click="onClick"
            @contextmenu="onContext"
            @keydown="onKey"
        >
            <span class="flex items-center gap-1">
                <Icon source="fa-solid fa-battery-quarter" size="md" aria-hidden="true" />
                <span class="text-lg font-bold leading-none tabular-nums">
                    {{ current }}
                    <span class="text-xs font-semibold text-base-content/70">/ 6</span>
                </span>
            </span>
            <span class="text-[0.6rem] font-semibold uppercase tracking-wide text-base-content/60">Épuisement</span>
        </button>

        <Teleport to="body">
            <div
                v-if="expanded"
                ref="panelRef"
                class="creature-exhaustion-panel fixed z-[1200] w-[16.5rem] rounded-box border border-base-300 bg-base-100 p-2 shadow-xl"
                :style="panelStyle"
                role="region"
                aria-label="Malus d’épuisement"
            >
                <p class="mb-1 text-[0.65rem] font-semibold uppercase tracking-wide text-base-content/60">
                    Épuisement {{ current }} / 6
                </p>
                <ul class="flex flex-col gap-0.5">
                    <li
                        v-for="malus in EXHAUSTION_MALUSES"
                        :key="malus.level"
                        class="rounded px-1.5 py-0.5 text-xs leading-snug"
                        :class="exhaustionMalusActive(current, malus.level)
                            ? 'bg-warning/15 text-base-content'
                            : 'text-base-content/35'"
                    >
                        <span class="font-semibold tabular-nums">{{ malus.level }}</span>
                        — {{ malus.label }}
                    </li>
                </ul>
            </div>
        </Teleport>
    </div>
</template>
