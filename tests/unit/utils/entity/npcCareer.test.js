import { describe, expect, it } from 'vitest';
import { emptyCareer, offerMatchesStyle, pruneCareerLevelsForStyle } from '@/Utils/entity/npcCareer';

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

describe('offerMatchesStyle', () => {
    it('garde une offre commune et l’offre du style choisi', () => {
        expect(offerMatchesStyle({ id: 1 }, 'arcaniste')).toBe(true);
        expect(offerMatchesStyle({ id: 2, style: 'arcaniste' }, 'arcaniste')).toBe(true);
        expect(offerMatchesStyle({ id: 3, style: 'politicien' }, 'arcaniste')).toBe(false);
    });

    it('laisse l’union des styles tant qu’aucun style n’est choisi', () => {
        expect(offerMatchesStyle({ id: 3, style: 'politicien' }, '')).toBe(true);
    });
});

describe('pruneCareerLevelsForStyle', () => {
    it('retire les capacités, compétences et outils d’un autre style', () => {
        const levels = {
            6: {
                capabilities: [2, 3],
                skills: ['investigation', 'persuasion'],
                tools: ['loupe', 'déguisement'],
            },
        };
        pruneCareerLevelsForStyle(levels, {
            levels: {
                6: {
                    capabilities: [
                        { id: 2, style: 'arcaniste' },
                        { id: 3, style: 'politicien' },
                    ],
                    skills: ['investigation'],
                    style_skills: { arcaniste: ['investigation'], politicien: ['persuasion'] },
                    tools: ['loupe'],
                    style_tools: { politicien: ['déguisement'] },
                },
            },
        }, 'arcaniste');
        expect(levels[6].capabilities).toEqual([2]);
        expect(levels[6].skills).toEqual(['investigation']);
        expect(levels[6].tools).toEqual(['loupe']);
    });
});
