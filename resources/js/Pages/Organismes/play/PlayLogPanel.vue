<script setup>
/**
 * PlayLogPanel — Journal de table façon chat, épinglable à droite.
 *
 * @description
 * Visible dès qu’un compte est connecté. Journal personnel ou de scénario,
 * saisie libre ou commandes `/`, bulles colorées, incarnation, messages privés.
 * Un jet tient sur une ligne : icône, nom, total. Le détail est au survol.
 *
 * @example
 * <PlayLogPanel />
 */
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { usePage } from "@inertiajs/vue3";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import Tooltip from "@/Pages/Atoms/feedback/Tooltip.vue";
import Modal from "@/Pages/Molecules/action/Modal.vue";
import EntityViewTextLink from "@/Pages/Molecules/entity/shared/EntityViewTextLink.vue";
import NpcViewMinimal from "@/Pages/Molecules/entity/npc/NpcViewMinimal.vue";
import MonsterViewMinimal from "@/Pages/Molecules/entity/monster/MonsterViewMinimal.vue";
import { usePlayLogStore } from "@/Composables/store/usePlayLogStore";
import { useDevice } from "@/Composables/layout/useDevice";
import { LAYOUT_FAB_BOTTOM_OFFSET_CLASS } from "@/Composables/layout/viewport-breakpoints";
import { PLAY_LOG_COLOR_KEYS, playLogBubbleClass, playLogSwatchClass } from "@/Utils/play/playLogColors";
import { playLogRollHoverText, playLogRollVisual } from "@/Utils/play/playLogRollVisual";
import { resolveEntityImageUrl } from "@/Utils/entity/entityThumb";

const page = usePage();
const playLog = usePlayLogStore();
const { isMobile } = useDevice();

const draft = ref("");
const threadRef = ref(null);
const inputRef = ref(null);
const menu = ref(null);
const editingId = ref(null);
const editingBody = ref("");
const settingsOpen = ref(false);
const resizing = ref(false);
const speakerMenuOpen = ref(false);
const colorCreatureId = ref(null);

const isLogged = computed(() => Boolean(page.props.auth?.isLogged || page.props.auth?.user));
const currentUserId = computed(() => Number(page.props.auth?.user?.id || 0));

const panelStyle = computed(() => ({
    width: `${playLog.widthRem}rem`,
    maxWidth: "100vw",
}));

const panelClass = computed(() => {
    const top = isMobile.value ? "top-0" : "top-18";
    const bottom = isMobile.value
        ? "bottom-[calc(5.25rem+env(safe-area-inset-bottom,0px))]"
        : "bottom-0";
    return [
        "play-log-panel fixed right-0 z-40 flex max-w-[100vw] flex-col overflow-hidden shadow-xl",
        playLog.pinned ? "play-log-panel--pinned" : "play-log-panel--float",
        top,
        bottom,
    ];
});

const modeLabel = computed(() => {
    if (playLog.mode === "advantage") return "Avantage";
    if (playLog.mode === "disadvantage") return "Désavantage";
    return "Normal";
});

const selectedSpeaker = computed(() => playLog.selectedSpeaker);

const speakerEntity = computed(() => {
    const speaker = selectedSpeaker.value;
    if (!speaker || speaker.kind === "user" || !speaker.entity_id) return null;
    return {
        id: speaker.entity_id,
        name: speaker.name,
        creature_name: speaker.creature_name || speaker.name,
        image: speaker.image,
        creature: { name: speaker.name, image: speaker.image },
    };
});

const selectedSpeakerImage = computed(() => imageUrl(selectedSpeaker.value?.image));

const colorTargetSpeaker = computed(() => {
    if (!colorCreatureId.value) {
        return playLog.speakers.find((row) => row.key === "self") || null;
    }
    return playLog.speakers.find((row) => Number(row.creature_id) === Number(colorCreatureId.value)) || null;
});

const colorTargetChosen = computed(() => colorTargetSpeaker.value?.chosen_color || null);

/**
 * @param {string|null|undefined} raw
 * @returns {string}
 */
function imageUrl(raw) {
    return resolveEntityImageUrl(raw || "");
}

