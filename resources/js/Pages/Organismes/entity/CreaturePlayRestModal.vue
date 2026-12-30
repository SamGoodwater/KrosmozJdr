<script setup>
/**
 * Repos court ou long d’un PNJ.
 *
 * @description
 * Le repos court propose les consommables de l’inventaire qui rendent des
 * points de vie, et les dés de vie à dépenser. On peut manger autant de
 * consommables que de dés de vie. Les formules de dés sont lancées.
 * Le repos long rend les ressources de séance et retire un niveau
 * d’épuisement.
 *
 * @props {boolean} open
 * @props {'short'|'long'} kind
 * @props {number|string|null} npcId
 * @props {number|string|null} creatureId
 * @props {number} remainingHitDice
 * @props {number} maxHitDice
 * @props {number|null} dieSides
 * @props {number} life
 * @props {number|null} maxLife
 *
 * @example
 * <CreaturePlayRestModal :open="open" kind="short" :npc-id="38" :creature-id="12" />
 */
import { computed, ref, watch } from "vue";
import { usePage } from "@inertiajs/vue3";
import Modal from "@/Pages/Molecules/action/Modal.vue";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import { creatureKitErrorMessage, creatureKitRequest } from "@/Utils/entity/creatureKitRequest";
import { usePlayLogStore } from "@/Composables/store/usePlayLogStore";
import {
    defaultHitDiceFormula,
    parseRecoveryFormula,
    rollRecoveryFormula,
} from "@/Utils/entity/creaturePlaySurvival";
import { consumableLimitOnShortRest, readLastRestKind } from "@/Utils/entity/creaturePlayRest";

const props = defineProps({
    open: { type: Boolean, default: false },
    kind: { type: String, default: "short" },
    npcId: { type: [Number, String], default: null },
    creatureId: { type: [Number, String], default: null },
    remainingHitDice: { type: Number, default: 0 },
    maxHitDice: { type: Number, default: 0 },
    dieSides: { type: [Number, String], default: null },
    life: { type: Number, default: 0 },
    maxLife: { type: [Number, String], default: null },
});

const emit = defineEmits(["close", "applied"]);

const page = usePage();
const playLog = usePlayLogStore();
const loading = ref(false);
const busy = ref(false);
const error = ref("");
const consumables = ref([]);
const quantities = ref({});
const spent = ref(0);
const hitDiceRoll = ref(null);
const consumableLimit = ref(0);

const isShort = computed(() => props.kind !== "long");
const title = computed(() => (isShort.value ? "Repos court" : "Repos long"));
const lastRest = ref(null);
const shortRestWarning = computed(() => isShort.value && lastRest.value === "short");
const selectedRows = computed(() =>
    consumables.value
        .map((row) => ({
            ...row,
            chosen: Math.max(0, Math.min(row.quantity, Math.round(Number(quantities.value[row.id]) || 0))),
        }))
        .filter((row) => row.chosen > 0),
);
const selectedCount = computed(() => selectedRows.value.reduce((sum, row) => sum + row.chosen, 0));
const remainingConsumableSlots = computed(() => Math.max(0, consumableLimit.value - selectedCount.value));
const hitDiceFormula = computed(() => defaultHitDiceFormula(spent.value, props.dieSides));

watch(
    () => props.open,
    async (open) => {
        if (!open) return;
        error.value = "";
        spent.value = 0;
        hitDiceRoll.value = null;
        quantities.value = {};
        consumables.value = [];
        consumableLimit.value = consumableLimitOnShortRest(props.maxHitDice);
        lastRest.value = readLastRestKind(props.creatureId);
        if (!isShort.value) return;
        await loadConsumables();
    },
);

watch(spent, () => {
    hitDiceRoll.value = null;
});

/**
 * @param {number} id
 * @param {number} quantity
 */
function setQuantity(id, quantity) {
    const row = consumables.value.find((entry) => entry.id === id);
    const stock = row ? row.quantity : 0;
    const current = Math.max(0, Math.round(Number(quantities.value[id]) || 0));
    const others = selectedCount.value - current;
    const room = Math.max(0, consumableLimit.value - others);
    const next = Math.max(0, Math.min(stock, room, Math.round(Number(quantity) || 0)));
    quantities.value = { ...quantities.value, [id]: next };
}

