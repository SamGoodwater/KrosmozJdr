<script setup>
/**
 * Modal de séance : dégâts, soins, bouclier et PV temporaires.
 *
 * @description
 * Un champ unique, déjà précédé d’un moins, accepte un nombre ou une formule
 * de dés. Négatif = dégâts (bouclier, puis PV temporaires, puis PV). Positif
 * = soin des PV seulement. Deux icônes basculent le signe. Un − à gauche et
 * un + à droite du champ, ainsi que les raccourcis, s’additionnent. Un
 * interrupteur ignore le bouclier. On peut aussi ajouter du bouclier ou
 * poser des PV temporaires. En bas, « Fixer les valeurs » remplace l’actuel
 * des PV, des PV temporaires ou du bouclier.
 *
 * @props {boolean} open
 * @props {{ life: number, temp: number, shield: number }} currents
 * @props {number|null} maxLife
 * @props {number|string|null} [creatureId]
 *
 * @example
 * <CreaturePlayHealthModal :open="open" :currents="currents" :max-life="12" @apply="onApply" />
 */
import { computed, nextTick, ref, watch } from "vue";
import { usePage } from "@inertiajs/vue3";
import Modal from "@/Pages/Molecules/action/Modal.vue";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import DiceFormulaStrip from "@/Pages/Molecules/data-display/DiceFormulaStrip.vue";
import { usePlayLogStore } from "@/Composables/store/usePlayLogStore";
import {
    adjustHealthField,
    parseSignedHealthFormula,
    resolveSignedHealthAmount,
} from "@/Utils/entity/creaturePlayHealth";

const HEALTH_STEPS = [-20, -10, -5, -1, 1, 5, 10, 20];

const props = defineProps({
    open: { type: Boolean, default: false },
    currents: {
        type: Object,
        default: () => ({ life: 0, temp: 0, shield: 0 }),
    },
    maxLife: { type: [Number, String], default: null },
    creatureId: { type: [Number, String], default: null },
});

const emit = defineEmits(["close", "damage", "heal", "shield", "temp", "set-life", "set-shield", "set-temp"]);

const page = usePage();
const playLog = usePlayLogStore();
const mode = ref("health");
const field = ref("-");
const ignoreShield = ref(false);
const fixValues = ref(false);
const rollResult = ref(null);
const rollHistory = ref([]);
const inputRef = ref(null);
const error = ref("");

const parsed = computed(() => parseSignedHealthFormula(field.value));
const unsignedStats = computed(() => parsed.value.stats);
const isDamage = computed(() => !fixValues.value && parsed.value.sign < 0);
const applyLabel = computed(() => {
    if (fixValues.value) {
        if (mode.value === "shield") return "Fixer le bouclier";
        if (mode.value === "temp") return "Fixer les PV temporaires";
        return "Fixer les PV";
    }
    if (mode.value === "shield") return "Ajouter le bouclier";
    if (mode.value === "temp") return "Poser les PV temporaires";
    return isDamage.value ? "Appliquer les dégâts" : "Appliquer le soin";
});

/**
 * @returns {string}
 */
function currentFixField() {
    if (mode.value === "shield") return String(props.currents?.shield ?? 0);
    if (mode.value === "temp") return String(props.currents?.temp ?? 0);
    return String(props.currents?.life ?? 0);
}

/**
 * @param {'health'|'shield'|'temp'} nextMode
 */
function defaultField(nextMode) {
    if (fixValues.value) return currentFixField();
    return nextMode === "health" ? "-" : "";
}

watch(
    () => props.open,
    async (open) => {
        if (!open) return;
        mode.value = "health";
        field.value = "-";
        ignoreShield.value = false;
        fixValues.value = false;
        rollResult.value = null;
        rollHistory.value = [];
        error.value = "";
        await nextTick();
        inputRef.value?.focus?.();
        inputRef.value?.select?.();
    },
);

watch(field, () => {
    rollResult.value = null;
    error.value = "";
});

watch(fixValues, async (fix) => {
    error.value = "";
    rollResult.value = null;
    field.value = fix ? currentFixField() : defaultField(mode.value);
    await nextTick();
    inputRef.value?.focus?.();
    inputRef.value?.select?.();
});

/**
 * @param {'health'|'shield'|'temp'} next
 */
function setMode(next) {
    mode.value = next;
    error.value = "";
    rollResult.value = null;
    field.value = defaultField(next);
}

/**
 * @param {1|-1} sign
 */
function setSign(sign) {
    const { formula } = parseSignedHealthFormula(field.value.startsWith("-") || field.value.startsWith("+")
        ? field.value
        : `-${field.value}`);
    field.value = `${sign < 0 ? "-" : "+"}${formula}`;
    mode.value = "health";
}

/**
 * @param {number} delta
 */
function nudgeField(delta) {
    field.value = adjustHealthField(field.value, delta, {
        signed: mode.value === "health" && !fixValues.value,
        emptySign: parsed.value.sign,
    });
    nextTick(() => inputRef.value?.focus?.());
}

