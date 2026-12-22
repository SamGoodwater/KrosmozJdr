<script setup>
/**
 * PlayLogPanel — Journal de table façon chat, épinglable à droite.
 *
 * @description
 * Visible dès qu’un compte est connecté. Journal personnel ou de scénario,
 * saisie libre ou `/r`, avantage, clic droit, interrogation toutes les 3 s.
 *
 * @example
 * <PlayLogPanel />
 */
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { usePage } from "@inertiajs/vue3";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import { usePlayLogStore } from "@/Composables/store/usePlayLogStore";
import { useDevice } from "@/Composables/layout/useDevice";
import { LAYOUT_FAB_BOTTOM_OFFSET_CLASS } from "@/Composables/layout/viewport-breakpoints";

const page = usePage();
const playLog = usePlayLogStore();
const { isMobile } = useDevice();

const draft = ref("");
const threadRef = ref(null);
const menu = ref(null);
const editingId = ref(null);
const editingBody = ref("");

const isLogged = computed(() => Boolean(page.props.auth?.isLogged || page.props.auth?.user));

const panelClass = computed(() => {
    const top = isMobile.value ? "top-0" : "top-18";
    const bottom = isMobile.value
        ? "bottom-[calc(5.25rem+env(safe-area-inset-bottom,0px))]"
        : "bottom-0";
    return [
        "play-log-panel fixed right-0 z-40 flex w-80 max-w-[100vw] flex-col border-l border-base-300 bg-base-200/95 shadow-xl backdrop-blur",
        top,
        bottom,
    ];
});

const modeLabel = computed(() => {
    if (playLog.mode === "advantage") return "Avantage";
    if (playLog.mode === "disadvantage") return "Désavantage";
    return "Normal";
});

function closeMenu() {
    menu.value = null;
}

/**
 * @param {MouseEvent} event
 * @param {object} message
 */
function onContextMenu(event, message) {
    event.preventDefault();
    menu.value = {
        x: event.clientX,
        y: event.clientY,
        message,
    };
}

async function scrollToEnd() {
    await nextTick();
    const el = threadRef.value;
    if (el) el.scrollTop = el.scrollHeight;
}

async function submitDraft() {
    const body = draft.value.trim();
    if (!body || playLog.sending) return;
    try {
        await playLog.send(body);
        draft.value = "";
        await scrollToEnd();
    } catch {
        /* erreur déjà dans le store */
    }
}

/**
 * @param {object} message
 */
function startEdit(message) {
    if (!message?.can_edit) return;
    editingId.value = message.id;
    editingBody.value = message.body;
    closeMenu();
}

async function saveEdit() {
    if (!editingId.value) return;
    await playLog.editMessage(editingId.value, editingBody.value);
    editingId.value = null;
    editingBody.value = "";
}

/**
 * @param {object} message
 * @param {string} mode
 */
async function rerollMessage(message, mode) {
    closeMenu();
    await playLog.reroll(message.id, mode);
    await scrollToEnd();
}

/**
 * @param {string} iso
 * @returns {string}
 */
function formatTime(iso) {
    if (!iso) return "";
    const date = new Date(iso);
    if (Number.isNaN(date.getTime())) return "";
    return date.toLocaleTimeString("fr-FR", { hour: "2-digit", minute: "2-digit" });
}

/**
 * @param {object} message
 * @returns {string}
 */
function modeBadge(message) {
    const mode = message?.payload?.mode;
    if (mode === "advantage") return "Avantage";
    if (mode === "disadvantage") return "Désavantage";
    return "";
}

/**
 * Recharge le journal dès qu’un compte est connecté.
 * Le layout Main persiste après le login Inertia : `onMounted` ne se relance pas.
 */
function syncPlayLogSession() {
    if (!isLogged.value) {
        playLog.stopPoll();
        playLog.messages = [];
        playLog.scenarios = [];
        return;
    }
    if (playLog.isOpen) {
        void playLog.refresh();
        playLog.startPoll();
        return;
    }
    playLog.stopPoll();
    void playLog.refresh({ scenariosOnly: true });
}

onMounted(() => {
    window.addEventListener("click", closeMenu);
});

onBeforeUnmount(() => {
    playLog.stopPoll();
    window.removeEventListener("click", closeMenu);
});

watch(
    () => playLog.messages.length,
    () => {
        void scrollToEnd();
    },
);

