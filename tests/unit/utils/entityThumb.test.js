import { describe, expect, it } from "vitest";
import { resolveNpcPortraitUrl } from "@/Utils/entity/entityThumb";

describe("resolveNpcPortraitUrl", () => {
    it("prefers the creature image", () => {
        expect(resolveNpcPortraitUrl({
            creature: { image: "/storage/npc.png" },
            breed: { logo_male: "/storage/images/breeds/iop/logo_m.png" },
        })).toBe("/storage/npc.png");
    });

    it("falls back to the class logo", () => {
        expect(resolveNpcPortraitUrl({
            creature: { image: "" },
            breed: { logo_male: "/storage/images/breeds/iop/logo_m.png" },
        })).toBe("/storage/images/breeds/iop/logo_m.png");
    });
});
