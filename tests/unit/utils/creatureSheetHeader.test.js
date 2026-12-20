import { describe, expect, it } from "vitest";
import {
    CREATURE_HISTORY_COLLAPSED_PX,
    creatureHeaderUnknownToDash,
    creatureHistoryNeedsCollapse,
} from "@/Utils/entity/creatureSheetHeader";

describe("creatureSheetHeader", () => {
    it("replie l’historique dès qu’il dépasse l’aperçu", () => {
        expect(creatureHistoryNeedsCollapse(CREATURE_HISTORY_COLLAPSED_PX)).toBe(false);
        expect(creatureHistoryNeedsCollapse(CREATURE_HISTORY_COLLAPSED_PX + 4)).toBe(false);
        expect(creatureHistoryNeedsCollapse(CREATURE_HISTORY_COLLAPSED_PX + 5)).toBe(true);
        expect(creatureHistoryNeedsCollapse(null)).toBe(false);
    });

    it("remplace une valeur indéterminée par un tiret", () => {
        expect(creatureHeaderUnknownToDash("Indéterminé")).toBe("-");
        expect(creatureHeaderUnknownToDash("Indéterminée")).toBe("-");
        expect(creatureHeaderUnknownToDash("1m80")).toBe("1m80");
        expect(creatureHeaderUnknownToDash("")).toBe("");
    });
});
