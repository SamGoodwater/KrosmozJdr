<script setup>
/**
 * Choix de caractéristiques de carrière, niveau par niveau.
 *
 * @description
 * Le niveau 1 répartit les scores. Aux niveaux 4, 10 et 16, le joueur choisit
 * 2 points ou 1 trait. Les niveaux pas encore atteints restent visibles et
 * modifiables ; ils ne s’appliquent qu’une fois le niveau atteint.
 *
 * @example
 * <NpcCareerAbilityModal :open="open" :npc-id="38" @saved="onSaved" />
 */
import { computed, ref, watch } from "vue";
import Modal from "@/Pages/Molecules/action/Modal.vue";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import EntityRelationPickerModal from "@/Pages/Organismes/entity/EntityRelationPickerModal.vue";
import { creatureKitRequest, creatureKitErrorMessage } from "@/Utils/entity/creatureKitRequest";
import {
    CAREER_ABILITY_COLUMNS,
    CAREER_ABILITY_LABELS,
    remainingGrantPoints,
    remainingScorePoints,
} from "@/Utils/entity/creatureSheetEdit";
import { useNotificationStore } from "@/Composables/store/useNotificationStore";

const props = defineProps({
    open: { type: Boolean, default: false },
    npcId: { type: [Number, String], default: null },
});

const emit = defineEmits(["close", "saved"]);

const notificationStore = useNotificationStore();
const loading = ref(false);
const saving = ref(false);
const level = ref(1);
const choices = ref([]);
const pickerLevel = ref(null);
let loadSeq = 0;

const pickerOpen = computed(() => pickerLevel.value != null);

/**
 * @returns {Promise<void>}
 */
async function load() {
    if (!props.open || !props.npcId) return;
    const seq = ++loadSeq;
    loading.value = true;
    try {
        const payload = await creatureKitRequest(
            "get",
            route("entities.npcs.careerAbilities", { npc: props.npcId }),
        );
        if (seq !== loadSeq) return;
        level.value = Number(payload?.level) || 1;
        choices.value = (payload?.choices || []).map((choice) => ({
            ...choice,
            scores: { ...(choice.scores || {}) },
            ability: choice.ability
                ? {
                    mode: choice.ability.mode || "",
                    trait_id: choice.ability.trait_id || null,
                    grants: { ...(choice.ability.grants || {}) },
                }
                : { mode: "", trait_id: null, grants: {} },
        }));
    } catch (error) {
        if (seq !== loadSeq) return;
        notificationStore.error(creatureKitErrorMessage(error), { duration: 4500 });
        emit("close");
    } finally {
        if (seq === loadSeq) loading.value = false;
    }
}

/**
 * @param {object} choice
 * @param {string} ability
 * @param {number} delta
 */
function nudgeScore(choice, ability, delta) {
    const current = Number(choice.scores?.[ability] ?? 8);
    let next = current + delta;
    if (delta < 0 && current === 8) next = 6;
    if (delta > 0 && current === 6) next = 8;
    if (next < 6 || next > 14) return;
    if (next < 8 && next !== 6) return;
    const scores = { ...choice.scores, [ability]: next };
    const dump = CAREER_ABILITY_COLUMNS.filter((key) => Number(scores[key]) === 6).length;
    if (dump > 1) return;
    if (remainingScorePoints(scores) < 0) return;
    choice.scores = scores;
}

/**
 * @param {object} choice
 * @param {string} mode
 */
function setMode(choice, mode) {
    choice.ability = {
        mode,
        trait_id: mode === "trait" ? choice.ability?.trait_id || null : null,
        grants: mode === "points" ? { ...(choice.ability?.grants || {}) } : {},
    };
}

/**
 * @param {object} choice
 * @param {string} ability
 * @param {number} delta
 */
function nudgeGrant(choice, ability, delta) {
    const current = Number(choice.ability?.grants?.[ability] ?? 0);
    const next = current + delta;
    if (next < 0 || next > 2) return;
    const grants = { ...(choice.ability?.grants || {}), [ability]: next };
    if (remainingGrantPoints(grants) < 0) return;
    choice.ability = { ...choice.ability, mode: "points", grants };
}

/**
 * @param {Array<object>} picked
 */
function onTraitPicked(picked) {
    const choice = choices.value.find((row) => row.level === pickerLevel.value);
    const trait = Array.isArray(picked) ? picked[0] : null;
    const id = Number(trait?.id ?? trait?._data?.id ?? 0);
    if (choice && id > 0) {
        choice.ability = { mode: "trait", trait_id: id, grants: {} };
        choice.trait_name = trait?.name || trait?._data?.name || `Trait #${id}`;
    }
    pickerLevel.value = null;
}

/**
 * @returns {Promise<void>}
 */
async function save() {
    if (saving.value) return;
    const levelOne = choices.value.find((choice) => choice.level === 1);
    if (levelOne && remainingScorePoints(levelOne.scores) !== 0) {
        notificationStore.error("Il reste des points de caractéristiques à répartir.", { duration: 3500 });
        return;
    }
    for (const choice of choices.value) {
        if (choice.kind !== "ability") continue;
        if (choice.ability?.mode === "points" && remainingGrantPoints(choice.ability.grants) !== 0) {
            notificationStore.error(`Le niveau ${choice.level} doit placer exactement 2 points.`, { duration: 3500 });
            return;
        }
        if (choice.ability?.mode === "trait" && !choice.ability.trait_id) {
            notificationStore.error(`Choisissez un trait pour le niveau ${choice.level}.`, { duration: 3500 });
            return;
        }
    }

    saving.value = true;
    try {
        const abilities = {};
        for (const choice of choices.value) {
            if (choice.kind !== "ability") continue;
            abilities[choice.level] = choice.ability?.mode
                ? choice.ability
                : { mode: null };
        }
        const payload = await creatureKitRequest(
            "patch",
            route("entities.npcs.updateCareerAbilities", { npc: props.npcId }),
            {
                scores: levelOne?.scores,
                abilities,
            },
        );
        if (payload?.message) {
            notificationStore.success(String(payload.message), { duration: 2500 });
        }
        emit("saved", payload);
        emit("close");
    } catch (error) {
        notificationStore.error(creatureKitErrorMessage(error), { duration: 4500 });
    } finally {
        saving.value = false;
    }
}