/**
 * @param {number} step
 * @returns {string}
 */
function stepLabel(step) {
    return step > 0 ? `+${step}` : String(step);
}

/**
 * @returns {boolean}
 */
function canJournalRoll() {
    const creatureId = Number(props.creatureId);
    const logged = Boolean(page.props.auth?.isLogged || page.props.auth?.user);
    return logged && Number.isFinite(creatureId) && creatureId > 0;
}

/**
 * @returns {{ source: string, body: string, key: string, healthSign: 1|-1 }}
 */
function journalMeta() {
    if (mode.value === "shield") {
        return { source: "shield", body: "Bouclier", key: "shield", healthSign: 1 };
    }
    if (mode.value === "temp") {
        return { source: "temp", body: "PV temporaires", key: "temp", healthSign: 1 };
    }
    const parsedField = parseSignedHealthFormula(field.value);
    return {
        source: "health",
        body: parsedField.sign < 0 ? "Dégâts" : "Soin",
        key: "life",
        healthSign: parsedField.sign,
    };
}

/**
 * @param {string} raw
 * @returns {Promise<{ ok: boolean, amount: number, error: string|null }>}
 */
async function resolveAmount(raw) {
    const local = resolveSignedHealthAmount(raw);
    if (!local.ok) {
        return { ok: false, amount: 0, error: local.error };
    }
    const parsedField = parseSignedHealthFormula(raw);
    if (!parsedField.hasDice || !canJournalRoll()) {
        return { ok: true, amount: local.amount, error: null };
    }
    const meta = journalMeta();
    const message = await playLog.rollFromSheet({
        creatureId: props.creatureId,
        source: meta.source,
        key: meta.key,
        body: meta.body,
        formula: parsedField.formula,
        healthSign: meta.healthSign,
        mode: "normal",
    });
    if (!message?.payload || message.payload.total == null) {
        return { ok: false, amount: 0, error: playLog.error || "Jet impossible." };
    }
    const magnitude = Math.max(0, Math.round(Number(message.payload.total) || 0));
    return { ok: true, amount: parsedField.sign * magnitude, error: null };
}

async function simulate() {
    const raw = mode.value === "health" && !fixValues.value ? field.value : shieldOrTempFormula(field.value);
    const resolved = await resolveAmount(raw);
    if (!resolved.ok) {
        error.value = resolved.error || "Formule invalide";
        return;
    }
    rollResult.value = resolved.amount;
    rollHistory.value = [...rollHistory.value, { formula: field.value, value: resolved.amount }];
}

/**
 * @param {unknown} raw
 * @returns {string}
 */
function shieldOrTempFormula(raw) {
    const text = String(raw ?? "").trim();
    if (text.startsWith("-")) {
        return text;
    }
    return `+${text.replace(/^\+/, "")}`;
}

async function apply() {
    error.value = "";
    if (fixValues.value) {
        const resolved = resolveSignedHealthAmount(shieldOrTempFormula(field.value));
        if (!resolved.ok || resolved.amount < 0) {
            error.value = resolved.error || "Indique un montant.";
            return;
        }
        if (mode.value === "shield") emit("set-shield", { amount: resolved.amount });
        else if (mode.value === "temp") emit("set-temp", { amount: resolved.amount });
        else emit("set-life", { amount: resolved.amount });
        emit("close");
        return;
    }

    const raw = mode.value === "health" ? field.value : shieldOrTempFormula(field.value);
    let amount = rollResult.value;
    if (amount == null) {
        const resolved = await resolveAmount(raw);
        if (!resolved.ok) {
            error.value = resolved.error || "Indique un montant.";
            return;
        }
        amount = resolved.amount;
    }

    if (mode.value === "health") {
        if (amount === 0) {
            error.value = "Indique un montant.";
            return;
        }
        if (amount < 0) {
            emit("damage", { amount: Math.abs(amount), ignoreShield: ignoreShield.value });
        } else {
            emit("heal", { amount });
        }
        emit("close");
        return;
    }

    if (amount <= 0) {
        error.value = "Indique un montant.";
        return;
    }
    emit(mode.value, { amount });
    emit("close");
}

/**
 * @param {KeyboardEvent} event
 */
function onFieldKey(event) {
    if (event.key === "Enter") {
        event.preventDefault();
        apply();
    }
}
</script>

