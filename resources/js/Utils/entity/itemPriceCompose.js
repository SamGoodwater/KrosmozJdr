/**
 * Composition du prix équipement (base selon toggles + modes ajouter / multiplier / formule).
 *
 * @module Utils/entity/itemPriceCompose
 */

/**
 * @param {number} bonusPrice
 * @param {number} resourcesPrice
 * @param {boolean} includeBonus
 * @param {boolean} includeResources
 * @returns {number}
 */
export function composeBasePrice(bonusPrice, resourcesPrice, includeBonus, includeResources) {
    const bonus = includeBonus ? Math.max(0, Math.round(Number(bonusPrice) || 0)) : 0;
    const resources = includeResources ? Math.max(0, Math.round(Number(resourcesPrice) || 0)) : 0;
    return bonus + resources;
}

/**
 * Construit la formule persistée selon le mode UI.
 *
 * @param {'add'|'multiply'|'custom'} mode
 * @param {string} adjustValue
 * @param {boolean} totalForced
 * @returns {string}
 */
export function buildPriceFormula(mode, adjustValue, totalForced = false) {
    const raw = String(adjustValue ?? '').trim();
    if (totalForced || mode === 'custom') {
        return raw;
    }
    if (!raw || raw === '0') {
        return mode === 'add' ? '' : '';
    }
    if (mode === 'add') {
        return `[base_price] + ${raw}`;
    }
    if (mode === 'multiply') {
        return `[base_price] * ${raw}`;
    }
    return raw;
}

/**
 * Aperçu total côté client (miroir simplifié du backend).
 *
 * @param {object} opts
 * @param {number} opts.bonusPrice
 * @param {number} opts.resourcesPrice
 * @param {boolean} opts.includeBonus
 * @param {boolean} opts.includeResources
 * @param {'add'|'multiply'|'custom'} opts.mode
 * @param {string} opts.adjustValue
 * @param {boolean} opts.totalForced
 * @returns {number}
 */
export function previewComposedTotal(opts) {
    const bonus = Math.max(0, Math.round(Number(opts.bonusPrice) || 0));
    const resources = Math.max(0, Math.round(Number(opts.resourcesPrice) || 0));
    const base = composeBasePrice(bonus, resources, opts.includeBonus, opts.includeResources);
    const raw = String(opts.adjustValue ?? '').trim();
    const forced = Boolean(opts.totalForced);

    if (!raw) {
        return base;
    }

    if (forced || opts.mode === 'custom') {
        const replaced = raw
            .replace(/\[bonus_price\]/gi, String(bonus))
            .replace(/\[calculated_price\]/gi, String(bonus))
            .replace(/\[resources_price\]/gi, String(resources))
            .replace(/\[combined_price\]/gi, String(bonus + resources))
            .replace(/\[base_price\]/gi, String(base));
        if (/^-?\d+(\.\d+)?$/.test(replaced)) {
            return Math.max(0, Math.round(Number(replaced)));
        }
        try {
            // eslint-disable-next-line no-new-func
            const v = Function(`"use strict"; return (${replaced});`)();
            return Number.isFinite(Number(v)) ? Math.max(0, Math.round(Number(v))) : base;
        } catch {
            return base;
        }
    }

    const n = Number(raw);
    if (!Number.isFinite(n)) {
        return base;
    }
    if (opts.mode === 'multiply') {
        return Math.max(0, Math.round(base * n));
    }
    return Math.max(0, Math.round(base + n));
}

/**
 * Hydrate mode + valeur depuis une formule stockée.
 *
 * @param {string|null|undefined} formula
 * @param {number|null|undefined} legacyCustom
 * @param {boolean} totalForced
 * @returns {{ mode: 'add'|'multiply'|'custom', adjustValue: string }}
 */
export function hydratePriceCompose(formula, legacyCustom, totalForced) {
    const forced = Boolean(totalForced);
    const text = formula != null ? String(formula).trim() : '';
    if (forced && text) {
        return { mode: 'custom', adjustValue: text };
    }
    if (!text) {
        if (legacyCustom != null && Number(legacyCustom) !== 0) {
            return { mode: 'add', adjustValue: String(legacyCustom) };
        }
        return { mode: 'add', adjustValue: '' };
    }
    const addMatch = text.match(/^\[(?:base_price|calculated_price)\]\s*\+\s*(.+)$/i);
    const mulMatch = text.match(/^\[(?:base_price|calculated_price)\]\s*\*\s*(.+)$/i);
    if (addMatch) {
        return { mode: 'add', adjustValue: addMatch[1].trim() };
    }
    if (mulMatch) {
        return { mode: 'multiply', adjustValue: mulMatch[1].trim() };
    }
    return { mode: 'custom', adjustValue: text };
}
