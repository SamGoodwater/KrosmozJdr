import { describe, expect, it } from "vitest";
import { Item } from "@/Models/Entity/Item";
import {
    SLOT_CAPE,
    SLOT_DOFUS,
    SLOT_PET,
    isPlaceholderSlot,
    slotCapacity,
    slotForDofusdbTypeId,
    slotForItem,
} from "@/Utils/entity/creatureEquipmentSlots";

describe("slotForItem", () => {
    it("lit item_type sérialisé en snake_case", () => {
        const item = new Item({
            id: 1,
            name: "Cape du Piou Violet",
            item_type: { id: 559, name: "Cape", dofusdb_type_id: 17 },
        });
        expect(slotForItem(item)).toBe(SLOT_CAPE);
    });

    it("lit itemType en camelCase", () => {
        expect(
            slotForItem({
                id: 2,
                itemType: { dofusdb_type_id: 17 },
            }),
        ).toBe(SLOT_CAPE);
    });

    it("range Dofus et trophée dans le même emplacement", () => {
        expect(slotForDofusdbTypeId(23)).toBe(SLOT_DOFUS);
        expect(slotForDofusdbTypeId(151)).toBe(SLOT_DOFUS);
        expect(slotCapacity(SLOT_DOFUS)).toBe(6);
    });

    it("laisse le familier en chantier", () => {
        expect(slotForDofusdbTypeId(18)).toBeNull();
        expect(isPlaceholderSlot(SLOT_PET)).toBe(true);
    });
});
