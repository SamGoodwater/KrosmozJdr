import { describe, expect, it } from "vitest";
import { creatureKitErrorMessage } from "@/Utils/entity/creatureKitRequest";

describe("creatureKitErrorMessage", () => {
    it("lit le premier message de validation items", () => {
        expect(
            creatureKitErrorMessage({
                response: { data: { errors: { items: ["Les deux anneaux sont pris."] } } },
            }),
        ).toBe("Les deux anneaux sont pris.");
    });

    it("retombe sur un message générique", () => {
        expect(creatureKitErrorMessage({})).toBe("Action d’inventaire impossible.");
    });
});
