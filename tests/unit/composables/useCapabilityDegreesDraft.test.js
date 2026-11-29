import { describe, expect, it, vi, beforeEach } from "vitest";
import { ref } from "vue";

vi.mock("axios", () => ({
    default: {
        put: vi.fn(),
        get: vi.fn(),
    },
}));

import axios from "axios";
import { useCapabilityDegreesDraft } from "@/Composables/capability/useCapabilityDegreesDraft.js";

describe("useCapabilityDegreesDraft", () => {
    beforeEach(() => {
        vi.clearAllMocks();
    });

    it("ajoute un palier local et flush vers PUT", async () => {
        axios.put.mockResolvedValue({
            data: {
                data: {
                    degrees: [
                        { is_base: true, required_level: 1, properties: { pa: "2" } },
                        {
                            id: 10,
                            is_base: false,
                            required_level: 5,
                            properties: { pa: "3" },
                            raw: { pa: "3" },
                        },
                    ],
                    degree_levels: [5],
                    default_index: 0,
                },
            },
        });

        const payload = ref({
            degrees: [
                {
                    is_base: true,
                    required_level: 1,
                    properties: { pa: "2", po: "0" },
                    effect: "Base",
                    condition_ids: [],
                },
            ],
            degree_levels: [],
            default_index: 0,
        });

        const draft = useCapabilityDegreesDraft({
            capabilityId: () => 42,
            capabilityDegrees: () => payload.value,
            capability: () => ({ level: "1" }),
        });

        draft.addDegree();
        expect(draft.editableDegrees.value).toHaveLength(1);
        expect(draft.editableDegrees.value[0].required_level).toBe(2);
        expect(draft.dirty.value).toBe(true);

        draft.patchActiveRaw({ required_level: 5, pa: "3" });
        const ok = await draft.flushAll();
        expect(ok).toBe(true);
        expect(axios.put).toHaveBeenCalledWith(
            "/api/capabilities/42/degrees",
            expect.objectContaining({
                degrees: expect.arrayContaining([
                    expect.objectContaining({ required_level: 5, pa: "3" }),
                ]),
            }),
        );
        expect(draft.dirty.value).toBe(false);
    });
});
