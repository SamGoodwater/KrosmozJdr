/**
 * Actuels de séance (PV, PA, PM, Wakfu, PA de Wakfu, PV temporaires, bouclier).
 *
 * @description
 * Les maxima de PV, PA, PM et Wakfu viennent du runtime. L’actuel part du
 * maximum et se règle au clic. PV temporaires et bouclier partent de 0.
 * Les PA de Wakfu partent du maximum de PA : une unité débloque une fois
 * ce maximum. Cliquer une unité retire 1 à la réserve et remet ces PA au max.
 * La séance est gardée dans `sessionStorage` le temps de l’onglet.
 *
 * @param {import('vue').MaybeRefOrGetter<number|string|null>} creatureId
 * @param {import('vue').MaybeRefOrGetter<{ life: number|null, pa: number|null, pm: number|null, wakfu: number|null }>} maxima
 * @returns {{
 *   currents: import('vue').ComputedRef<{ life: number, pa: number, pm: number, wakfu: number, wakfuPa: number, temp: number, shield: number }>,
 *   nudge: (key: 'life'|'pa'|'pm'|'wakfu'|'wakfuPa'|'temp'|'shield', delta: number) => void,
 *   chargeWakfu: () => boolean,
 * }}
 *
 * @example
 * const vitals = useCreaturePlayVitals(() => creature.id, () => ({ life: 31, pa: 4, pm: 3, wakfu: 2 }))
 */
import { computed, ref, toValue, watch } from "vue";
import { clampPool, clampVital } from "@/Utils/entity/creatureSheetStats";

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
 * @returns {{ life?: number, pa?: number, pm?: number, wakfu?: number, wakfuPa?: number, temp?: number, shield?: number }|null}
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

    const caps = computed(() => {
        const src = toValue(maxima) || {};
        return {
            life: maxOrZero(src.life),
            pa: maxOrZero(src.pa),
            pm: maxOrZero(src.pm),
            wakfu: maxOrZero(src.wakfu),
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
    }));

    /**
     * @param {'life'|'pa'|'pm'|'wakfu'|'wakfuPa'|'temp'|'shield'} key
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

    watch(
        () => [toValue(creatureId), caps.value.life, caps.value.pa, caps.value.pm, caps.value.wakfu],
        () => {
            hydrate();
        },
        { immediate: true },
    );

    return {
        currents,
        nudge,
        chargeWakfu,
    };
}
