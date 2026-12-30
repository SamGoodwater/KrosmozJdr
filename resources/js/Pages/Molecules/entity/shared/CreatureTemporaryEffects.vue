<script setup>
/**
 * CreatureTemporaryEffects — Effets temporaires de la fiche Full.
 *
 * @description
 * Petites cartes en rectangle 1 pour 3 : icône carrée, durée dessous,
 * texte de l’effet à droite. Si le texte est long, il passe sous l’icône.
 * Les cartes se placent à gauche et passent à la ligne. Au-delà de la
 * hauteur du bloc, la liste défile. Le survol indique l’origine, la durée
 * et le lanceur. L’épuisement de séance apparaît dès le niveau 1.
 * Si la fiche est éditable, on peut retirer un effet.
 * Les maxima de séance (PV, PA, PM, Wakfu, dés de vie) suivent le runtime
 * pour ne pas écraser les actuels partagés avec la Généralité.
 *
 * @props {Array<Object>} [effects]
 * @props {number|string|null} [creatureId]
 * @props {boolean} [canEdit]
 * @props {'npc'|'monster'|string} [entityKind]
 * @props {number|string|null} [entityId]
 * @props {Object|null} [runtime]
 * @props {number|string|null} [levelEffective]
 *
 * @example
 * <CreatureTemporaryEffects :creature-id="38" entity-kind="npc" :entity-id="12" can-edit />
 */
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import axios from "axios";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import Tooltip from "@/Pages/Atoms/feedback/Tooltip.vue";
import { useCreaturePlayVitals } from "@/Composables/entity/useCreaturePlayVitals";
import { useNotificationStore } from "@/Composables/store/useNotificationStore";
import { creatureStatTotal } from "@/Utils/entity/creatureSheetStats";
import {
    TEMPORARY_EFFECTS_EVENT,
    exhaustionTemporaryEffect,
    notifyTemporaryEffectsChanged,
} from "@/Utils/entity/creatureTemporaryEffects";
import { creatureKitErrorMessage, creatureKitRequest } from "@/Utils/entity/creatureKitRequest";

const props = defineProps({
    effects: { type: Array, default: () => [] },
    creatureId: { type: [Number, String], default: null },
    canEdit: { type: Boolean, default: false },
    entityKind: { type: String, default: "npc" },
    entityId: { type: [Number, String], default: null },
    runtime: { type: Object, default: null },
    levelEffective: { type: [Number, String], default: null },
});

const emit = defineEmits(["changed"]);

const notificationStore = useNotificationStore();
const persisted = ref(Array.isArray(props.effects) ? [...props.effects] : []);
const busy = ref(false);

const maxima = computed(() => ({
    life: creatureStatTotal(props.runtime, props.levelEffective, "life_creature")
        ?? creatureStatTotal(props.runtime, props.levelEffective, "life"),
    pa: creatureStatTotal(props.runtime, props.levelEffective, "pa"),
    pm: creatureStatTotal(props.runtime, props.levelEffective, "pm"),
    wakfu: creatureStatTotal(props.runtime, props.levelEffective, "wakfu_reserve_creature"),
    hitDice: Math.max(0, Math.round(Number(props.levelEffective) || 0)),
}));

const { currents, applyHealth, grantTemp, addShield } = useCreaturePlayVitals(
    () => props.creatureId,
    maxima,
);

const list = computed(() => {
    const extra = Array.isArray(persisted.value) ? persisted.value : [];
    const exhaustion = exhaustionTemporaryEffect(currents.value.exhaustion);
    return exhaustion ? [exhaustion, ...extra] : extra;
});

/**
 * @param {Object} effect
 * @returns {string}
 */
function hoverText(effect) {
    const origin = effect?.origin ? `Origine : ${effect.origin}` : "";
    const detail = effect?.detail || effect?.text || "";
    const duration = effect?.duration ? `Durée : ${effect.duration}` : "";
    const caster = effect?.caster_name ? `Vient de ${effect.caster_name}` : "";
    return [effect?.name, detail, duration, origin, caster].filter(Boolean).join(" — ");
}

function routePrefix() {
    return props.entityKind === "monster" ? "entities.monsters" : "entities.npcs";
}

function routeParams(extra = {}) {
    const key = props.entityKind === "monster" ? "monster" : "npc";
    return { [key]: props.entityId, ...extra };
}

async function loadEffects() {
    const id = Number(props.creatureId);
    if (!Number.isFinite(id) || id <= 0) return;
    try {
        const response = await axios.get(route("entities.creatures.temporaryEffects", { creature: id }), {
            headers: { Accept: "application/json" },
        });
        persisted.value = Array.isArray(response.data?.effects) ? response.data.effects : [];
    } catch {
        persisted.value = Array.isArray(props.effects) ? [...props.effects] : [];
    }
}

/**
 * @param {object} payload
 */
