/**
 * Actuels de séance (PV, PA, PM, Wakfu, PA de Wakfu, PV temporaires, bouclier,
 * dés de vie, épuisement, jets contre la mort).
 *
 * @description
 * Les maxima de PV, PA, PM et Wakfu viennent du runtime. L’actuel part du
 * maximum et se règle au clic. PV temporaires et bouclier partent de 0.
 * Les PA de Wakfu partent du maximum de PA : une unité débloque une fois
 * ce maximum. Cliquer une unité retire 1 à la réserve et remet ces PA au max.
 * Les dés de vie partent du niveau. L’épuisement part de 0. Les jets contre
 * la mort partent vides. La séance est gardée dans `sessionStorage` le temps
 * de l’onglet.
 *
 * @param {import('vue').MaybeRefOrGetter<number|string|null>} creatureId
 * @param {import('vue').MaybeRefOrGetter<{ life: number|null, pa: number|null, pm: number|null, wakfu: number|null, hitDice?: number|null }>} maxima
 * @returns {{
 *   currents: import('vue').ComputedRef<{ life: number, pa: number, pm: number, wakfu: number, wakfuPa: number, temp: number, shield: number, hitDice: number, exhaustion: number, deathSuccesses: [boolean, boolean, boolean], deathFailures: [boolean, boolean, boolean] }>,
 *   nudge: (key: 'life'|'pa'|'pm'|'wakfu'|'wakfuPa'|'temp'|'shield'|'hitDice'|'exhaustion', delta: number) => void,
 *   chargeWakfu: () => boolean,
 *   applyHealth: (amount: number, options?: { ignoreShield?: boolean, silent?: boolean }) => { life: number, temp: number, shield: number },
 *   addShield: (amount: number) => number,
 *   grantTemp: (amount: number) => number,
 *   setLife: (amount: number) => number,
 *   setShield: (amount: number) => number,
 *   setTemp: (amount: number) => number,
 *   recoverWithHitDice: (spent: number, healAmount: number, extra?: { formula?: string }) => { ok: boolean, life: number, hitDice: number },
 *   toggleDeathSuccess: (index: number) => [boolean, boolean, boolean],
 *   toggleDeathFailure: (index: number) => [boolean, boolean, boolean],
 *   applyDeathSaveResult: (payload: object) => { successes: [boolean, boolean, boolean], failures: [boolean, boolean, boolean], heal: number, revived: boolean },
 *   clearDeathSaves: () => void,
 *   applyShortRest: (payload: { heal?: number, temp?: number, shield?: number, hitDiceSpent?: number, hitDiceHeal?: number, hitDiceFormula?: string }) => void,
 *   applyLongRest: () => void,
 * }}
 *
 * @example
 * const vitals = useCreaturePlayVitals(() => creature.id, () => ({ life: 31, pa: 4, pm: 3, wakfu: 2, hitDice: 4 }))
 */
import { computed, onBeforeUnmount, onMounted, ref, toValue, watch } from "vue";
import { clampPool, clampVital } from "@/Utils/entity/creatureSheetStats";
import {
    addShieldPoints,
    applyHealthDelta,
    keepHigherTemp,
    setLifeValue,
    setPoolValue,
} from "@/Utils/entity/creaturePlayHealth";
import {
    clampExhaustion,
    clampHitDice,
    deathSaveOutcome,
    normalizeDeathMarks,
    toggleDeathMark,
} from "@/Utils/entity/creaturePlaySurvival";
import {
    exhaustionAfterLongRest,
    hitDiceAfterLongRest,
} from "@/Utils/entity/creaturePlayRest";
import { postCreatureActionLog } from "@/Utils/entity/creatureActionLog";

const VITAL_LABELS = Object.freeze({
    life: "PV",
    pa: "PA",
    pm: "PM",
    wakfu: "Wakfu",
    wakfuPa: "PA de Wakfu",
    temp: "PV temporaires",
    shield: "Bouclier",
    hitDice: "Dés de vie",
    exhaustion: "Épuisement",
});

const STORAGE_PREFIX = "krosmoz.creature-play-vitals.";

