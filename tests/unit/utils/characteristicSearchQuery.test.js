import { describe, expect, it } from 'vitest';
import {
    mergeCharacteristicSearchFilters,
    parseCharacteristicSearchQuery,
    serializeCharacteristicSearchQuery,
} from '@/Utils/characteristic/characteristicSearchQuery.js';
import { collectCharacteristicOptions } from '@/Utils/characteristic/collectCharacteristicOptions.js';

describe('parseCharacteristicSearchQuery', () => {
    it('parse la syntaxe complète avec aliases FR', () => {
        const parsed = parseCharacteristicSearchQuery(
            'nature:intrinseque,descriptig&state:valide&brut&group:creature=champs de recherche',
        );
        expect(parsed.text).toBe('champs de recherche');
        expect(parsed.groups).toEqual(['creature']);
        expect(parsed.natures).toEqual(['intrinsic', 'descriptif']);
        expect(parsed.statuses).toEqual(['validee', 'a_valider']);
        expect(parsed.hasFilterTokens).toBe(true);
    });

    it('traite un texte libre sans jetons', () => {
        expect(parseCharacteristicSearchQuery('vitalité')).toEqual({
            text: 'vitalité',
            groups: [],
            natures: [],
            statuses: [],
            hasFilterTokens: false,
        });
    });

    it('sérialise puis reparse de façon stable', () => {
        const raw = serializeCharacteristicSearchQuery({
            groups: ['creature', 'item'],
            natures: ['intrinsic'],
            statuses: ['validee'],
            text: 'force',
        });
        expect(raw).toBe('group:creature,item&nature:intrinsic&state:validee=force');
        expect(parseCharacteristicSearchQuery(raw)).toMatchObject({
            text: 'force',
            groups: ['creature', 'item'],
            natures: ['intrinsic'],
            statuses: ['validee'],
        });
    });
});

describe('mergeCharacteristicSearchFilters', () => {
    it('laisse la requête primer sur les selects', () => {
        expect(
            mergeCharacteristicSearchFilters(
                { groups: ['creature'], natures: ['intrinsic'], statuses: ['validee'] },
                { groups: ['item'], natures: [], statuses: ['a_valider'] },
            ),
        ).toEqual({
            groups: ['item'],
            natures: ['intrinsic'],
            statuses: ['a_valider'],
        });
    });
});

describe('collectCharacteristicOptions', () => {
    const catalog = {
        creature: {
            byDbColumn: {
                vitality: {
                    key: 'vitality_creature',
                    name: 'Vitalité',
                    short_name: 'Vitalité',
                    nature: 'intrinsic',
                    status: 'validee',
                },
                strong: {
                    key: 'strength_creature',
                    name: 'Force',
                    short_name: 'Force',
                    nature: 'intrinsic',
                    status: 'validee',
                },
                desc: {
                    key: 'race_creature',
                    name: 'Race',
                    short_name: 'Race',
                    nature: 'descriptif',
                    status: 'validee',
                },
            },
        },
        item: {
            byCharacteristicKey: {
                vitality_object: {
                    key: 'vitality_object',
                    name: 'Bonus de vitalité',
                    short_name: 'Vitalité',
                    nature: 'bonus_malus',
                    status: 'validee',
                },
            },
        },
    };

    it('filtre par groupe et nature puis déduplique sur key', () => {
        const opts = collectCharacteristicOptions(catalog, {
            groups: ['creature'],
            natures: ['intrinsic', 'descriptif'],
            statuses: ['validee'],
        });
        expect(opts.map((o) => o.value).sort()).toEqual([
            'race_creature',
            'strength_creature',
            'vitality_creature',
        ]);
    });

    it('garde les entrées sans nature (payload legacy) si un filtre nature est actif', () => {
        const legacy = {
            creature: {
                byDbColumn: {
                    pa: { key: 'action_points_creature', name: 'PA', short_name: 'PA' },
                    vit: {
                        key: 'vitality_creature',
                        name: 'Vitalité',
                        short_name: 'Vit',
                        nature: 'bonus_malus',
                    },
                },
            },
        };
        const opts = collectCharacteristicOptions(legacy, {
            groups: ['creature'],
            natures: ['intrinsic'],
        });
        expect(opts.map((o) => o.value)).toEqual(['action_points_creature']);
    });

    it('filtre aussi par texte libre', () => {
        const opts = collectCharacteristicOptions(catalog, {
            groups: ['creature'],
            natures: ['intrinsic'],
            text: 'for',
        });
        expect(opts).toHaveLength(1);
        expect(opts[0].value).toBe('strength_creature');
    });
});
