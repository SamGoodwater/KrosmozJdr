import { describe, expect, it } from "vitest";
import { buildCapabilityActiveDegreeEntity } from "@/Utils/Entity/capabilityActiveDegreeEntity.js";
import { buildCapabilityDegreeFlashSnapshot } from "@/Composables/capability/capabilityDegreeFlash.js";

describe("buildCapabilityActiveDegreeEntity", () => {
    it("surcharge pa/effect/conditions du palier actif", () => {
        const base = {
            _data: { id: 1, name: "Cap", pa: "2", effect: "Base", po: "4" },
            constructor: Object,
        };
        const degree = {
            properties: { pa: "3", po: "4" },
            effect: "Palier",
            conditions: [{ id: 9, name: "État" }],
            note: "Niv 5",
        };
        const usage = buildCapabilityActiveDegreeEntity(base, degree);
        expect(usage._data.pa).toBe("3");
        expect(usage._data.effect).toBe("Palier");
        expect(usage._data.conditions).toEqual([{ id: 9, name: "État" }]);
        expect(usage._data._active_degree_note).toBe("Niv 5");
    });
});

describe("buildCapabilityDegreeFlashSnapshot", () => {
    it("sérialise les clés flash", () => {
        const snap = buildCapabilityDegreeFlashSnapshot(
            { _data: { pa: "2", po: "4", effect: "x", time_before_use_again: "1" } },
            { condition_ids: [1, 2] },
        );
        expect(snap.pa).toContain("2");
        expect(snap.conditions).toBe("1,2");
        expect(snap.effect).toBe("x");
    });
});
