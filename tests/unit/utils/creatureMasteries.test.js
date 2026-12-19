import { describe, expect, it } from "vitest";
import { creatureMasteryGroups } from "@/Utils/entity/creatureMasteries";

describe("creatureMasteryGroups", () => {
    it("groupe langues, traits et outils, sans compétences ni sauvegardes", () => {
        const groups = creatureMasteryGroups({
            languages: [{ id: 1, name: "Commun" }],
            traits: [{ id: 9, name: "Lourd" }],
            extras: [
                { type: "tool", label: "orbe", acquired_level: 3 },
                { type: "game", label: "dés", acquired_level: 6 },
            ],
            notes: [{ label: "Langue", text: "Tu lis un glyphe sans le lancer.", acquired_level: 1 }],
            level: 4,
        });

        expect(groups.map((group) => group.key)).toEqual(["languages", "traits", "tools", "notes"]);
        expect(groups.find((group) => group.key === "tools")?.items[0].label).toBe("orbe");
        expect(groups.find((group) => group.key === "notes")?.items[0].label).toBe("Langue");
    });

    it("ignore un extra pas encore atteint", () => {
        const groups = creatureMasteryGroups({
            extras: [{ type: "instrument", label: "luth", acquired_level: 6 }],
            level: 4,
        });
        expect(groups).toEqual([]);
    });

    it("garde les slots de langue et signale trop de métiers", () => {
        const groups = creatureMasteryGroups({
            languages: [{ id: 1, name: "Commun" }],
            languageSlots: [{ key: "lang-1-1", name: "", future: false }],
            extras: [
                { type: "job", label: "Forgeron" },
                { type: "job", label: "Mineur" },
                { type: "job", label: "Paysan" },
                { type: "job", label: "Boulanger" },
                { type: "job", label: "Tailleur" },
                { type: "job", label: "Alchimiste" },
                { type: "job", label: "Pêcheur" },
            ],
            level: 4,
        });

        expect(groups.find((group) => group.key === "languages")?.slots).toHaveLength(1);
        expect(groups.find((group) => group.key === "jobs")?.overLimit).toBe(true);
    });

    it("regroupe une catégorie personnalisée", () => {
        const groups = creatureMasteryGroups({
            extras: [{ type: "custom", category: "Savoir-faire", label: "Crochetage fin", acquired_level: 4 }],
            level: 4,
        });
        expect(groups[0].title).toBe("Savoir-faire");
        expect(groups[0].items[0].label).toBe("Crochetage fin");
    });
});
