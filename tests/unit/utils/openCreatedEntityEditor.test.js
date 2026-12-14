import { describe, expect, it, vi } from "vitest";
import { openCreatedEntityEditor } from "@/Utils/entity/openCreatedEntityEditor";

describe("openCreatedEntityEditor", () => {
    it("ouvre l’édition de la fiche créée", () => {
        const openEdit = vi.fn();
        const opened = openCreatedEntityEditor({ openEdit }, "items", "42", "Épée d’Astrub");

        expect(opened).toBe(true);
        expect(openEdit).toHaveBeenCalledWith({
            entityType: "items",
            entityId: 42,
            entity: { id: 42, name: "Épée d’Astrub" },
        });
    });

    it("ignore un identifiant vide", () => {
        const openEdit = vi.fn();
        expect(openCreatedEntityEditor({ openEdit }, "spells", null, "Sort")).toBe(false);
        expect(openEdit).not.toHaveBeenCalled();
    });
});
