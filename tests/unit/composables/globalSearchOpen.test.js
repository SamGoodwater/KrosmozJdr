import { describe, expect, it } from "vitest";
import { shouldOpenGlobalSearchInModal } from "@/Composables/entity/useGlobalEntitySearch";

describe("shouldOpenGlobalSearchInModal", () => {
    it("ouvre une entité de catalogue en modal", () => {
        expect(shouldOpenGlobalSearchInModal("spells")).toBe(true);
        expect(shouldOpenGlobalSearchInModal("languages")).toBe(true);
        expect(shouldOpenGlobalSearchInModal("campaigns")).toBe(true);
    });

    it("laisse les pages et les sections en navigation de page", () => {
        expect(shouldOpenGlobalSearchInModal("pages")).toBe(false);
        expect(shouldOpenGlobalSearchInModal("sections")).toBe(false);
        expect(shouldOpenGlobalSearchInModal("")).toBe(false);
    });
});
