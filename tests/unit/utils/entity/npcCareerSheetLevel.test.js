import { describe, expect, it } from "vitest";
import {
    careerMasterySlotsAtLevel,
    careerRowsAtPlayLevel,
    mergeCareerLinkedItems,
} from "@/Utils/entity/npcCareerSheetLevel";

describe("npcCareerSheetLevel", () => {
    it("garde seulement les paliers atteints", () => {
        const rows = [
            { id: 1, acquired_level: 1 },
            { id: 2, acquired_level: 6 },
            { id: 3, acquired_level: 3, removed_at: 6 },
        ];
        expect(careerRowsAtPlayLevel(rows, 4).map((row) => row.id)).toEqual([1, 3]);
        expect(careerRowsAtPlayLevel(rows, 6).map((row) => row.id)).toEqual([1, 2]);
    });

    it("recalcule les slots futurs au niveau lu", () => {
        const slots = careerMasterySlotsAtLevel({
            language_slots: [{ key: "a", level: 3, future: false }],
            job_slots: [{ key: "b", level: 9, future: false }],
        }, 4);
        expect(slots.language_slots[0].future).toBe(false);
        expect(slots.job_slots[0].future).toBe(true);
    });

    it("montre les langues de carrière du niveau, plus les ajouts manuels", () => {
        const merged = mergeCareerLinkedItems(
            [{ id: 1, name: "Commun" }, { id: 9, name: "Manuel" }],
            [
                { id: 1, name: "Commun", acquired_level: 1 },
                { id: 2, name: "Brâkmarien", acquired_level: 6 },
            ],
            4,
        );
        expect(merged.map((row) => row.id)).toEqual([1, 9]);
    });
});
