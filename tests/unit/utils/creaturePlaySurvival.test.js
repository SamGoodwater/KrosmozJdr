import { describe, expect, it } from "vitest";
import {
    clampExhaustion,
    countDeathMarks,
    defaultHitDiceFormula,
    exhaustionMalusActive,
    parseHitDieSides,
    parseRecoveryFormula,
    rollRecoveryFormula,
    toggleDeathMark,
} from "@/Utils/entity/creaturePlaySurvival";

describe("épuisement", () => {
    it("borne le niveau entre 0 et 6", () => {
        expect(clampExhaustion(-2)).toBe(0);
        expect(clampExhaustion(9)).toBe(6);
    });

    it("active un malus dès que le cran est atteint", () => {
        expect(exhaustionMalusActive(0, 1)).toBe(false);
        expect(exhaustionMalusActive(1, 1)).toBe(true);
        expect(exhaustionMalusActive(2, 3)).toBe(false);
        expect(exhaustionMalusActive(3, 3)).toBe(true);
    });
});

describe("dés de vie", () => {
    it("lit les faces du dé", () => {
        expect(parseHitDieSides(8)).toBe(8);
        expect(parseHitDieSides("d10")).toBe(10);
        expect(parseHitDieSides("1d6")).toBe(6);
        expect(parseHitDieSides("")).toBe(null);
    });

    it("prépare la formule des dés dépensés", () => {
        expect(defaultHitDiceFormula(3, 8)).toBe("3d8");
        expect(defaultHitDiceFormula(0, 8)).toBe("");
    });

    it("accepte une formule de consommables mélangés", () => {
        const parsed = parseRecoveryFormula("1d4+1d6+1d8+2");
        expect(parsed.ok).toBe(true);
        expect(parsed.hasDice).toBe(true);
        expect(parsed.stats.min).toBe(5);
        expect(parsed.stats.max).toBe(20);
    });

    it("prend un nombre fixe tel quel", () => {
        expect(rollRecoveryFormula("7").amount).toBe(7);
    });
});

describe("jets contre la mort", () => {
    it("bascule une marque sans toucher les autres", () => {
        expect(toggleDeathMark([false, false, false], 1)).toEqual([false, true, false]);
        expect(toggleDeathMark([false, true, false], 1)).toEqual([false, false, false]);
        expect(countDeathMarks([true, false, true])).toBe(2);
    });
});
