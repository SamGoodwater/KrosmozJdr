import { describe, expect, it } from 'vitest';
import { emptyCareer } from '@/Utils/entity/npcCareer';

describe('emptyCareer', () => {
    it('transforme une carrière vide encodée en tableau', () => {
        expect(emptyCareer({ levels: [] }).levels).toEqual({});
        expect(Array.isArray(emptyCareer({ levels: [] }).levels)).toBe(false);
    });

    it('copie les niveaux déjà écrits', () => {
        const career = emptyCareer({ levels: { 1: { scores: { strong: 14 } } } });
        expect(career.levels['1']).toEqual({ scores: { strong: 14 } });
    });
});
