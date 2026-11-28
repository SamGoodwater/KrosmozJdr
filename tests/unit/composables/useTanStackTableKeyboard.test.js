import { describe, expect, it } from "vitest";
import {
    isTableTypingTarget,
    isTableInteractiveTarget,
    shouldIgnoreTableShortcut,
    shouldIgnoreTableRowIntent,
    matchTableEnterIntent,
    matchTablePageIntent,
    TANSTACK_TABLE_KEYBOARD_SHORTCUTS,
} from "@/Composables/table/useTanStackTableKeyboard.js";

function fakeEl({ tagName = "DIV", closest = () => null, isContentEditable = false } = {}) {
    return { tagName, closest, isContentEditable };
}

describe("raccourcis tableau", () => {
    it("ignore les raccourcis pendant la saisie", () => {
        const input = fakeEl({ tagName: "INPUT" });
        expect(isTableTypingTarget(input)).toBe(true);
        expect(shouldIgnoreTableShortcut({ target: input })).toBe(true);
    });

    it("laisse Entrée native sur un bouton", () => {
        const button = fakeEl({
            tagName: "BUTTON",
            closest: (sel) => (String(sel).includes("button") ? button : null),
        });
        expect(isTableInteractiveTarget(button)).toBe(true);
        expect(shouldIgnoreTableRowIntent({ target: button })).toBe(true);
    });

    it("page le tableau avec Page bas et Page haut, pas avec Alt+N", () => {
        const plain = { altKey: false, ctrlKey: false, metaKey: false, shiftKey: false };
        expect(matchTablePageIntent({ ...plain, key: "PageDown" })).toBe("next");
        expect(matchTablePageIntent({ ...plain, key: "PageUp" })).toBe("prev");
        expect(matchTablePageIntent({ ...plain, key: "n", altKey: true })).toBe(null);
        expect(matchTablePageIntent({ ...plain, key: "PageDown", ctrlKey: true })).toBe(null);
        const keys = TANSTACK_TABLE_KEYBOARD_SHORTCUTS.map((row) => row.keys);
        expect(keys).toContain("Page bas");
        expect(keys).not.toContain("Alt+N");
    });

    it("mappe Entrée / Ctrl+Entrée / Alt+Entrée", () => {
        expect(matchTableEnterIntent({ key: "Enter", altKey: false, ctrlKey: false, metaKey: false })).toBe("open-view");
        expect(matchTableEnterIntent({ key: "Enter", altKey: false, ctrlKey: true, metaKey: false })).toBe("open-show-page");
        expect(matchTableEnterIntent({ key: "Enter", altKey: true, ctrlKey: false, metaKey: false })).toBe("open-edit");
    });
});