function closeMenu() {
    menu.value = null;
    speakerMenuOpen.value = false;
}

/**
 * @param {EventTarget|null} target
 * @returns {boolean}
 */
function isTypingTarget(target) {
    if (!(target instanceof HTMLElement)) return false;
    const tag = target.tagName;
    return tag === "INPUT" || tag === "TEXTAREA" || tag === "SELECT" || target.isContentEditable;
}

/**
 * @param {KeyboardEvent} event
 */
function onGlobalKeydown(event) {
    if (!isLogged.value) return;
    if (!event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
    const key = event.key.toLowerCase();
    if (key === "j") {
        event.preventDefault();
        playLog.togglePanel();
        return;
    }
    if (key !== "t" && key !== "r") return;
    const inPlayLog = event.target === inputRef.value;
    if (isTypingTarget(event.target) && !inPlayLog) return;
    event.preventDefault();
    playLog.requestComposerFocus({ prefixRoll: key === "r" });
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

async function focusComposer() {
    await nextTick();
    const el = inputRef.value;
    if (!el) return;
    if (playLog.pendingRollPrefix) {
        const current = draft.value.trimStart();
        if (!/^\/(?:r|roll)\b/i.test(current)) {
            draft.value = `/r ${draft.value}`.trimEnd() + (draft.value ? "" : " ");
            if (!draft.value.endsWith(" ")) draft.value += " ";
        }
        playLog.pendingRollPrefix = false;
    }
    el.focus();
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
 * @param {KeyboardEvent} event
 */
function onComposerKeydown(event) {
    if (event.key === "Enter" && !event.shiftKey) {
        event.preventDefault();
        void submitDraft();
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
 * @param {object} message
 * @returns {{ icon: string, borderColor: string|null }}
 */
function rollVisual(message) {
    return playLogRollVisual(message?.payload);
}

/**
 * @param {object} message
 * @returns {Record<string, string>|undefined}
 */
function rollBorderStyle(message) {
    const color = rollVisual(message).borderColor;
    if (!color) return undefined;
    return { "--color": color };
}

/**
 * @param {object} message
 * @returns {boolean}
 */
function isOwnMessage(message) {
    return Number(message?.user_id) === currentUserId.value;
}

/**
 * @param {MouseEvent} event
 */
function startResize(event) {
    event.preventDefault();
    resizing.value = true;
    window.addEventListener("mousemove", onResizeMove);
    window.addEventListener("mouseup", stopResize);
}

/**
 * @param {MouseEvent} event
 */
function onResizeMove(event) {
    if (!resizing.value) return;
    const rem = (window.innerWidth - event.clientX) / 16;
    playLog.setWidthRem(rem);
}

function stopResize() {
    resizing.value = false;
    window.removeEventListener("mousemove", onResizeMove);
    window.removeEventListener("mouseup", stopResize);
}

/**
 * @param {string|null} color
 */
async function pickColor(color) {
    await playLog.saveColor(color, colorCreatureId.value);
}

/**
 * @param {object} speaker
 */
function selectSpeaker(speaker) {
    playLog.setSpeakerCreatureId(speaker?.creature_id ?? "");
    speakerMenuOpen.value = false;
}

/**
 * @param {object} speaker
 */
function selectColorTarget(speaker) {
    colorCreatureId.value = speaker?.creature_id ? Number(speaker.creature_id) : null;
}

/**
 * Recharge le journal dès qu’un compte est connecté.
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
    window.addEventListener("keydown", onGlobalKeydown);
});

onBeforeUnmount(() => {
    playLog.stopPoll();
    window.removeEventListener("click", closeMenu);
    window.removeEventListener("keydown", onGlobalKeydown);
    stopResize();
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

watch(
    () => playLog.focusNonce,
    () => {
        if (playLog.isOpen) void focusComposer();
    },
);

watch(isLogged, (logged) => {
    if (!logged) {
        playLog.closePanel();
        playLog.messages = [];
        playLog.scenarios = [];
    }
});

watch(
    () => playLog.scenarioId,
    () => {
        colorCreatureId.value = null;
        speakerMenuOpen.value = false;
    },
);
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
            :style="panelStyle"
            aria-label="Journal de table"
            data-cy="play-log-panel"
        >
            <div class="play-log-panel-bg" aria-hidden="true">
                <div class="play-log-panel-bg-image"></div>
                <div class="play-log-panel-bg-tint"></div>
                <div class="play-log-panel-bg-vignette"></div>
                <div class="play-log-panel-bg-veil"></div>
            </div>
            <div class="play-log-panel-edge border-glass-l-md" aria-hidden="true"></div>
            <button
                type="button"
                class="absolute inset-y-0 left-0 z-20 w-1.5 cursor-ew-resize bg-transparent hover:bg-primary/40"
                aria-label="Redimensionner le journal"
                data-cy="play-log-resize"
                @mousedown="startResize"
            ></button>

            <header class="relative z-10 flex flex-col gap-2 border-glass-b-xs p-2 pl-3">
                <div class="flex items-center gap-1">
                    <h2 class="min-w-0 flex-1 truncate text-sm font-semibold">Journal de table</h2>
                    <Btn
                        variant="ghost"
                        size="xs"
                        square
                        aria-label="Paramètres du journal"
                        data-cy="play-log-settings"
                        @click="settingsOpen = true"
                    >
                        <i class="fa-solid fa-gear" aria-hidden="true"></i>
                    </Btn>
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
                <div class="flex flex-wrap gap-1" role="group" aria-label="Mode de jet">
                    <button
                        type="button"
                        class="badge badge-sm cursor-pointer"
                        :class="playLog.mode === 'normal' ? 'badge-primary' : 'badge-ghost opacity-50'"
                        data-cy="play-log-mode-normal"
                        @click="playLog.setMode('normal')"
                    >
                        Normal
                    </button>
                    <button
                        type="button"
                        class="badge badge-sm cursor-pointer"
                        :class="playLog.mode === 'advantage' ? 'badge-success' : 'badge-ghost opacity-50'"
                        data-cy="play-log-mode-advantage"
                        @click="playLog.setMode('advantage')"
                    >
                        Avantage
                    </button>
                    <button
                        type="button"
                        class="badge badge-sm cursor-pointer"
                        :class="playLog.mode === 'disadvantage' ? 'badge-warning' : 'badge-ghost opacity-50'"
                        data-cy="play-log-mode-disadvantage"
                        @click="playLog.setMode('disadvantage')"
                    >
                        Désavantage
                    </button>
                </div>
            </header>

            <div
                ref="threadRef"
                class="relative z-10 min-h-0 flex-1 space-y-1 overflow-y-auto p-2"
                data-cy="play-log-thread"
            >
                <p v-if="playLog.loading && !playLog.messages.length" class="text-xs text-base-content/60">
                    Chargement…
                </p>
                <p v-else-if="!playLog.messages.length" class="text-xs text-base-content/60">
                    Aucun message. Tapez un texte ou `/r 1d20`.
                </p>
                <div
                    v-for="message in playLog.messages"
                    :key="message.id"
                    class="chat"
                    :class="isOwnMessage(message) ? 'chat-end' : 'chat-start'"
                    @contextmenu="onContextMenu($event, message)"
                >
                    <div class="chat-image avatar">
                        <div class="w-8 rounded-full">
                            <img
                                v-if="imageUrl(message.avatar_url)"
                                :src="imageUrl(message.avatar_url)"
                                :alt="message.display_name || message.author_name"
                            >
                            <div
                                v-else
                                class="flex size-8 items-center justify-center bg-base-300 text-[0.65rem]"
                            >
                                {{ (message.display_name || "?").slice(0, 1) }}
                            </div>
                        </div>
                    </div>
                    <div class="chat-header text-[0.65rem] opacity-70">
                        {{ message.display_name || message.author_name }}
                        <span v-if="message.speaker && message.author_name" class="opacity-70">
                            · {{ message.author_name }}
                        </span>
                        <time class="ml-1">{{ formatTime(message.created_at) }}</time>
                    </div>
                    <div
                        class="chat-bubble text-sm"
                        :class="playLogBubbleClass(message.color)"
                    >
                        <p v-if="message.is_private" class="mb-1 text-[0.65rem] italic opacity-80">
                            Message privé {{ message.private_label }}
                        </p>
                        <div v-if="editingId === message.id" class="space-y-1">
                            <textarea
                                v-model="editingBody"
                                class="textarea textarea-bordered textarea-xs w-full text-base-content"
                                rows="2"
                            ></textarea>
                            <div class="flex gap-1">
                                <Btn size="xs" color="primary" @click="saveEdit">Enregistrer</Btn>
                                <Btn size="xs" variant="ghost" @click="editingId = null">Annuler</Btn>
                            </div>
                        </div>
                        <p v-else-if="message.kind === 'text'" class="whitespace-pre-wrap">
                            {{ message.body }}
                            <span v-if="message.edited_at" class="text-[0.65rem] opacity-70"> (modifié)</span>
                        </p>
                        <div
                            v-else
                            class="play-log-roll-frame rounded-box border-glass-xs px-1.5 py-1"
                            :style="rollBorderStyle(message)"
                        >
                            <Tooltip
                                :content="playLogRollHoverText(message)"
                                placement="left"
                                class="w-full"
                            >
                                <div class="flex min-w-0 items-center gap-1.5">
                                    <Icon
                                        :source="rollVisual(message).icon"
                                        size="sm"
                                        alt=""
                                        class="shrink-0"
                                    />
                                    <span class="min-w-0 flex-1 truncate text-xs font-semibold">{{ message.body }}</span>
                                    <span class="shrink-0 text-base font-bold tabular-nums">
                                        {{ message.payload?.health_sign === -1 ? "−" : "" }}{{ message.payload?.total }}
                                    </span>
                                    <span
                                        v-if="message.payload?.death_save"
                                        class="badge badge-xs"
                                        :class="message.payload.death_success ? 'badge-success' : 'badge-error'"
                                    >
                                        {{ message.payload.death_success ? "Vie" : "Mort" }}
                                    </span>
                                    <span v-else-if="message.payload?.critical" class="badge badge-success badge-xs">Critique</span>
                                    <span v-else-if="message.payload?.failure" class="badge badge-error badge-xs">Échec</span>
                                    <span v-else-if="modeBadge(message)" class="badge badge-xs">{{ modeBadge(message) }}</span>
                                </div>
                            </Tooltip>
                        </div>
                    </div>
                </div>
            </div>

            <p v-if="playLog.error" class="relative z-10 px-2 text-xs text-error">{{ playLog.error }}</p>

            <form class="relative z-10 border-glass-t-xs p-2" @submit.prevent="submitDraft">
                <label class="sr-only" for="play-log-input">Message ou jet</label>
                <div class="flex items-end gap-1">
                    <textarea
                        id="play-log-input"
                        ref="inputRef"
                        v-model="draft"
                        class="textarea textarea-bordered min-h-20 min-w-0 flex-1 resize-y text-sm"
                        maxlength="2000"
                        rows="3"
                        :placeholder="`Message ou /r 1d20 (${modeLabel})`"
                        data-cy="play-log-input"
                        @keydown="onComposerKeydown"
                    ></textarea>
                    <Btn
                        type="submit"
                        size="xs"
                        square
                        color="primary"
                        :disabled="playLog.sending"
                        aria-label="Envoyer"
                        data-cy="play-log-send"
                    >
                        <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                    </Btn>
                </div>
                <label class="mt-2 flex flex-col gap-1 text-[0.7rem] text-base-content/70">
                    Publier en tant que
                    <div class="relative flex items-center gap-2" @click.stop>
                        <button
                            type="button"
                            class="flex min-w-0 flex-1 items-center gap-2 rounded-box border-glass-xs bg-base-200/30 px-2 py-1 text-left text-xs"
                            data-cy="play-log-speaker"
                            :aria-expanded="speakerMenuOpen"
                            aria-haspopup="listbox"
                            @click="speakerMenuOpen = !speakerMenuOpen"
                        >
                            <img
                                v-if="selectedSpeakerImage"
                                :src="selectedSpeakerImage"
                                :alt="selectedSpeaker?.name || ''"
                                class="size-6 rounded-full object-cover"
                            >
                            <span
                                v-else
                                class="flex size-6 items-center justify-center rounded-full bg-base-300 text-[0.65rem]"
                            >
                                {{ (selectedSpeaker?.name || "?").slice(0, 1) }}
                            </span>
                            <span class="min-w-0 flex-1 truncate">{{ selectedSpeaker?.name || "Vous" }}</span>
                            <i class="fa-solid fa-chevron-down text-[0.6rem] opacity-70" aria-hidden="true"></i>
                        </button>
                        <ul
                            v-if="speakerMenuOpen"
                            class="absolute bottom-full z-20 mb-1 max-h-48 w-full overflow-y-auto rounded-box border-glass-sm bg-base-200/80 p-1 shadow-lg backdrop-blur-md"
                            role="listbox"
                            data-cy="play-log-speaker-list"
                        >
                            <li v-for="speaker in playLog.speakers" :key="speaker.key">
                                <button
                                    type="button"
                                    class="flex w-full items-center gap-2 rounded-box px-2 py-1 text-left text-xs hover:bg-base-300/40"
                                    :aria-selected="Number(speaker.creature_id || 0) === Number(playLog.speakerCreatureId || 0)"
                                    @click="selectSpeaker(speaker)"
                                >
                                    <img
                                        v-if="imageUrl(speaker.image)"
                                        :src="imageUrl(speaker.image)"
                                        :alt="speaker.name"
                                        class="size-6 rounded-full object-cover"
                                    >
                                    <span
                                        v-else
                                        class="flex size-6 items-center justify-center rounded-full bg-base-300 text-[0.65rem]"
                                    >
                                        {{ (speaker.name || "?").slice(0, 1) }}
                                    </span>
                                    <span class="min-w-0 flex-1 truncate">{{ speaker.name }}</span>
                                </button>
                            </li>
                        </ul>
                        <EntityViewTextLink
                            v-if="speakerEntity && selectedSpeaker?.kind === 'npc'"
                            :entity="speakerEntity"
                            entity-prop="npc"
                            :minimal-component="NpcViewMinimal"
                            fallback-icon="fa-solid fa-user"
                            compact
                        />
                        <EntityViewTextLink
                            v-else-if="speakerEntity && selectedSpeaker?.kind === 'monster'"
                            :entity="speakerEntity"
                            entity-prop="monster"
                            :minimal-component="MonsterViewMinimal"
                            fallback-icon="fa-solid fa-dragon"
                            compact
                        />
                    </div>
                </label>
            </form>
        </aside>

        <Modal :open="settingsOpen" size="md" close-on-esc @close="settingsOpen = false">
            <template #header>
                <h3 class="text-lg font-bold">Paramètres du journal</h3>
            </template>
            <div class="space-y-4">
                <label class="flex flex-col gap-1 text-sm">
                    Journal
                    <select
                        class="select select-bordered select-sm w-full"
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
                <div>
                    <p class="mb-2 text-sm">Couleur des bulles de ce journal</p>
                    <div class="mb-2 flex flex-wrap gap-1" data-cy="play-log-color-targets">
                        <button
                            v-for="speaker in playLog.speakers"
                            :key="`color-${speaker.key}`"
                            type="button"
                            class="flex items-center gap-1 rounded-box border-glass-xs px-1.5 py-1 text-xs"
                            :class="Number(speaker.creature_id || 0) === Number(colorCreatureId || 0) ? 'ring-1 ring-primary' : ''"
                            @click="selectColorTarget(speaker)"
                        >
                            <img
                                v-if="imageUrl(speaker.image)"
                                :src="imageUrl(speaker.image)"
                                :alt="speaker.name"
                                class="size-5 rounded-full object-cover"
                            >
                            <span class="max-w-24 truncate">{{ speaker.name }}</span>
                            <span
                                class="size-3 rounded-full"
                                :class="playLogSwatchClass(speaker.color)"
                            ></span>
                        </button>
                    </div>
                    <div class="flex flex-wrap gap-1" data-cy="play-log-colors">
                        <button
                            v-for="key in PLAY_LOG_COLOR_KEYS"
                            :key="key"
                            type="button"
                            class="size-6 rounded-full border border-base-300"
                            :class="[
                                playLogSwatchClass(key),
                                colorTargetChosen === key ? 'ring-2 ring-primary' : '',
                            ]"
                            :aria-label="`Couleur ${key}`"
                            :aria-pressed="colorTargetChosen === key"
                            @click="pickColor(key)"
                        ></button>
                    </div>
                    <Btn class="mt-2" size="xs" variant="ghost" @click="pickColor(null)">
                        Couleur par défaut
                    </Btn>
                </div>
                <div>
                    <p class="mb-1 text-sm font-semibold">Raccourcis</p>
                    <ul class="list-disc pl-5 text-xs text-base-content/80">
                        <li>Alt+J : ouvrir ou fermer le journal</li>
                        <li>Alt+T : ouvrir le journal et placer le curseur dans la saisie</li>
                        <li>Alt+R : même chose, avec `/r ` déjà écrit</li>
                    </ul>
                </div>
                <div>
                    <p class="mb-1 text-sm font-semibold">Commandes</p>
                    <ul class="list-disc pl-5 text-xs text-base-content/80">
                        <li>`/r 1d20+5` ou `/roll` : lancer les dés</li>
                        <li>`/r 1d20 -a` ou `-d` / `-b` : avantage ou désavantage, prioritaire sur les badges</li>
                        <li>`/r 1d20 -mp @Nom` : jet privé à un membre</li>
                        <li>`/r 1d20 -mj` : jet privé au meneur</li>
                        <li>`/mp @Nom message` : message privé à un membre du scénario</li>
                        <li>`/mj message` : message privé au meneur</li>
                    </ul>
                </div>
            </div>
            <template #actions>
                <Btn variant="ghost" @click="settingsOpen = false">Fermer</Btn>
            </template>
        </Modal>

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
            <template v-if="menu.message.kind === 'roll' && menu.message.can_reroll">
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

<style scoped>
.play-log-panel :deep(.chat-bubble.play-log-bubble) {
    background-color: transparent;
}

.play-log-roll-frame.border-glass-xs {
    background: transparent;
}

.play-log-panel-bg {
    position: absolute;
    inset: 0;
    z-index: 0;
    overflow: hidden;
    pointer-events: none;
    background-color: var(--color-stone-900);
    filter: blur(24px) brightness(0.5);
}

.play-log-panel-bg-image {
    position: absolute;
    inset: -8%;
    background-image: url("/storage/images/backgrounds/bg_launcher.min.webp"), url("/storage/images/backgrounds/bg_launcher.min.png");
    background-size: cover;
    background-position: right center;
    background-repeat: no-repeat;
    opacity: 0.8;
    transform: scale(1.06);
}

.play-log-panel-bg-tint,
.play-log-panel-bg-vignette,
.play-log-panel-bg-veil {
    position: absolute;
    inset: 0;
}

.play-log-panel-bg-tint {
    background-image: linear-gradient(
        195deg,
        var(--color-primary-400) 0%,
        var(--color-primary-500) 3%,
        var(--color-primary-600) 10%,
        var(--color-primary-700) 25%,
        var(--color-primary-800) 40%,
        var(--color-primary-900) 62%,
        var(--color-primary-950) 100%
    );
    opacity: 0.2;
}

.play-log-panel-bg-vignette {
    opacity: 0.2;
    background: radial-gradient(circle, rgba(0, 0, 0, 0) 0%, rgba(0, 0, 0, 0) 60%, var(--color-primary-900) 100%);
}

.play-log-panel--pinned .play-log-panel-bg-veil {
    background: color-mix(in oklch, var(--color-base-200) 28%, transparent);
}

.play-log-panel--float {
    backdrop-filter: blur(18px);
}

.play-log-panel--float .play-log-panel-bg {
    opacity: 0.72;
}

.play-log-panel--float .play-log-panel-bg-veil {
    background: color-mix(in oklch, var(--color-base-200) 12%, transparent);
}

.play-log-panel-edge {
    position: absolute !important;
    inset: 0 auto 0 0 !important;
    z-index: 15;
    width: 0.75rem;
    pointer-events: none;
}

.play-log-panel-edge::before {
    z-index: 1;
}
</style>
