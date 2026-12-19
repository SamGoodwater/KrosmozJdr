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
});
