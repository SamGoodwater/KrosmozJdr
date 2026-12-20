/**
 * Normalisation et hydratation des lignes `bonus_entries` d’équipement.
 *
 * @module Utils/entity/itemBonusEntries
 */

import { resolveCharacteristicMetaFromCatalog } from '@/Utils/characteristic/collectCharacteristicOptions.js';
import { shortBonusKey } from '@/Utils/entity/panoplyBonus.js';

export const ITEM_BONUS_ENTRY_TYPES = Object.freeze([
    'characteristic',
    'trait',
    'capability',
    'spell',
    'text',
    'degree',
]);

/**
 * @returns {string}
 */
export function createBonusEntryId() {
    return `be_${Date.now().toString(36)}_${Math.random().toString(36).slice(2, 8)}`;
}

/**
 * @param {unknown} raw
 * @returns {Record<string, unknown>}
 */
export function decodeFlatBonus(raw) {
    if (raw == null || raw === '') return {};
    if (typeof raw === 'object' && !Array.isArray(raw)) return { ...raw };
    if (typeof raw !== 'string') return {};
    try {
        const decoded = JSON.parse(raw);
        if (decoded && typeof decoded === 'object' && !Array.isArray(decoded)) {
            return decoded;
        }
    } catch {
        // ignore
    }
    return {};
}

/**
 * Construit des lignes caractéristique depuis bonus/effect plats.
 *
 * @param {unknown} bonus
 * @param {unknown} effect
 * @returns {Array<Record<string, unknown>>}
 */
export function entriesFromFlatBonusEffect(bonus, effect) {
    const map = decodeFlatBonus(bonus);
    const source = Object.keys(map).length ? map : decodeFlatBonus(effect);
    return Object.entries(source)
        .filter(([key]) => typeof key === 'string' && key.trim() !== '')
        .map(([key, value]) => ({
            id: `legacy_${key}`,
            type: 'characteristic',
            characteristic_key: shortBonusKey(key),
            value: typeof value === 'number' || typeof value === 'string' ? value : String(value ?? ''),
            condition: null,
            comment: null,
        }));
}

/**
 * Hydrate les entrées pour l’éditeur (repli sur le plat si vide).
 *
 * @param {unknown} bonusEntries
 * @param {unknown} bonus
 * @param {unknown} effect
 * @returns {Array<Record<string, unknown>>}
 */
export function hydrateBonusEntries(bonusEntries, bonus, effect) {
    if (Array.isArray(bonusEntries) && bonusEntries.length > 0) {
        return bonusEntries.map((row) => normalizeEntry(row)).filter(Boolean);
    }
    return entriesFromFlatBonusEffect(bonus, effect);
}

/**
 * @param {unknown} row
 * @returns {Record<string, unknown>|null}
 */
export function normalizeEntry(row) {
    if (!row || typeof row !== 'object') return null;
    const type = String(row.type || '');
    if (!ITEM_BONUS_ENTRY_TYPES.includes(type)) return null;
    const base = {
        id: row.id != null ? String(row.id) : createBonusEntryId(),
        type,
        condition: emptyToNull(row.condition),
        comment: emptyToNull(row.comment),
    };
    switch (type) {
        case 'characteristic': {
            const key = shortBonusKey(row.characteristic_key || row.key || '');
            if (!key) return null;
            return { ...base, characteristic_key: key, value: row.value ?? '' };
        }
        case 'trait':
        case 'capability':
        case 'spell': {
            const entityId = Number(row.entity_id || 0);
            if (!Number.isFinite(entityId) || entityId <= 0) return null;
            return {
                ...base,
                entity_id: entityId,
                entity_name: emptyToNull(row.entity_name) || null,
            };
        }
        case 'text': {
            const text = String(row.text || '').trim();
            if (!text) return null;
            return { ...base, text };
        }
        case 'degree': {
            const degreeId = Number(row.degree_id || 0);
            if (!Number.isFinite(degreeId) || degreeId <= 0) return null;
            return { ...base, degree_id: degreeId };
        }
        default:
            return null;
    }
}

