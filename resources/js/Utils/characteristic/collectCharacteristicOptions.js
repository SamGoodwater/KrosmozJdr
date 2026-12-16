/**
 * Aplatit le catalogue Pinia `/api/characteristics` en options de sélection filtrables.
 *
 * @example
 * collectCharacteristicOptions(catalog, { groups: ['creature'], natures: ['intrinsic'] })
 */

import {
    mergeCharacteristicSearchFilters,
    parseCharacteristicSearchQuery,
} from '@/Utils/characteristic/characteristicSearchQuery.js';

/**
 * Clés legacy (bonus plats seed / scrap) → clés catalogue.
 * Ex. `temporary_life_points` → `pv_temporaires_consumable`.
 *
 * @type {Readonly<Record<string, string>>}
 */
export const BONUS_CHARACTERISTIC_KEY_ALIASES = Object.freeze({
    temporary_life_points: 'pv_temporaires_consumable',
    shield_points: 'bouclier_consumable',
    life_points_restore: 'soin_consumable',
    wakfu_recharge: 'wakfu_reserve_consumable',
});

/**
 * Candidats de lookup pour une clé de bonus (alias + suffixes de groupe).
 *
 * @param {string} key
 * @returns {string[]}
 *
 * @example
 * characteristicKeyLookupCandidates('temporary_life_points')
 * // ['temporary_life_points', 'pv_temporaires_consumable', …]
 */
export function characteristicKeyLookupCandidates(key) {
    const k = String(key || '').trim();
    if (!k) return [];
    const out = [k];
    const alias = BONUS_CHARACTERISTIC_KEY_ALIASES[k];
    if (alias) out.push(alias);
    for (const suffix of ['_consumable', '_object', '_creature', '_spell']) {
        if (!k.endsWith(suffix)) {
            out.push(`${k}${suffix}`);
        }
    }
    return [...new Set(out)];
}

/**
 * @param {Record<string, unknown>} catalog
 * @param {string} key
 * @returns {Record<string, unknown>|null}
 */
function resolveCharacteristicMetaExact(catalog, key) {
    const direct = catalog[key];
    if (direct && typeof direct === 'object' && (direct.name || direct.short_name || direct.key)) {
        return direct;
    }
    for (const bucket of Object.values(catalog)) {
        if (!bucket || typeof bucket !== 'object') continue;
        for (const map of Object.values(bucket)) {
            if (!map || typeof map !== 'object' || Array.isArray(map)) continue;
            const hit = map[key];
            if (hit && typeof hit === 'object') return hit;
            for (const meta of Object.values(map)) {
                if (meta && typeof meta === 'object' && String(meta.key || '') === String(key)) {
                    return meta;
                }
            }
        }
    }
    return null;
}

/**
 * Résout une meta dans le catalogue plat ou imbriqué (API `/api/characteristics`).
 * Accepte les clés legacy de bonus plats (consommables seed).
 *
 * @param {Record<string, unknown>|null|undefined} catalog
 * @param {string} key
 * @returns {Record<string, unknown>|null}
 */
export function resolveCharacteristicMetaFromCatalog(catalog, key) {
    if (!key || !catalog || typeof catalog !== 'object') return null;
    for (const candidate of characteristicKeyLookupCandidates(key)) {
        const hit = resolveCharacteristicMetaExact(catalog, candidate);
        if (hit) return hit;
    }
    return null;
}

/** Maps API bucket → sources de meta à scanner. */
const GROUP_SOURCE_KEYS = {
    creature: ['byDbColumn', 'byComputedKey'],
    spell: ['byDbColumn', 'byCharacteristicKey'],
    capability: ['byDbColumn', 'byCharacteristicKey'],
    item: ['byDbColumn', 'byCharacteristicKey'],
    consumable: ['byDbColumn', 'byCharacteristicKey'],
    resource: ['byDbColumn', 'byCharacteristicKey'],
    panoply: ['byDbColumn', 'byCharacteristicKey'],
};

/**
 * @param {unknown} text
 * @returns {string}
 */
