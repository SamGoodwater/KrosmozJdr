import { describe, expect, it, beforeEach, afterEach } from "vitest";
import { usePositioning } from "@/Composables/layout/usePositioning";

/**
 * Rectangle minimal pour simuler getBoundingClientRect.
 *
 * @param {number} left
 * @param {number} top
 * @param {number} width
 * @param {number} height
 * @returns {DOMRect}
 */
function rect(left, top, width, height) {
    return {
        left,
        top,
        width,
        height,
        right: left + width,
        bottom: top + height,
        x: left,
        y: top,
        toJSON() {
            return {};
        },
    };
}

describe("usePositioning", () => {
    const originalWidth = window.innerWidth;
    const originalHeight = window.innerHeight;

    beforeEach(() => {
        Object.defineProperty(window, "innerWidth", { configurable: true, value: 1100 });
        Object.defineProperty(window, "innerHeight", { configurable: true, value: 400 });
    });

    afterEach(() => {
        Object.defineProperty(window, "innerWidth", { configurable: true, value: originalWidth });
        Object.defineProperty(window, "innerHeight", { configurable: true, value: originalHeight });
    });

    it("garde un menu bas sous le bouton et le fait défiler s'il manque de place", async () => {
        const positioning = usePositioning({ placement: "bottom-end", responsive: false });
        const trigger = document.createElement("button");
        const content = document.createElement("div");
        trigger.getBoundingClientRect = () => rect(980, 46, 50, 21);
        content.getBoundingClientRect = () => rect(0, 0, 180, 384);
        positioning.triggerRef.value = trigger;
        positioning.contentRef.value = content;

        await positioning.calculatePosition();

        expect(positioning.currentPlacement.value).toBe("bottom-end");
        expect(Number.parseFloat(positioning.positionStyle.value.top)).toBeGreaterThan(67);
        expect(positioning.positionStyle.value.overflowY).toBe("auto");
        expect(Number.parseFloat(positioning.positionStyle.value.maxHeight)).toBeLessThan(384);
    });
});
