/**
 * Instantané pour surbriller les valeurs qui changent entre paliers de capacité.
 *
 * @module Composables/capability/capabilityDegreeFlash
 */
import { buildCapabilityActiveDegreeEntity } from "@/Utils/Entity/capabilityActiveDegreeEntity";

/**
 * @param {object|null|undefined} entity - Capacité déjà vue au palier actif
 * @param {object|null|undefined} degree
 * @returns {Record<string, string>}
 */
export function buildCapabilityDegreeFlashSnapshot(entity, degree) {
    const data = entity?._data || entity || {};
    const read = (key) => {
        const v = data[key] ?? entity?.[key];
        return v == null ? "" : String(v);
    };

    const conditionIds = Array.isArray(degree?.condition_ids)
        ? degree.condition_ids.join(",")
        : Array.isArray(degree?.conditions)
          ? degree.conditions.map((c) => c?.id).filter(Boolean).join(",")
          : "";

    return {
        pa: `${read("pa")}|${read("pa_from_wakfu_reserve")}`,
        po: `${read("po")}|${read("po_editable")}`,
        cooldown: read("time_before_use_again"),
        casting: read("casting_time"),
        duration: read("duration"),
        effect: read("effect"),
        conditions: conditionIds,
        powerful: read("powerful"),
        ritual: read("ritual_available"),
    };
}

/**
 * @param {object|null} base
 * @param {object|null} degree
 * @returns {Record<string, string>}
 */
export function buildCapabilityDegreeFlashSnapshotFromBase(base, degree) {
    const usage = buildCapabilityActiveDegreeEntity(base, degree);
    return buildCapabilityDegreeFlashSnapshot(usage, degree);
}
