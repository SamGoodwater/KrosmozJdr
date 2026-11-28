import { describe, expect, it } from "vitest";
import { matchesFavoritesShortcut } from "@/Composables/layout/favoritesShortcut";

const base = { key: "f", code: "KeyF", altKey: true, shiftKey: true, ctrlKey: false, metaKey: false, repeat: false };

describe("matchesFavoritesShortcut", () => {
    it("reconnaît Alt+Shift+F", () => {
        expect(matchesFavoritesShortcut(base)).toBe(true);
        expect(matchesFavoritesShortcut({ ...base, key: "F" })).toBe(true);
        expect(matchesFavoritesShortcut({ ...base, key: "µ", code: "KeyF" })).toBe(true);
    });

    it("ignore Alt+F, Ctrl+Shift+F et la répétition", () => {
        expect(matchesFavoritesShortcut({ ...base, shiftKey: false })).toBe(false);
        expect(matchesFavoritesShortcut({ ...base, altKey: false, ctrlKey: true })).toBe(false);
        expect(matchesFavoritesShortcut({ ...base, repeat: true })).toBe(false);
        expect(matchesFavoritesShortcut({ ...base, key: "n", code: "KeyN" })).toBe(false);
    });
});
