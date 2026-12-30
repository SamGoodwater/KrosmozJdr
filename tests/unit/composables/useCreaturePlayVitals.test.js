import { afterEach, describe, expect, it } from "vitest";
import { effectScope, ref } from "vue";
import { useCreaturePlayVitals } from "@/Composables/entity/useCreaturePlayVitals";

describe("useCreaturePlayVitals", () => {
    afterEach(() => {
        sessionStorage.clear();
    });

    it("remet les PA de Wakfu au maximum quand une unité est chargée", () => {
        const scope = effectScope();
        const maxima = ref({ life: 31, pa: 4, pm: 3, wakfu: 2 });
        const vitals = scope.run(() => useCreaturePlayVitals(() => 4773, maxima));

        expect(vitals.currents.value.wakfu).toBe(2);
        expect(vitals.currents.value.wakfuPa).toBe(4);
        expect(vitals.currents.value.pa).toBe(4);

        vitals.nudge("wakfuPa", -3);
        expect(vitals.currents.value.wakfuPa).toBe(1);
        expect(vitals.currents.value.pa).toBe(4);

        expect(vitals.chargeWakfu()).toBe(true);
        expect(vitals.currents.value.wakfu).toBe(1);
        expect(vitals.currents.value.wakfuPa).toBe(4);
        expect(vitals.currents.value.pa).toBe(4);

        scope.stop();
    });

    it("suit le nouveau maximum et borne un actuel trop haut", async () => {
        const scope = effectScope();
        const maxima = ref({ life: 31, pa: 4, pm: 3, wakfu: 2 });
        const vitals = scope.run(() => useCreaturePlayVitals(() => 4773, maxima));

        vitals.nudge("life", -5);
        expect(vitals.currents.value.life).toBe(26);

        maxima.value = { life: 36, pa: 5, pm: 3, wakfu: 3 };
        await Promise.resolve();
        expect(vitals.currents.value.life).toBe(26);
        expect(vitals.currents.value.pa).toBe(5);
        expect(vitals.currents.value.wakfu).toBe(3);

        maxima.value = { life: 20, pa: 3, pm: 2, wakfu: 1 };
        await Promise.resolve();
        expect(vitals.currents.value.life).toBe(20);
        expect(vitals.currents.value.pa).toBe(3);
        expect(vitals.currents.value.pm).toBe(2);
        expect(vitals.currents.value.wakfu).toBe(1);

        scope.stop();
    });

    it("ne reporte pas le plafond d’une autre créature", async () => {
        const scope = effectScope();
        const creatureId = ref(4773);
        const maxima = ref({ life: 31, pa: 4, pm: 3, wakfu: 2 });
        const vitals = scope.run(() => useCreaturePlayVitals(creatureId, maxima));

        expect(vitals.currents.value.life).toBe(31);

        creatureId.value = 12;
        maxima.value = { life: 31, pa: 4, pm: 3, wakfu: 2 };
        await Promise.resolve();
        vitals.nudge("life", -11);
        expect(vitals.currents.value.life).toBe(20);

        creatureId.value = 4773;
        maxima.value = { life: 31, pa: 4, pm: 3, wakfu: 2 };
        await Promise.resolve();
        expect(vitals.currents.value.life).toBe(31);

        scope.stop();
    });

    it("applique dégâts, soin, bouclier et PV temporaires", () => {
        const scope = effectScope();
        const maxima = ref({ life: 10, pa: 4, pm: 3, wakfu: 2 });
        const vitals = scope.run(() => useCreaturePlayVitals(() => 88, maxima));

        vitals.addShield(5);
        vitals.grantTemp(4);
        vitals.applyHealth(-7);
        expect(vitals.currents.value.shield).toBe(0);
        expect(vitals.currents.value.temp).toBe(2);
        expect(vitals.currents.value.life).toBe(10);

        vitals.applyHealth(-5, { ignoreShield: true });
        expect(vitals.currents.value.temp).toBe(0);
        expect(vitals.currents.value.life).toBe(7);

        vitals.applyHealth(8);
        expect(vitals.currents.value.life).toBe(10);

        scope.stop();
    });

    it("fixe PV, PV temporaires et bouclier sans les additionner", () => {
        const scope = effectScope();
        const maxima = ref({ life: 10, pa: 4, pm: 3, wakfu: 2 });
        const vitals = scope.run(() => useCreaturePlayVitals(() => 89, maxima));

        vitals.addShield(8);
        vitals.grantTemp(6);
        vitals.setLife(3);
        vitals.setShield(2);
        vitals.setTemp(1);

        expect(vitals.currents.value.life).toBe(3);
        expect(vitals.currents.value.shield).toBe(2);
        expect(vitals.currents.value.temp).toBe(1);

        scope.stop();
    });

    it("dépense des dés de vie et soigne sans dépasser le maximum", () => {
        const scope = effectScope();
        const maxima = ref({ life: 10, pa: 4, pm: 3, wakfu: 2, hitDice: 4 });
        const vitals = scope.run(() => useCreaturePlayVitals(() => 90, maxima));

        expect(vitals.currents.value.hitDice).toBe(4);
        vitals.setLife(6);
        const recovered = vitals.recoverWithHitDice(2, 8);
        expect(recovered.ok).toBe(true);
        expect(vitals.currents.value.hitDice).toBe(2);
        expect(vitals.currents.value.life).toBe(10);

        scope.stop();
    });

    it("ne remplit pas un actuel à 0 quand le runtime passe de 0 au vrai plafond", async () => {
        const first = effectScope();
        const maxima = ref({ life: 40, pa: 6, pm: 3, wakfu: 2, hitDice: 5 });
        const vitals = first.run(() => useCreaturePlayVitals(() => 902, maxima));

        vitals.setLife(0);
        vitals.nudge("pa", -6);
        vitals.nudge("hitDice", -5);
        expect(vitals.currents.value.life).toBe(0);
        expect(vitals.currents.value.pa).toBe(0);
        expect(vitals.currents.value.hitDice).toBe(0);
        first.stop();

        const second = effectScope();
        const reloaded = ref({ life: 0, pa: 0, pm: 0, wakfu: 0, hitDice: 0 });
        const again = second.run(() => useCreaturePlayVitals(() => 902, reloaded));
        expect(again.currents.value.life).toBe(0);

        reloaded.value = { life: 40, pa: 6, pm: 3, wakfu: 2, hitDice: 5 };
        await Promise.resolve();
        expect(again.currents.value.life).toBe(0);
        expect(again.currents.value.pa).toBe(0);
        expect(again.currents.value.hitDice).toBe(0);
        expect(again.currents.value.pm).toBe(3);

        second.stop();
    });

    it("règle l’épuisement et bascule les jets contre la mort", () => {
        const scope = effectScope();
        const maxima = ref({ life: 10, pa: 4, pm: 3, wakfu: 2, hitDice: 3 });
        const vitals = scope.run(() => useCreaturePlayVitals(() => 91, maxima));

        vitals.nudge("exhaustion", 2);
        expect(vitals.currents.value.exhaustion).toBe(2);
        vitals.nudge("exhaustion", 10);
        expect(vitals.currents.value.exhaustion).toBe(6);

        vitals.toggleDeathFailure(0);
        vitals.toggleDeathSuccess(2);
        expect(vitals.currents.value.deathFailures).toEqual([true, false, false]);
        expect(vitals.currents.value.deathSuccesses).toEqual([false, false, true]);

        scope.stop();
    });
});
