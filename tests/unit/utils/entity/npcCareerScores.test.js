import { describe, expect, it } from 'vitest';
import { expandLevelDomain } from '@/Utils/characteristic/levelSyntax';
import { maxDescribedLevel, scoresByLevel } from '@/Utils/entity/npcCareerScores';

describe('npcCareerScores', () => {
    it('applique points, bonus puis total forcé', () => {
        const scores = scoresByLevel({
            levels: {
                1: { scores: { strong: 14, intel: 8, agi: 10, chance: 8, sagesse: 8, vitality: 12 } },
                4: { ability: { mode: 'points', grants: { strong: 2 } }, stats: { strong: { mode: 'bonus', value: 1 } } },
                10: { stats: { strong: { mode: 'forced', value: 18 } } },
            },
        });

        expect(scores[1].strong).toEqual({ value: 14, forced: false });
        expect(scores[4].strong).toEqual({ value: 17, forced: false });
        expect(scores[10].strong).toEqual({ value: 18, forced: true });
    });

    it('prend le plus haut niveau décrit', () => {
        expect(maxDescribedLevel('5', expandLevelDomain)).toBe(5);
        expect(maxDescribedLevel('1|7', expandLevelDomain)).toBe(7);
        expect(maxDescribedLevel('1-6', expandLevelDomain)).toBe(6);
        expect(maxDescribedLevel('2;4;5;7', expandLevelDomain)).toBe(7);
        expect(maxDescribedLevel('2d6', expandLevelDomain)).toBe(12);
    });
});
