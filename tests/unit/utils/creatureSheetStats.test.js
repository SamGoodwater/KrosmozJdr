import { describe, expect, it } from "vitest";
import {
    clampPool,
    clampVital,
    creatureMasteryTier,
    resistanceTier,
    resistanceTokenText,
    saveMasteryProfileKey,
    skillMasteryProfileKey,
    skillPassiveKey,
    withCriticalThreshold,
} from "@/Utils/entity/creatureSheetStats";

describe("creatureSheetStats", () => {
    it("classe les paliers de résistance et le jeton signé", () => {
        expect(resistanceTier(50)).toMatchObject({ code: "R", label: "Résistant", tone: "resist" });
        expect(resistanceTier(100)).toMatchObject({ code: "I", label: "Invulnérable", tone: "resist" });
        expect(resistanceTier(-50)).toMatchObject({ code: "F", label: "Faiblesse", tone: "weak" });
        expect(resistanceTier(-100)).toMatchObject({ code: "V", label: "Vulnérable", tone: "weak" });
        expect(resistanceTier(0)).toBeNull();
        expect(resistanceTokenText(-50)).toBe("-50%");
        expect(resistanceTokenText(100)).toBe("+100%");
    });

    it("borne un actuel entre 0 et le plafond", () => {
        expect(clampVital(12, 10)).toBe(10);
        expect(clampVital(-2, 10)).toBe(0);
        expect(clampVital(8, 4, 8)).toBe(8);
        expect(clampVital(null, 7)).toBe(7);
    });

    it("part de 0 pour un réservoir de séance sans maximum", () => {
        expect(clampPool(null)).toBe(0);
        expect(clampPool(-3)).toBe(0);
        expect(clampPool(12)).toBe(12);
        expect(clampPool(1200)).toBe(999);
    });

    it("lit le palier de maîtrise au niveau regardé et les clés dérivées", () => {
        const runtime = {
            levels: [
                {
                    level: 4,
                    variables: {
                        athletics_mastery_profile: 2,
                        save_intelligence_mastery_profile: 1,
                    },
                },
            ],
        };
        expect(skillPassiveKey("athletics_creature")).toBe("athletics_passive_creature");
        expect(skillMasteryProfileKey("stealth_creature")).toBe("stealth_mastery_profile");
        expect(saveMasteryProfileKey("save_wisdom_creature")).toBe("save_wisdom_mastery_profile");
        expect(creatureMasteryTier(runtime, 4, "athletics_mastery_profile")).toBe(2);
        expect(creatureMasteryTier(runtime, 4, "save_intelligence_mastery_profile")).toBe(1);
        expect(creatureMasteryTier(runtime, 4, "save_strength_mastery_profile")).toBe(0);
    });

    it("affiche le seuil de critique et d’échec sur le dé", () => {
        const crit = withCriticalThreshold({
            key: "critical_hit",
            name: "Bonus de critique",
            mediumName: "Critique",
            shortName: "Crit",
            total: 1,
        });
        expect(crit.shortName).toBe("Crit : 19+");
        expect(crit.critDetail).toContain("19+");

        const fail = withCriticalThreshold({
            key: "failure_hit",
            name: "Bonus d’échec",
            mediumName: "Échec",
            shortName: "Échec",
            total: 1,
        });
        expect(fail.shortName).toBe("Échec : 2-");
        expect(fail.critDetail).toContain("2-");
    });
});