<template>
    <Modal
        :open="open"
        size="md"
        variant="glass"
        close-on-esc
        close-on-outside-click
        @close="emit('close')"
    >
        <template #header>
            <h3 class="text-lg font-bold">Santé</h3>
        </template>

        <div class="flex flex-col gap-3">
            <div class="grid grid-cols-3 gap-2 text-center">
                <div class="rounded-box border border-base-300 bg-base-200/40 px-2 py-1.5">
                    <p class="text-[0.65rem] font-semibold uppercase tracking-wide text-base-content/60">PV</p>
                    <p class="text-lg font-bold tabular-nums text-error">
                        {{ currents.life }}<span class="text-sm font-semibold text-base-content/60"> / {{ maxLife ?? "—" }}</span>
                    </p>
                </div>
                <div class="rounded-box border border-base-300 bg-base-200/40 px-2 py-1.5">
                    <p class="text-[0.65rem] font-semibold uppercase tracking-wide text-base-content/60">PV temp.</p>
                    <p class="text-lg font-bold tabular-nums">{{ currents.temp }}</p>
                </div>
                <div class="rounded-box border border-base-300 bg-base-200/40 px-2 py-1.5">
                    <p class="text-[0.65rem] font-semibold uppercase tracking-wide text-base-content/60">Bouclier</p>
                    <p class="text-lg font-bold tabular-nums">{{ currents.shield }}</p>
                </div>
            </div>

            <div class="join w-full">
                <button
                    type="button"
                    class="btn join-item btn-sm flex-1"
                    :class="mode === 'health' ? 'btn-primary' : 'btn-ghost'"
                    @click="setMode('health')"
                >
                    Dégâts / soin
                </button>
                <button
                    type="button"
                    class="btn join-item btn-sm flex-1"
                    :class="mode === 'shield' ? 'btn-primary' : 'btn-ghost'"
                    @click="setMode('shield')"
                >
                    Bouclier
                </button>
                <button
                    type="button"
                    class="btn join-item btn-sm flex-1"
                    :class="mode === 'temp' ? 'btn-primary' : 'btn-ghost'"
                    @click="setMode('temp')"
                >
                    PV temp.
                </button>
            </div>

            <div class="flex items-center gap-2">
                <template v-if="mode === 'health' && !fixValues">
                    <button
                        type="button"
                        class="btn btn-square btn-sm"
                        :class="isDamage ? 'btn-error' : 'btn-ghost'"
                        aria-label="Dégâts"
                        @click="setSign(-1)"
                    >
                        <Icon source="fa-solid fa-heart-crack" size="sm" aria-hidden="true" />
                    </button>
                    <button
                        type="button"
                        class="btn btn-square btn-sm"
                        :class="!isDamage ? 'btn-success' : 'btn-ghost'"
                        aria-label="Soin"
                        @click="setSign(1)"
                    >
                        <Icon source="fa-solid fa-heart" size="sm" aria-hidden="true" />
                    </button>
                </template>
                <div class="join min-w-0 flex-1">
                    <button
                        type="button"
                        class="btn join-item btn-square"
                        aria-label="Retirer 1"
                        @click="nudgeField(-1)"
                    >
                        −
                    </button>
                    <input
                        ref="inputRef"
                        v-model="field"
                        type="text"
                        class="input input-bordered join-item min-w-0 flex-1 text-center text-xl font-semibold tabular-nums"
                        inputmode="text"
                        autocomplete="off"
                        :aria-label="fixValues ? 'Nouvelle valeur' : (mode === 'health' ? 'Montant de dégâts ou de soin' : 'Montant à ajouter')"
                        :placeholder="fixValues ? '12' : '-8 ou 2d6+1'"
                        @keydown="onFieldKey"
                    />
                    <button
                        type="button"
                        class="btn join-item btn-square"
                        aria-label="Ajouter 1"
                        @click="nudgeField(1)"
                    >
                        +
                    </button>
                </div>
            </div>

            <div class="flex flex-wrap gap-1">
                <button
                    v-for="step in HEALTH_STEPS"
                    :key="step"
                    type="button"
                    class="btn btn-ghost btn-xs tabular-nums"
                    @click="nudgeField(step)"
                >
                    {{ stepLabel(step) }}
                </button>
            </div>

            <DiceFormulaStrip
                v-if="parsed.ok && unsignedStats"
                :min="unsignedStats.min"
                :max="unsignedStats.max"
                :average="unsignedStats.average"
                :range-equivalents="unsignedStats.rangeEquivalents"
                :roll-result="rollResult"
                :history="rollHistory"
                density="compact"
                @roll="simulate"
            />

            <label
                v-if="mode === 'health' && isDamage"
                class="flex cursor-pointer items-center gap-2 text-sm"
            >
                <input v-model="ignoreShield" type="checkbox" class="toggle toggle-sm toggle-warning" />
                <span>Le bouclier n’encaisse pas</span>
            </label>

            <p v-if="mode === 'temp' && !fixValues" class="text-xs text-base-content/70">
                Les PV temporaires ne se cumulent pas : le plus haut reste.
            </p>

            <label class="flex cursor-pointer items-center gap-2 text-sm">
                <input v-model="fixValues" type="checkbox" class="toggle toggle-sm toggle-primary" />
                <span>Fixer les valeurs</span>
            </label>

            <p v-if="error" class="text-sm text-error">{{ error }}</p>
        </div>

        <template #actions>
            <Btn variant="ghost" @click="emit('close')">Annuler</Btn>
            <Btn color="primary" :disabled="playLog.sending" @click="apply">{{ applyLabel }}</Btn>
        </template>
    </Modal>
</template>
