import { describe, expect, it } from "vitest";
import {
    entityUsableAtLevel,
    filterEntitiesUsableAtLevel,
} from "@/Utils/Entity/entityUsableAtLevel";

describe("entityUsableAtLevel", () => {
    it("laisse tout passer sans niveau effectif", () => {
        expect(entityUsableAtLevel({ level: 99 }, null)).toBe(true);
    });

    it("filtre via required_level des degrés", () => {
        const spell = { degrees: [{ required_level: 4 }, { required_level: 10 }] };
        expect(entityUsableAtLevel(spell, 6)).toBe(true);
        expect(entityUsableAtLevel(spell, 3)).toBe(false);
        expect(entityUsableAtLevel({ degrees: [{ required_level: null }] }, 1)).toBe(true);
    });

    it("replie sur level si aucun degré", () => {
        expect(entityUsableAtLevel({ level: 12 }, 6)).toBe(false);
        expect(entityUsableAtLevel({ level: 5 }, 6)).toBe(true);
        expect(entityUsableAtLevel({ level: "1d4" }, 1)).toBe(true);
    });

    it("filtre une liste", () => {
        const items = [{ id: 1, level: 2 }, { id: 2, level: 20 }];
        expect(filterEntitiesUsableAtLevel(items, 5).map((i) => i.id)).toEqual([1]);
    });
});
