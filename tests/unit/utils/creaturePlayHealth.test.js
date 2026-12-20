import { describe, expect, it } from "vitest";
import {
    addShieldPoints,
    adjustHealthField,
    applyHealthDelta,
    keepHigherTemp,
    parseSignedHealthFormula,
    resolveSignedHealthAmount,
    setLifeValue,
    setPoolValue,
} from "@/Utils/entity/creaturePlayHealth";

describe("applyHealthDelta", () => {
    it("encaisse le bouclier, puis les PV temporaires, puis les PV", () => {
        expect(applyHealthDelta({ life: 10, temp: 4, shield: 5 }, -12, { maxLife: 10 })).toEqual({
            life: 7,
            temp: 0,
            shield: 0,
        });
    });

    it("saute le bouclier si on le demande", () => {
        expect(applyHealthDelta({ life: 10, temp: 2, shield: 8 }, -5, { ignoreShield: true, maxLife: 10 })).toEqual({
            life: 7,
            temp: 0,
            shield: 8,
        });
    });

    it("soigne seulement les PV, sans dépasser le maximum", () => {
        expect(applyHealthDelta({ life: 6, temp: 3, shield: 2 }, 10, { maxLife: 10 })).toEqual({
            life: 10,
            temp: 3,
            shield: 2,
        });
    });
});

describe("réservoirs ajoutés", () => {
    it("cumule le bouclier et garde le plus haut des PV temporaires", () => {
        expect(addShieldPoints(3, 5)).toBe(8);
        expect(keepHigherTemp(4, 7)).toBe(7);
        expect(keepHigherTemp(9, 3)).toBe(9);
    });

    it("remplace PV, PV temporaires et bouclier", () => {
        expect(setLifeValue(7, 10)).toBe(7);
        expect(setLifeValue(14, 10)).toBe(10);
        expect(setPoolValue(3)).toBe(3);
        expect(setPoolValue(-2)).toBe(0);
    });
});

describe("formule signée", () => {
    it("lit un dégât par défaut et un soin positif", () => {
        expect(parseSignedHealthFormula("-8").sign).toBe(-1);
        expect(resolveSignedHealthAmount("-8").amount).toBe(-8);
        expect(resolveSignedHealthAmount("+5").amount).toBe(5);
        expect(resolveSignedHealthAmount("2d6", { randomInt: () => 3 }).amount).toBe(6);
        expect(resolveSignedHealthAmount("-2d6", { randomInt: () => 4 }).amount).toBe(-8);
    });
});

describe("raccourcis du champ", () => {
    it("additionne deux fois -1 sur un dégât", () => {
        const once = adjustHealthField("-", -1, { signed: true });
        expect(once).toBe("-1");
        expect(adjustHealthField(once, -1, { signed: true })).toBe("-2");
    });

    it("compose 37 avec +10 et -1", () => {
        let field = "";
        for (let i = 0; i < 4; i += 1) {
            field = adjustHealthField(field, 10);
        }
        for (let i = 0; i < 3; i += 1) {
            field = adjustHealthField(field, -1);
        }
        expect(field).toBe("37");
    });

    it("ajoute ±n à la suite d’une formule", () => {
        expect(adjustHealthField("-2d6+1", -1, { signed: true })).toBe("-2d6+1-1");
        expect(adjustHealthField("2d6", 5)).toBe("2d6+5");
        expect(parseSignedHealthFormula("-2d6+1-1").ok).toBe(true);
    });
});