watch(
    [isLogged, () => playLog.isOpen],
    () => {
        syncPlayLogSession();
    },
    { immediate: true },
);

watch(isLogged, (logged) => {
    if (!logged) {
        playLog.closePanel();
        playLog.messages = [];
        playLog.scenarios = [];
    }
});
</script>

<template>
    <div v-if="isLogged">
        <button
            v-if="!playLog.isOpen"
            type="button"
            class="fixed right-3 z-40 flex size-11 items-center justify-center rounded-full border border-base-300 bg-base-200/90 text-base-content shadow-lg md:hidden"
            :class="LAYOUT_FAB_BOTTOM_OFFSET_CLASS"
            aria-label="Ouvrir le journal de table"
            data-cy="play-log-fab"
            @click="playLog.openPanel()"
        >
            <i class="fa-solid fa-dice-d20" aria-hidden="true"></i>
        </button>

        <aside
            v-if="playLog.isOpen"
            :class="panelClass"
            aria-label="Journal de table"
            data-cy="play-log-panel"
        >
            <header class="flex flex-col gap-2 border-b border-base-300 p-2">
                <div class="flex items-center gap-1">
                    <h2 class="min-w-0 flex-1 truncate text-sm font-semibold">Journal de table</h2>
                    <Btn
                        variant="ghost"
                        size="xs"
                        square
                        :aria-pressed="playLog.pinned"
                        :aria-label="playLog.pinned ? 'Désépingler le journal' : 'Épingler le journal'"
                        data-cy="play-log-pin"
                        @click="playLog.togglePinned()"
                    >
                        <i
                            class="fa-solid"
                            :class="playLog.pinned ? 'fa-thumbtack' : 'fa-thumbtack opacity-50'"
                            aria-hidden="true"
                        ></i>
                    </Btn>
                    <Btn
                        variant="ghost"
                        size="xs"
                        square
                        aria-label="Fermer le journal"
                        data-cy="play-log-close"
                        @click="playLog.closePanel()"
                    >
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </Btn>
                </div>
                <label class="flex flex-col gap-1 text-[0.7rem] uppercase tracking-wide text-base-content/60">
                    Journal
                    <select
                        class="select select-bordered select-xs w-full"
                        data-cy="play-log-scenario"
                        :value="playLog.scenarioId ?? ''"
                        @change="playLog.setScenarioId($event.target.value)"
                    >
                        <option value="">Journal personnel</option>
                        <option
                            v-for="scenario in playLog.scenarios"
                            :key="scenario.id"
                            :value="scenario.id"
                        >
                            {{ scenario.name }}
                        </option>
                    </select>
                </label>
                <div class="flex gap-1" role="group" aria-label="Mode de jet">
                    <Btn
                        size="xs"
                        :variant="playLog.mode === 'normal' ? '' : 'ghost'"
                        :color="playLog.mode === 'normal' ? 'primary' : 'neutral'"
                        data-cy="play-log-mode-normal"
                        @click="playLog.setMode('normal')"
                    >
                        Normal
                    </Btn>
                    <Btn
                        size="xs"
                        :variant="playLog.mode === 'advantage' ? '' : 'ghost'"
                        :color="playLog.mode === 'advantage' ? 'success' : 'neutral'"
                        data-cy="play-log-mode-advantage"
                        @click="playLog.setMode('advantage')"
                    >
                        Avantage
                    </Btn>
                    <Btn
                        size="xs"
                        :variant="playLog.mode === 'disadvantage' ? '' : 'ghost'"
                        :color="playLog.mode === 'disadvantage' ? 'warning' : 'neutral'"
                        data-cy="play-log-mode-disadvantage"
                        @click="playLog.setMode('disadvantage')"
                    >
                        Désavantage
                    </Btn>
                </div>
            </header>

            <div
                ref="threadRef"
                class="min-h-0 flex-1 space-y-2 overflow-y-auto p-2"
                data-cy="play-log-thread"
            >
                <p v-if="playLog.loading && !playLog.messages.length" class="text-xs text-base-content/60">
                    Chargement…
                </p>
                <p v-else-if="!playLog.messages.length" class="text-xs text-base-content/60">
                    Aucun message. Tapez un texte ou `/r 1d20`.
                </p>
                <article
                    v-for="message in playLog.messages"
                    :key="message.id"
                    class="rounded-box border border-base-300/70 bg-base-100/50 p-2"
                    @contextmenu="onContextMenu($event, message)"
                >
                    <header class="mb-1 flex items-baseline justify-between gap-2 text-[0.65rem] text-base-content/60">
                        <span class="truncate font-semibold text-base-content/80">{{ message.author_name }}</span>
                        <time>{{ formatTime(message.created_at) }}</time>
                    </header>
                    <div v-if="editingId === message.id" class="space-y-1">
                        <textarea
                            v-model="editingBody"
                            class="textarea textarea-bordered textarea-xs w-full"
                            rows="2"
                        ></textarea>
                        <div class="flex gap-1">
                            <Btn size="xs" color="primary" @click="saveEdit">Enregistrer</Btn>
                            <Btn size="xs" variant="ghost" @click="editingId = null">Annuler</Btn>
                        </div>
                    </div>
                    <p v-else-if="message.kind === 'text'" class="whitespace-pre-wrap text-sm">
                        {{ message.body }}
                        <span v-if="message.edited_at" class="text-[0.65rem] text-base-content/50"> (modifié)</span>
                    </p>
                    <div v-else class="space-y-1">
                        <p class="text-xs font-semibold">{{ message.body }}</p>
                        <p class="text-[0.7rem] text-base-content/70">
                            {{ message.payload?.formula }}
                            <span v-if="modeBadge(message)" class="badge badge-xs ml-1">{{ modeBadge(message) }}</span>
                        </p>
                        <p class="text-[0.7rem] text-base-content/60">{{ message.payload?.detail }}</p>
                        <p
                            v-if="message.payload?.mode !== 'normal' && message.payload?.rolls?.length === 2"
                            class="text-[0.65rem] text-base-content/50"
                        >
                            {{ message.payload.rolls[0].total }} / {{ message.payload.rolls[1].total }}
                            · gardé {{ message.payload.total }}
                        </p>
                        <p class="text-lg font-bold tabular-nums">
                            {{ message.payload?.total }}
                            <span v-if="message.payload?.critical" class="badge badge-success badge-xs ml-1">Critique</span>
                            <span v-else-if="message.payload?.failure" class="badge badge-error badge-xs ml-1">Échec</span>
                            <span
                                v-else-if="message.payload?.death_save"
                                class="badge badge-xs ml-1"
                                :class="message.payload.death_success ? 'badge-success' : 'badge-error'"
                            >
                                {{ message.payload.death_success ? "Réussi" : "Raté" }}
                            </span>
                        </p>
                    </div>
                </article>
            </div>

            <p v-if="playLog.error" class="px-2 text-xs text-error">{{ playLog.error }}</p>

            <form class="border-t border-base-300 p-2" @submit.prevent="submitDraft">
                <label class="sr-only" for="play-log-input">Message ou jet</label>
                <div class="flex gap-1">
                    <input
                        id="play-log-input"
                        v-model="draft"
                        class="input input-bordered input-sm min-w-0 flex-1"
                        type="text"
                        maxlength="2000"
                        :placeholder="`Message ou /r 1d20 (${modeLabel})`"
                        data-cy="play-log-input"
                        autocomplete="off"
                    >
                    <Btn
                        type="submit"
                        size="sm"
                        color="primary"
                        :disabled="playLog.sending"
                        data-cy="play-log-send"
                    >
                        Envoyer
                    </Btn>
                </div>
            </form>
        </aside>

        <ul
            v-if="menu"
            class="menu fixed z-50 min-w-44 rounded-box border border-base-300 bg-base-100 p-1 shadow-lg"
            :style="{ left: `${menu.x}px`, top: `${menu.y}px` }"
            data-cy="play-log-menu"
            @click.stop
        >
            <li v-if="menu.message.kind === 'text' && menu.message.can_edit">
                <button type="button" @click="startEdit(menu.message)">Modifier</button>
            </li>
            <template v-if="menu.message.kind === 'roll'">
                <li>
                    <button type="button" @click="rerollMessage(menu.message, 'normal')">Relancer en normal</button>
                </li>
                <li>
                    <button type="button" @click="rerollMessage(menu.message, 'advantage')">Relancer avec avantage</button>
                </li>
                <li>
                    <button type="button" @click="rerollMessage(menu.message, 'disadvantage')">Relancer avec désavantage</button>
                </li>
            </template>
        </ul>
    </div>
</template>
