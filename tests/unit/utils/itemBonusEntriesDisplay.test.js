import { describe, expect, it } from 'vitest';
import {
    bonusCharacteristicDisplay,
    bonusEntryLabel,
} from '@/Utils/entity/itemBonusEntries.js';

describe('bonusCharacteristicDisplay', () => {
    const catalog = {
        creature: {
            byDbColumn: {
                agi: {
                    key: 'agility_creature',
                    name: 'Agilité',
                    short_name: 'Agi',
                    icon: 'icons/caracteristics/agility.webp',
                    color: 'green',
                },
            },
        },
    };

    it('expose libellé, icône et couleur', () => {
        expect(
            bonusCharacteristicDisplay(
                { type: 'characteristic', characteristic_key: 'agility_creature', value: 2 },
                catalog,
            ),
        ).toEqual({
            key: 'agility_creature',
            name: 'Agi',
            value: '2',
            label: 'Agi 2',
            icon: 'icons/caracteristics/agility.webp',
            color: 'green',
        });
    });

    it('bonusEntryLabel reste aligné', () => {
        expect(
            bonusEntryLabel(
                { type: 'characteristic', characteristic_key: 'agility_creature', value: 2 },
                catalog,
            ),
        ).toBe('Agi 2');
    });
});