/**
 * Coche ou décoche un consommable, sans dépasser le plafond de dés de vie.
 *
 * @param {number} id
 * @param {Event} event
 */
function onToggleConsumable(id, event) {
    const input = event?.target;
    setQuantity(id, input?.checked ? 1 : 0);
    if (input) input.checked = (quantities.value[id] || 0) > 0;
}

async function loadConsumables() {
    const npcId = Number(props.npcId);
    if (!Number.isFinite(npcId) || npcId <= 0) {
        error.value = "PNJ introuvable.";
        return;
    }
    loading.value = true;
    try {
        const payload = await creatureKitRequest("get", route("entities.npcs.restOptions", { npc: npcId }));
        consumables.value = Array.isArray(payload?.consumables) ? payload.consumables : [];
        if (payload?.hit_dice != null) {
            consumableLimit.value = consumableLimitOnShortRest(payload.hit_dice);
        }
        const next = {};
        for (const row of consumables.value) next[row.id] = 0;
        quantities.value = next;
    } catch (caught) {
        error.value = creatureKitErrorMessage(caught);
    } finally {
        loading.value = false;
    }
}

/**
 * @returns {Promise<{ ok: boolean, amount: number, error: string|null }>}
 */
async function rollHitDice() {
    const spend = Math.max(0, Math.round(Number(spent.value) || 0));
    if (spend < 1) return { ok: true, amount: 0, error: null };
    const formula = hitDiceFormula.value;
    const local = rollRecoveryFormula(formula);
    if (!local.ok) return { ok: false, amount: 0, error: local.error };
    const parsed = parseRecoveryFormula(formula);
    const creatureId = Number(props.creatureId);
    const logged = Boolean(page.props.auth?.isLogged || page.props.auth?.user);
    if (!parsed.hasDice || !logged || !Number.isFinite(creatureId) || creatureId <= 0) {
        hitDiceRoll.value = local.amount;
        return { ok: true, amount: local.amount, error: null };
    }
    const message = await playLog.rollFromSheet({
        creatureId,
        source: "hit_dice",
        key: "life",
        body: "Dés de vie",
        formula: parsed.formula,
        mode: "normal",
    });
    if (!message?.payload || message.payload.total == null) {
        return { ok: false, amount: 0, error: playLog.error || "Jet impossible." };
    }
    const amount = Math.max(0, Math.round(Number(message.payload.total) || 0));
    hitDiceRoll.value = amount;
    return { ok: true, amount, error: null };
}

