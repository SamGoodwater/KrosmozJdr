<script setup>
/**
 * CreatureGeneralityBoard — Bloc principal de généralité, en cases bordées.
 *
 * @description
 * Gros encart de PV (actuel / max), avec PV temporaires et bouclier en dessous.
 * À côté : PA au-dessus de PM. Encore à côté, la réserve de Wakfu (un peu
 * plus haute, avec le compteur de PA d’une unité) puis le bonus de touche,
 * plus petit que PA et PM. Ensemble, Wakfu + touche égalent la hauteur
 * PA + PM. En dessous : initiative, portée, invocations et bonus de maîtrise.
 * Chaque case montre l’icône et la valeur côte à côte, le nom en dessous.
 * Survol = détail. Clic −1, clic droit +1. Double-clic sur les PV, les PV
 * temporaires ou le bouclier ouvre le panneau de santé. Cliquer une unité
 * de Wakfu remet les PA de Wakfu au max. En dessous : dés de vie (double-clic
 * pour récupérer), épuisement 0–6, et jets contre la mort hors monstre.
 *
 * @props {Object|null} runtime
 * @props {number|string|null} levelEffective
 * @props {boolean} [showFormulas]
 * @props {boolean} [canEdit]
 * @props {number|string|null} creatureId
 * @props {'npc'|'monster'|string|null} [creatureKind]
 * @props {number|string|null} [hitDie]
 */
import { computed, onBeforeUnmount, ref, watch } from "vue";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import CharacteristicHover from "@/Pages/Molecules/data-display/CharacteristicHover.vue";
import { useCreaturePlayVitals } from "@/Composables/entity/useCreaturePlayVitals";
import CreaturePlayHealthModal from "@/Pages/Organismes/entity/CreaturePlayHealthModal.vue";
import CreaturePlayHitDiceModal from "@/Pages/Organismes/entity/CreaturePlayHitDiceModal.vue";
import CreatureExhaustionMeter from "@/Pages/Molecules/entity/shared/CreatureExhaustionMeter.vue";
import { parseHitDieSides } from "@/Utils/entity/creaturePlaySurvival";
import {
    creatureFormulaItem,
    creatureFormulaViewModel,
    creatureStatTotal,
} from "@/Utils/entity/creatureSheetStats";
import { formatSignedModifier } from "@/Utils/Characteristic/signedNormsDisplay";
import { getCharacteristicColorStyle } from "@/Composables/entity/useCharacteristicDisplay";
import { injectCreatureSheetEdit } from "@/Composables/entity/creatureSheetEditContext";
import CreatureSheetEditButton from "@/Pages/Atoms/action/CreatureSheetEditButton.vue";
import { useSheetPlayRoll } from "@/Composables/entity/useSheetPlayRoll";

const props = defineProps({
    runtime: { type: Object, default: null },
    levelEffective: { type: [Number, String], default: null },
    showFormulas: { type: Boolean, default: false },
    canEdit: { type: Boolean, default: false },
    creatureId: { type: [Number, String], default: null },
    creatureKind: { type: String, default: null },
    hitDie: { type: [Number, String], default: null },
});

const maxima = computed(() => ({
    life: creatureStatTotal(props.runtime, props.levelEffective, "life"),
    pa: creatureStatTotal(props.runtime, props.levelEffective, "pa"),
    pm: creatureStatTotal(props.runtime, props.levelEffective, "pm"),
    wakfu: creatureStatTotal(props.runtime, props.levelEffective, "wakfu_reserve_creature"),
    hitDice: Math.max(0, Math.round(Number(props.levelEffective) || 0)),
}));

const hitDieSides = computed(() =>
    parseHitDieSides(props.hitDie)
        ?? parseHitDieSides(creatureStatTotal(props.runtime, props.levelEffective, "hit_dice")),
);
const showDeathSaves = computed(() => props.creatureKind !== "monster");

