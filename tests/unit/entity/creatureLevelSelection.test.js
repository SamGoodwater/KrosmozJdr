import { describe, expect, it } from "vitest";
import { isLevelFormula, parseLevelList, useCharacteristicLevel } from "@/Utils/Entity/useCharacteristicLevel";
import { decodeFormulaConfig, describeLevelInput } from "@/Utils/characteristic/formulaConfig";
import {
    clampPlayableLevel,
    mergeRuntimeLevels,
    truncateFormula,
} from "@/Composables/entity/creatureLevelSelection";

describe("useCharacteristicLevel", () => {
    it("lit une liste explicite triée, dédoublonnée et bornée 1–30", () => {
        expect(useCharacteristicLevel("12, 1,5,2,5,40")).toEqual({ options: [1, 2, 5, 12], defaultLevel: 1 });
        expect(parseLevelList("5")).toBeNull();
    });

    it("garde plages et dés, et retombe sur le niveau 1 pour une formule non énumérable", () => {
        expect(useCharacteristicLevel("[5-8]").options).toEqual([5, 6, 7, 8]);
        expect(useCharacteristicLevel("1d4").defaultLevel).toBe(1);
        expect(useCharacteristicLevel("{[pa] * 2}")).toEqual({ options: [1], defaultLevel: 1 });
    });

    it("distingue formule, nombre, liste et plage", () => {
        expect(isLevelFormula("7")).toBe(false);
        expect(isLevelFormula("1,2,5")).toBe(false);
        expect(isLevelFormula("10-20")).toBe(false);
        expect(isLevelFormula("[5-8]")).toBe(false);
        expect(isLevelFormula("{8 + [1d4]}")).toBe(true);
        expect(isLevelFormula("{[invocateur]/2}")).toBe(true);
    });

    it("évalue une plage 10-20 sans la traiter comme formule", () => {
        expect(useCharacteristicLevel("10-20").options).toEqual([
            10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20,
        ]);
    });
});

describe("tables par niveau", () => {
    it("décode la forme courte et le JSON sans characteristic", () => {
        const short = decodeFormulaConfig("{1:3, 6:[level]/2}");
        expect(short.type).toBe("table");
        expect(short.characteristic).toBe("level");
        expect(short.entries).toEqual([
            { from: 1, value: 3 },
            { from: 6, value: "[level]/2" },
        ]);
        expect(decodeFormulaConfig('{"1":3,"6":4}').characteristic).toBe("level");
        expect(decodeFormulaConfig("{[level] / 3}+").type).toBe("formula");
    });

    it("rend une saisie lisible", () => {
        expect(describeLevelInput("{1:3,6:4}")).toBe("Niv. 1\u20135 : 3 · Niv. 6+ : 4");
        expect(describeLevelInput("{[level] / 2}")).toBe("{[level] / 2}");
    });
});

describe("creatureLevelSelection helpers", () => {
    it("tronque les formules longues", () => {
        expect(truncateFormula("{[level] * 2}")).toBe("{[level] * 2}");
        const long = truncateFormula("{[level] * 2 + [strength_creature] / 3}");
        expect(long).toHaveLength(24);
        expect(long.endsWith("…")).toBe(true);
    });

    it("borne le niveau personnalisé entre 1 et 30", () => {
        expect(clampPlayableLevel(0)).toBe(1);
        expect(clampPlayableLevel(45)).toBe(30);
        expect(clampPlayableLevel("12")).toBe(12);
    });

    it("ajoute la ligne d'un niveau calculé à part sans doublon", () => {
        const base = { levels: [{ level: 1, characteristics: {} }] };
        const merged = mergeRuntimeLevels(base, { levels: [{ level: 12, characteristics: { a: 1 } }] });
        expect(merged.levels.map((l) => l.level)).toEqual([1, 12]);
        expect(mergeRuntimeLevels(base, { levels: [{ level: 1 }] })).toBe(base);
        expect(mergeRuntimeLevels(base, null)).toBe(base);
    });
});
