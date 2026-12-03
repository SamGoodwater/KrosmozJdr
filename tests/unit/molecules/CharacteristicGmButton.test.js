import { describe, expect, it, vi } from "vitest";
import { mount } from "@vue/test-utils";
import { nextTick } from "vue";
import CharacteristicGmButton from "@/Pages/Molecules/data-display/CharacteristicGmButton.vue";

vi.mock("@/Pages/Molecules/action/Modal.vue", () => ({
    default: {
        name: "Modal",
        props: ["open", "size"],
        emits: ["close"],
        template: '<div data-test="modal" v-if="open"><slot /><slot name="header" /></div>',
    },
}));

vi.mock("@/Pages/Organismes/data-display/CharacteristicGmPanel.vue", () => ({
    default: {
        name: "CharacteristicGmPanel",
        props: ["characteristicKey", "group", "entity"],
        template: '<div data-test="gm-panel" />',
    },
}));

vi.mock("@/Pages/Atoms/action/Btn.vue", () => ({
    default: {
        name: "Btn",
        emits: ["click"],
        template: '<button type="button" @click="$emit(\'click\', $event)"><slot /></button>',
    },
}));

describe("CharacteristicGmButton", () => {
    it("ouvre le Modal du projet (Teleport/showModal) avec le panneau MJ", async () => {
        const wrapper = mount(CharacteristicGmButton, {
            props: {
                characteristicKey: "save_strength_creature",
                group: "creature",
                entity: "monster",
                label: "Sauv. For",
            },
            attachTo: document.body,
        });

        expect(wrapper.find('[data-test="modal"]').exists()).toBe(false);

        await wrapper.find("button").trigger("click");
        await nextTick();

        const modal = wrapper.find('[data-test="modal"]');
        expect(modal.exists()).toBe(true);
        expect(wrapper.find('[data-test="gm-panel"]').exists()).toBe(true);

        wrapper.unmount();
    });
});
