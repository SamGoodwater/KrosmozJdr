import { describe, expect, it } from 'vitest';
import {
    itemRecipePriceLabel,
    itemRecipePriceParts,
} from '@/Utils/entity/itemRecipePriceLabel.js';

describe('itemRecipePriceParts', () => {
    it('calcule total et unité', () => {
        expect(itemRecipePriceParts(100, 3)).toEqual({ total: 300, unit: 100 });
        expect(itemRecipePriceParts(null, 2)).toEqual({ total: null, unit: null });
    });
});

describe('itemRecipePriceLabel', () => {
    it('reste lisible en texte (legacy)', () => {
        expect(itemRecipePriceLabel(100, 3)).toContain('300');
        expect(itemRecipePriceLabel(100, 3)).toContain('100');
    });
});
