/**
 * Tests — parseCmsPageHref
 */
import { describe, expect, it } from 'vitest';
import { parseCmsPageHref } from '@/Utils/cms/parseCmsPageHref';

const ORIGIN = 'http://127.0.0.1:8000';

describe('parseCmsPageHref', () => {
    it('lit un chemin de page et son ancre', () => {
        expect(parseCmsPageHref('/pages/creation-monstres', ORIGIN)).toEqual({
            slug: 'creation-monstres',
            hash: '',
        });
        expect(parseCmsPageHref('/pages/creation-monstres#ssec-creation-monstres-points', ORIGIN)).toEqual({
            slug: 'creation-monstres',
            hash: 'ssec-creation-monstres-points',
        });
    });

    it('accepte une ancre seule et un hôte local différent', () => {
        expect(parseCmsPageHref('#ssec-points', ORIGIN)).toEqual({
            slug: null,
            hash: 'ssec-points',
        });
        expect(parseCmsPageHref('http://localhost:8000/pages/creation-sorts', ORIGIN)).toEqual({
            slug: 'creation-sorts',
            hash: '',
        });
    });

    it('ignore les URL hors pages CMS', () => {
        expect(parseCmsPageHref('https://example.com/pages/creation-monstres', ORIGIN)).toBeNull();
        expect(parseCmsPageHref('/pages/creation-monstres/edit', ORIGIN)).toBeNull();
        expect(parseCmsPageHref('/entities/monsters/1', ORIGIN)).toBeNull();
        expect(parseCmsPageHref('mailto:mj@test.fr', ORIGIN)).toBeNull();
    });
});
