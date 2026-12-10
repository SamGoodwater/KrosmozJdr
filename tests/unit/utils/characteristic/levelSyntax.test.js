import { describe, expect, it } from "vitest";
import { expandLevelDomain, validateLevelSyntax } from "@/Utils/characteristic/levelSyntax";

describe("levelSyntax", () => {
    it("accepte une liste, une barre verticale et un dé à deux formules", () => {
        for (const value of [
            "2;4;5;7",
            "3|5",
            "{[force]}|{[ini]}",
            "2d6",
            "{[niveau] - 1}d{[force] + 2}",
            "{8}d{4}",
            "1-7",
            "{8+[1d4]}",
            "{[5-8]}",
        ]) {
            expect(validateLevelSyntax(value), value).toEqual([]);
        }
    });

    it("refuse un tiret entre formules, un mélange et une fourchette à l’envers", () => {
        expect(validateLevelSyntax("{[force]}-{[ini]}")[0]).toMatch(/soustraction/);
        expect(validateLevelSyntax("1d6|3")).toEqual([
            "Un niveau ne peut pas être à la fois un dé et une fourchette.",
        ]);
        expect(validateLevelSyntax("5|1")[0]).toMatch(/inférieure ou égale/);
        expect(validateLevelSyntax("{12}|{8}")[0]).toMatch(/inférieure ou égale/);
    });

    it("énumère la fourchette au lieu de soustraire", () => {
        expect(expandLevelDomain("1|7")).toEqual([1, 2, 3, 4, 5, 6, 7]);
        expect(expandLevelDomain("1-7")).toEqual([1, 2, 3, 4, 5, 6, 7]);
        expect(expandLevelDomain("{8}|{12}")).toEqual([8, 9, 10, 11, 12]);
        expect(expandLevelDomain("2d{6}")).toEqual([2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12]);
        expect(expandLevelDomain("{[niveau] - 1}d10")).toBeNull();
    });
});
