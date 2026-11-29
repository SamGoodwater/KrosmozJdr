/**
 * Capacité vue au palier actif : clone avec `_data` surchargé.
 *
 * @param {import('@/Models/Entity/Capability').Capability|object|null} base
 * @param {{ properties?: object, effect?: string, conditions?: Array, note?: string|null }|null} degree
 * @returns {import('@/Models/Entity/Capability').Capability|object|null}
 *
 * @example
 * const usage = buildCapabilityActiveDegreeEntity(cap, activeDegree);
 */
export function buildCapabilityActiveDegreeEntity(base, degree) {
    if (!base || !degree) {
        return base;
    }
    const propsDeg = degree.properties || {};
    const merged = { ...(base._data || {}) };
    for (const [k, v] of Object.entries(propsDeg)) {
        if (v !== null && v !== undefined) {
            merged[k] = v;
        }
    }
    if (degree.effect != null) {
        merged.effect = degree.effect;
    }
    if (Array.isArray(degree.conditions)) {
        merged.conditions = degree.conditions;
    }
    if (degree.note != null) {
        merged._active_degree_note = degree.note;
    }
    merged._active_degree_properties = propsDeg;

    const Ctor = base.constructor;
    if (typeof Ctor === "function" && Ctor !== Object) {
        try {
            return new Ctor(merged);
        } catch {
            /* repli */
        }
    }
    return { ...base, _data: merged, ...merged };
}
