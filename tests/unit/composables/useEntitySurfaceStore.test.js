import { beforeEach, describe, expect, it } from "vitest";
import { createPinia, setActivePinia } from "pinia";
import { useEntitySurfaceStore } from "@/Composables/store/useEntitySurfaceStore";

describe("useEntitySurfaceStore", () => {
    beforeEach(() => {
        setActivePinia(createPinia());
    });

    it("openEdit remplace un affichage de la même fiche au lieu d’empiler", () => {
        const store = useEntitySurfaceStore();
        store.openView({ entityType: "spells", entityId: 12, entity: { id: 12, name: "Flèche" } });
        expect(store.stack).toHaveLength(1);
        expect(store.top.mode).toBe("view");

        store.openEdit({ entityType: "spells", entityId: 12, entity: { id: 12, name: "Flèche" } });
        expect(store.stack).toHaveLength(1);
        expect(store.top.mode).toBe("edit");
        expect(store.top.editLoading).toBe(true);
        expect(String(store.top.entityId)).toBe("12");
    });

    it("openEdit d’un monstre reste sur la fiche Full", () => {
        const store = useEntitySurfaceStore();
        store.openView({ entityType: "monsters", entityId: 4769, entity: { id: 4769, name: "Bombe" } });
        store.openEdit({ entityType: "monsters", entityId: 4769, entity: { id: 4769, name: "Bombe" } });
        expect(store.stack).toHaveLength(1);
        expect(store.top.mode).toBe("view");
        expect(store.top.sheetEditing).toBe(true);
        expect(String(store.top.entityId)).toBe("4769");
    });

    it("openView accepte un id sans charger la fiche", () => {
        const store = useEntitySurfaceStore();
        store.openView({ entityType: "spells", entityId: 12944 });
        expect(store.stack).toHaveLength(1);
        expect(store.top.mode).toBe("view");
        expect(store.top.entity).toBeNull();
        expect(store.top.viewLoading).toBe(false);
    });

    it("openView ne recouvre pas un éditeur déjà ouvert pour la même fiche", () => {
        const store = useEntitySurfaceStore();
        store.openEdit({ entityType: "spells", entityId: 12, entity: { id: 12 } });
        expect(store.top.mode).toBe("edit");

        store.openView({ entityType: "spells", entityId: 12, entity: { id: 12, name: "Flèche" } });
        expect(store.stack).toHaveLength(1);
        expect(store.top.mode).toBe("edit");
    });

    it("openEdit retire un affichage plus bas dans la pile pour la même fiche", () => {
        const store = useEntitySurfaceStore();
        store.openView({ entityType: "spells", entityId: 1, entity: { id: 1 } });
        store.openView({ entityType: "items", entityId: 4769, entity: { id: 4769 } });
        // Simuler une pile où l’objet n’est plus au sommet
        store.openView({ entityType: "spells", entityId: 2, entity: { id: 2 } });
        expect(store.stack.some((s) => s.mode === "view" && String(s.entityId) === "4769")).toBe(true);

        store.openEdit({ entityType: "items", entityId: 4769, entity: { id: 4769 } });
        expect(store.stack.some((s) => s.mode === "view" && String(s.entityId) === "4769")).toBe(false);
        expect(store.top.mode).toBe("edit");
        expect(String(store.top.entityId)).toBe("4769");
    });

    it("replaceTopWithEdit est idempotent pendant le chargement", () => {
        const store = useEntitySurfaceStore();
        store.openView({ entityType: "spells", entityId: 1, entity: { id: 1 } });
        store.replaceTopWithEdit();
        expect(store.top.editLoading).toBe(true);
        store.replaceTopWithEdit();
        expect(store.stack).toHaveLength(1);
        expect(store.top.mode).toBe("edit");
    });
});
