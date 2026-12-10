import { describe, expect, it, vi } from "vitest";
import { flushPromises, mount } from "@vue/test-utils";
import Image from "@/Pages/Atoms/data-display/Image.vue";

/**
 * @param {Record<string, unknown>} attrs
 * @returns {Promise<import('@vue/test-utils').VueWrapper>}
 */
async function mountImage(attrs = {}) {
    const wrapper = mount(Image, {
        props: { src: "/icons/wakfu.webp", alt: "Réserve de Wakfu" },
        attrs,
    });
    await flushPromises();
    return wrapper;
}

describe("Image — attributs non déclarés", () => {
    it("pose data-testid et data-cy sur l’img sans les prendre pour des événements", async () => {
        const warn = vi.spyOn(console, "warn").mockImplementation(() => {});
        const wrapper = await mountImage({
            "data-testid": "wakfu-reserve-icon",
            "data-cy": "wakfu-reserve-icon",
        });

        const img = wrapper.get("img");
        expect(img.attributes("data-testid")).toBe("wakfu-reserve-icon");
        expect(img.attributes("data-cy")).toBe("wakfu-reserve-icon");
        expect(
            warn.mock.calls.some((args) => String(args[0]).includes("onData-")),
        ).toBe(false);

        warn.mockRestore();
    });

    it("transmet un clic sans le préfixer en onOnClick", async () => {
        const onClick = vi.fn();
        const wrapper = await mountImage({ onClick });

        await wrapper.get("img").trigger("click");
        expect(onClick).toHaveBeenCalledOnce();
    });
});
