import { describe, expect, it } from "vitest";
import {
    COMPOSABLE_BONUS_TO_CHARACTERISTIC_KEY,
    characteristicKeyForComposableBonus,
} from "@/Support/Creature/creatureComposableBonusMetaAliases";

describe("creatureComposableBonusMetaAliases", () => {
    it("mappe les bonus de sauvegarde vers les clés computed", () => {
        expect(characteristicKeyForComposableBonus("save_strength_bonus")).toBe(
            "save_strength_creature",
        );
        expect(characteristicKeyForComposableBonus("save_wisdom_bonus")).toBe(
            "save_wisdom_creature",
        );
    });

    it("mappe les bonus de compétences FR vers les clés computed", () => {
        expect(characteristicKeyForComposableBonus("acrobatie_bonus")).toBe(
            "acrobatics_creature",
        );
        expect(characteristicKeyForComposableBonus("perspicacite_bonus")).toBe(
            "insight_creature",
        );
    });

    it("couvre toutes les colonnes bonus sauvegarde et compétences attendues", () => {
        expect(Object.keys(COMPOSABLE_BONUS_TO_CHARACTERISTIC_KEY)).toHaveLength(24);
    });
});
