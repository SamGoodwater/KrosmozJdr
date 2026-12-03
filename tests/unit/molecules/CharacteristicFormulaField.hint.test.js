import { describe, expect, it } from "vitest";
import { mount } from "@vue/test-utils";
import CharacteristicFormulaField from "@/Pages/Molecules/data-input/CharacteristicFormulaField.vue";

describe("CharacteristicFormulaField hint", () => {
    const stubs = {
        Tooltip: {
            props: ["content"],
            template: '<div data-test="hint-tooltip" :data-content="content"><slot /></div>',
        },
        Popover: { template: "<div><slot /></div>" },
        FormulaExpressionInput: { template: "<input />" },
    };

    it("affiche l’aide en infobulle et pas en paragraphe", () => {
        const wrapper = mount(CharacteristicFormulaField, {
            props: {
                label: "Total explicite",
                hint: "Priorité sur la composition.",
                hintAsTooltip: true,
                compact: true,
            },
            global: { stubs },
        });

        expect(wrapper.find('[data-test="hint-tooltip"]').attributes("data-content")).toBe(
            "Priorité sur la composition.",
        );
        expect(wrapper.text()).not.toContain("Priorité sur la composition.");
    });
});