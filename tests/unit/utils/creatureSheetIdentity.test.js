import { describe, expect, it } from "vitest";
import {
    creatureSheetIdentityPayload,
    readCreatureSheetIdentity,
    usesCreatureSheetInlineEdit,
} from "@/Utils/entity/creatureSheetIdentity";

describe("creatureSheetIdentity", () => {
    it("lit l’identité PNJ depuis la créature et la coquille", () => {
        const identity = readCreatureSheetIdentity("npc", {
            id: 38,
            age: "20 ans",
            size: "1m8",
            weight: "45",
            npc_role: "Guide",
            story: "Histoire",
            temperament: "Calme",
            breed_id: 2,
            specialization_id: 5,
            specialization_style: "musicien",
            read_level: 0,
            write_level: 3,
            creature: {
                name: "Ganymède",
                description: "Portrait",
                level: "4",
                location: "Incarnam",
                life_dice: "d8",
                created_by: 9,
            },
        });

        expect(identity.name).toBe("Ganymède");
        expect(identity.life_dice).toBe("1d8");
        expect(identity.created_by).toBe(9);
        expect(identity.specialization_style).toBe("musicien");
    });

    it("n’envoie droits et propriétaire que pour un admin", () => {
        const draft = {
            name: "Bouftou",
            description: "",
            level: "1",
            location: "Astrub",
            life_dice: "1d10",
            size: 2,
            hostility: 3,
            monster_race_id: 4,
            is_boss: false,
            boss_pa: "",
            life_formula: "1d10",
            auto_update: true,
            read_level: 0,
            write_level: 4,
            created_by: 7,
        };

        expect(creatureSheetIdentityPayload("monster", draft, false).created_by).toBeUndefined();
        expect(creatureSheetIdentityPayload("monster", draft, true)).toMatchObject({
            created_by: 7,
            location: "Astrub",
            hostility: 3,
            redirect_after_update: "stay",
        });
    });

    it("reconnaît les fiches Full PNJ / monstre", () => {
        expect(usesCreatureSheetInlineEdit("npcs")).toBe(true);
        expect(usesCreatureSheetInlineEdit("spells")).toBe(false);
    });
});
