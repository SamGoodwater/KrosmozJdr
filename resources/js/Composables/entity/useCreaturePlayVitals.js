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
 *   applyHealth: (amount: number, options?: { ignoreShield?: boolean }) => { life: number, temp: number, shield: number },
 *   addShield: (amount: number) => number,
 *   grantTemp: (amount: number) => number,
 *   setLife: (amount: number) => number,
 *   setShield: (amount: number) => number,
 *   setTemp: (amount: number) => number,
 *   recoverWithHitDice: (spent: number, healAmount: number) => { ok: boolean, life: number, hitDice: number },
 *   toggleDeathSuccess: (index: number) => [boolean, boolean, boolean],
 *   toggleDeathFailure: (index: number) => [boolean, boolean, boolean],
 * }}
 *
 * @example
 * const vitals = useCreaturePlayVitals(() => creature.id, () => ({ life: 31, pa: 4, pm: 3, wakfu: 2, hitDice: 4 }))
 */
import { computed, ref, toValue, watch } from "vue";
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
    normalizeDeathMarks,
    toggleDeathMark,
} from "@/Utils/entity/creaturePlaySurvival";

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
            life: currents.value.life,
            pa: currents.value.pa,
            pm: currents.value.pm,
            wakfu: currents.value.wakfu,
            wakfuPa: currents.value.wakfuPa,
            temp: currents.value.temp,
            shield: currents.value.shield,
            hitDice: currents.value.hitDice,
            exhaustion: currents.value.exhaustion,
            deathSuccesses: currents.value.deathSuccesses,
            deathFailures: currents.value.deathFailures,
        });
    }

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
    }

    /**
     * Dépense une unité de réserve et remet les PA de Wakfu au maximum.
     *
     * @returns {boolean} true si une unité a été chargée
     */
    function chargeWakfu() {
        if (currents.value.wakfu < 1 || caps.value.pa <= 0) return false;
        storedWakfu.value = currents.value.wakfu - 1;
        storedWakfuPa.value = caps.value.pa;
        persist();
        return true;
    }

    /**
     * Applique dégâts ou soins selon les règles de santé.
     *
     * @param {number} amount
     * @param {{ ignoreShield?: boolean }} [options]
     * @returns {{ life: number, temp: number, shield: number }}
     */
    function applyHealth(amount, options = {}) {
        const next = applyHealthDelta(
            {
                life: currents.value.life,
                temp: currents.value.temp,
                shield: currents.value.shield,
            },
            amount,
            { ignoreShield: Boolean(options.ignoreShield), maxLife: caps.value.life },
        );
        storedLife.value = next.life;
        storedTemp.value = next.temp;
        storedShield.value = next.shield;
        persist();
        return next;
    }

    /**
     * Ajoute des points de bouclier.
     *
     * @param {number} amount
     * @returns {number}
     */
    function addShield(amount) {
        storedShield.value = addShieldPoints(currents.value.shield, amount);
        persist();
        return storedShield.value;
    }

    /**
     * Pose des PV temporaires : le plus haut reste.
     *
     * @param {number} amount
     * @returns {number}
     */
    function grantTemp(amount) {
        storedTemp.value = keepHigherTemp(currents.value.temp, amount);
        persist();
        return storedTemp.value;
    }

    /**
     * Remplace les PV actuels.
     *
     * @param {number} amount
     * @returns {number}
     */
    function setLife(amount) {
        storedLife.value = setLifeValue(amount, caps.value.life);
        persist();
        return storedLife.value;
    }

    /**
     * Remplace les points de bouclier.
     *
     * @param {number} amount
     * @returns {number}
     */
    function setShield(amount) {
        storedShield.value = setPoolValue(amount);
        persist();
        return storedShield.value;
    }

    /**
     * Remplace les PV temporaires, même s’ils baissent.
     *
     * @param {number} amount
     * @returns {number}
     */
    function setTemp(amount) {
        storedTemp.value = setPoolValue(amount);
        persist();
        return storedTemp.value;
    }

    /**
     * Dépense des dés de vie et soigne les PV, sans dépasser le maximum.
     *
     * @param {number} spent
     * @param {number} healAmount
     * @returns {{ ok: boolean, life: number, hitDice: number }}
     */
    function recoverWithHitDice(spent, healAmount) {
        const spend = Math.max(0, Math.round(Number(spent) || 0));
        if (spend > currents.value.hitDice) {
            return { ok: false, life: currents.value.life, hitDice: currents.value.hitDice };
        }
        storedHitDice.value = currents.value.hitDice - spend;
        const healed = applyHealth(Math.max(0, Math.round(Number(healAmount) || 0)));
        return { ok: true, life: healed.life, hitDice: storedHitDice.value };
    }

    /**
     * Bascule une marque de succès contre la mort.
     *
     * @param {number} index
     * @returns {[boolean, boolean, boolean]}
     */
    function toggleDeathSuccess(index) {
        storedDeathSuccesses.value = toggleDeathMark(currents.value.deathSuccesses, index);
        persist();
        return storedDeathSuccesses.value;
    }

    /**
     * Bascule une marque d’échec contre la mort.
     *
     * @param {number} index
     * @returns {[boolean, boolean, boolean]}
     */
    function toggleDeathFailure(index) {
        storedDeathFailures.value = toggleDeathMark(currents.value.deathFailures, index);
        persist();
        return storedDeathFailures.value;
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
    };
}
