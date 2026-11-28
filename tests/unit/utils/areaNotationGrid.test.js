// @vitest-environment node
import { describe, expect, it } from 'vitest';
import { buildSquareGridModel, parseAreaToCells } from '../../../resources/js/Utils/Entity/areaNotationGrid.js';
import { getAreaDisplayShape, getAreaHumanReadable, getAreaShortLabel } from '../../../resources/js/Utils/Entity/Areas.js';

describe('parseAreaToCells', () => {
    it('point', () => {
        expect(parseAreaToCells('point')).toEqual([{ x: 0, y: 0 }]);
    });

    it('line-1x3', () => {
        const c = parseAreaToCells('line-1x3');
        expect(c).toHaveLength(3);
    });

    it('rect-2x2', () => {
        expect(parseAreaToCells('rect-2x2')).toHaveLength(4);
    });
});

describe('buildSquareGridModel', () => {
    it('ajoute du padding et carré', () => {
        const cells = parseAreaToCells('point');
        const m = buildSquareGridModel(cells, 1);
        expect(m).not.toBeNull();
        expect(m.side).toBeGreaterThanOrEqual(3);
        // Point (0,0) + marge 1 → grille 3×3, origine décalée : case active au centre
        expect(m.active.has('1,1')).toBe(true);
    });
});

describe('getAreaShortLabel', () => {
    it('nomme la zone comme sur la fiche', () => {
        expect(getAreaShortLabel('point')).toBe('Unique');
        expect(getAreaHumanReadable('line-1x1')).toBe('Unique');
        expect(getAreaShortLabel('line-1x9')).toBe('Ligne de 9');
        expect(getAreaHumanReadable('rect-1x4')).toBe('Ligne de 4');
        expect(getAreaDisplayShape('rect-1x4')).toBe('line');
        expect(getAreaShortLabel('rect-3x4')).toBe('Rectangle de 3 par 4');
        expect(getAreaHumanReadable('cross-0-2')).toBe('Croix de 2');
        expect(getAreaHumanReadable('circle-0-2')).toBe('Rectangle de 5 par 5');
        expect(getAreaHumanReadable('circle-1-2')).toBe('Cercle de 1 à 2');
        expect(getAreaHumanReadable('circle-2-2')).toBe('Cercle de 2');
        expect(getAreaDisplayShape('circle-0-2')).toBe('rect');
        expect(getAreaDisplayShape('circle-1-2')).toBe('circle');
    });
});
