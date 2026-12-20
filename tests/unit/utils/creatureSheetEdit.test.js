import { describe, expect, it } from "vitest";
import {
    careerExpertisePool,
    careerExpertiseSlotCount,
    careerMasterySlotCount,
    remainingGrantPoints,
    remainingScorePoints,
    sheetEditColumn,
    syncCareerSkillChoices,
} from "@/Utils/entity/creatureSheetEdit";

describe("creatureSheetEdit", () => {
    it("maps a displayed modifier to the stored score", () => {
        expect(sheetEditColumn("modifier_vitality_creature")).toBe("vitality");
        expect(sheetEditColumn("save_strength_creature")).toBe("save_strength_bonus");
        expect(sheetEditColumn("save_dc_strength_creature")).toBeNull();
        expect(sheetEditColumn("wakfu_reserve_creature")).toBe("wakfu_reserve");
    });

    it("counts mastery and expertise slots from the palier budget", () => {
        expect(careerMasterySlotCount({
            skill_pick: 2,
            points: 6,
            other_points: 0,
            skills: [],
            expertises: [],
        })).toBe(8);
        expect(careerExpertiseSlotCount({
            expertise: true,
            skill_pick: 0,
            points: 2,
            other_points: 0,
            skills: [],
            expertises: [],
        })).toBe(1);
        expect(careerExpertiseSlotCount({
            expertise: false,
            points: 4,
            skills: ["stealth_mastery"],
            expertises: [],
        })).toBe(0);
    });

    it("offers expertise only for skills already mastered at that palier", () => {
        const choices = [
            {
                level: 6,
                skills: ["deception_mastery"],
                expertises: [],
                options: [
                    { column: "deception_mastery", label: "Supercherie" },
                    { column: "history_mastery", label: "Histoire" },
                ],
            },
            {
                level: 9,
                expertise: true,
                skills: [],
                expertises: ["deception_mastery"],
                options: [{ column: "deception_mastery", label: "Supercherie" }],
            },
            {
                level: 20,
                expertise: true,
                skills: ["history_mastery"],
                expertises: [],
            },
        ];
        expect(careerExpertisePool(choices, choices[1]).map((option) => option.column)).toEqual([
            "deception_mastery",
        ]);
        expect(careerExpertisePool(choices, choices[2]).map((option) => option.column)).toEqual([
            "history_mastery",
        ]);
    });

    it("drops a later expertise when the earlier mastery is removed", () => {
        const choices = [
            {
                level: 6,
                skill_pick: 1,
                points: 2,
                other_points: 0,
                skills: ["animal_handling_mastery"],
                expertises: [],
            },
            {
                level: 9,
                expertise: true,
                skill_pick: 0,
                points: 2,
                other_points: 0,
                skills: [],
                expertises: ["deception_mastery"],
            },
            {
                level: 20,
                expertise: true,
                skill_pick: 0,
                points: 4,
                other_points: 0,
                skills: ["deception_mastery"],
                expertises: [],
            },
        ];
        syncCareerSkillChoices(choices);
        expect(choices[1].expertises.filter(Boolean)).toEqual([]);
        expect(careerExpertisePool(choices, choices[1]).map((option) => option.column)).toEqual([
            "animal_handling_mastery",
        ]);
        expect(careerExpertisePool(choices, choices[2]).map((option) => option.column).sort()).toEqual([
            "animal_handling_mastery",
            "deception_mastery",
        ]);
    });

    it("counts remaining career points", () => {
        expect(remainingScorePoints({
            strong: 10,
            intel: 10,
            agi: 10,
            chance: 8,
            sagesse: 8,
            vitality: 12,
        })).toBe(0);
        expect(remainingGrantPoints({ vitality: 2 })).toBe(0);
        expect(remainingScorePoints({
            strong: 6,
            intel: 12,
            agi: 10,
            chance: 10,
            sagesse: 8,
            vitality: 12,
        })).toBe(0);
    });
});