/**
 * @param {number|string|null|undefined} creatureId
 * @returns {string|null}
 */
function storageKey(creatureId) {
    const id = Number(creatureId);
    if (!Number.isFinite(id) || id <= 0) return null;
    return `${STORAGE_PREFIX}${id}`;
}

/**
 * @param {string|null} key
 * @returns {{ life?: number, pa?: number, pm?: number, wakfu?: number, wakfuPa?: number, temp?: number, shield?: number, hitDice?: number, exhaustion?: number, deathSuccesses?: boolean[], deathFailures?: boolean[] }|null}
 */
function readStored(key) {
    if (!key || typeof sessionStorage === "undefined") return null;
    try {
        const raw = sessionStorage.getItem(key);
        if (!raw) return null;
        const parsed = JSON.parse(raw);
        return parsed && typeof parsed === "object" ? parsed : null;
    } catch {
        return null;
    }
}

/**
 * @param {string|null} key
 * @param {Object} payload
 */
function writeStored(key, payload) {
    if (!key || typeof sessionStorage === "undefined") return;
    try {
        sessionStorage.setItem(key, JSON.stringify(payload));
    } catch {
        // Session pleine ou stockage indisponible : l’affichage reste local.
    }
}

/**
 * @param {unknown} value
 * @returns {number}
 */
function maxOrZero(value) {
    const n = Number(value);
    return Number.isFinite(n) ? Math.max(0, Math.round(n)) : 0;
}

const VITALS_EVENT = "krosmoz:creature-play-vitals";