const {
    currents,
    nudge,
    chargeWakfu,
    applyHealth,
    addShield,
    grantTemp,
    setLife,
    setShield,
    setTemp,
    recoverWithHitDice,
    toggleDeathSuccess,
    toggleDeathFailure,
    applyDeathSaveResult,
} = useCreaturePlayVitals(
    () => props.creatureId,
    maxima,
);
const sheetEdit = injectCreatureSheetEdit();
const { onPlayRollDblClick, playLog } = useSheetPlayRoll();

watch(
    () => [sheetEdit?.lifeBump?.value?.seq, maxima.value.life],
    () => {
        const bump = sheetEdit?.lifeBump?.value;
        const delta = Number(bump?.delta) || 0;
        if (!bump?.seq || delta <= 0) return;
        const maxAfter = Number(bump.maxAfter);
        const cap = Number(maxima.value.life);
        if (!Number.isFinite(cap)) return;
        if (Number.isFinite(maxAfter) && cap < maxAfter) return;
        const next = Math.min(cap, (Number(currents.value.life) || 0) + delta);
        if (next !== currents.value.life) setLife(next);
        bump.delta = 0;
    },
);

/**
 * Double-clic contre la mort : hors des cases succès / échec.
 * Le jet note ensuite un cœur, un crâne, ou rend 1 PV sur un 20.
 *
 * @param {MouseEvent} event
 */
async function onDeathSaveRoll(event) {
    if (event.target?.closest?.("button")) return;
    if (!playLog) return;
    event.preventDefault();
    event.stopPropagation();
    const message = await playLog.rollFromSheet({
        source: "death_save",
        body: "Jet contre la mort",
        creatureId: props.creatureId,
        mode: "normal",
    });
    if (!message?.payload) return;
    applyDeathSaveResult(message.payload);
}
const healthOpen = ref(false);
const hitDiceOpen = ref(false);
let vitalClickTimer = null;

onBeforeUnmount(() => {
    if (vitalClickTimer) clearTimeout(vitalClickTimer);
});

/**
 * @param {MouseEvent} event
 * @param {string} column
 */
function openStatEdit(event, column) {
    if (!sheetEdit?.canEdit?.value) return;
    event.preventDefault();
    event.stopPropagation();
    sheetEdit.openColumn(column);
}

/**
 * @param {string} column
 */
function openEdit(column) {
    if (!sheetEdit?.canEdit?.value) return;
    sheetEdit.openColumn(column);
}

/**
 * @param {string} key
 * @param {string|number|null} [display]
 * @returns {Object}
 */
function viewModel(key, display = null) {
    const total = creatureStatTotal(props.runtime, props.levelEffective, key);
    const item = creatureFormulaItem(key, display ?? total);
    return creatureFormulaViewModel(item, {
        runtime: props.runtime,
        levelEffective: props.levelEffective,
        showFormulas: props.showFormulas,
    });
}

const lifeVm = computed(() => viewModel("life"));
const paVm = computed(() => viewModel("pa"));
const pmVm = computed(() => viewModel("pm"));
const poVm = computed(() => viewModel("po"));
const iniVm = computed(() => viewModel("ini"));
const invocVm = computed(() => viewModel("invocation"));
const masteryVm = computed(() => {
    const total = creatureStatTotal(props.runtime, props.levelEffective, "mastery_bonus_creature");
    return viewModel("mastery_bonus_creature", total == null ? "—" : formatSignedModifier(total));
});
const wakfuVm = computed(() => viewModel("wakfu_reserve_creature"));
const touchVm = computed(() => {
    const total = creatureStatTotal(props.runtime, props.levelEffective, "touch");
    return viewModel("touch", total == null ? "—" : formatSignedModifier(total));
});

const poDisplay = computed(() => {
    const total = creatureStatTotal(props.runtime, props.levelEffective, "po");
    return total == null ? "—" : String(total);
});
const touchDisplay = computed(() => {
    const total = creatureStatTotal(props.runtime, props.levelEffective, "touch");
    return total == null ? "—" : formatSignedModifier(total);
});
const iniDisplay = computed(() => {
    const total = creatureStatTotal(props.runtime, props.levelEffective, "ini");
    return total == null ? "—" : formatSignedModifier(total);
});
const invocDisplay = computed(() => {
    const total = creatureStatTotal(props.runtime, props.levelEffective, "invocation");
    return total == null ? "—" : String(total);
});
const masteryDisplay = computed(() => {
    const total = creatureStatTotal(props.runtime, props.levelEffective, "mastery_bonus_creature");
    return total == null ? "—" : formatSignedModifier(total);
});