watch(
    () => props.open,
    (open) => {
        if (open) load();
    },
);
</script>

<template>
    <Modal :open="open" size="lg" variant="glass" placement="middle-center" close-on-esc @close="emit('close')">
        <template #header>
            <h3 class="text-base font-bold">Choix de carrière — caractéristiques</h3>
        </template>

        <div v-if="loading" class="py-6 text-center text-sm text-base-content/70">Chargement…</div>
        <div v-else class="space-y-3">
            <section
                v-for="choice in choices"
                :key="choice.level"
                class="rounded-box border border-base-300 p-3"
                :class="choice.future ? 'opacity-55' : ''"
            >
                <header class="mb-2 flex items-center justify-between gap-2">
                    <h4 class="text-sm font-semibold">Niveau {{ choice.level }}</h4>
                    <span v-if="choice.future" class="text-xs text-base-content/60">Pas encore atteint</span>
                    <span v-else class="text-xs text-base-content/60">Appliqué</span>
                </header>

                <div v-if="choice.kind === 'scores'" class="space-y-2">
                    <p class="text-xs text-base-content/70">
                        Points restants : {{ remainingScorePoints(choice.scores) }}
                    </p>
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                        <div
                            v-for="ability in CAREER_ABILITY_COLUMNS"
                            :key="ability"
                            class="flex items-center justify-between gap-1 text-xs"
                        >
                            <span>{{ CAREER_ABILITY_LABELS[ability] }}</span>
                            <span class="join">
                                <button type="button" class="btn btn-xs join-item" :aria-label="`Diminuer ${CAREER_ABILITY_LABELS[ability]}`" @click="nudgeScore(choice, ability, -1)">−</button>
                                <span class="btn btn-xs join-item pointer-events-none">{{ choice.scores[ability] ?? 8 }}</span>
                                <button type="button" class="btn btn-xs join-item" :aria-label="`Augmenter ${CAREER_ABILITY_LABELS[ability]}`" @click="nudgeScore(choice, ability, 1)">+</button>
                            </span>
                        </div>
                    </div>
                </div>

                <div v-else class="space-y-2">
                    <div class="flex flex-wrap gap-2">
                        <button
                            type="button"
                            class="btn btn-xs"
                            :class="choice.ability?.mode === 'points' ? 'btn-primary' : 'btn-ghost'"
                            @click="setMode(choice, 'points')"
                        >
                            Caractéristiques
                        </button>
                        <button
                            type="button"
                            class="btn btn-xs"
                            :class="choice.ability?.mode === 'trait' ? 'btn-primary' : 'btn-ghost'"
                            @click="setMode(choice, 'trait')"
                        >
                            Trait
                        </button>
                        <button
                            v-if="choice.ability?.mode"
                            type="button"
                            class="btn btn-xs btn-ghost"
                            @click="setMode(choice, '')"
                        >
                            Effacer
                        </button>
                    </div>
                    <div v-if="choice.ability?.mode === 'points'" class="space-y-2">
                        <p class="text-xs text-base-content/70">
                            Points restants : {{ remainingGrantPoints(choice.ability.grants) }}
                        </p>
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                            <div
                                v-for="ability in CAREER_ABILITY_COLUMNS"
                                :key="`${choice.level}-${ability}`"
                                class="flex items-center justify-between gap-1 text-xs"
                            >
                                <span>{{ CAREER_ABILITY_LABELS[ability] }}</span>
                                <span class="join">
                                    <button type="button" class="btn btn-xs join-item" :aria-label="`Retirer un point de ${CAREER_ABILITY_LABELS[ability]}`" @click="nudgeGrant(choice, ability, -1)">−</button>
                                    <span class="btn btn-xs join-item pointer-events-none">{{ choice.ability.grants?.[ability] || 0 }}</span>
                                    <button type="button" class="btn btn-xs join-item" :aria-label="`Ajouter un point de ${CAREER_ABILITY_LABELS[ability]}`" @click="nudgeGrant(choice, ability, 1)">+</button>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div v-else-if="choice.ability?.mode === 'trait'" class="flex items-center gap-2">
                        <Btn size="xs" @click="pickerLevel = choice.level">Rechercher un trait</Btn>
                        <span class="text-xs">{{ choice.trait_name || "Aucun trait" }}</span>
                    </div>
                </div>
            </section>
        </div>

        <template #actions>
            <Btn variant="ghost" @click="emit('close')">Annuler</Btn>
            <Btn variant="primary" :disabled="saving || loading" @click="save">Enregistrer</Btn>
        </template>
    </Modal>

    <EntityRelationPickerModal
        :open="pickerOpen"
        :entity-types="['creature-traits']"
        :initial-active-types="['creature-traits']"
        item-label-plural="traits"
        @close="pickerLevel = null"
        @confirm="onTraitPicked"
    />
</template>
