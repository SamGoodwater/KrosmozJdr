import { describe, expect, it } from "vitest";
import {
    composeFullFormula,
    defaultAutoBonuses,
    normalizeAutoBonuses,
    setAutoBonusesAll,
    tokensForAutoBonuses,
} from "@/Utils/Entity/spellAutoBonuses";
import {
    abbreviateDamageFormula,
    abbreviateHealFormula,
} from "@/Utils/Entity/spellFormulaDisplay";

describe("spellAutoBonuses", () => {
    it("defaultAutoBonuses active tout (frapper et soigner)", () => {
        const f = defaultAutoBonuses("frapper");
        expect(f.all).toBe(true);
        expect(f.consumable).toBe(true);
        expect(f.modifiers.strength).toBe(true);
        expect(f.damages.fire).toBe(true);
        expect(f.damages.multiple).toBe(true);

        const h = defaultAutoBonuses("soigner");
        expect(h.all).toBe(true);
        expect(h.heals.creature).toBe(true);
        expect(h.heals.spell).toBe(true);
    });

    it("normalizeAutoBonuses renvoie null si absent (legacy)", () => {
        expect(normalizeAutoBonuses(null, "frapper")).toBeNull();
        expect(normalizeAutoBonuses(undefined, "soigner")).toBeNull();
    });

    it("composeFullFormula déduplique les jetons déjà dans la base", () => {
        const flags = defaultAutoBonuses("frapper");
        const full = composeFullFormula(
            "1d4 + [modifier_intelligence_creature]",
            flags,
            "frapper",
        );
        expect(full.startsWith("1d4 + [modifier_intelligence_creature]")).toBe(true);
        expect(full.match(/\[modifier_intelligence_creature\]/g)?.length).toBe(1);
        expect(full).toContain("[fixed_damage_fire_creature]");
        expect(full).toContain("[modifier_strength_creature]");
    });

    it("composeFullFormula soigner ajoute heal_bonus_* et conso", () => {
        const flags = defaultAutoBonuses("soigner");
        const full = composeFullFormula("2d6", flags, "soigner");
        expect(full).toContain("[heal_bonus_creature]");
        expect(full).toContain("[heal_bonus_object]");
        expect(full).toContain("[heal_bonus_spell]");
        expect(full).toContain("[heal_bonus_consumable]");
        expect(full).toContain("[modifier_intelligence_creature]");
        expect(full).not.toContain("fixed_damage_");
    });

    it("conso seule : seulement les DO cochés + variantes consumable", () => {
        const flags = setAutoBonusesAll(defaultAutoBonuses("frapper"), "frapper", false);
        flags.damages.fire = true;
        flags.consumable = true;
        flags.all = false;
        const tokens = tokensForAutoBonuses(flags, "frapper");
        expect(tokens).toEqual([
            "fixed_damage_fire_creature",
            "fixed_damage_fire_object",
            "fixed_damage_fire_spell",
            "fixed_damage_fire_consumable",
        ]);
        expect(composeFullFormula("1d4", flags, "frapper")).toBe(
            "1d4 + [fixed_damage_fire_creature] + [fixed_damage_fire_object] + [fixed_damage_fire_spell] + [fixed_damage_fire_consumable]",
        );
    });

    it("multiple n’ajoute pas de variante consumable", () => {
        const flags = setAutoBonusesAll(defaultAutoBonuses("frapper"), "frapper", false);
        flags.damages.multiple = true;
        flags.consumable = true;
        const tokens = tokensForAutoBonuses(flags, "frapper");
        expect(tokens).toEqual([
            "fixed_damage_multiple_creature",
            "fixed_damage_multiple_object",
        ]);
    });

    it("abbreviateDamageFormula avec auto_bonuses compose ; sans = legacy élément", () => {
        const withFlags = abbreviateDamageFormula(
            "1d4",
            "fire",
            defaultAutoBonuses("frapper"),
        );
        expect(withFlags.fullFormula).toContain("[modifier_strength_creature]");
        expect(withFlags.fullFormula).toContain("[fixed_damage_water_creature]");

        const legacy = abbreviateDamageFormula("1d4+[intel]", "fire");
        expect(legacy.fullFormula).toContain("[fixed_damage_fire_creature]");
        expect(legacy.fullFormula).not.toContain("[fixed_damage_water_creature]");
    });

    it("abbreviateHealFormula avec auto_bonuses ajoute Bonus", () => {
        const result = abbreviateHealFormula("2d6", defaultAutoBonuses("soigner"));
        expect(result.hasBonus).toBe(true);
        expect(result.fullFormula).toContain("[heal_bonus_creature]");
    });
});
