import { describe, expect, it } from "vitest";
import { catalogDefaultSortFromColumns } from "@/Utils/table/catalogDefaultSort.js";

describe("catalogDefaultSortFromColumns", () => {
    it("ordonne état, niveau, nom quand les colonnes sont triables", () => {
        expect(catalogDefaultSortFromColumns([
            { key: "name", sort: { enabled: true } },
            { key: "level", sort: { enabled: true } },
            { key: "state", sort: { enabled: true } },
            { key: "rarity", sort: { enabled: true } },
        ])).toEqual([
            { id: "state", field: "state", dir: "asc" },
            { id: "level", field: "level", dir: "asc" },
            { id: "name", field: "name", dir: "asc" },
        ]);
    });

    it("prend le niveau et le nom de créature pour les monstres", () => {
        expect(catalogDefaultSortFromColumns([
            { key: "creature_name", sort: { enabled: true } },
            { key: "creature_level", sort: { enabled: true } },
            { key: "state", sort: { enabled: true } },
        ])).toEqual([
            { id: "state", field: "state", dir: "asc" },
            { id: "creature_level", field: "creature_level", dir: "asc" },
            { id: "creature_name", field: "creature_name", dir: "asc" },
        ]);
    });

    it("ignore les colonnes non triables", () => {
        expect(catalogDefaultSortFromColumns([
            { key: "name", sort: { enabled: false } },
            { key: "state", sort: { enabled: true } },
        ])).toEqual([{ id: "state", field: "state", dir: "asc" }]);
    });
});
