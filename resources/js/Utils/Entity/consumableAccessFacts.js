/**
 * Faits d’accès général d’un consommable (colonnes, pas degrés d’effet).
 *
 * @module Utils/Entity/consumableAccessFacts
 */

import { formatConsumablePoDisplay } from '@/Utils/Entity/consumablePoRange.js';
import { getAreaDisplayShape, getAreaHumanReadable } from '@/Utils/Entity/Areas.js';

/**
 * @param {unknown} entity
 * @returns {Record<string, unknown>}
 */
function rawData(entity) {
    if (!entity || typeof entity !== 'object') return {};
    if (entity._data && typeof entity._data === 'object') return { ...entity._data, ...entity };
    return entity;
}

/**
 * @param {Record<string, unknown>} data
 * @param {string} snake
 * @param {string} [camel]
 * @returns {unknown}
 */
function read(data, snake, camel) {
    if (data[snake] != null && String(data[snake]).trim() !== '') return data[snake];
    if (camel && data[camel] != null && String(data[camel]).trim() !== '') return data[camel];
    return data[snake] ?? (camel ? data[camel] : null);
}

/**
 * @param {unknown} entity
 * @returns {{
 *   poLabel: string|null,
 *   area: string|null,
 *   areaLabel: string|null,
 *   duration: string|null,
 *   castingTime: string|null,
 *   hasAny: boolean,
 * }}
 *
 * @example
 * buildConsumableAccessFacts({ duration: '2 jours', po_min: '0', po_max: '5' })
 */
export function buildConsumableAccessFacts(entity) {
    const data = rawData(entity);
    const poMin = read(data, 'po_min', 'poMin');
    const poMax = read(data, 'po_max', 'poMax');
    const poLabel = formatConsumablePoDisplay(poMin, poMax);

    const areaRaw = (() => {
        const v = read(data, 'area');
        return v != null ? String(v).trim() : '';
    })();
    const areaShape = areaRaw ? getAreaDisplayShape(areaRaw) : null;
    const showArea = Boolean(areaRaw) && areaShape && areaShape !== 'point';

    const durationRaw = read(data, 'duration');
    const duration = durationRaw != null ? String(durationRaw).trim() : '';
    const castingRaw = read(data, 'casting_time', 'castingTime');
    const castingTime = castingRaw != null ? String(castingRaw).trim() : '';

    return {
        poLabel,
        area: showArea ? areaRaw : null,
        areaLabel: showArea ? getAreaHumanReadable(areaRaw) : null,
        duration: duration || null,
        castingTime: castingTime || null,
        hasAny: Boolean(poLabel || showArea || duration || castingTime),
    };
}
