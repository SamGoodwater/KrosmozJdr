import { describe, expect, it } from "vitest";
import {
    consumableLimitOnShortRest,
    exhaustionAfterLongRest,
    hitDiceAfterLongRest,
    hitDiceRecoveredOnLongRest,
} from "@/Utils/entity/creaturePlayRest";

describe("repos long", () => {
    it("récupère la moitié des dés de vie, arrondie à l’inférieur", () => {
        expect(hitDiceRecoveredOnLongRest(8)).toBe(4);
        expect(hitDiceRecoveredOnLongRest(5)).toBe(2);
        expect(hitDiceAfterLongRest(3, 8)).toBe(7);
        expect(hitDiceAfterLongRest(7, 8)).toBe(8);
    });

    it("retire un niveau d’épuisement sans passer sous zéro", () => {
        expect(exhaustionAfterLongRest(3)).toBe(2);
        expect(exhaustionAfterLongRest(0)).toBe(0);
    });
});

describe("repos court", () => {
    it("autorise autant de consommables que de dés de vie", () => {
        expect(consumableLimitOnShortRest(4)).toBe(4);
        expect(consumableLimitOnShortRest(0)).toBe(0);
    });
});
