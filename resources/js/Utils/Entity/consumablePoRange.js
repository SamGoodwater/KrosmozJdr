/**
 * Portée consommable : un chiffre N = 0–N ; un intervalle X-Y = min–max.
 * Affiche la conversion cases → mètres (1 case = 1,5 m).
 *
 * @module Utils/Entity/consumablePoRange
 */

import { formatPoRange, parsePoRange } from '@/Utils/Entity/poRange.js';
import {
    formatNumberFrOneDecimal,
    metersFromCases,
    parseLiteralDisplacementNumber,
} from '@/Utils/Entity/displacementFormat.js';

/**
 * @param {unknown} value
 * @returns {string|null}
 */
function asLiteralOrNull(value) {
    if (value == null || String(value).trim() === '') return null;
    const n = parseLiteralDisplacementNumber(String(value));
    return n === null ? null : String(n);
}

/**
 * Convertit la saisie compacte : `5` → 0–5 ; `2-6` → 2–6 ; vide/`0` → 0–0.
 *
 * @param {unknown} value
 * @returns {{ po_min: string, po_max: string }}
 *
 * @example
 * parseConsumablePoRange('5') // { po_min: '0', po_max: '5' }
 * parseConsumablePoRange('2-6') // { po_min: '2', po_max: '6' }
 */
export function parseConsumablePoRange(value) {
    const raw = value == null ? '' : String(value).trim();
    if (!raw || /^[-–—]\s*$/.test(raw)) {
        return { po_min: '0', po_max: '0' };
    }

    let bracketDepth = 0;
    let separator = -1;
    for (let i = 0; i < raw.length; i += 1) {
        const char = raw[i];
        if (char === '[') bracketDepth += 1;
        if (char === ']') bracketDepth = Math.max(0, bracketDepth - 1);
        if (bracketDepth === 0 && ['-', '–', '—'].includes(char)) {
            separator = i;
            break;
        }
    }

    if (separator < 0) {
        const single = raw;
        if (single === '0') {
            return { po_min: '0', po_max: '0' };
        }
        return { po_min: '0', po_max: single };
    }

    const parsed = parsePoRange(raw);
    return {
        po_min: parsed.po_min != null && String(parsed.po_min).trim() !== '' ? String(parsed.po_min) : '0',
        po_max: parsed.po_max != null && String(parsed.po_max).trim() !== '' ? String(parsed.po_max) : '0',
    };
}

/**
 * Affichage compact pour l’édition : 0–N → `N` ; sinon `X-Y`.
 *
 * @param {unknown} poMin
 * @param {unknown} poMax
 * @returns {string}
 *
 * @example
 * formatConsumablePoRange('0', '5') // '5'
 * formatConsumablePoRange('2', '6') // '2-6'
 */
export function formatConsumablePoRange(poMin, poMax) {
    const min = poMin == null ? '' : String(poMin).trim();
    const max = poMax == null ? '' : String(poMax).trim();
    if (!min && !max) return '0';

    const minLit = asLiteralOrNull(min || '0');
    const maxLit = asLiteralOrNull(max || min || '0');
    if (minLit === '0' && maxLit != null) {
        return maxLit;
    }
    return formatPoRange(min || '0', max || min || '0') || '0';
}

/**
 * Hint mètres sous le champ portée : `(0–7,5 m)` ou `(0 m)`.
 *
 * @param {unknown} poMin
 * @param {unknown} poMax
 * @returns {string}
 */
export function formatConsumablePoMetersHint(poMin, poMax) {
    const minN = parseLiteralDisplacementNumber(poMin ?? '0');
    const maxN = parseLiteralDisplacementNumber(poMax ?? poMin ?? '0');
    if (minN === null || maxN === null) {
        return 'Portée en cases (1 case = 1,5 m). Un chiffre N = 0–N.';
    }
    const minM = metersFromCases(minN);
    const maxM = metersFromCases(maxN);
    if (minN === maxN) {
        return `(${formatNumberFrOneDecimal(minN)} case${Math.abs(minN - 1) < 1e-9 ? '' : 's'} · ${formatNumberFrOneDecimal(minM)} m)`;
    }
    return `(${formatNumberFrOneDecimal(minN)}–${formatNumberFrOneDecimal(maxN)} cases · ${formatNumberFrOneDecimal(minM)}–${formatNumberFrOneDecimal(maxM)} m)`;
}

/**
 * Libellé lecture : masque 0 (individuel) ; sinon portée + mètres.
 *
 * @param {unknown} poMin
 * @param {unknown} poMax
 * @returns {string|null}
 */
export function formatConsumablePoDisplay(poMin, poMax) {
    const minN = parseLiteralDisplacementNumber(poMin ?? '');
    const maxN = parseLiteralDisplacementNumber(poMax ?? '');
    if (minN === null && maxN === null) {
        const compact = formatConsumablePoRange(poMin, poMax);
        return compact === '0' ? null : compact;
    }
    const min = minN ?? 0;
    const max = maxN ?? min;
    if (min === 0 && max === 0) return null;
    const rangeLabel = min === 0 ? String(max) : `${min}-${max}`;
    const hint = formatConsumablePoMetersHint(min, max);
    return `${rangeLabel} ${hint}`.trim();
}
