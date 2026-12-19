import { describe, expect, it } from "vitest";
import { mount } from "@vue/test-utils";
import PanoplyViewSquare from "@/Pages/Molecules/entity/panoply/PanoplyViewSquare.vue";

const OverlayStub = {
    name: "OverlayTrigger",
    template: "<div class='overlay-stub'><slot /></div>",
};

describe("PanoplyViewSquare", () => {
    it("affiche le nom en titre et la pastille Complet", () => {
        const wrapper = mount(PanoplyViewSquare, {
            props: {
                panoply: { id: 1, name: "Panoplie du Piou Violet", items: [] },
                complete: true,
            },
            global: { stubs: { OverlayTrigger: OverlayStub, Image: true, EntityThumb: true } },
        });
        expect(wrapper.attributes("title") || wrapper.find("[title]").attributes("title")).toBe(
            "Panoplie du Piou Violet",
        );
        expect(wrapper.find(".bg-success").exists()).toBe(true);
    });

    it("grise une panoplie incomplète", () => {
        const wrapper = mount(PanoplyViewSquare, {
            props: {
                panoply: { id: 1, name: "Panoplie du Piou Violet", items: [] },
                complete: false,
            },
            global: { stubs: { OverlayTrigger: OverlayStub, Image: true, EntityThumb: true } },
        });
        expect(wrapper.find(".panoply-view-square--incomplete").exists()).toBe(true);
        expect(wrapper.find(".bg-success").exists()).toBe(false);
        expect(wrapper.find("[title]").attributes("title")).toContain("incomplète");
    });

    it("garde la couleur si un palier est déjà atteint", () => {
        const wrapper = mount(PanoplyViewSquare, {
            props: {
                panoply: { id: 1, name: "Panoplie du Piou Violet", items: [] },
                complete: false,
                effectsActive: true,
            },
            global: { stubs: { OverlayTrigger: OverlayStub, Image: true, EntityThumb: true } },
        });
        expect(wrapper.find(".panoply-view-square--incomplete").exists()).toBe(false);
        expect(wrapper.find("[title]").attributes("title")).toContain("paliers atteints");
    });
});