export function useCreaturePlayVitals(creatureId, maxima) {
    const storedLife = ref(null);
    const storedPa = ref(null);
    const storedPm = ref(null);
    const storedWakfu = ref(null);
    const storedWakfuPa = ref(null);
    const storedTemp = ref(null);
    const storedShield = ref(null);
    const storedHitDice = ref(null);
    const storedExhaustion = ref(null);
    const storedDeathSuccesses = ref(null);
    const storedDeathFailures = ref(null);

    const caps = computed(() => {
        const src = toValue(maxima) || {};
        return {
            life: maxOrZero(src.life),
            pa: maxOrZero(src.pa),
            pm: maxOrZero(src.pm),
            wakfu: maxOrZero(src.wakfu),
            hitDice: maxOrZero(src.hitDice),
        };
    });

    function hydrate() {
        const key = storageKey(toValue(creatureId));
        const saved = readStored(key);
        storedLife.value = saved?.life ?? null;
        storedPa.value = saved?.pa ?? null;
        storedPm.value = saved?.pm ?? null;
        storedWakfu.value = saved?.wakfu ?? null;
        storedWakfuPa.value = saved?.wakfuPa ?? null;
        storedTemp.value = saved?.temp ?? null;
        storedShield.value = saved?.shield ?? null;
        storedHitDice.value = saved?.hitDice ?? null;
        storedExhaustion.value = saved?.exhaustion ?? null;
        storedDeathSuccesses.value = saved?.deathSuccesses ?? null;
        storedDeathFailures.value = saved?.deathFailures ?? null;
    }

    function persist() {
        const key = storageKey(toValue(creatureId));
        writeStored(key, {
            life: storedLife.value ?? currents.value.life,
            pa: storedPa.value ?? currents.value.pa,
            pm: storedPm.value ?? currents.value.pm,
            wakfu: storedWakfu.value ?? currents.value.wakfu,
            wakfuPa: storedWakfuPa.value ?? currents.value.wakfuPa,
            temp: storedTemp.value ?? currents.value.temp,
            shield: storedShield.value ?? currents.value.shield,
            hitDice: storedHitDice.value ?? currents.value.hitDice,
            exhaustion: storedExhaustion.value ?? currents.value.exhaustion,
            deathSuccesses: storedDeathSuccesses.value ?? currents.value.deathSuccesses,
            deathFailures: storedDeathFailures.value ?? currents.value.deathFailures,
        });
        if (typeof window !== "undefined") {
            window.dispatchEvent(new CustomEvent(VITALS_EVENT, { detail: { key } }));
        }
    }

    /**
     * Relit la séance quand un autre bloc de la même fiche l’a modifiée.
     *
     * @param {CustomEvent} event
     */
    function onVitalsSync(event) {
        const key = storageKey(toValue(creatureId));
        if (!key || event?.detail?.key !== key) return;
        hydrate();
    }

    onMounted(() => {
        window.addEventListener(VITALS_EVENT, onVitalsSync);
    });
    onBeforeUnmount(() => {
        window.removeEventListener(VITALS_EVENT, onVitalsSync);
    });

    const currents = computed(() => ({
        life: clampVital(storedLife.value ?? caps.value.life, caps.value.life),
        pa: clampVital(storedPa.value ?? caps.value.pa, caps.value.pa),
        pm: clampVital(storedPm.value ?? caps.value.pm, caps.value.pm),
        wakfu: clampVital(storedWakfu.value ?? caps.value.wakfu, caps.value.wakfu),
        wakfuPa: clampVital(storedWakfuPa.value ?? caps.value.pa, caps.value.pa),
        temp: clampPool(storedTemp.value ?? 0),
        shield: clampPool(storedShield.value ?? 0),
        hitDice: clampHitDice(storedHitDice.value ?? caps.value.hitDice, caps.value.hitDice),
        exhaustion: clampExhaustion(storedExhaustion.value ?? 0),
        deathSuccesses: normalizeDeathMarks(storedDeathSuccesses.value),
        deathFailures: normalizeDeathMarks(storedDeathFailures.value),
    }));

    /**
     * @param {'life'|'pa'|'pm'|'wakfu'|'wakfuPa'|'temp'|'shield'|'hitDice'|'exhaustion'} key
     * @param {number} delta
     */
    function nudge(key, delta) {
        const step = Number(delta);
        if (!Number.isFinite(step) || step === 0) return;
        const before = currents.value[key];
        const next = { ...currents.value };
        if (key === "pa" || key === "wakfuPa") {
            next[key] = clampVital(next[key] + step, caps.value.pa);
            if (key === "pa") storedPa.value = next.pa;
            if (key === "wakfuPa") storedWakfuPa.value = next.wakfuPa;
        } else if (key === "life" || key === "pm" || key === "wakfu") {
            next[key] = clampVital(next[key] + step, caps.value[key]);
            if (key === "life") storedLife.value = next.life;
            if (key === "pm") storedPm.value = next.pm;
            if (key === "wakfu") storedWakfu.value = next.wakfu;
        } else if (key === "temp" || key === "shield") {
            next[key] = clampPool(next[key] + step);
            if (key === "temp") storedTemp.value = next.temp;
            if (key === "shield") storedShield.value = next.shield;
        } else if (key === "hitDice") {
            storedHitDice.value = clampHitDice(next.hitDice + step, caps.value.hitDice);
        } else if (key === "exhaustion") {
            storedExhaustion.value = clampExhaustion(next.exhaustion + step);
        } else {
            return;
        }
        persist();
        logSession(key === "hitDice" ? "dice" : "vitals", `${VITAL_LABELS[key] || key} : ${before} → ${currents.value[key]}`, {
            key,
            before,
            after: currents.value[key],
        });
    }

    /**
     * Dépense une unité de réserve et remet les PA de Wakfu au maximum.
     *
     * @returns {boolean} true si une unité a été chargée
     */
    function chargeWakfu() {
        if (currents.value.wakfu < 1 || caps.value.pa <= 0) return false;
        const beforeWakfu = currents.value.wakfu;
        const beforePa = currents.value.wakfuPa;
        storedWakfu.value = currents.value.wakfu - 1;
        storedWakfuPa.value = caps.value.pa;
        persist();
        logSession("vitals", `Wakfu chargé : réserve ${beforeWakfu} → ${storedWakfu.value}, PA ${beforePa} → ${storedWakfuPa.value}`, {
            wakfu_before: beforeWakfu,
            wakfu_after: storedWakfu.value,
            wakfu_pa_before: beforePa,
            wakfu_pa_after: storedWakfuPa.value,
        });
        return true;
    }

    /**
     * Applique dégâts ou soins selon les règles de santé.
     *
     * @param {number} amount
     * @param {{ ignoreShield?: boolean, silent?: boolean }} [options]
     * @returns {{ life: number, temp: number, shield: number }}
     */
    function applyHealth(amount, options = {}) {
        const before = {
            life: currents.value.life,
            temp: currents.value.temp,
            shield: currents.value.shield,
        };
        const next = applyHealthDelta(
            before,
            amount,
            { ignoreShield: Boolean(options.ignoreShield), maxLife: caps.value.life },
        );
        storedLife.value = next.life;
        storedTemp.value = next.temp;
        storedShield.value = next.shield;
        persist();
        if (!options.silent) {
            const verb = amount < 0 ? "Dégâts" : "Soin";
            logSession("vitals", `${verb} ${Math.abs(Math.round(Number(amount) || 0))} : PV ${before.life} → ${next.life}`, {
                amount,
                before,
                after: next,
                ignore_shield: Boolean(options.ignoreShield),
            });
        }
        return next;
    }

    /**
     * Ajoute des points de bouclier.
     *
     * @param {number} amount
     * @returns {number}
     */
    function addShield(amount) {
        const before = currents.value.shield;
        storedShield.value = addShieldPoints(currents.value.shield, amount);
        persist();
        logSession("vitals", `Bouclier : ${before} → ${storedShield.value}`, {
            before,
            after: storedShield.value,
            amount,
        });
        return storedShield.value;
    }

    /**
     * Pose des PV temporaires : le plus haut reste.
     *
     * @param {number} amount
     * @returns {number}
     */
    function grantTemp(amount) {
        const before = currents.value.temp;
        storedTemp.value = keepHigherTemp(currents.value.temp, amount);
        persist();
        logSession("vitals", `PV temporaires : ${before} → ${storedTemp.value}`, {
            before,
            after: storedTemp.value,
            amount,
        });
        return storedTemp.value;
    }

    /**
     * Remplace les PV actuels.
     *
     * @param {number} amount
     * @returns {number}
     */
    function setLife(amount) {
        const before = currents.value.life;
        storedLife.value = setLifeValue(amount, caps.value.life);
        persist();
        logSession("vitals", `PV fixés : ${before} → ${storedLife.value}`, {
            before,
            after: storedLife.value,
        });
        return storedLife.value;
    }

    /**
     * Remplace les points de bouclier.
     *
     * @param {number} amount
     * @returns {number}
     */
    function setShield(amount) {
        const before = currents.value.shield;
        storedShield.value = setPoolValue(amount);
        persist();
        logSession("vitals", `Bouclier fixé : ${before} → ${storedShield.value}`, {
            before,
            after: storedShield.value,
        });
        return storedShield.value;
    }

    /**
     * Remplace les PV temporaires, même s’ils baissent.
     *
     * @param {number} amount
     * @returns {number}
     */
    function setTemp(amount) {
        const before = currents.value.temp;
        storedTemp.value = setPoolValue(amount);
        persist();
        logSession("vitals", `PV temporaires fixés : ${before} → ${storedTemp.value}`, {
            before,
            after: storedTemp.value,
        });
        return storedTemp.value;
    }

    /**
     * Dépense des dés de vie et soigne les PV, sans dépasser le maximum.
     *
     * @param {number} spent
     * @param {number} healAmount
     * @returns {{ ok: boolean, life: number, hitDice: number }}
     */
    function recoverWithHitDice(spent, healAmount, extra = {}) {
        const spend = Math.max(0, Math.round(Number(spent) || 0));
        if (spend > currents.value.hitDice) {
            return { ok: false, life: currents.value.life, hitDice: currents.value.hitDice };
        }
        const beforeDice = currents.value.hitDice;
        const beforeLife = currents.value.life;
        storedHitDice.value = currents.value.hitDice - spend;
        const heal = Math.max(0, Math.round(Number(healAmount) || 0));
        const healed = applyHealth(heal, { silent: true });
        const formula = extra?.formula ? String(extra.formula) : "";
        logSession("dice", `Dés de vie : ${spend} dépensé${spend > 1 ? "s" : ""}${formula ? ` (${formula} = ${heal})` : ""}, PV ${beforeLife} → ${healed.life}`, {
            spent: spend,
            hit_dice_before: beforeDice,
            hit_dice_after: storedHitDice.value,
            formula: formula || null,
            heal,
            life_before: beforeLife,
            life_after: healed.life,
        });
        return { ok: true, life: healed.life, hitDice: storedHitDice.value };
    }

    /**
     * Efface les jets contre la mort.
     *
     * @example
     * vitals.clearDeathSaves()
     */
    function clearDeathSaves() {
        storedDeathSuccesses.value = [false, false, false];
        storedDeathFailures.value = [false, false, false];
        persist();
    }

    /**
     * Applique le soin d’un repos court : dés de vie, consommables, puis jets contre la mort si les PV remontent.
     *
     * @param {{ heal?: number, temp?: number, shield?: number, hitDiceSpent?: number, hitDiceHeal?: number, hitDiceFormula?: string }} payload
     *
     * @example
     * vitals.applyShortRest({ heal: 8, hitDiceSpent: 1, hitDiceHeal: 5, hitDiceFormula: "1d8" })
     */
    function applyShortRest(payload = {}) {
        const spend = Math.max(0, Math.round(Number(payload.hitDiceSpent) || 0));
        if (spend > 0) {
            recoverWithHitDice(spend, payload.hitDiceHeal, { formula: payload.hitDiceFormula });
        }
        const heal = Math.max(0, Math.round(Number(payload.heal) || 0));
        if (heal > 0) applyHealth(heal, { silent: true });
        const temp = Math.max(0, Math.round(Number(payload.temp) || 0));
        if (temp > 0) grantTemp(temp);
        const shield = Math.max(0, Math.round(Number(payload.shield) || 0));
        if (shield > 0) addShield(shield);
        if (currents.value.life > 0) clearDeathSaves();
        logSession("vitals", `Repos court : PV ${currents.value.life}${heal > 0 ? `, soin ${heal}` : ""}`, {
            kind: "short",
            heal,
            hit_dice_spent: spend,
            life: currents.value.life,
        });
    }

    /**
     * Repos long : PV, PA, PM et Wakfu au maximum, moitié des dés de vie, un niveau d’épuisement en moins.
     *
     * @example
     * vitals.applyLongRest()
     */
    function applyLongRest() {
        const before = {
            life: currents.value.life,
            hitDice: currents.value.hitDice,
            exhaustion: currents.value.exhaustion,
        };
        storedLife.value = caps.value.life;
        storedPa.value = caps.value.pa;
        storedPm.value = caps.value.pm;
        storedWakfu.value = caps.value.wakfu;
        storedWakfuPa.value = caps.value.pa;
        storedHitDice.value = hitDiceAfterLongRest(currents.value.hitDice, caps.value.hitDice);
        storedExhaustion.value = exhaustionAfterLongRest(currents.value.exhaustion);
        storedTemp.value = 0;
        storedShield.value = 0;
        storedDeathSuccesses.value = [false, false, false];
        storedDeathFailures.value = [false, false, false];
        persist();
        logSession("vitals", `Repos long : PV ${before.life} → ${currents.value.life}, dés de vie ${before.hitDice} → ${currents.value.hitDice}, épuisement ${before.exhaustion} → ${currents.value.exhaustion}`, {
            kind: "long",
            life_before: before.life,
            life_after: currents.value.life,
            hit_dice_before: before.hitDice,
            hit_dice_after: currents.value.hitDice,
            exhaustion_before: before.exhaustion,
            exhaustion_after: currents.value.exhaustion,
        });
    }

    /**
     * Bascule une marque de succès contre la mort.
     *
     * @param {number} index
     * @returns {[boolean, boolean, boolean]}
     */
    function toggleDeathSuccess(index) {
        const before = currents.value.deathSuccesses[index];
        storedDeathSuccesses.value = toggleDeathMark(currents.value.deathSuccesses, index);
        persist();
        logSession("vitals", `Succès contre la mort ${index + 1} : ${storedDeathSuccesses.value[index] ? "marqué" : "retiré"}`, {
            kind: "success",
            index,
            before,
            after: storedDeathSuccesses.value[index],
        });
        return storedDeathSuccesses.value;
    }

    /**
     * Bascule une marque d’échec contre la mort.
     *
     * @param {number} index
     * @returns {[boolean, boolean, boolean]}
     */
    function toggleDeathFailure(index) {
        const before = currents.value.deathFailures[index];
        storedDeathFailures.value = toggleDeathMark(currents.value.deathFailures, index);
        persist();
        logSession("vitals", `Échec contre la mort ${index + 1} : ${storedDeathFailures.value[index] ? "marqué" : "retiré"}`, {
            kind: "failure",
            index,
            before,
            after: storedDeathFailures.value[index],
        });
        return storedDeathFailures.value;
    }

    /**
     * Note le jet contre la mort sur les cœurs et les crânes.
     *
     * @param {{ natural?: number|null, death_success?: boolean|null, total?: number|null }} payload
     * @returns {{ successes: [boolean, boolean, boolean], failures: [boolean, boolean, boolean], heal: number, revived: boolean }}
     */
    function applyDeathSaveResult(payload) {
        const outcome = deathSaveOutcome(
            currents.value.deathSuccesses,
            currents.value.deathFailures,
            payload,
        );
        storedDeathSuccesses.value = outcome.successes;
        storedDeathFailures.value = outcome.failures;
        persist();
        if (outcome.revived) {
            applyHealth(outcome.heal);
            storedDeathSuccesses.value = [false, false, false];
            storedDeathFailures.value = [false, false, false];
            persist();
            logSession("vitals", "Jet contre la mort : 20 naturel, +1 PV, compteur remis à zéro", {
                natural: 20,
                heal: outcome.heal,
            });
            return outcome;
        }
        const success = payload?.death_success === true || Number(payload?.natural) >= 10;
        logSession("vitals", `Jet contre la mort : ${success ? "succès" : "échec"}`, {
            natural: payload?.natural ?? null,
            death_success: success,
            successes: outcome.successes,
            failures: outcome.failures,
        });
        return outcome;
    }

    let previousMaxima = null;
    let previousCreatureId = toValue(creatureId);

    /**
     * Suit le nouveau maximum : un actuel au plafond monte avec lui, un actuel trop haut est borné.
     *
     * @param {import('vue').Ref<number|null>} stored
     * @param {number|null} previousMax
     * @param {number} nextMax
     * @returns {boolean}
     */
    function followMaximum(stored, previousMax, nextMax) {
        if (stored.value == null || previousMax == null) return false;
        if (stored.value === previousMax && nextMax > previousMax) {
            stored.value = nextMax;
            return true;
        }
        if (stored.value > nextMax) {
            if (nextMax <= 0) return false;
            stored.value = nextMax;
            return true;
        }
        return false;
    }

    watch(
        () => [toValue(creatureId), caps.value.life, caps.value.pa, caps.value.pm, caps.value.wakfu, caps.value.hitDice],
        () => {
            const id = toValue(creatureId);
            if (id !== previousCreatureId) {
                previousMaxima = null;
                previousCreatureId = id;
            }
            hydrate();
            const next = { ...caps.value };
            let changed = false;
            if (previousMaxima) {
                changed = followMaximum(storedLife, previousMaxima.life, next.life) || changed;
                changed = followMaximum(storedPa, previousMaxima.pa, next.pa) || changed;
                changed = followMaximum(storedPm, previousMaxima.pm, next.pm) || changed;
                changed = followMaximum(storedWakfu, previousMaxima.wakfu, next.wakfu) || changed;
                changed = followMaximum(storedWakfuPa, previousMaxima.pa, next.pa) || changed;
                changed = followMaximum(storedHitDice, previousMaxima.hitDice, next.hitDice) || changed;
            }
            previousMaxima = next;
            if (changed) persist();
        },
        { immediate: true },
    );

    /**
     * @param {"dice"|"vitals"} kind
     * @param {string} summary
     * @param {object} payload
     */
    function logSession(kind, summary, payload) {
        void postCreatureActionLog(toValue(creatureId), { kind, summary, payload });
    }

    return {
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
        clearDeathSaves,
        applyShortRest,
        applyLongRest,
    };
}
