// @vitest-environment node
import { describe, expect, it } from 'vitest';
import {
    applyLifeDiceToEntity,
    extractDieFromFormula,
    formatLifeDieLabel,
    resolveCreatureLifeDie,
} from '../../../resources/js/Utils/entity/creatureLifeDie.js';

describe('creatureLifeDie', () => {
    it('préfère la surcharge de fiche', () => {
        expect(resolveCreatureLifeDie({ lifeDice: '1d10', breedLifeDice: '1d8' })).toBe('1d10');
    });

    it('extrait le dé d’une formule monstre', () => {
        expect(extractDieFromFormula('5+2d6/2')).toBe('1d6');
        expect(formatLifeDieLabel('1d8')).toBe('d8');
    });

    it('recopie le dé sur l’entité du modal', () => {
        const npc = { _data: { creature: { life_dice: '1d8', life_dice_total: 12 } } };
        applyLifeDiceToEntity(npc, { life_dice: '1d10', life_dice_total: 20 });
        expect(npc._data.creature.life_dice).toBe('1d10');
        expect(npc._data.creature.life_dice_total).toBe(20);
    });
});
