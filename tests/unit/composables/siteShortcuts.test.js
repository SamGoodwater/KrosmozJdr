import { describe, expect, it } from "vitest";
import { SITE_SHORTCUT_GROUPS } from "@/Composables/layout/siteShortcuts";

describe("SITE_SHORTCUT_GROUPS", () => {
    it("couvre la navigation, les catalogues et l’édition", () => {
        const ids = SITE_SHORTCUT_GROUPS.map((group) => group.id);
        expect(ids).toEqual([
            "navigation",
            "catalog",
            "catalog-pointer",
            "edit",
            "notifications",
            "norms",
        ]);
        const keys = SITE_SHORTCUT_GROUPS.flatMap((group) => group.items.map((row) => row.keys));
        expect(keys).toContain("Alt+K");
        expect(keys).toContain("Alt+N");
        expect(keys).toContain("Alt+Shift+F");
        expect(keys).toContain("Page bas");
        expect(keys).toContain("Page haut");
        expect(keys).toContain("Ctrl+S ou Cmd+S");
        const catalogKeys = SITE_SHORTCUT_GROUPS.find((group) => group.id === "catalog").items.map((row) => row.keys);
        expect(catalogKeys).not.toContain("Alt+N");
        expect(catalogKeys).not.toContain("Alt+B");
        expect(catalogKeys.length).toBeGreaterThan(5);
    });
});