function normalize(text) {
    return String(text ?? '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/\p{Diacritic}/gu, '');
}

/**
 * @param {Record<string, object>|null|undefined} catalog
 * @param {{
 *   groups?: string[],
 *   natures?: string[],
 *   statuses?: string[],
 *   text?: string,
 * }} [filters]
 * @returns {Array<{
 *   value: string,
 *   label: string,
 *   group: string,
 *   nature: string|null,
 *   status: string|null,
 *   icon: string|null,
 *   color: string|null,
 *   short_name: string|null,
 *   name: string|null,
 *   helper: string|null,
 *   unit: string|null,
 *   type: string|null,
 *   limit_min: string|null,
 *   limit_max: string|null,
 *   default_value: string|null,
 * }>}
 */
export function collectCharacteristicOptions(catalog, filters = {}) {
    const groupsFilter = Array.isArray(filters.groups) ? filters.groups.filter(Boolean) : [];
    const naturesFilter = Array.isArray(filters.natures) ? filters.natures.filter(Boolean) : [];
    const statusesFilter = Array.isArray(filters.statuses) ? filters.statuses.filter(Boolean) : [];
    const textNeedle = normalize(filters.text ?? '');

    const root = catalog && typeof catalog === 'object' ? catalog : {};
    const groupKeys = groupsFilter.length
        ? groupsFilter.filter((g) => GROUP_SOURCE_KEYS[g])
        : Object.keys(GROUP_SOURCE_KEYS).filter((g) => root[g]);

    /** @type {Map<string, object>} */
    const byKey = new Map();

    for (const group of groupKeys) {
        const bucket = root[group];
        if (!bucket || typeof bucket !== 'object') continue;
        const sources = GROUP_SOURCE_KEYS[group] || [];
        for (const sourceKey of sources) {
            const map = bucket[sourceKey];
            if (!map || typeof map !== 'object') continue;
            for (const meta of Object.values(map)) {
                if (!meta || typeof meta !== 'object') continue;
                const key = String(meta.key || meta.db_column || '').trim();
                if (!key) continue;

                const nature = meta.nature != null && meta.nature !== '' ? String(meta.nature) : null;
                const status = meta.status != null && meta.status !== '' ? String(meta.status) : null;

                // Nature / statut absents = payload legacy : on garde l'entrée.
                if (naturesFilter.length && nature && !naturesFilter.includes(nature)) {
                    continue;
                }
                if (statusesFilter.length && status && !statusesFilter.includes(status)) {
                    continue;
                }

                const name = meta.name != null ? String(meta.name) : '';
                const shortName = meta.short_name != null ? String(meta.short_name) : '';
                const label = shortName || name || key;

                if (textNeedle) {
                    const hay = normalize(`${label} ${name} ${shortName} ${key}`);
                    if (!hay.includes(textNeedle)) continue;
                }

                if (byKey.has(key)) continue;

                byKey.set(key, {
                    value: key,
                    label,
                    group,
                    nature,
                    status,
                    icon: meta.icon ?? null,
                    color: meta.color ?? null,
                    short_name: shortName || null,
                    name: name || null,
                    helper: meta.helper != null && String(meta.helper).trim() !== ''
                        ? String(meta.helper)
                        : null,
                    unit: meta.unit != null && String(meta.unit).trim() !== '' ? String(meta.unit) : null,
                    type: meta.type != null && String(meta.type).trim() !== '' ? String(meta.type) : null,
                    limit_min: meta.limit_min != null && String(meta.limit_min).trim() !== ''
                        ? String(meta.limit_min)
                        : null,
                    limit_max: meta.limit_max != null && String(meta.limit_max).trim() !== ''
                        ? String(meta.limit_max)
                        : null,
                    default_value: meta.default_value != null && String(meta.default_value).trim() !== ''
                        ? String(meta.default_value)
                        : null,
                });
            }
        }
    }

    return [...byKey.values()].sort((a, b) =>
        String(a.label).localeCompare(String(b.label), 'fr', { sensitivity: 'base' }),
    );
}

/**
 * Options à partir des filtres UI + éventuelle requête DSL dans le champ recherche.
 *
 * @param {Record<string, object>|null|undefined} catalog
 * @param {{
 *   groups?: string[],
 *   natures?: string[],
 *   statuses?: string[],
 * }} uiFilters
 * @param {string} [rawQuery]
 */
export function collectCharacteristicOptionsFromQuery(catalog, uiFilters = {}, rawQuery = '') {
    const parsed = parseCharacteristicSearchQuery(rawQuery);
    const merged = mergeCharacteristicSearchFilters(uiFilters, parsed);
    return collectCharacteristicOptions(catalog, {
        ...merged,
        text: parsed.text,
    });
}
