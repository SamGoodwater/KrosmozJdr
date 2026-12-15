import { describe, expect, it } from 'vitest';
import {
    buildPriceFormula,
    composeBasePrice,
    hydratePriceCompose,
    previewComposedTotal,
} from '@/Utils/entity/itemPriceCompose.js';

describe('itemPriceCompose', () => {
    it('composeBasePrice selon les toggles', () => {
        expect(composeBasePrice(1000, 300, true, false)).toBe(1000);
        expect(composeBasePrice(1000, 300, false, true)).toBe(300);
        expect(composeBasePrice(1000, 300, true, true)).toBe(1300);
        expect(composeBasePrice(1000, 300, false, false)).toBe(0);
    });

    it('buildPriceFormula pour add / multiply / custom', () => {
        expect(buildPriceFormula('add', '50')).toBe('[base_price] + 50');
        expect(buildPriceFormula('multiply', '2')).toBe('[base_price] * 2');
        expect(buildPriceFormula('custom', '[bonus_price]')).toBe('[bonus_price]');
    });

    it('previewComposedTotal gère bare number avec toggles off', () => {
        expect(
            previewComposedTotal({
                bonusPrice: 1000,
                resourcesPrice: 300,
                includeBonus: false,
                includeResources: false,
                mode: 'add',
                adjustValue: '250',
                totalForced: false,
            }),
        ).toBe(250);
    });

    it('hydratePriceCompose lit les formules legacy', () => {
        expect(hydratePriceCompose('[calculated_price] * 2', null, false)).toEqual({
            mode: 'multiply',
            adjustValue: '2',
        });
    });
});
