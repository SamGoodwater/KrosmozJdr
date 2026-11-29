/**
 * Brouillon local des paliers d’une capacité + synchronisation PUT.
 *
 * @module Composables/capability/useCapabilityDegreesDraft
 */
import { computed, ref, unref, watch } from "vue";
import axios from "axios";

const PROPERTY_KEYS = [
    "pa",
    "pa_from_wakfu_reserve",
    "po",
    "po_editable",
    "time_before_use_again",
    "casting_time",
    "duration",
    "ritual_available",
    "powerful",
];

/**
 * @param {unknown} value
 * @returns {unknown}
 */
function unrefMaybe(value) {
    return typeof value === "function" ? value() : unref(value);
}

/**
 * Clone plain (compatible proxies Vue / Vitest — `structuredClone` échoue sur Proxy).
 * @template T
 * @param {T} value
 * @returns {T}
 */
function clonePlain(value) {
    return JSON.parse(JSON.stringify(value ?? null));
}

/**
 * @param {object} options
 * @param {() => number|import('vue').Ref<number>} options.capabilityId
 * @param {() => object|import('vue').Ref<object>} options.capabilityDegrees
 * @param {() => object|null|import('vue').Ref<object|null>} [options.capability]
 */
export function useCapabilityDegreesDraft(options) {
    const degreesPayload = ref({ degrees: [], degree_levels: [], default_index: 0 });
    const activeIndex = ref(0);
    const dirty = ref(false);
    const saving = ref(false);
    const errorMessage = ref("");

    const capabilityId = computed(() => Number(unrefMaybe(options.capabilityId)));

    watch(
        () => unrefMaybe(options.capabilityDegrees),
        (v) => {
            const list = Array.isArray(v?.degrees) ? clonePlain(v.degrees) : [];
            degreesPayload.value = {
                degrees: list,
                degree_levels: Array.isArray(v?.degree_levels) ? [...v.degree_levels] : [],
                default_index: v?.default_index ?? 0,
            };
            if (activeIndex.value >= list.length) {
                activeIndex.value = 0;
            }
            dirty.value = false;
            errorMessage.value = "";
        },
        { immediate: true, deep: true },
    );

    /** Paliers éditables (hors base). */
    const editableDegrees = computed(() =>
        (degreesPayload.value.degrees || []).filter((d) => !d.is_base),
    );

    const baseDegree = computed(
        () => (degreesPayload.value.degrees || []).find((d) => d.is_base) || null,
    );

    const active = computed(() => editableDegrees.value[activeIndex.value] || null);

    function markDirty() {
        dirty.value = true;
    }

    function selectDegree(index) {
        if (index < 0 || index >= editableDegrees.value.length) return;
        activeIndex.value = index;
    }

    function parseBaseLevel() {
        const cap = unrefMaybe(options.capability);
        const raw = baseDegree.value?.required_level ?? cap?.level ?? cap?._data?.level ?? 1;
        const n = Number.parseInt(String(raw), 10);
        return Number.isFinite(n) ? n : 1;
    }

    /**
     * Ajoute un palier local (persisté au flush).
     */
    function addDegree() {
        const last = editableDegrees.value[editableDegrees.value.length - 1];
        const baseLvl = parseBaseLevel();
        const nextLevel = last?.required_level != null
            ? Number(last.required_level) + 1
            : baseLvl + 1;

        const prevResolved = last || baseDegree.value;
        const effectSeed = prevResolved?.effect ?? "";
        const conditionIds = Array.isArray(prevResolved?.condition_ids)
            ? [...prevResolved.condition_ids]
            : [];

        const raw = {
            pa: null,
            pa_from_wakfu_reserve: null,
            po: null,
            po_editable: null,
            time_before_use_again: null,
            casting_time: null,
            duration: null,
            ritual_available: null,
            powerful: null,
            effect: effectSeed || null,
            note: null,
            inherits_conditions: true,
            condition_ids: conditionIds,
        };

        const entry = {
            id: null,
            is_base: false,
            position: editableDegrees.value.length + 1,
            required_level: nextLevel,
            note: null,
            properties: { ...(prevResolved?.properties || {}) },
            property_sources: {},
            effect: effectSeed,
            effect_source: "degree",
            inherits_conditions: true,
            conditions: prevResolved?.conditions || [],
            condition_ids: conditionIds,
            conditions_source: "previous",
            raw,
        };

        degreesPayload.value = {
            ...degreesPayload.value,
            degrees: [...(degreesPayload.value.degrees || []).filter((d) => d.is_base), ...editableDegrees.value, entry],
        };
        activeIndex.value = editableDegrees.value.length - 1;
        markDirty();
    }

    function deleteActiveDegree() {
        const deg = active.value;
        if (!deg) return;
        const remaining = editableDegrees.value.filter((d) => d !== deg);
        degreesPayload.value = {
            ...degreesPayload.value,
            degrees: [
                ...(degreesPayload.value.degrees || []).filter((d) => d.is_base),
                ...remaining,
            ],
        };
        activeIndex.value = Math.max(0, Math.min(activeIndex.value, remaining.length - 1));
        markDirty();
    }

    /**
     * Met à jour le brouillon brut du palier actif.
     * @param {Partial<object>} patch
     */
    function patchActiveRaw(patch) {
        const deg = active.value;
        if (!deg) return;
        if (!deg.raw) deg.raw = {};
        Object.assign(deg.raw, patch);
        if (Object.prototype.hasOwnProperty.call(patch, "required_level")) {
            deg.required_level = Number(patch.required_level);
        }
        if (Object.prototype.hasOwnProperty.call(patch, "note")) {
            deg.note = patch.note;
        }
        if (Object.prototype.hasOwnProperty.call(patch, "effect")) {
            deg.effect = patch.effect;
            deg.raw.effect = patch.effect;
        }
        if (Object.prototype.hasOwnProperty.call(patch, "inherits_conditions")) {
            deg.inherits_conditions = Boolean(patch.inherits_conditions);
            deg.raw.inherits_conditions = deg.inherits_conditions;
        }
        if (Object.prototype.hasOwnProperty.call(patch, "condition_ids")) {
            deg.condition_ids = patch.condition_ids;
            deg.raw.condition_ids = patch.condition_ids;
        }
        for (const key of PROPERTY_KEYS) {
            if (Object.prototype.hasOwnProperty.call(patch, key)) {
                deg.raw[key] = patch[key];
                if (!deg.properties) deg.properties = {};
                if (patch[key] === null || patch[key] === "") {
                    /* héritage : on ne force pas properties */
                } else {
                    deg.properties[key] = patch[key];
                }
            }
        }
        markDirty();
    }

    /**
     * @returns {list<object>}
     */
    function buildSyncPayload() {
        return editableDegrees.value.map((deg) => {
            const raw = deg.raw || {};
            const body = {
                required_level: Number(deg.required_level),
                note: raw.note ?? deg.note ?? null,
                effect: raw.effect ?? null,
                inherits_conditions: raw.inherits_conditions !== false,
                condition_ids: Array.isArray(raw.condition_ids) ? raw.condition_ids : [],
            };
            if (deg.id) {
                body.id = Number(deg.id);
            }
            for (const key of PROPERTY_KEYS) {
                body[key] = Object.prototype.hasOwnProperty.call(raw, key) ? raw[key] : null;
            }
            return body;
        });
    }

    async function flushAll() {
        if (!capabilityId.value) return false;
        saving.value = true;
        errorMessage.value = "";
        try {
            const { data } = await axios.put(`/api/capabilities/${capabilityId.value}/degrees`, {
                degrees: buildSyncPayload(),
            });
            degreesPayload.value = data?.data || degreesPayload.value;
            if (activeIndex.value >= editableDegrees.value.length) {
                activeIndex.value = Math.max(0, editableDegrees.value.length - 1);
            }
            dirty.value = false;
            return true;
        } catch (err) {
            errorMessage.value =
                err.response?.data?.message || "Impossible d’enregistrer les paliers.";
            return false;
        } finally {
            saving.value = false;
        }
    }

    async function reloadDegrees() {
        const { data } = await axios.get(`/api/capabilities/${capabilityId.value}/degrees`);
        degreesPayload.value = data?.data || { degrees: [], degree_levels: [], default_index: 0 };
        dirty.value = false;
        errorMessage.value = "";
        return degreesPayload.value;
    }

    return {
        PROPERTY_KEYS,
        degreesPayload,
        editableDegrees,
        baseDegree,
        active,
        activeIndex,
        dirty,
        saving,
        errorMessage,
        markDirty,
        selectDegree,
        addDegree,
        deleteActiveDegree,
        patchActiveRaw,
        flushAll,
        reloadDegrees,
        parseBaseLevel,
    };
}
