import { afterEach, describe, expect, it, vi } from "vitest";
import { ref } from "vue";
import { flushPromises, mount } from "@vue/test-utils";
import OverlayTrigger from "@/Pages/Molecules/overlay/OverlayTrigger.vue";

const isPositioned = ref(false);

vi.mock("@floating-ui/vue", async (importOriginal) => {
    const actual = await importOriginal();
    return {
        ...actual,
        useFloating: (...args) => {
            const floating = actual.useFloating(...args);
            return {
                ...floating,
                isPositioned,
            };
        },
    };
});

describe("OverlayTrigger", () => {
    it("pose une class héritée sur le nœud de référence, pas comme attribut orphelin", () => {
        const warn = vi.spyOn(console, "warn").mockImplementation(() => {});
        const wrapper = mount(OverlayTrigger, {
            attrs: { class: "min-w-0 flex-1" },
            props: { content: "Aperçu", trigger: "hover" },
            slots: { default: "<span>Sram</span>" },
        });

        const trigger = wrapper.get("span");
        expect(trigger.classes()).toContain("flex-1");
        expect(trigger.classes()).toContain("min-w-0");
        expect(warn.mock.calls.some((args) => String(args[0]).includes("Extraneous non-props"))).toBe(false);

        warn.mockRestore();
    });

    it("garde le panneau invisible tant que Floating UI n’a pas placé le survol", async () => {
        isPositioned.value = false;
        const wrapper = mount(OverlayTrigger, {
            attachTo: document.body,
            props: { content: "Aperçu", trigger: "click", lazy: false },
            slots: { default: "<span>Sram</span>" },
        });

        await wrapper.get("span").trigger("click");
        await flushPromises();

        const panel = document.body.querySelector("[aria-hidden='true']");
        expect(panel).not.toBeNull();
        expect(panel.style.visibility).toBe("hidden");

        isPositioned.value = true;
        await flushPromises();
        const placed = document.body.querySelector("[aria-hidden='false']");
        expect(placed).not.toBeNull();
        expect(placed.style.visibility).not.toBe("hidden");

        wrapper.unmount();
    });

    it("laisse passer les clics d’une infobulle de survol tant que le pointeur n’y est pas entré", async () => {
        vi.stubGlobal(
            "matchMedia",
            vi.fn(() => ({
                matches: true,
                media: "",
                addEventListener: vi.fn(),
                removeEventListener: vi.fn(),
            })),
        );
        isPositioned.value = true;
        const wrapper = mount(OverlayTrigger, {
            attachTo: document.body,
            props: { content: "Points de vie", trigger: "hover", lazy: false },
            slots: { default: "<button type='button'>PV</button>" },
        });

        await wrapper.get("span").trigger("mouseenter");
        await new Promise((resolve) => {
            setTimeout(resolve, 120);
        });
        await flushPromises();

        const panel = document.body.querySelector("[aria-hidden='false']");
        expect(panel).not.toBeNull();
        expect(panel.classList.contains("pointer-events-none")).toBe(true);
        expect(panel.classList.contains("pointer-events-auto")).toBe(false);

        panel.dispatchEvent(new MouseEvent("mouseenter", { bubbles: true }));
        await flushPromises();
        expect(panel.classList.contains("pointer-events-auto")).toBe(true);

        wrapper.unmount();
        vi.unstubAllGlobals();
    });
});

afterEach(() => {
    vi.unstubAllGlobals();
});
