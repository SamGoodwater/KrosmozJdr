import { describe, expect, it } from "vitest";
import { playLogRollHoverText, playLogRollVisual } from "@/Utils/play/playLogRollVisual";

describe("playLogRollVisual", () => {
    it("donne une icône de cœur pour un jet contre la mort", () => {
        expect(playLogRollVisual({ source: "death_save" }).icon).toBe("fa-solid fa-heart");
    });

    it("donne l’icône de bouclier", () => {
        expect(playLogRollVisual({ source: "shield" }).icon).toContain("shield");
    });
});

describe("playLogRollHoverText", () => {
    it("regroupe formule, détail et avantage", () => {
        const text = playLogRollHoverText({
            payload: {
                formula: "1d20+3",
                mode: "advantage",
                detail: "14 + 3",
                total: 17,
                rolls: [{ total: 12 }, { total: 17 }],
            },
        });
        expect(text).toBe("1d20+3 · Avantage · 14 + 3 · 12 / 17 · gardé 17");
    });
});
