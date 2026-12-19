import { describe, expect, it } from "vitest";
import { collectEquipmentGrants, collectPanoplyTextGrants } from "@/Utils/entity/creatureEquipmentGrants";

describe("collectEquipmentGrants", () => {
    it("liste traits et textes des pièces équipées", () => {
        const grants = collectEquipmentGrants([
            {
                id: 1,
                name: "Anneau test",
                pivot: { equipped: true },
                bonus_entries: [
                    { type: "characteristic", characteristic_key: "strength", value: 1 },
                    { type: "trait", entity_id: 2, entity_name: "Lourd" },
                    { type: "text", text: "Immunisé au poison" },
                ],
            },
            {
                id: 2,
                name: "Cape rangée",
                pivot: { equipped: false },
                bonus_entries: [{ type: "text", text: "Ne doit pas apparaître" }],
            },
        ]);

        expect(grants.map((row) => row.label)).toEqual(["Lourd", "Immunisé au poison"]);
        expect(grants[0].sourceName).toBe("Anneau test");
    });
});

describe("collectPanoplyTextGrants", () => {
    it("garde les effets textuels d’un palier atteint", () => {
        const grants = collectPanoplyTextGrants(
            [{ id: 9, name: "Panoplie test", bonus: { 2: { agility: 1, note: "Peut se téléporter" } } }],
            () => 2,
        );
        expect(grants).toHaveLength(1);
        expect(grants[0].label).toBe("Peut se téléporter");
    });
});
