import { describe, expect, it } from "vitest";
import { tableInitialServerSort, tableInitialSortingState } from "@/Utils/table/tableInitialSort.js";

describe("tableInitialSort", () => {
    const config = {
        features: { sort: { initial: { field: "level", dir: "asc" } } },
    };

    it("hydrate l’état TanStack [{ id, desc }]", () => {
        expect(tableInitialSortingState(config)).toEqual([{ id: "level", desc: false }]);
        expect(tableInitialSortingState(config, new Set(["name"]))).toEqual([]);
        expect(tableInitialSortingState({})).toEqual([]);
    });

    it("produit les params serveur sort / order / sorts", () => {
        expect(tableInitialServerSort(config)).toEqual({
            sort: "level",
            order: "asc",
            sorts: [{ field: "level", dir: "asc" }],
        });
        expect(tableInitialServerSort({})).toEqual({});
    });

    it("accepte une liste état, niveau, nom", () => {
        const multi = {
            features: {
                sort: {
                    initial: [
                        { id: "state", field: "state", dir: "asc" },
                        { id: "creature_level", field: "creature_level", dir: "asc" },
                        { id: "creature_name", field: "creature_name", dir: "asc" },
                    ],
                },
            },
        };
        expect(tableInitialSortingState(multi)).toEqual([
            { id: "state", desc: false },
            { id: "creature_level", desc: false },
            { id: "creature_name", desc: false },
        ]);
        expect(tableInitialServerSort(multi).sorts).toEqual([
            { field: "state", dir: "asc" },
            { field: "creature_level", dir: "asc" },
            { field: "creature_name", dir: "asc" },
        ]);
    });
});
