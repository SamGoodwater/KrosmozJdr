<script setup>
/**
 * Modal de séance : dépenser des dés de vie ou lancer une récupération.
 *
 * @description
 * On indique combien de dés on dépense, puis la formule de ce qu’on
 * récupère. Trois pains peuvent donner `1d4+1d6+1d8`, plus une valeur
 * fixe. On lance, on voit le résultat, puis on valide : les PV montent
 * sans dépasser le maximum, et les dés dépensés sont retirés.
 *
 * @props {boolean} open
 * @props {number} remaining
 * @props {number} max
 * @props {number|null} dieSides
 * @props {number} life
 * @props {number|null} maxLife
 * @props {number|string|null} [creatureId]
 *
 * @example
 * <CreaturePlayHitDiceModal :open="open" :remaining="5" :max="8" :die-sides="8" :life="12" :max-life="31" />
 */
import { computed, nextTick, ref, watch } from "vue";
import { usePage } from "@inertiajs/vue3";
import Modal from "@/Pages/Molecules/action/Modal.vue";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import DiceFormulaStrip from "@/Pages/Molecules/data-display/DiceFormulaStrip.vue";
import { usePlayLogStore } from "@/Composables/store/usePlayLogStore";
import {
    defaultHitDiceFormula,
    parseRecoveryFormula,
    rollRecoveryFormula,
} from "@/Utils/entity/creaturePlaySurvival";

const props = defineProps({
    open: { type: Boolean, default: false },
    remaining: { type: Number, default: 0 },
    max: { type: Number, default: 0 },
    dieSides: { type: [Number, String], default: null },
    life: { type: Number, default: 0 },
    maxLife: { type: [Number, String], default: null },
    creatureId: { type: [Number, String], default: null },
});

const emit = defineEmits(["close", "recover"]);

const page = usePage();
const playLog = usePlayLogStore();
const spent = ref(0);
const formula = ref("");
const formulaTouched = ref(false);
const rollResult = ref(null);
const rollHistory = ref([]);
const error = ref("");
const spentRef = ref(null);

const parsed = computed(() => parseRecoveryFormula(formula.value));
const needsRoll = computed(() => parsed.value.ok && parsed.value.hasDice);
const canValidate = computed(() => {
    if (!parsed.value.ok) return false;
    if (needsRoll.value && rollResult.value == null) return false;
    return true;
});

/**
 * @returns {number}
 */
function clampSpent(value) {
    const n = Math.round(Number(value) || 0);
    return Math.max(0, Math.min(props.remaining, n));
}

function syncDefaultFormula() {
    if (formulaTouched.value) return;
    formula.value = defaultHitDiceFormula(spent.value, props.dieSides);
}

watch(
    () => props.open,
    async (open) => {
        if (!open) return;
        spent.value = props.remaining > 0 ? 1 : 0;
        formulaTouched.value = false;
        formula.value = defaultHitDiceFormula(spent.value, props.dieSides);
        rollResult.value = null;
        rollHistory.value = [];
        error.value = "";
        await nextTick();
        spentRef.value?.focus?.();
        spentRef.value?.select?.();
    },
);

watch(spent, (value) => {
    const next = clampSpent(value);
    if (next !== value) {
        spent.value = next;
        return;
    }
    syncDefaultFormula();
    rollResult.value = null;
    error.value = "";
});

watch(formula, () => {
    rollResult.value = null;
    error.value = "";
});

function onFormulaInput() {
    formulaTouched.value = true;
}

/**
 * @returns {Promise<{ ok: boolean, amount: number, error: string|null }>}
 */
async function resolveRecovery() {
    const local = rollRecoveryFormula(formula.value);
    if (!local.ok) {
        return { ok: false, amount: 0, error: local.error };
    }
    const parsedFormula = parseRecoveryFormula(formula.value);
    const creatureId = Number(props.creatureId);
    const logged = Boolean(page.props.auth?.isLogged || page.props.auth?.user);
    if (!parsedFormula.hasDice || !logged || !Number.isFinite(creatureId) || creatureId <= 0) {
        return { ok: true, amount: local.amount, error: null };
    }
    const message = await playLog.rollFromSheet({
        creatureId,
        source: "hit_dice",
        key: "life",
        body: "Dés de vie",
        formula: parsedFormula.formula,
        mode: "normal",
    });
    if (!message?.payload || message.payload.total == null) {
        return { ok: false, amount: 0, error: playLog.error || "Jet impossible." };
    }
    return {
        ok: true,
        amount: Math.max(0, Math.round(Number(message.payload.total) || 0)),
        error: null,
    };
}

