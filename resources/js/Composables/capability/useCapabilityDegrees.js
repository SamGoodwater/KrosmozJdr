/**
 * Paliers affichés pour une capacité (base + degrees résolus).
 *
 * @module Composables/capability/useCapabilityDegrees
 */
import { computed, unref } from "vue";

/**
 * @param {object|null|undefined} deg
 * @param {number} [index]
 * @returns {number}
 */
export function capabilityDegreeLevelNumber(deg, index = 0) {
    const lvl = Number(deg?.required_level);
    if (!Number.isNaN(lvl) && lvl > 0) {
        return lvl;
    }
    const pos = Number(deg?.position);
    if (!Number.isNaN(pos) && pos >= 0) {
        return pos === 0 ? 1 : pos;
    }
    return index + 1;
}

/**
 * @param {object|null|undefined} deg
 * @param {number} [index]
 * @returns {string}
 */
export function capabilityDegreeTabLabel(deg, index = 0) {
    return `Niv ${capabilityDegreeLevelNumber(deg, index)}`;
}

/**
 * @param {object|null|undefined} capability
 * @returns {object|null}
 */
function readDegreesPayload(capability) {
    if (!capability) return null;
    return (
        capability.capability_degrees
        ?? capability.capabilityDegrees
        ?? capability._data?.capability_degrees
        ?? null
    );
}

/**
 * Liste des paliers résolus (base incluse). Sans paliers supplémentaires → un seul onglet « base ».
 *
 * @param {import('vue').MaybeRefOrGetter<object|null|undefined>} capabilityRef
 */
export function useCapabilityDegrees(capabilityRef) {
    const degrees = computed(() => {
        const capability = unref(capabilityRef);
        const payload = readDegreesPayload(capability);
        const list = Array.isArray(payload?.degrees) ? payload.degrees : [];
        if (list.length > 0) {
            return list;
        }
        // Fallback : un seul palier synthétique depuis la fiche.
        if (!capability) return [];
        const data = capability._data || capability;
        return [
            {
                id: null,
                is_base: true,
                position: 0,
                required_level: Number.parseInt(String(data.level ?? "1"), 10) || 1,
                note: null,
                properties: {
                    pa: data.pa,
                    pa_from_wakfu_reserve: data.pa_from_wakfu_reserve,
                    po: data.po,
                    po_editable: data.po_editable,
                    time_before_use_again: data.time_before_use_again,
                    casting_time: data.casting_time,
                    duration: data.duration,
                    ritual_available: data.ritual_available,
                    powerful: data.powerful,
                },
                effect: data.effect ?? "",
                conditions: data.conditions ?? [],
                condition_ids: (data.conditions || []).map((c) => c.id).filter(Boolean),
            },
        ];
    });

    const hasMultipleDegrees = computed(() => degrees.value.length > 1);

    const degreeLevels = computed(() => {
        const payload = readDegreesPayload(unref(capabilityRef));
        if (Array.isArray(payload?.degree_levels)) {
            return payload.degree_levels.map((n) => Number(n)).filter((n) => Number.isFinite(n));
        }
        return degrees.value
            .filter((d) => !d.is_base)
            .map((d) => Number(d.required_level))
            .filter((n) => Number.isFinite(n) && n > 0);
    });

    return {
        degrees,
        hasMultipleDegrees,
        degreeLevels,
    };
}