async function confirm() {
    error.value = "";
    const npcId = Number(props.npcId);
    if (!Number.isFinite(npcId) || npcId <= 0) {
        error.value = "PNJ introuvable.";
        return;
    }
    const spend = Math.max(0, Math.min(props.remainingHitDice, Math.round(Number(spent.value) || 0)));
    if (isShort.value && selectedCount.value > consumableLimit.value) {
        error.value = "Tu peux utiliser autant de consommables que tes dés de vie.";
        return;
    }
    busy.value = true;
    try {
        let hitHeal = 0;
        if (isShort.value && spend > 0) {
            const rolled = await rollHitDice();
            if (!rolled.ok) {
                error.value = rolled.error || "Jet impossible.";
                return;
            }
            hitHeal = rolled.amount;
        }
        const payload = await creatureKitRequest("post", route("entities.npcs.rest", { npc: npcId }), {
            kind: isShort.value ? "short" : "long",
            consumables: isShort.value
                ? selectedRows.value.map((row) => ({ id: row.id, quantity: row.chosen }))
                : [],
        });
        emit("applied", {
            kind: isShort.value ? "short" : "long",
            payload,
            hitDiceSpent: isShort.value ? spend : 0,
            hitDiceHeal: hitHeal,
            hitDiceFormula: spend > 0 ? hitDiceFormula.value : "",
        });
        emit("close");
    } catch (caught) {
        error.value = creatureKitErrorMessage(caught);
    } finally {
        busy.value = false;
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
            <h3 class="text-lg font-bold">{{ title }}</h3>
        </template>

        <div class="flex flex-col gap-3">
            <p v-if="isShort" class="text-sm text-base-content/70">
                Une heure de repos. Les points de vie reviennent par les dés de vie et les consommables choisis.
                Les dés des formules sont lancés.
            </p>
            <p v-else class="text-sm text-base-content/70">
                Huit heures de repos. Les points de vie, les PA, les PM et la réserve de Wakfu reviennent au maximum.
                La moitié des dés de vie revient, l’épuisement baisse d’un niveau, le bouclier et les PV temporaires prennent fin.
            </p>
            <p v-if="shortRestWarning" class="text-sm text-warning">
                Un repos court a déjà été pris depuis le dernier repos long.
            </p>

            <div class="grid grid-cols-2 gap-2 text-center">
                <div class="rounded-box border border-base-300 bg-base-200/40 px-2 py-1.5">
                    <p class="text-[0.65rem] font-semibold uppercase tracking-wide text-base-content/60">PV</p>
                    <p class="text-lg font-bold tabular-nums text-error">
                        {{ life }}<span class="text-sm font-semibold text-base-content/60"> / {{ maxLife ?? "—" }}</span>
                    </p>
                </div>
                <div class="rounded-box border border-base-300 bg-base-200/40 px-2 py-1.5">
                    <p class="text-[0.65rem] font-semibold uppercase tracking-wide text-base-content/60">Dés de vie</p>
                    <p class="text-lg font-bold tabular-nums">
                        {{ remainingHitDice }}<span class="text-sm font-semibold text-base-content/60"> / {{ maxHitDice }}</span>
                    </p>
                </div>
            </div>

            <template v-if="isShort">
                <label class="flex flex-col gap-1 text-sm">
                    <span class="font-semibold">Dés de vie dépensés</span>
                    <input
                        v-model.number="spent"
                        type="number"
                        min="0"
                        :max="remainingHitDice"
                        class="input input-bordered w-full text-center text-xl font-semibold tabular-nums"
                        aria-label="Nombre de dés de vie dépensés pendant le repos court"
                    >
                    <span v-if="hitDiceFormula" class="text-xs text-base-content/60">Formule {{ hitDiceFormula }}</span>
                    <span v-if="hitDiceRoll != null" class="text-sm font-semibold">Jet : {{ hitDiceRoll }}</span>
                </label>

                <div class="flex flex-col gap-1.5">
                    <p class="text-sm font-semibold">Consommables qui rendent des points de vie</p>
                    <p class="text-xs text-base-content/60">
                        Jusqu’à {{ consumableLimit }} consommable{{ consumableLimit > 1 ? "s" : "" }}, autant que tes dés de vie.
                        <span v-if="consumableLimit > 0"> Il en reste {{ remainingConsumableSlots }}.</span>
                    </p>
                    <p v-if="loading" class="text-sm text-base-content/60">Chargement…</p>
                    <p v-else-if="consumables.length === 0" class="text-sm text-base-content/60">
                        Aucun consommable de soin dans l’inventaire.
                    </p>
                    <label
                        v-for="row in consumables"
                        :key="row.id"
                        class="flex items-center gap-2 rounded-box border border-base-300 bg-base-200/30 px-2 py-1.5"
                    >
                        <input
                            type="checkbox"
                            class="checkbox checkbox-sm"
                            :checked="(quantities[row.id] || 0) > 0"
                            :aria-label="`Consommer ${row.name}`"
                            :disabled="(quantities[row.id] || 0) < 1 && remainingConsumableSlots < 1"
                            @change="onToggleConsumable(row.id, $event)"
                        >
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold">{{ row.name }}</span>
                            <span class="text-xs text-base-content/60">
                                {{ row.has_dice ? row.formula : `${row.heal} PV` }}
                                · {{ row.quantity }} en stock
                            </span>
                        </span>
                        <input
                            type="number"
                            min="0"
                            :max="row.quantity"
                            class="input input-bordered input-sm w-16 text-center tabular-nums"
                            :value="quantities[row.id] || 0"
                            :aria-label="`Quantité de ${row.name}`"
                            @input="setQuantity(row.id, $event.target.value)"
                        >
                    </label>
                </div>
            </template>

            <p v-if="error" class="text-sm text-error">{{ error }}</p>
        </div>

        <template #actions>
            <Btn variant="ghost" size="sm" :disabled="busy" @click="emit('close')">Annuler</Btn>
            <Btn color="primary" size="sm" :disabled="busy || loading" @click="confirm">
                {{ busy ? "Repos…" : "Prendre le repos" }}
            </Btn>
        </template>
    </Modal>
</template>