/**
 * @param {'life'|'pa'|'pm'|'wakfuPa'|'temp'|'shield'|'hitDice'} key
 * @param {MouseEvent} event
 */
function onVitalClick(key, event) {
    if (!props.canEdit) return;
    event.preventDefault();
    if (key === "life" || key === "temp" || key === "shield" || key === "hitDice") {
        if (vitalClickTimer) clearTimeout(vitalClickTimer);
        vitalClickTimer = setTimeout(() => {
            vitalClickTimer = null;
            nudge(key, -1);
        }, 220);
        return;
    }
    nudge(key, -1);
}

/**
 * Double-clic : panneau dégâts, soin, bouclier et PV temporaires.
 *
 * @param {MouseEvent} event
 */
function onHealthOpen(event) {
    event.preventDefault();
    event.stopPropagation();
    if (vitalClickTimer) {
        clearTimeout(vitalClickTimer);
        vitalClickTimer = null;
    }
    if (!props.canEdit) return;
    healthOpen.value = true;
}

/**
 * Double-clic : récupération par dés de vie ou consommables.
 *
 * @param {MouseEvent} event
 */
function onHitDiceOpen(event) {
    event.preventDefault();
    event.stopPropagation();
    if (vitalClickTimer) {
        clearTimeout(vitalClickTimer);
        vitalClickTimer = null;
    }
    if (!props.canEdit) return;
    hitDiceOpen.value = true;
}

/**
 * @param {{ spent: number, amount: number, formula?: string }} payload
 */
function onHitDiceRecover(payload) {
    recoverWithHitDice(Number(payload?.spent) || 0, Number(payload?.amount) || 0, {
        formula: payload?.formula,
    });
}

/**
 * @param {number} delta
 */
function onExhaustionNudge(delta) {
    if (!props.canEdit) return;
    nudge("exhaustion", delta);
}

/**
 * @param {number} index
 * @param {MouseEvent} event
 */
function onDeathSuccess(index, event) {
    event.preventDefault();
    if (!props.canEdit) return;
    toggleDeathSuccess(index);
}

/**
 * @param {number} index
 * @param {MouseEvent} event
 */
function onDeathFailure(index, event) {
    event.preventDefault();
    if (!props.canEdit) return;
    toggleDeathFailure(index);
}

/**
 * @param {{ amount: number, ignoreShield?: boolean }} payload
 */
function onHealthDamage(payload) {
    applyHealth(-Math.abs(Number(payload?.amount) || 0), { ignoreShield: Boolean(payload?.ignoreShield) });
}

/**
 * @param {{ amount: number }} payload
 */
function onHealthHeal(payload) {
    applyHealth(Math.abs(Number(payload?.amount) || 0));
}

/**
 * @param {{ amount: number }} payload
 */
function onHealthShield(payload) {
    addShield(Math.abs(Number(payload?.amount) || 0));
}

/**
 * @param {{ amount: number }} payload
 */
function onHealthTemp(payload) {
    grantTemp(Math.abs(Number(payload?.amount) || 0));
}

/**
 * @param {{ amount: number }} payload
 */
function onHealthSetLife(payload) {
    setLife(Number(payload?.amount) || 0);
}

/**
 * @param {{ amount: number }} payload
 */
function onHealthSetShield(payload) {
    setShield(Number(payload?.amount) || 0);
}

/**
 * @param {{ amount: number }} payload
 */
function onHealthSetTemp(payload) {
    setTemp(Number(payload?.amount) || 0);
}

/**
 * @param {'life'|'pa'|'pm'|'wakfu'|'wakfuPa'|'temp'|'shield'|'hitDice'} key
 * @param {MouseEvent} event
 */
function onVitalContext(key, event) {
    event.preventDefault();
    event.stopPropagation();
    if (!props.canEdit) return;
    nudge(key, 1);
}