/**
 * Payload prêt pour le PATCH (filtre les lignes incomplètes du brouillon).
 *
 * @param {Array<Record<string, unknown>>} entries
 * @returns {Array<Record<string, unknown>>}
 */
export function serializeBonusEntriesForSubmit(entries) {
    if (!Array.isArray(entries)) return [];
    return entries.map((row) => normalizeEntry(row)).filter(Boolean);
}

/**
 * Formate une valeur de bonus : `+2` / `−3` si numérique, sinon tel quel.
 *
 * @param {unknown} raw
 * @returns {{ text: string, kind: 'bonus'|'malus'|'plain', numeric: number|null }}
 *
 * @example
 * formatSignedBonusValue(2); // { text: '+2', kind: 'bonus', numeric: 2 }
 */
export function formatSignedBonusValue(raw) {
    if (raw == null || String(raw).trim() === '') {
        return { text: '', kind: 'plain', numeric: null };
    }
    const original = String(raw).trim();
    if (!/^[+-]?\d+(?:[.,]\d+)?$/.test(original)) {
        return { text: original, kind: 'plain', numeric: null };
    }
    const numeric = Number(original.replace(',', '.'));
    if (!Number.isFinite(numeric)) {
        return { text: original, kind: 'plain', numeric: null };
    }
    if (numeric > 0) {
        return { text: `+${String(numeric)}`, kind: 'bonus', numeric };
    }
    if (numeric < 0) {
        return { text: `−${String(Math.abs(numeric))}`, kind: 'malus', numeric };
    }
    return { text: '0', kind: 'plain', numeric: 0 };
}

/**
 * Meta d’affichage pour une entrée caractéristique (libellé, icône, couleur).
 *
 * @param {Record<string, unknown>} entry
 * @param {Record<string, unknown>} [characteristics]
 * @returns {{
 *   label: string,
 *   name: string,
 *   value: string,
 *   signed: ReturnType<typeof formatSignedBonusValue>,
 *   icon: string|null,
 *   color: string|null,
 *   key: string,
 * }}
 */
export function bonusCharacteristicDisplay(entry, characteristics = {}) {
    const rawKey = String(entry?.characteristic_key || entry?.key || '').trim();
    const meta = resolveCharacteristicMetaFromCatalog(characteristics, rawKey) || {};
    const resolvedKey = String(meta.key || rawKey || '').trim();
    const name = String(meta.short_name || meta.name || rawKey || '').trim();
    const value = entry?.value != null && String(entry.value).trim() !== ''
        ? String(entry.value).trim()
        : '';
    const signed = formatSignedBonusValue(value);
    return {
        key: resolvedKey,
        name,
        value,
        signed,
        label: `${name} ${signed.text || value}`.trim(),
        icon: meta.icon != null && String(meta.icon).trim() !== '' ? String(meta.icon) : null,
        color: meta.color != null && String(meta.color).trim() !== '' ? String(meta.color) : null,
    };
}

/**
 * Libellé court pour une carte d’entrée.
 *
 * @param {Record<string, unknown>} entry
 * @param {Record<string, { name?: string, short_name?: string }>} [characteristics]
 * @returns {string}
 */
export function bonusEntryLabel(entry, characteristics = {}) {
    if (!entry) return '';
    switch (entry.type) {
        case 'characteristic': {
            return bonusCharacteristicDisplay(entry, characteristics).label;
        }
        case 'trait':
        case 'capability':
        case 'spell':
            return entry.entity_name || `#${entry.entity_id}`;
        case 'text':
            return String(entry.text || '').slice(0, 80);
        case 'degree':
            return `Degré #${entry.degree_id}`;
        default:
            return entry.type || '';
    }
}

/**
 * @param {unknown} value
 * @returns {string|null}
 */
function emptyToNull(value) {
    if (value == null) return null;
    const text = String(value).trim();
    return text === '' ? null : text;
}
