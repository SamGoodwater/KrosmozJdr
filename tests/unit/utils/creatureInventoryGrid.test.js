import { describe, expect, it } from "vitest";
import {
    INVENTORY_COLS,
    inventoryFilledCellCount,
    inventoryRowsForHeight,
} from "@/Utils/entity/creatureInventoryGrid";

describe("creatureInventoryGrid", () => {
    it("complète les rangées jusqu’au minimum demandé", () => {
        expect(inventoryFilledCellCount(2, INVENTORY_COLS, 9)).toBe(72);
    });

    it("ne dépasse pas le rectangle visible si les objets sont trop nombreux", () => {
        expect(inventoryFilledCellCount(20, 8, 4)).toBe(32);
        expect(inventoryFilledCellCount(40, 8, 4)).toBe(40);
    });

    it("calcule les rangées à partir de la hauteur du paperdoll", () => {
        expect(inventoryRowsForHeight(392, 16)).toBe(10);
    });
});