/**
 * Flèche haut ou Maj+Entrée : +1, pour le clavier.
 *
 * @param {'life'|'pa'|'pm'|'wakfu'|'wakfuPa'|'temp'|'shield'|'hitDice'} key
 * @param {KeyboardEvent} event
 */
function onVitalKey(key, event) {
    if (!props.canEdit) return;
    if (event.key !== "ArrowUp" && !(event.key === "Enter" && event.shiftKey)) return;
    event.preventDefault();
    nudge(key, 1);
}

/**
 * Clic sur une unité : dépense 1 Wakfu et remet les PA de Wakfu au max.
 *
 * @param {MouseEvent} event
 */
function onWakfuCharge(event) {
    event.preventDefault();
    if (!props.canEdit) return;
    chargeWakfu();
}
</script>

<template>
    <div class="creature-generality relative mx-auto flex w-full min-w-0 flex-col gap-1.5 overflow-visible">
        <div class="creature-generality-main grid grid-cols-[minmax(0,1fr)_5.75rem_6.75rem] grid-rows-2 gap-1.5">
            <div class="relative col-start-1 row-span-2 row-start-1 flex flex-col rounded-box border border-base-300 bg-base-200/35 p-2">
                <CreatureSheetEditButton
                    v-if="sheetEdit?.canEdit?.value"
                    class="absolute right-0 top-0 z-10"
                    label="Modifier le maximum de points de vie"
                    @edit="openEdit('life')"
                />
                <CharacteristicHover :view-model="lifeVm" class="creature-generality-fill min-h-0 flex-1">
                    <button
                        type="button"
                        class="flex h-full w-full flex-col items-center justify-center gap-0.5 py-1"
                        :aria-label="`Points de vie ${currents.life} sur ${maxima.life ?? '—'}`"
                        title="Double-clic : dégâts, soin, bouclier"
                        @click="onVitalClick('life', $event)"
                        @dblclick="onHealthOpen"
                        @contextmenu="onVitalContext('life', $event)"
                        @keydown="onVitalKey('life', $event)"
                    >
                        <span class="creature-generality-life flex items-center gap-1.5">
                            <Icon source="icons/caracteristics/life.webp" alt="" size="xl" />
                            <span class="creature-generality-life-now text-3xl font-bold leading-none tabular-nums text-error">{{ currents.life }}</span>
                            <span class="creature-generality-life-max text-lg font-semibold leading-none tabular-nums text-base-content/70">/ {{ maxima.life ?? "—" }}</span>
                        </span>
                        <span class="text-[0.65rem] font-semibold uppercase tracking-wide text-base-content/60">Points de vie</span>
                    </button>
                </CharacteristicHover>

                <button
                    type="button"
                    class="mt-1 flex w-full flex-col items-center rounded-box border border-base-300/80 bg-base-100/40 px-2 py-1"
                    :aria-label="`Points de vie temporaires ${currents.temp}`"
                    title="Double-clic : dégâts, soin, bouclier"
                    @click="onVitalClick('temp', $event)"
                    @dblclick="onHealthOpen"
                    @contextmenu="onVitalContext('temp', $event)"
                    @keydown="onVitalKey('temp', $event)"
                >
                    <span class="flex items-center gap-1.5">
                        <Icon source="icons/caracteristics/lifeTemp.webp" alt="" size="md" />
                        <span class="text-lg font-bold leading-none tabular-nums">{{ currents.temp }}</span>
                    </span>
                    <span class="text-[0.6rem] font-semibold uppercase tracking-wide text-base-content/60">PV temp.</span>
                </button>

                <button
                    type="button"
                    class="mt-1 flex w-full flex-col items-center rounded-box border border-base-300/80 bg-base-100/40 px-2 py-1"
                    :aria-label="`Points de bouclier ${currents.shield}`"
                    title="Double-clic : dégâts, soin, bouclier"
                    @click="onVitalClick('shield', $event)"
                    @dblclick="onHealthOpen"
                    @contextmenu="onVitalContext('shield', $event)"
                    @keydown="onVitalKey('shield', $event)"
                >
                    <span class="flex items-center gap-1.5">
                        <Icon source="icons/caracteristics/shield.webp" alt="" size="md" />
                        <span class="text-lg font-bold leading-none tabular-nums">{{ currents.shield }}</span>
                    </span>
                    <span class="text-[0.6rem] font-semibold uppercase tracking-wide text-base-content/60">Bouclier</span>
                </button>
            </div>

            <div class="relative col-start-2 row-start-1 flex min-h-[4.75rem] rounded-box border border-primary/40 bg-primary/10">
                <CreatureSheetEditButton
                    v-if="sheetEdit?.canEdit?.value"
                    class="absolute right-0 top-0 z-10"
                    label="Modifier le maximum de points d’action"
                    @edit="openEdit('pa')"
                />
                <CharacteristicHover :view-model="paVm" class="creature-generality-fill">
                    <button
                        type="button"
                        class="flex h-full w-full flex-col items-center justify-center px-1 py-1"
                        :aria-label="`Points d’action ${currents.pa} sur ${maxima.pa ?? '—'}`"
                        @click="onVitalClick('pa', $event)"
                        @contextmenu="onVitalContext('pa', $event)"
                        @keydown="onVitalKey('pa', $event)"
                    >
                        <span class="flex items-center gap-1">
                            <Icon source="icons/caracteristics/actionPoints.webp" alt="" size="lg" />
                            <span class="whitespace-nowrap text-lg font-bold leading-none tabular-nums text-primary">
                                {{ currents.pa }}
                                <span class="text-xs font-semibold text-base-content/70">/ {{ maxima.pa ?? "—" }}</span>
                            </span>
                        </span>
                        <span class="text-[0.6rem] font-semibold uppercase tracking-wide text-base-content/60">PA</span>
                    </button>
                </CharacteristicHover>
            </div>

            <div class="col-start-3 row-span-2 row-start-1 flex min-h-0 flex-col gap-1.5">
                <div
                    class="relative flex min-h-0 flex-[1.35] flex-col justify-center gap-0.5 rounded-box border border-warning/40 bg-warning/10 px-1 py-1"
                    @contextmenu="openStatEdit($event, 'wakfu_reserve')"
                >
                    <CreatureSheetEditButton
                        v-if="sheetEdit?.canEdit?.value"
                        class="absolute right-0 top-0 z-10"
                        label="Modifier la réserve de Wakfu"
                        @edit="openEdit('wakfu_reserve')"
                    />
                    <CharacteristicHover :view-model="wakfuVm" class="creature-generality-fill min-h-0 flex-1">
                        <button
                            type="button"
                            class="flex h-full w-full flex-col items-center justify-center"
                            :aria-label="`Réserve de Wakfu ${currents.wakfu} sur ${maxima.wakfu ?? '—'}. Cliquer une unité remet les PA de Wakfu au maximum.`"
                            @click="onWakfuCharge"
                            @contextmenu="onVitalContext('wakfu', $event)"
                            @keydown="onVitalKey('wakfu', $event)"
                        >
                            <span class="flex items-center gap-1">
                                <Icon source="icons/caracteristics/wakfu.webp" alt="" size="md" />
                                <span class="text-lg font-bold leading-none tabular-nums text-warning">
                                    {{ currents.wakfu }}
                                    <span class="text-xs font-semibold text-base-content/70">/ {{ maxima.wakfu ?? "—" }}</span>
                                </span>
                            </span>
                            <span class="text-[0.6rem] font-semibold uppercase tracking-wide text-base-content/60">Wakfu</span>
                        </button>
                    </CharacteristicHover>

                    <div class="shrink-0 border-t border-warning/30 pt-0.5">
                        <CharacteristicHover :view-model="paVm" class="creature-generality-fill">
                            <button
                                type="button"
                                class="flex w-full flex-col items-center justify-center"
                                :aria-label="`Points d’action de Wakfu ${currents.wakfuPa} sur ${maxima.pa ?? '—'}`"
                                @click="onVitalClick('wakfuPa', $event)"
                                @contextmenu="onVitalContext('wakfuPa', $event)"
                                @keydown="onVitalKey('wakfuPa', $event)"
                            >
                                <span class="flex items-center gap-1">
                                    <Icon source="icons/caracteristics/actionPoints.webp" alt="" size="sm" />
                                    <span class="text-base font-bold leading-none tabular-nums text-primary">
                                        {{ currents.wakfuPa }}
                                        <span class="text-[0.65rem] font-semibold text-base-content/70">/ {{ maxima.pa ?? "—" }}</span>
                                    </span>
                                </span>
                                <span class="text-[0.55rem] font-semibold uppercase tracking-wide text-base-content/60">PA</span>
                            </button>
                        </CharacteristicHover>
                    </div>
                </div>

                <div
                    class="relative flex min-h-0 flex-1 rounded-box border border-base-300 bg-base-200/35"
                    @contextmenu="openStatEdit($event, 'touch')"
                    @dblclick="onPlayRollDblClick($event, { source: 'touch', key: 'touch', body: 'Jet de touche' })"
                >
                    <CreatureSheetEditButton
                        v-if="sheetEdit?.canEdit?.value"
                        class="absolute right-0 top-0 z-10"
                        label="Modifier le bonus de touche"
                        @edit="openEdit('touch')"
                    />
                    <CharacteristicHover :view-model="touchVm" class="creature-generality-fill">
                        <div
                            class="flex h-full w-full flex-col items-center justify-center px-1"
                            :aria-label="`Bonus de touche ${touchDisplay}`"
                        >
                            <span class="flex items-center gap-1">
                                <Icon source="icons/caracteristics/touch.webp" alt="" size="sm" />
                                <span class="text-base font-bold leading-none tabular-nums">{{ touchDisplay }}</span>
                            </span>
                            <span class="text-[0.55rem] font-semibold uppercase tracking-wide text-base-content/60">Touche</span>
                        </div>
                    </CharacteristicHover>
                </div>
            </div>

            <div class="relative col-start-2 row-start-2 flex min-h-[4.75rem] rounded-box border border-success/40 bg-success/10">
                <CreatureSheetEditButton
                    v-if="sheetEdit?.canEdit?.value"
                    class="absolute right-0 top-0 z-10"
                    label="Modifier le maximum de points de mouvement"
                    @edit="openEdit('pm')"
                />
                <CharacteristicHover :view-model="pmVm" class="creature-generality-fill">
                    <button
                        type="button"
                        class="flex h-full w-full flex-col items-center justify-center px-1 py-1"
                        :aria-label="`Points de mouvement ${currents.pm} sur ${maxima.pm ?? '—'}`"
                        @click="onVitalClick('pm', $event)"
                        @contextmenu="onVitalContext('pm', $event)"
                        @keydown="onVitalKey('pm', $event)"
                    >
                        <span class="flex items-center gap-1">
                            <Icon source="icons/caracteristics/movementPoints.webp" alt="" size="lg" />
                            <span class="whitespace-nowrap text-lg font-bold leading-none tabular-nums text-success">
                                {{ currents.pm }}
                                <span class="text-xs font-semibold text-base-content/70">/ {{ maxima.pm ?? "—" }}</span>
                            </span>
                        </span>
                        <span class="text-[0.6rem] font-semibold uppercase tracking-wide text-base-content/60">PM</span>
                    </button>
                </CharacteristicHover>
            </div>
        </div>

        <div class="grid w-full grid-cols-4 gap-1.5">
            <div
                class="relative flex min-h-[3.75rem] rounded-box border border-base-300 bg-base-200/35"
                @contextmenu="openStatEdit($event, 'ini')"
                @dblclick="onPlayRollDblClick($event, { source: 'initiative', key: 'ini', body: 'Initiative' })"
            >
                <CreatureSheetEditButton
                    v-if="sheetEdit?.canEdit?.value"
                    class="absolute right-0 top-0 z-10"
                    label="Modifier l’initiative"
                    @edit="openEdit('ini')"
                />
                <CharacteristicHover :view-model="iniVm" class="creature-generality-fill">
                    <div class="flex h-full w-full flex-col items-center justify-center">
                        <span class="flex items-center gap-1">
                            <Icon source="icons/caracteristics/initiative.webp" alt="" size="md" />
                            <span class="text-lg font-bold leading-none tabular-nums">{{ iniDisplay }}</span>
                        </span>
                        <span class="text-[0.6rem] font-semibold uppercase tracking-wide text-base-content/60">Ini</span>
                    </div>
                </CharacteristicHover>
            </div>
            <div
                class="relative flex min-h-[3.75rem] rounded-box border border-base-300 bg-base-200/35"
                @contextmenu="openStatEdit($event, 'po')"
            >
                <CreatureSheetEditButton
                    v-if="sheetEdit?.canEdit?.value"
                    class="absolute right-0 top-0 z-10"
                    label="Modifier la portée"
                    @edit="openEdit('po')"
                />
                <CharacteristicHover :view-model="poVm" class="creature-generality-fill">
                    <div class="flex h-full w-full flex-col items-center justify-center">
                        <span class="flex items-center gap-1">
                            <Icon source="icons/caracteristics/range.webp" alt="" size="md" />
                            <span class="text-lg font-bold leading-none tabular-nums">{{ poDisplay }}</span>
                        </span>
                        <span class="text-[0.6rem] font-semibold uppercase tracking-wide text-base-content/60">PO</span>
                    </div>
                </CharacteristicHover>
            </div>
            <div
                class="relative flex min-h-[3.75rem] rounded-box border border-base-300 bg-base-200/35"
                @contextmenu="openStatEdit($event, 'invocation')"
            >
                <CreatureSheetEditButton
                    v-if="sheetEdit?.canEdit?.value"
                    class="absolute right-0 top-0 z-10"
                    label="Modifier les invocations"
                    @edit="openEdit('invocation')"
                />
                <CharacteristicHover :view-model="invocVm" class="creature-generality-fill">
                    <div class="flex h-full w-full flex-col items-center justify-center">
                        <span class="flex items-center gap-1">
                            <Icon source="icons/caracteristics/summoning.webp" alt="" size="md" />
                            <span class="text-lg font-bold leading-none tabular-nums">{{ invocDisplay }}</span>
                        </span>
                        <span class="text-[0.6rem] font-semibold uppercase tracking-wide text-base-content/60">Invoc</span>
                    </div>
                </CharacteristicHover>
            </div>
            <div class="flex min-h-[3.75rem] rounded-box border border-base-300 bg-base-200/35">
                <CharacteristicHover :view-model="masteryVm" class="creature-generality-fill">
                    <div class="flex h-full w-full flex-col items-center justify-center">
                        <span class="flex items-center gap-1">
                            <Icon source="icons/caracteristics/masterBonus.webp" alt="" size="md" />
                            <span
                                class="text-lg font-bold leading-none tabular-nums"
                                :style="getCharacteristicColorStyle(masteryVm.color || 'brown') || undefined"
                            >{{ masteryDisplay }}</span>
                        </span>
                        <span class="text-[0.6rem] font-semibold uppercase tracking-wide text-base-content/60">Maîtrise</span>
                    </div>
                </CharacteristicHover>
            </div>
        </div>

        <div
            class="grid w-full gap-1.5 overflow-visible"
            :class="showDeathSaves ? 'grid-cols-3' : 'grid-cols-2'"
        >
            <button
                type="button"
                class="flex min-h-[3.75rem] w-full flex-col items-center justify-center rounded-box border border-base-300 bg-base-200/35 px-1"
                :aria-label="`Dés de vie ${currents.hitDice} sur ${maxima.hitDice}${hitDieSides ? `, d${hitDieSides}` : ''}`"
                title="Double-clic : récupérer des points de vie"
                @click="onVitalClick('hitDice', $event)"
                @dblclick="onHitDiceOpen"
                @contextmenu="onVitalContext('hitDice', $event)"
                @keydown="onVitalKey('hitDice', $event)"
            >
                <span class="flex items-center gap-1">
                    <Icon source="fa-solid fa-dice-d20" size="md" aria-hidden="true" />
                    <span class="text-lg font-bold leading-none tabular-nums">
                        {{ currents.hitDice }}
                        <span class="text-xs font-semibold text-base-content/70">/ {{ maxima.hitDice }}</span>
                    </span>
                </span>
                <span class="text-[0.6rem] font-semibold uppercase tracking-wide text-base-content/60">
                    Dés de vie<span v-if="hitDieSides"> · d{{ hitDieSides }}</span>
                </span>
            </button>

            <CreatureExhaustionMeter
                :level="currents.exhaustion"
                :can-edit="canEdit"
                @nudge="onExhaustionNudge"
            />

            <div
                v-if="showDeathSaves"
                class="flex min-h-[3.75rem] flex-col items-center justify-center gap-0.5 rounded-box border border-base-300 bg-base-200/35 px-1 py-1"
                @dblclick="onDeathSaveRoll"
            >
                <div class="flex items-center gap-1" role="group" aria-label="Succès contre la mort">
                    <button
                        v-for="(filled, index) in currents.deathSuccesses"
                        :key="`death-success-${index}`"
                        type="button"
                        class="flex size-5 items-center justify-center rounded-full border text-[0.65rem]"
                        :class="filled
                            ? 'border-success bg-success text-success-content'
                            : 'border-base-300 bg-base-100/50 text-base-content/40'"
                        :aria-pressed="filled"
                        :aria-label="`Succès ${index + 1} contre la mort`"
                        @click="onDeathSuccess(index, $event)"
                    >
                        <Icon source="fa-solid fa-heart" size="xs" aria-hidden="true" />
                    </button>
                </div>
                <div class="flex items-center gap-1" role="group" aria-label="Échecs contre la mort">
                    <button
                        v-for="(filled, index) in currents.deathFailures"
                        :key="`death-failure-${index}`"
                        type="button"
                        class="flex size-5 items-center justify-center rounded-full border"
                        :class="filled
                            ? 'border-error bg-error text-error-content'
                            : 'border-base-300 bg-base-100/50 text-base-content/35'"
                        :aria-pressed="filled"
                        :aria-label="`Échec ${index + 1} contre la mort`"
                        @click="onDeathFailure(index, $event)"
                    >
                        <Icon source="fa-solid fa-skull" size="xs" aria-hidden="true" />
                    </button>
                </div>
                <span class="text-[0.55rem] font-semibold uppercase tracking-wide text-base-content/60">Contre la mort</span>
            </div>
        </div>

        <CreaturePlayHealthModal
            :open="healthOpen"
            :currents="currents"
            :max-life="maxima.life"
            :creature-id="creatureId"
            @close="healthOpen = false"
            @damage="onHealthDamage"
            @heal="onHealthHeal"
            @shield="onHealthShield"
            @temp="onHealthTemp"
            @set-life="onHealthSetLife"
            @set-shield="onHealthSetShield"
            @set-temp="onHealthSetTemp"
        />
        <CreaturePlayHitDiceModal
            :open="hitDiceOpen"
            :remaining="currents.hitDice"
            :max="maxima.hitDice"
            :die-sides="hitDieSides"
            :life="currents.life"
            :max-life="maxima.life"
            :creature-id="creatureId"
            @close="hitDiceOpen = false"
            @recover="onHitDiceRecover"
        />
    </div>
</template>

<style scoped>
.creature-generality :deep(.creature-generality-fill),
.creature-generality :deep(.creature-generality-fill > span) {
    display: flex;
    width: 100%;
    height: 100%;
    min-width: 0;
}

@media (max-width: 379px) {
    .creature-generality-main {
        grid-template-columns: minmax(0, 1fr) 5.15rem 6.05rem;
        gap: 0.3rem;
    }

    .creature-generality-life {
        flex-wrap: nowrap;
        gap: 0.2rem;
    }

    .creature-generality-life :deep(img),
    .creature-generality-life :deep(svg) {
        width: 1.75rem;
        height: 1.75rem;
    }

    .creature-generality-life-now {
        flex-shrink: 0;
        font-size: 1.45rem;
        white-space: nowrap;
    }

    .creature-generality-life-max {
        flex-shrink: 0;
        font-size: 0.9rem;
        white-space: nowrap;
    }
}
</style>
