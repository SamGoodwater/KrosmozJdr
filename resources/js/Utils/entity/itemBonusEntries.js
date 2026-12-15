/**
 * Normalisation et hydratation des lignes `bonus_entries` d’équipement.
 *
 * @module Utils/entity/itemBonusEntries
 */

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
    if (Array.isArray(raw)) {
        return mapFromDofusEffects(raw);
    }
    if (typeof raw === 'object') return { ...raw };
    if (typeof raw !== 'string') return {};
    try {
        const decoded = JSON.parse(raw);
        if (Array.isArray(decoded)) {
            return mapFromDofusEffects(decoded);
        }
        if (decoded && typeof decoded === 'object') {
            return decoded;
        }
    } catch {
        // ignore
    }
    return {};
}

/**
 * Construit des lignes caractéristique depuis bonus/effect plats.
 * `effect` (Krosmoz) prime sur `bonus` (souvent JSON DofusDB brut).
 *
 * @param {unknown} bonus
 * @param {unknown} effect
 * @returns {Array<Record<string, unknown>>}
 */
export function entriesFromFlatBonusEffect(bonus, effect) {
    const fromEffect = decodeFlatBonus(effect);
    const source = Object.keys(fromEffect).length ? fromEffect : decodeFlatBonus(bonus);
    return Object.entries(source)
        .filter(([key]) => typeof key === 'string' && key.trim() !== '')
        .map(([key, value]) => ({
            id: `legacy_${key}`,
            type: 'characteristic',
            characteristic_key: key,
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
            const key = String(row.characteristic_key || row.key || '').trim();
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
            const meta = characteristics[entry.characteristic_key] || {};
            const name = meta.short_name || meta.name || entry.characteristic_key;
            return `${name} ${entry.value ?? ''}`.trim();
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

/**
 * Miroir front de KrosmozItemBonusDecoder pour les listes d’effets DofusDB.
 *
 * @param {unknown[]} effects
 * @returns {Record<string, number>}
 */
function mapFromDofusEffects(effects) {
    const out = {};
    if (!Array.isArray(effects)) return out;
    for (const effect of effects) {
        if (!effect || typeof effect !== 'object') continue;
        const charId = Number.isFinite(Number(effect.characteristic))
            ? Number(effect.characteristic)
            : null;
        const elementId = Number.isFinite(Number(effect.elementId))
            ? Number(effect.elementId)
            : null;
        const key = shortKeyFromDofus(charId, elementId);
        if (!key) continue;
        const value = dofusEffectValue(effect);
        if (value === 0) continue;
        out[key] = (out[key] || 0) + value;
    }
    return out;
}

/**
 * @param {number|null} characteristicId
 * @param {number|null} elementId
 * @returns {string|null}
 */
function shortKeyFromDofus(characteristicId, elementId) {
    switch (characteristicId) {
        case 10:
            return 'strength';
        case 11:
            return 'vitality';
        case 12:
            return 'wisdom';
        case 13:
            return 'chance';
        case 14:
            return 'agility';
        case 15:
            return 'intelligence';
        case 16:
            return 'fixed_damage_multiple';
        case 88:
            return 'fixed_damage_earth';
        case 89:
            return 'fixed_damage_fire';
        case 90:
            return 'fixed_damage_water';
        case 91:
            return 'fixed_damage_air';
        case 92:
            return 'fixed_damage_neutral';
        case -1:
            switch (elementId) {
                case 1:
                    return 'fixed_damage_earth';
                case 2:
                    return 'fixed_damage_fire';
                case 3:
                    return 'fixed_damage_water';
                case 4:
                    return 'fixed_damage_air';
                case 0:
                case 5:
                    return 'fixed_damage_neutral';
                default:
                    return null;
            }
        default:
            return null;
    }
}

/**
 * @param {Record<string, unknown>} effect
 * @returns {number}
 */
function dofusEffectValue(effect) {
    const from = Number.isFinite(Number(effect.from)) ? Number(effect.from) : null;
    const to = Number.isFinite(Number(effect.to)) ? Number(effect.to) : null;
    const val = effect.value ?? effect.min ?? effect.max ?? null;
    if (val == null && from != null && to != null) {
        if (to === 0) return from;
        return (from + to) / 2;
    }
    if (val == null && to != null) return to;
    if (val == null && from != null) return from;
    const n = Number(val);
    return Number.isFinite(n) ? n : 0;
}
