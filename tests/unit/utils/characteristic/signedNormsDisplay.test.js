import { describe, it, expect } from 'vitest';
import {
    formatSignedBudgetCell,
    formatSignedModifier,
    isSignedBudgetDisplay,
    signedBudgetAriaLabel,
} from '@/Utils/Characteristic/signedNormsDisplay.js';
import { abilityModKeyForColumn } from '@/Utils/Entity/creatureCharacteristicGroups.manifest.js';

describe('signedNormsDisplay', () => {
    it('détecte un budget signé', () => {
        expect(isSignedBudgetDisplay(-5, 5)).toBe(true);
        expect(isSignedBudgetDisplay(0, 80)).toBe(false);
        expect(isSignedBudgetDisplay(null, 5)).toBe(false);
    });

    it('formate ±N et laisse 0', () => {
        expect(formatSignedBudgetCell(3, true)).toBe('±3');
        expect(formatSignedBudgetCell(0, true)).toBe('0');
        expect(formatSignedBudgetCell(3, false)).toBe('3');
    });

    it('formate un modificateur toujours signé', () => {
        expect(formatSignedModifier(2)).toBe('+2');
        expect(formatSignedModifier(0)).toBe('+0');
        expect(formatSignedModifier(-1)).toBe('-1');
        expect(formatSignedModifier(null)).toBe('—');
    });

    it('construit un aria-label explicite', () => {
        expect(signedBudgetAriaLabel(4, 'Neutre', 3, true)).toContain('bonus +3 ou malus −3');
        expect(signedBudgetAriaLabel(4, 'Neutre', 3, false)).toBe('Niveau 4, Neutre : 3');
    });
});

describe('abilityModKeyForColumn', () => {
    it('mappe les 6 scores vers modifier_*_creature', () => {
        expect(abilityModKeyForColumn('strong')).toBe('modifier_strength_creature');
        expect(abilityModKeyForColumn('intel')).toBe('modifier_intelligence_creature');
        expect(abilityModKeyForColumn('agi')).toBe('modifier_agility_creature');
        expect(abilityModKeyForColumn('chance')).toBe('modifier_chance_creature');
        expect(abilityModKeyForColumn('vitality')).toBe('modifier_vitality_creature');
        expect(abilityModKeyForColumn('sagesse')).toBe('modifier_wisdom_creature');
    });

    it('renvoie null hors des 6 scores', () => {
        expect(abilityModKeyForColumn('pa')).toBeNull();
        expect(abilityModKeyForColumn('')).toBeNull();
        expect(abilityModKeyForColumn(null)).toBeNull();
    });
});
