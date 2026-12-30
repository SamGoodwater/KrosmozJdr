import { describe, expect, it } from "vitest";
import { mount } from "@vue/test-utils";
import EntityStateFilterChips from "@/Pages/Molecules/table/EntityStateFilterChips.vue";

const columns = [
    {
        id: "state",
        label: "État",
        filter: {
            id: "state",
            type: "multi",
            options: [
                { value: "draft", label: "Brouillon" },
                { value: "playable", label: "Jouable" },
            ],
        },
    },
];

describe("EntityStateFilterChips", () => {
    it("coche et décoche un état en conservant les autres filtres", async () => {
        const wrapper = mount(EntityStateFilterChips, {
            props: {
                columns,
                filterValues: { state: ["playable"], rarity: ["1"] },
                filterOptions: {},
            },
        });

        const buttons = wrapper.findAll("button");
        expect(buttons).toHaveLength(2);
        expect(buttons[1].attributes("aria-pressed")).toBe("true");

        await buttons[0].trigger("click");
        expect(wrapper.emitted("update:filters")?.[0]?.[0]).toEqual({
            state: ["playable", "draft"],
            rarity: ["1"],
        });

        await wrapper.setProps({
            filterValues: { state: ["playable", "draft"], rarity: ["1"] },
        });
        await buttons[1].trigger("click");
        expect(wrapper.emitted("update:filters")?.[1]?.[0]).toEqual({
            state: ["draft"],
            rarity: ["1"],
        });
    });
});
