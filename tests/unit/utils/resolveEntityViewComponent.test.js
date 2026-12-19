import { describe, expect, it, vi } from "vitest";

vi.mock("@/Entities/entity-registry", () => ({
    normalizeEntityType: (t) => (t === "spells" ? "spells" : t),
}));

vi.mock("@/Pages/Molecules/entity/item/ItemViewSquare.vue", () => ({
    default: { name: "ItemViewSquare" },
}));

vi.mock("@/Pages/Molecules/entity/spell/SpellViewFull.vue", () => ({
    default: { name: "SpellViewFull" },
}));

describe("resolveEntityViewComponent", () => {
    it("charge SpellViewFull pour spells + full", async () => {
        const { resolveEntityViewComponent } = await import(
            "@/Utils/entity/resolveEntityViewComponent"
        );
        const component = await resolveEntityViewComponent("spells", "full");
        expect(component).toBeTruthy();
        expect(String(component?.__name || component?.name || "")).toMatch(/SpellViewFull|default/i);
    });

    it("charge ItemViewSquare pour items + square", async () => {
        const { resolveEntityViewComponent } = await import(
            "@/Utils/entity/resolveEntityViewComponent"
        );
        const component = await resolveEntityViewComponent("items", "square");
        expect(component).toBeTruthy();
        expect(String(component?.__name || component?.name || "")).toMatch(/ItemViewSquare|default/i);
    });

    it("replie sur DescriptorLineRow quand aucun *LineRow métier (languages)", async () => {
        const { resolveEntityViewComponent } = await import(
            "@/Utils/entity/resolveEntityViewComponent"
        );
        const component = await resolveEntityViewComponent("languages", "line");
        expect(component).toBeTruthy();
        expect(String(component?.__name || component?.name || "")).toMatch(/DescriptorLineRow/i);
    });
});
