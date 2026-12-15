import { describe, expect, it } from 'vitest';
import {
    bonusEntryLabel,
    entriesFromFlatBonusEffect,
    hydrateBonusEntries,
    normalizeEntry,
    serializeBonusEntriesForSubmit,
} from '@/Utils/entity/itemBonusEntries.js';

describe('itemBonusEntries', () => {
    it('hydrate replie sur le plat si bonus_entries vide', () => {
        const rows = hydrateBonusEntries([], '{"strength":4}', null);
        expect(rows).toHaveLength(1);
        expect(rows[0].type).toBe('characteristic');
        expect(rows[0].characteristic_key).toBe('strength');
        expect(rows[0].value).toBe(4);
    });

    it('serialize filtre les lignes incomplètes', () => {
        const out = serializeBonusEntriesForSubmit([
            { type: 'characteristic', characteristic_key: 'pa', value: 1 },
            { type: 'spell', entity_id: 0 },
            { type: 'text', text: '  note  ', condition: 'si nuit', comment: '' },
        ]);
        expect(out).toHaveLength(2);
        expect(out[1].text).toBe('note');
        expect(out[1].condition).toBe('si nuit');
        expect(out[1].comment).toBeNull();
    });

    it('bonusEntryLabel et normalizeEntry gèrent condition / commentaire', () => {
        const entry = normalizeEntry({
            type: 'characteristic',
            characteristic_key: 'vitality',
            value: 20,
            condition: 'équipé',
            comment: 'rare',
        });
        expect(entry.condition).toBe('équipé');
        expect(entry.comment).toBe('rare');
        expect(bonusEntryLabel(entry, { vitality: { short_name: 'Vitalité' } })).toContain('Vitalité');
    });

    it('entriesFromFlatBonusEffect lit effect si bonus vide', () => {
        const rows = entriesFromFlatBonusEffect(null, '{"chance":2}');
        expect(rows[0].characteristic_key).toBe('chance');
    });

    it('hydrate lit une liste d’effets DofusDB dans bonus', () => {
        const bonus = JSON.stringify([
            { characteristic: 10, from: 6, to: 6, effectId: 118 },
        ]);
        const rows = hydrateBonusEntries([], bonus, null);
        expect(rows).toHaveLength(1);
        expect(rows[0].characteristic_key).toBe('strength');
        expect(rows[0].value).toBe(6);
    });

    it('hydrate préfère effect Krosmoz au bonus DofusDB', () => {
        const bonus = JSON.stringify([{ characteristic: 10, from: 9, to: 9 }]);
        const rows = hydrateBonusEntries([], bonus, '{"strength":2}');
        expect(rows[0].value).toBe(2);
    });
});
