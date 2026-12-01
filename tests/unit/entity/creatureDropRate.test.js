import { describe, expect, it } from "vitest";
import { formatCreatureDropQuantity, formatCreatureDropRate } from "@/Utils/Entity/creatureDropRate";

describe("formatCreatureDropRate", () => {
    it("convertit un pourcentage exact en dé standard", () => {
        expect(formatCreatureDropRate("25")).toMatchObject({ percent: 25, dice: "1 sur d4", label: "25 %" });
    });

    it("garde d100 pour les pourcentages sans dé équivalent", () => {
        expect(formatCreatureDropRate("15")).toMatchObject({ percent: 15, dice: "d100 ≤ 15" });
    });

    it("lit un dé saisi directement", () => {
        expect(formatCreatureDropRate("1d20")).toMatchObject({ percent: 5, dice: "1 sur d20", label: "5 %" });
    });

    it("ignore les valeurs vides", () => {
        expect(formatCreatureDropRate("")).toBeNull();
        expect(formatCreatureDropRate(null)).toBeNull();
    });
});

describe("formatCreatureDropQuantity", () => {
    it("masque la quantité unitaire et préfixe ×", () => {
        expect(formatCreatureDropQuantity("1")).toBe("");
        expect(formatCreatureDropQuantity(3)).toBe("×3");
        expect(formatCreatureDropQuantity("1d3")).toBe("×1d3");
    });
});