async function simulate() {
    const rolled = await resolveRecovery();
    if (!rolled.ok) {
        error.value = rolled.error || "Formule invalide";
        return;
    }
    rollResult.value = rolled.amount;
    rollHistory.value = [...rollHistory.value, { formula: formula.value, value: rolled.amount }];
}

async function apply() {
    error.value = "";
    const spend = clampSpent(spent.value);
    if (spend > props.remaining) {
        error.value = "Pas assez de dés de vie.";
        return;
    }
    let amount = rollResult.value;
    if (amount == null) {
        const rolled = await resolveRecovery();
        if (!rolled.ok) {
            error.value = rolled.error || "Formule invalide";
            return;
        }
        if (parseRecoveryFormula(formula.value).hasDice) {
            error.value = "Lance d’abord la formule.";
            return;
        }
        amount = rolled.amount;
    }
    emit("recover", { spent: spend, amount, formula: formula.value });
    emit("close");
}

/**
 * @param {KeyboardEvent} event
 */
function onFieldKey(event) {
    if (event.key === "Enter") {
        event.preventDefault();
        if (needsRoll.value && rollResult.value == null) simulate();
        else apply();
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
            <h3 class="text-lg font-bold">Dés de vie</h3>
        </template>

        <div class="flex flex-col gap-3">
            <div class="grid grid-cols-2 gap-2 text-center">
                <div class="rounded-box border border-base-300 bg-base-200/40 px-2 py-1.5">
                    <p class="text-[0.65rem] font-semibold uppercase tracking-wide text-base-content/60">Dés restants</p>
                    <p class="text-lg font-bold tabular-nums">
                        {{ remaining }}<span class="text-sm font-semibold text-base-content/60"> / {{ max }}</span>
                    </p>
                </div>
                <div class="rounded-box border border-base-300 bg-base-200/40 px-2 py-1.5">
                    <p class="text-[0.65rem] font-semibold uppercase tracking-wide text-base-content/60">PV</p>
                    <p class="text-lg font-bold tabular-nums text-error">
                        {{ life }}<span class="text-sm font-semibold text-base-content/60"> / {{ maxLife ?? "—" }}</span>
                    </p>
                </div>
            </div>

            <label class="flex flex-col gap-1 text-sm">
                <span class="font-semibold">Dés dépensés</span>
                <input
                    ref="spentRef"
                    v-model.number="spent"
                    type="number"
                    min="0"
                    :max="remaining"
                    class="input input-bordered w-full text-center text-xl font-semibold tabular-nums"
                    aria-label="Nombre de dés de vie dépensés"
                />
            </label>

            <label class="flex flex-col gap-1 text-sm">
                <span class="font-semibold">Formule de récupération</span>
                <input
                    v-model="formula"
                    type="text"
                    class="input input-bordered w-full text-center text-lg font-semibold tabular-nums"
                    inputmode="text"
                    autocomplete="off"
                    placeholder="1d4+1d6+1d8+2"
                    aria-label="Formule de récupération de points de vie"
                    @input="onFormulaInput"
                    @keydown="onFieldKey"
                />
            </label>

            <p class="text-xs text-base-content/70">
                Un repos, ou des consommables : tu peux mélanger plusieurs dés et une valeur fixe.
                Laisse 0 dépensé si tu ne fais que manger ou boire.
            </p>

            <DiceFormulaStrip
                v-if="parsed.ok && parsed.stats"
                :min="parsed.stats.min"
                :max="parsed.stats.max"
                :average="parsed.stats.average"
                :range-equivalents="parsed.stats.rangeEquivalents"
                :roll-result="rollResult"
                :history="rollHistory"
                density="compact"
                @roll="simulate"
            />

            <p v-if="rollResult != null" class="text-center text-sm">
                Tu récupères <span class="font-bold tabular-nums text-success">{{ rollResult }}</span> PV,
                sans dépasser le maximum.
            </p>

            <p v-if="error" class="text-sm text-error">{{ error }}</p>
        </div>

        <template #actions>
            <Btn variant="ghost" @click="emit('close')">Annuler</Btn>
            <Btn color="primary" :disabled="!canValidate || playLog.sending" @click="apply">Ajouter aux PV</Btn>
        </template>
    </Modal>
</template>