function applyImmediate(payload) {
    const heal = Number(payload?.immediate_heal) || 0;
    const temp = Number(payload?.immediate_temp) || 0;
    const shield = Number(payload?.immediate_shield) || 0;
    if (heal > 0) applyHealth(heal);
    if (temp > 0) grantTemp(temp);
    if (shield > 0) addShield(shield);
}

/**
 * @param {CustomEvent} event
 */
function onEffectsEvent(event) {
    const detail = event?.detail || {};
    if (Number(detail.creatureId) !== Number(props.creatureId)) return;
    if (Array.isArray(detail.temporary_effects)) {
        persisted.value = detail.temporary_effects;
    } else {
        loadEffects();
    }
    applyImmediate(detail);
    emit("changed", detail);
}

/**
 * @param {object} effect
 */
async function removeEffect(effect) {
    if (!props.canEdit || busy.value || !effect?.id || effect.id === "exhaustion") return;
    busy.value = true;
    try {
        const payload = await creatureKitRequest(
            "delete",
            route(`${routePrefix()}.removeTemporaryEffect`, routeParams({ temporaryEffect: effect.id })),
        );
        persisted.value = Array.isArray(payload?.temporary_effects) ? payload.temporary_effects : persisted.value;
        notifyTemporaryEffectsChanged(props.creatureId, payload);
        emit("changed", payload);
    } catch (error) {
        notificationStore.error(creatureKitErrorMessage(error), { duration: 4500 });
    } finally {
        busy.value = false;
    }
}

watch(
    () => props.effects,
    (value) => {
        if (Array.isArray(value) && value.length) persisted.value = [...value];
    },
);

watch(
    () => props.creatureId,
    () => {
        loadEffects();
    },
);

onMounted(() => {
    window.addEventListener(TEMPORARY_EFFECTS_EVENT, onEffectsEvent);
    loadEffects();
});
onBeforeUnmount(() => {
    window.removeEventListener(TEMPORARY_EFFECTS_EVENT, onEffectsEvent);
});
</script>

<template>
    <section
        class="creature-temporary-effects flex h-full max-h-48 min-h-32 flex-col rounded-box border border-base-300/70 bg-base-100/30 p-2"
        aria-label="Effets temporaires"
    >
        <div
            v-if="list.length"
            class="flex min-h-0 flex-1 flex-wrap content-start gap-1.5 overflow-y-auto"
        >
            <Tooltip
                v-for="effect in list"
                :key="effect.id"
                :content="hoverText(effect)"
                placement="top"
            >
                <article class="creature-temporary-effect">
                    <button
                        v-if="canEdit && effect.id !== 'exhaustion'"
                        type="button"
                        class="creature-temporary-effect__remove"
                        :aria-label="`Retirer ${effect.name}`"
                        @click.stop="removeEffect(effect)"
                    >
                        ×
                    </button>
                    <div class="creature-temporary-effect__aside">
                        <span class="creature-temporary-effect__icon">
                            <Icon :source="effect.icon" alt="" size="sm" />
                        </span>
                        <span class="creature-temporary-effect__duration">{{ effect.duration }}</span>
                    </div>
                    <p class="creature-temporary-effect__text">
                        <span class="font-semibold">{{ effect.name }}</span>
                        <span v-if="effect.text"> · {{ effect.text }}</span>
                    </p>
                </article>
            </Tooltip>
        </div>
        <p v-else class="m-auto text-xs text-base-content/45">Aucun effet en cours</p>
    </section>
</template>

<style scoped>
.creature-temporary-effect {
    position: relative;
    display: flow-root;
    width: 10.5rem;
    min-height: 3.5rem;
    border-radius: 0.35rem;
    border: 1px solid color-mix(in oklab, var(--color-base-300) 80%, transparent);
    background: color-mix(in oklab, var(--color-base-200) 55%, transparent);
    padding: 0.3rem 0.4rem;
}

.creature-temporary-effect__remove {
    position: absolute;
    top: 0.1rem;
    right: 0.2rem;
    font-size: 0.75rem;
    line-height: 1;
    color: color-mix(in oklab, var(--color-base-content) 55%, transparent);
}

.creature-temporary-effect__aside {
    float: left;
    display: flex;
    width: 2.6rem;
    flex-direction: column;
    align-items: center;
    gap: 0.15rem;
    margin-right: 0.35rem;
}

.creature-temporary-effect__icon {
    display: flex;
    height: 2.1rem;
    width: 2.1rem;
    align-items: center;
    justify-content: center;
    border-radius: 0.25rem;
    background: color-mix(in oklab, var(--color-base-300) 45%, transparent);
}

.creature-temporary-effect__duration {
    max-width: 2.6rem;
    text-align: center;
    font-size: 0.58rem;
    line-height: 1.1;
    color: color-mix(in oklab, var(--color-base-content) 65%, transparent);
}

.creature-temporary-effect__text {
    margin: 0;
    font-size: 0.68rem;
    line-height: 1.25;
    color: var(--color-base-content);
}
</style>
