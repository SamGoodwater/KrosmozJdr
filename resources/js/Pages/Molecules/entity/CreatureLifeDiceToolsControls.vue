<script setup>
/**
 * Part des dés + calculateur de PV (aside formule monstre ou éditeur caracs).
 *
 * @description
 * Lit le pont {@link useCreatureLifeDiceToolsBridge} quand il est actif
 * (emplacement à côté de la formule de PV). Sinon reste utilisable en local
 * via les props `modelValue` / `error`.
 *
 * @example
 * <CreatureLifeDiceToolsControls v-model="form.life_dice_total" @open-calculator="…" />
 */
import { computed } from "vue";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import { useCreatureLifeDiceToolsBridge } from "@/Composables/entity/creatureLifeDiceToolsBridge";

const props = defineProps({
    /** Mode local (PNJ / pas de relocate) : valeur liée. */
    modelValue: { type: [String, Number], default: "" },
    error: { type: String, default: "" },
    /** Utilise le pont partagé (aside monstre). */
    useBridge: { type: Boolean, default: false },
});

const emit = defineEmits(["update:modelValue", "open-calculator"]);

const bridge = useCreatureLifeDiceToolsBridge();

const visible = computed(() => (props.useBridge ? bridge.active : true));

const lifeDiceTotal = computed({
    get: () => (props.useBridge ? bridge.lifeDiceTotal : props.modelValue),
    set: (value) => {
        if (props.useBridge) {
            bridge.lifeDiceTotal = value;
            return;
        }
        emit("update:modelValue", value);
    },
});

const errorText = computed(() =>
    props.useBridge ? String(bridge.lifeDiceTotalError || "") : String(props.error || ""),
);

function onOpenCalculator() {
    if (props.useBridge) {
        bridge.openCalculator?.();
        return;
    }
    emit("open-calculator");
}
</script>

<template>
    <div v-if="visible" class="flex items-end gap-2">
        <div class="form-control">
            <label class="label py-0">
                <span class="label-text text-xs">Part des dés</span>
            </label>
            <input
                v-model="lifeDiceTotal"
                type="number"
                min="0"
                class="input input-bordered input-sm w-28"
                placeholder="—"
                data-cy="creature-life-dice-total"
            />
        </div>
        <Btn
            color="secondary"
            size="sm"
            type="button"
            class="shrink-0"
            data-cy="creature-life-dice-calculator"
            @click="onOpenCalculator"
        >
            Calculateur de PV
        </Btn>
        <p v-if="errorText" class="text-xs text-error self-center">{{ errorText }}</p>
    </div>
</template>
