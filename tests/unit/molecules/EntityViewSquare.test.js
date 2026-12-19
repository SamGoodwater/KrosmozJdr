import { describe, expect, it } from "vitest";
import { mount } from "@vue/test-utils";
import EntityViewSquare from "@/Pages/Molecules/entity/shared/EntityViewSquare.vue";

const OverlayStub = {
    name: "OverlayTrigger",
    template: "<div class='overlay-stub'><slot /></div>",
};

const item = { id: 1, name: "Coiffe du Bouftou", image: null };

describe("EntityViewSquare", () => {
    it("masque le nom en taille xs et l’affiche en md", () => {
        const tiny = mount(EntityViewSquare, {
            props: {
                entity: item,
                entityProp: "item",
                minimalComponent: { name: "ItemViewMinimal" },
                size: "xs",
            },
            global: { stubs: { OverlayTrigger: OverlayStub, Image: true, Icon: true } },
        });
        expect(tiny.text()).not.toContain("Coiffe du Bouftou");

        const medium = mount(EntityViewSquare, {
            props: {
                entity: item,
                entityProp: "item",
                minimalComponent: { name: "ItemViewMinimal" },
                size: "md",
            },
            global: { stubs: { OverlayTrigger: OverlayStub, Image: true, Icon: true } },
        });
        expect(medium.text()).toContain("Coiffe du Bouftou");
    });

    it("affiche la quantité à côté d’une tuile ressource", () => {
        const wrapper = mount(EntityViewSquare, {
            props: {
                entity: { id: 2, name: "Blé", image: null },
                entityProp: "resource",
                minimalComponent: { name: "ResourceViewMinimal" },
                size: "sm",
                quantity: "1d3",
                quantityBeside: true,
            },
            global: { stubs: { OverlayTrigger: OverlayStub, Image: true, Icon: true } },
        });
        expect(wrapper.text()).toContain("1d3");
        expect(wrapper.text()).not.toContain("Blé");
    });

    it("peut masquer l’aperçu Minimal", () => {
        const wrapper = mount(EntityViewSquare, {
            props: {
                entity: item,
                entityProp: "item",
                minimalComponent: { name: "ItemViewMinimal" },
                size: "md",
                overlay: false,
            },
            global: { stubs: { OverlayTrigger: OverlayStub, Image: true, Icon: true } },
        });
        expect(wrapper.find(".overlay-stub").exists()).toBe(false);
        expect(wrapper.text()).toContain("Coiffe du Bouftou");
    });
});
