import { describe, expect, it } from "vitest";
import { inventoryPickerInitialTypes, kitPickerInitialFilters, npcGrimoireOriginLabel, npcGrimoireSlots } from "@/Utils/entity/npcGrimoireGrid";

describe("npcGrimoireGrid", () => {
    it("place les sorts de classe avant les ajouts", () => {
        const slots = npcGrimoireSlots(
            [{ spell_id: 1, acquired_level: 1 }],
            [{ spell_id: 2, acquired_level: 1 }],
        );
        expect(slots.map((row) => row.kind)).toEqual(["class", "extra"]);
        expect(slots.map((row) => row.spell_id)).toEqual([1, 2]);
    });

    it("marque un sort accordé par un équipement", () => {
        const slots = npcGrimoireSlots(
            [{ spell_id: 1, acquired_level: 1 }],
            [{ spell_id: 9, origin: "item", acquired_level: 1 }],
        );
        expect(slots.map((row) => row.kind)).toEqual(["class", "item"]);
        expect(npcGrimoireOriginLabel({ origin: "class" })).toBe("Classe");
        expect(npcGrimoireOriginLabel({ origin: "signature" })).toBe("Spécialisation");
        expect(npcGrimoireOriginLabel({ origin: "addition" })).toBe("Manuel");
        expect(npcGrimoireOriginLabel({ origin: "item", origin_source: "Anneau" })).toBe("Équipement · Anneau");
    });

    it("masque ce qui n’est pas encore allumé au niveau affiché", () => {
        const slots = npcGrimoireSlots(
            [
                { spell_id: 1, acquired_level: 1 },
                { spell_id: 4, acquired_level: 4 },
            ],
            [],
            2,
        );
        expect(slots.map((row) => row.spell_id)).toEqual([1]);
    });

    it("peut montrer les emplacements futurs, marqués inactifs", () => {
        const slots = npcGrimoireSlots(
            [
                { spell_id: 1, acquired_level: 1 },
                { spell_id: 4, acquired_level: 4 },
            ],
            [{ spell_id: 9, acquired_level: 4 }],
            2,
            true,
        );
        expect(slots.map((row) => row.spell_id)).toEqual([1, 4]);
        expect(slots.map((row) => row.inactive)).toEqual([false, true]);
    });

    it("nomme l’origine créature d’un monstre", () => {
        expect(npcGrimoireOriginLabel({ origin: "creature" })).toBe("Créature");
    });

    it("pré-coche le type de la grille d’inventaire", () => {
        expect(inventoryPickerInitialTypes("equipment")).toEqual(["items"]);
        expect(inventoryPickerInitialTypes("consumables")).toEqual(["consumables"]);
        expect(inventoryPickerInitialTypes("resources")).toEqual(["resources"]);
    });

    it("pré-coche brouillon, auto et jouable pour le kit", () => {
        expect(kitPickerInitialFilters()).toEqual({ state: ["draft", "auto", "playable"] });
    });
});
