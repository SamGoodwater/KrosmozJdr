import { describe, expect, it } from "vitest";
import { getItemFieldDescriptors } from "@/Entities/item/item-descriptors.js";
import { getNpcFieldDescriptors } from "@/Entities/npc/npc-descriptors.js";
import { getSpellFieldDescriptors } from "@/Entities/spell/spell-descriptors.js";
import { TableConfig } from "@/Utils/Entity/Configs/TableConfig.js";
import { applyCatalogFilterVisibility } from "@/Utils/table/primaryTableFilters.js";

function visibleFilterIds(descriptors) {
    return TableConfig.fromDescriptors(descriptors, {})
        .build({})
        .columns
        .filter((column) => column.filter?.id && column.filter.defaultVisible !== false && column.filter.id !== "state")
        .map((column) => column.filter.id);
}

describe("applyCatalogFilterVisibility", () => {
    it("laisse l’état et masque une stat de combat", () => {
        const state = applyCatalogFilterVisibility({ id: "state", type: "multi", defaultVisible: true });
        const pa = applyCatalogFilterVisibility({ id: "pa", type: "range", defaultVisible: true });
        expect(state.defaultVisible).toBe(true);
        expect(pa.defaultVisible).toBe(false);
    });

    it("aligne équipement, sorts et PNJ sur les filtres d’identité", () => {
        expect(visibleFilterIds(getItemFieldDescriptors({}))).toEqual(
            expect.arrayContaining(["bonus", "level", "rarity", "item_type_id"]),
        );
        expect(visibleFilterIds(getSpellFieldDescriptors({}))).toEqual(
            expect.arrayContaining(["level", "element", "category", "types"]),
        );
        const spellIds = visibleFilterIds(getSpellFieldDescriptors({}));
        expect(spellIds).not.toContain("pa");
        expect(spellIds).not.toContain("po");
        const npcIds = visibleFilterIds(getNpcFieldDescriptors({}));
        expect(npcIds).toEqual(expect.arrayContaining(["creature_level", "breed_id", "specialization_id"]));
        expect(npcIds).not.toContain("npc_role");
        expect(npcIds).not.toContain("creature_pa");
        expect(npcIds).not.toContain("size");
        expect(npcIds).not.toContain("skill_stealth");
    });
});
