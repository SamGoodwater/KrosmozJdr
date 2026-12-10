import { describe, expect, it } from "vitest";
import { damageFormulaAtLevel, tierIndexForCreatureLevel } from "@/Utils/Entity/effectTierAtLevel";

describe("effectTierAtLevel", () => {
    const tabs = [{ creatureLevel: 1 }, { creatureLevel: 3 }, { creatureLevel: 5 }];

    it("retient le palier le plus haut encore accessible", () => {
        expect(tierIndexForCreatureLevel(tabs, 1)).toBe(0);
        expect(tierIndexForCreatureLevel(tabs, 4)).toBe(1);
        expect(tierIndexForCreatureLevel(tabs, 5)).toBe(2);
    });

    it("ne force rien sans niveau de lecture", () => {
        expect(tierIndexForCreatureLevel(tabs, null)).toBeNull();
    });

    it("lit la formule de dés du palier actif", () => {
        const chips = [
            { required_creature_level: 1, value_formula: "1d6" },
            { required_creature_level: 1, value_formula: null },
            { required_creature_level: 5, value_formula: "2d6" },
        ];
        expect(damageFormulaAtLevel(chips, 1)).toBe("1d6");
        expect(damageFormulaAtLevel(chips, 5)).toBe("2d6");
    });
});
