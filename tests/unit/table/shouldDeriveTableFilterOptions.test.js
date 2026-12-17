import { describe, expect, it } from "vitest";
import { shouldDeriveTableFilterOptionsFromRows } from "@/Utils/table/shouldDeriveTableFilterOptions.js";

const stateOptions = [
    { value: "raw", label: "Brut" },
    { value: "playable", label: "Jouable" },
];

describe("shouldDeriveTableFilterOptionsFromRows", () => {
    it("garde les options statiques traduites quand le serveur n’en envoie pas", () => {
        expect(
            shouldDeriveTableFilterOptionsFromRows(
                { id: "state", type: "multi", options: stateOptions },
                undefined,
            ),
        ).toBe(false);
    });

    it("ne déduit pas les lignes si le serveur fournit déjà la liste", () => {
        expect(
            shouldDeriveTableFilterOptionsFromRows(
                { id: "state", type: "multi", options: stateOptions },
                stateOptions,
            ),
        ).toBe(false);
    });

    it("déduit les lignes seulement sans source d’options", () => {
        expect(
            shouldDeriveTableFilterOptionsFromRows({ id: "tag", type: "multi" }, []),
        ).toBe(true);
    });

    it("force la déduction quand optionsMode vaut rows", () => {
        expect(
            shouldDeriveTableFilterOptionsFromRows(
                { id: "state", type: "select", options: stateOptions, ui: { optionsMode: "rows" } },
                stateOptions,
            ),
        ).toBe(true);
    });

    it("ignore les filtres qui ne sont pas des listes", () => {
        expect(
            shouldDeriveTableFilterOptionsFromRows({ id: "level", type: "range" }, []),
        ).toBe(false);
    });
});
