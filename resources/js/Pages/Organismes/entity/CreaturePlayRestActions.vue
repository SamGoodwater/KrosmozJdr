<script setup>
/**
 * Boutons de repos d’un PNJ, à gauche des résistances.
 *
 * @description
 * Repos court au-dessus, repos long en dessous. Chaque bouton ouvre le
 * panneau de repos, puis applique les actuels de séance.
 *
 * @props {boolean} [canEdit]
 * @props {'npc'|'monster'|string|null} [creatureKind]
 * @props {number|string|null} [npcId]
 * @props {number|string|null} [creatureId]
 * @props {Object|null} [runtime]
 * @props {number|string|null} [levelEffective]
 * @props {number|string|null} [hitDie]
 *
 * @example
 * <CreaturePlayRestActions can-edit creature-kind="npc" :npc-id="38" :creature-id="12" />
 */
import { computed, ref } from "vue";
import { useCreaturePlayVitals } from "@/Composables/entity/useCreaturePlayVitals";
import CreaturePlayRestModal from "@/Pages/Organismes/entity/CreaturePlayRestModal.vue";
import { notifyCreatureKitChanged } from "@/Utils/entity/creatureKitSync";
import { writeLastRestKind } from "@/Utils/entity/creaturePlayRest";
import { notifyTemporaryEffectsChanged } from "@/Utils/entity/creatureTemporaryEffects";
import { parseHitDieSides } from "@/Utils/entity/creaturePlaySurvival";
import { creatureStatTotal } from "@/Utils/entity/creatureSheetStats";

const props = defineProps({
    canEdit: { type: Boolean, default: false },
    creatureKind: { type: String, default: null },
    npcId: { type: [Number, String], default: null },
    creatureId: { type: [Number, String], default: null },
    runtime: { type: Object, default: null },
    levelEffective: { type: [Number, String], default: null },
    hitDie: { type: [Number, String], default: null },
});

const maxima = computed(() => ({
    life: creatureStatTotal(props.runtime, props.levelEffective, "life"),
    pa: creatureStatTotal(props.runtime, props.levelEffective, "pa"),
    pm: creatureStatTotal(props.runtime, props.levelEffective, "pm"),
    wakfu: creatureStatTotal(props.runtime, props.levelEffective, "wakfu_reserve_creature"),
    hitDice: Math.max(0, Math.round(Number(props.levelEffective) || 0)),
}));

const hitDieSides = computed(() =>
    parseHitDieSides(props.hitDie)
        ?? parseHitDieSides(creatureStatTotal(props.runtime, props.levelEffective, "hit_dice")),
);

const showRestActions = computed(() =>
    Boolean(props.canEdit && props.creatureKind === "npc" && Number(props.npcId) > 0),
);

const { currents, applyShortRest, applyLongRest } = useCreaturePlayVitals(
    () => props.creatureId,
    maxima,
);

const restKind = ref(null);

/**
 * @param {'short'|'long'} kind
 */
function openRest(kind) {
    if (!showRestActions.value) return;
    restKind.value = kind;
}

/**
 * @param {{ kind: 'short'|'long', payload: object, hitDiceSpent: number, hitDiceHeal: number, hitDiceFormula: string }} result
 */
function onRestApplied(result) {
    const payload = result?.payload || {};
    if (result?.kind === "long") {
        applyLongRest();
    } else {
        applyShortRest({
            heal: Number(payload.immediate_heal) || 0,
            temp: Number(payload.immediate_temp) || 0,
            shield: Number(payload.immediate_shield) || 0,
            hitDiceSpent: result?.hitDiceSpent || 0,
            hitDiceHeal: result?.hitDiceHeal || 0,
            hitDiceFormula: result?.hitDiceFormula || "",
        });
    }
    writeLastRestKind(props.creatureId, result?.kind === "long" ? "long" : "short");
    notifyTemporaryEffectsChanged(props.creatureId, {
        temporary_effects: payload.temporary_effects,
        immediate_heal: 0,
        immediate_temp: 0,
        immediate_shield: 0,
    });
    notifyCreatureKitChanged(props.creatureId, {
        creature: payload.creature,
        panoplies: payload.panoplies,
    });
}
</script>

<template>
    <div
        v-if="showRestActions"
        class="flex shrink-0 flex-col justify-center gap-1.5"
    >
        <button
            type="button"
            class="btn btn-outline btn-xs"
            @click="openRest('short')"
        >
            Repos court
        </button>
        <button
            type="button"
            class="btn btn-outline btn-xs"
            @click="openRest('long')"
        >
            Repos long
        </button>
        <CreaturePlayRestModal
            :open="restKind != null"
            :kind="restKind || 'short'"
            :npc-id="npcId"
            :creature-id="creatureId"
            :remaining-hit-dice="currents.hitDice"
            :max-hit-dice="maxima.hitDice"
            :die-sides="hitDieSides"
            :life="currents.life"
            :max-life="maxima.life"
            @close="restKind = null"
            @applied="onRestApplied"
        />
    </div>
</template>
