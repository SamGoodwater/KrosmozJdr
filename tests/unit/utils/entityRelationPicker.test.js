import { describe, expect, it } from "vitest";
import {
    intersectFilterColumns,
    pickerRowKey,
    rangeSelectPickerDraft,
    selectAllPickerDraft,
    tableTypeIconKey,
    togglePickerDraft,
} from "@/Utils/entity/entityRelationPicker";

const item = (id, type = "items") => ({ id, name: `E${id}`, pickerEntityType: type });

describe("entityRelationPicker", () => {
    it("clé une ligne par type et id", () => {
        expect(pickerRowKey(item(12))).toBe("items:12");
        expect(pickerRowKey(item(12, "resources"))).toBe("resources:12");
    });

    it("bascule et sélectionne une plage", () => {
        let draft = togglePickerDraft(new Map(), item(1));
        expect([...draft.keys()]).toEqual(["items:1"]);
        draft = rangeSelectPickerDraft(draft, [item(1), item(2), item(3)], 0, 2);
        expect([...draft.keys()]).toEqual(["items:1", "items:2", "items:3"]);
        draft = togglePickerDraft(draft, item(2));
        expect(draft.has("items:2")).toBe(false);
    });

    it("sélectionne toutes les lignes chargées", () => {
        const draft = selectAllPickerDraft([item(1), item(8, "panoplies")]);
        expect(draft.size).toBe(2);
        expect(draft.has("panoplies:8")).toBe(true);
    });

    it("intersecte les filtres communs", () => {
        const shared = intersectFilterColumns([
            [{ filter: { id: "state" } }, { filter: { id: "level" } }, { filter: { id: "item_type" } }],
            [{ filter: { id: "state" } }, { filter: { id: "level" } }, { filter: { id: "rarity" } }],
        ]);
        expect(shared.map((col) => col.filter.id)).toEqual(["state", "level"]);
    });

    it("mappe la clé d’icône catalogue", () => {
        expect(tableTypeIconKey("items")).toBe("item");
        expect(tableTypeIconKey("panoplies")).toBe("panoply");
    });
});
