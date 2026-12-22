<script setup>
/**
 * CreatureActionHistoryModal — Historique persisté d’une créature.
 *
 * @description
 * Liste les actions notables, plus récentes d’abord. Les onglets filtrent
 * Effets, Séance et Fiche. Recharge à l’ouverture et après une action.
 *
 * @props {boolean} open
 * @props {number|string|null} creatureId
 *
 * @example
 * <CreatureActionHistoryModal :open="open" :creature-id="12" @close="open = false" />
 */
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import Modal from "@/Pages/Molecules/action/Modal.vue";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import { ACTION_LOGS_EVENT, fetchCreatureActionLogs } from "@/Utils/entity/creatureActionLog";
import { TEMPORARY_EFFECTS_EVENT } from "@/Utils/entity/creatureTemporaryEffects";

const props = defineProps({
    open: { type: Boolean, default: false },
    creatureId: { type: [Number, String], default: null },
});

const emit = defineEmits(["close"]);

const filter = ref("all");
const logs = ref([]);
const page = ref(1);
const lastPage = ref(1);
const loading = ref(false);
const error = ref("");

const canLoadMore = computed(() => page.value < lastPage.value);

/**
 * @param {string} value
 * @returns {string}
 */
function formatTime(value) {
    if (!value) return "";
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return "";
    return date.toLocaleString("fr-FR", {
        day: "2-digit",
        month: "2-digit",
        hour: "2-digit",
        minute: "2-digit",
    });
}

/**
 * @param {object} log
 * @returns {string}
 */
function detailText(log) {
    const payload = log?.payload && typeof log.payload === "object" ? log.payload : {};
    const bits = [];
    if (payload.formula) bits.push(String(payload.formula));
    if (payload.immediate_heal) bits.push(`soin ${payload.immediate_heal}`);
    if (payload.duration) bits.push(String(payload.duration));
    if (log?.actor_name) bits.push(String(log.actor_name));
    return bits.join(" · ");
}

/**
 * @param {boolean} [append]
 */
async function load(append = false) {
    const id = Number(props.creatureId);
    if (!Number.isFinite(id) || id <= 0) {
        logs.value = [];
        return;
    }
    loading.value = true;
    error.value = "";
    const nextPage = append ? page.value + 1 : 1;
    try {
        const result = await fetchCreatureActionLogs(id, { filter: filter.value, page: nextPage });
        logs.value = append ? [...logs.value, ...result.logs] : result.logs;
        page.value = Number(result.meta?.current_page) || nextPage;
        lastPage.value = Number(result.meta?.last_page) || 1;
    } catch {
        error.value = "Impossible de charger l’historique.";
        if (!append) logs.value = [];
    } finally {
        loading.value = false;
    }
}

/**
 * @param {string} next
 */
function setFilter(next) {
    if (filter.value === next) return;
    filter.value = next;
    void load(false);
}

/**
 * @param {CustomEvent} event
 */
function onSheetChanged(event) {
    if (!props.open) return;
    const changedId = Number(event?.detail?.creatureId);
    const currentId = Number(props.creatureId);
    if (changedId && currentId && changedId !== currentId) return;
    void load(false);
}

watch(
    () => [props.open, props.creatureId],
    ([open]) => {
        if (open) void load(false);
    },
);

onMounted(() => {
    window.addEventListener(ACTION_LOGS_EVENT, onSheetChanged);
    window.addEventListener(TEMPORARY_EFFECTS_EVENT, onSheetChanged);
});
onBeforeUnmount(() => {
    window.removeEventListener(ACTION_LOGS_EVENT, onSheetChanged);
    window.removeEventListener(TEMPORARY_EFFECTS_EVENT, onSheetChanged);
});
</script>

<template>
    <Modal
        :open="open"
        size="lg"
        variant="glass"
        close-on-esc
        close-on-outside-click
        @close="emit('close')"
    >
        <template #header>
            <h3 class="text-lg font-bold">Historique</h3>
        </template>

        <div class="tabs tabs-boxed tabs-sm mb-3 w-fit" role="tablist" aria-label="Filtrer l’historique">
            <button
                type="button"
                role="tab"
                class="tab"
                :class="filter === 'all' ? 'tab-active' : ''"
                :aria-selected="filter === 'all'"
                @click="setFilter('all')"
            >
                Tout
            </button>
            <button
                type="button"
                role="tab"
                class="tab"
                :class="filter === 'effects' ? 'tab-active' : ''"
                :aria-selected="filter === 'effects'"
                @click="setFilter('effects')"
            >
                Effets
            </button>
            <button
                type="button"
                role="tab"
                class="tab"
                :class="filter === 'session' ? 'tab-active' : ''"
                :aria-selected="filter === 'session'"
                @click="setFilter('session')"
            >
                Séance
            </button>
            <button
                type="button"
                role="tab"
                class="tab"
                :class="filter === 'sheet' ? 'tab-active' : ''"
                :aria-selected="filter === 'sheet'"
                @click="setFilter('sheet')"
            >
                Fiche
            </button>
        </div>

        <p v-if="error" class="text-sm text-error">{{ error }}</p>
        <p v-else-if="loading && logs.length === 0" class="text-sm opacity-70">Chargement…</p>
        <p v-else-if="logs.length === 0" class="text-sm opacity-70">Aucune action pour l’instant.</p>
        <ul v-else class="max-h-96 space-y-2 overflow-y-auto pr-1">
            <li
                v-for="log in logs"
                :key="log.id"
                class="rounded-box border border-base-300/60 bg-base-200/40 px-3 py-2"
            >
                <div class="flex items-baseline justify-between gap-2">
                    <p class="text-sm">{{ log.summary }}</p>
                    <time class="shrink-0 text-xs opacity-60" :datetime="log.created_at">{{ formatTime(log.created_at) }}</time>
                </div>
                <p v-if="detailText(log)" class="mt-1 text-xs opacity-70">{{ detailText(log) }}</p>
            </li>
        </ul>

        <template #actions>
            <Btn
                v-if="canLoadMore"
                variant="ghost"
                size="sm"
                :disabled="loading"
                @click="load(true)"
            >
                Plus ancien
            </Btn>
            <Btn variant="ghost" size="sm" @click="emit('close')">Fermer</Btn>
        </template>
    </Modal>
</template>
