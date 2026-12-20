<script setup>
/**
 * Choix de maîtrises et d’expertises de carrière, palier par palier.
 *
 * @description
 * Chaque palier montre autant de sélecteurs que de places disponibles.
 * L’expertise n’apparaît que pour une compétence déjà maîtrisée.
 * Les niveaux pas encore atteints restent visibles et modifiables.
 *
 * @example
 * <NpcCareerSkillModal :open="open" :npc-id="38" @saved="onSaved" />
 */
import { computed, ref, watch } from "vue";
import Modal from "@/Pages/Molecules/action/Modal.vue";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import { creatureKitRequest, creatureKitErrorMessage } from "@/Utils/entity/creatureKitRequest";
import {
    careerExpertisePool,
    careerExpertiseSlotCount,
    careerMasterySlotCount,
    filledCareerSkillColumns,
    remainingCareerSkillPoints,
    syncCareerSkillChoices,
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
const skillChoices = ref([]);
let loadSeq = 0;

/**
 * @param {unknown} list
 * @returns {string[]}
 */
function filled(list) {
    return filledCareerSkillColumns(list);
}

/**
 * Points encore libres après les maîtrises payantes et les expertises.
 *
 * @param {object} choice
 * @returns {number}
 */
function leftoverPoints(choice) {
    const paid = Math.max(0, filled(choice.skills).length - Number(choice.skill_pick || 0));
    return Math.max(
        0,
        remainingCareerSkillPoints({
            ...choice,
            skills: filled(choice.skills),
            expertises: filled(choice.expertises),
        }) - paid,
    );
}

/**
 * Recalcule tous les paliers : une maîtrise retirée plus tôt retire aussi l’expertise.
 *
 * @returns {void}
 */
function syncAllSlots() {
    syncCareerSkillChoices(skillChoices.value);
}

/**
 * @param {object} choice
 * @returns {Array<{ column: string, label: string }>}
 */
function expertisePool(choice) {
    return careerExpertisePool(skillChoices.value, choice);
}

/**
 * @param {object} choice
 * @param {number} index
 * @returns {Array<{ column: string, label: string }>}
 */
function masteryOptions(choice, index) {
    const taken = new Set((choice.skills || []).filter((column, slot) => slot !== index && column));
    const earlier = new Set();
    for (const fixed of choice.class_masteries || []) {
        if (Number(fixed.rank || 0) >= 1) earlier.add(fixed.column);
    }
    for (const row of skillChoices.value) {
        if (row.level >= choice.level) continue;
        for (const column of filled(row.skills)) earlier.add(column);
    }
    const current = choice.skills?.[index] || "";
    return (choice.options || []).filter((option) => {
        if (option.column === current) return true;
        return !taken.has(option.column) && !earlier.has(option.column);
    });
}

/**
 * @param {object} choice
 * @param {number} index
 * @returns {Array<{ column: string, label: string }>}
 */
function expertiseOptions(choice, index) {
    const taken = new Set((choice.expertises || []).filter((column, slot) => slot !== index && column));
    const current = choice.expertises?.[index] || "";
    const pool = expertisePool(choice);
    const currentAllowed = pool.some((option) => option.column === current);
    return pool.filter((option) => (currentAllowed && option.column === current) || !taken.has(option.column));
}

const hasChoices = computed(() => skillChoices.value.length > 0);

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
        skillChoices.value = (payload?.skill_choices || []).map((choice) => ({
            ...choice,
            skills: [...(choice.skills || [])],
            expertises: [...(choice.expertises || [])],
        }));
        syncAllSlots();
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
 * @param {number} index
 * @param {string} column
 */
function setMastery(choice, index, column) {
    const skills = [...(choice.skills || [])];
    skills[index] = column;
    choice.skills = skills;
    syncAllSlots();
}

/**
 * @param {object} choice
 * @param {number} index
 * @param {string} column
 */
function setExpertise(choice, index, column) {
    const expertises = [...(choice.expertises || [])];
    expertises[index] = column;
    choice.expertises = expertises;
    syncAllSlots();
}

/**
 * @returns {Promise<void>}
 */
async function save() {
    if (saving.value) return;
    saving.value = true;
    try {
        syncAllSlots();
        const skills = {};
        for (const choice of skillChoices.value) {
            skills[choice.level] = {
                skills: filled(choice.skills),
                expertises: filled(choice.expertises),
            };
        }
        const payload = await creatureKitRequest(
            "patch",
            route("entities.npcs.updateCareerAbilities", { npc: props.npcId }),
            { skills },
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
            <h3 class="text-base font-bold">Choix de carrière — compétences</h3>
        </template>

        <div v-if="loading" class="py-6 text-center text-sm text-base-content/70">Chargement…</div>
        <div v-else-if="!hasChoices" class="py-6 text-center text-sm text-base-content/70">
            Aucun palier de compétence pour cette spécialisation.
        </div>
        <div v-else class="space-y-3">
            <section
                v-for="choice in skillChoices"
                :key="`skill-${choice.level}`"
                class="rounded-box border border-base-300 p-3"
                :class="choice.future ? 'opacity-55' : ''"
            >
                <header class="mb-2 flex items-center justify-between gap-2">
                    <h4 class="text-sm font-semibold">Niveau {{ choice.level }}</h4>
                    <span v-if="choice.future" class="text-xs text-base-content/60">Pas encore atteint</span>
                    <span v-else class="text-xs text-base-content/60">Appliqué</span>
                </header>
                <p class="mb-2 text-xs text-base-content/70">
                    {{ choice.source }}
                    <template v-if="choice.skill_pick > 0">
                        {{ choice.skill_pick }} {{ choice.skill_pick > 1 ? "maîtrises offertes" : "maîtrise offerte" }}. Les suivantes coûtent 1 point, l’expertise 2.
                    </template>
                    <template v-else-if="choice.options?.length">
                        Une maîtrise coûte 1 point, l’expertise 2.
                    </template>
                    Points restants : {{ leftoverPoints(choice) }}.
                </p>
                <p
                    v-for="fixed in choice.fixed || []"
                    :key="`fixed-${choice.level}-${fixed.column}`"
                    class="text-xs text-base-content/80"
                >
                    {{ fixed.origin }} : {{ fixed.label }} · {{ fixed.rank >= 2 ? "expertise" : "maîtrise" }}
                </p>
                <p
                    v-for="save in choice.saves || []"
                    :key="`save-${choice.level}-${save.column}`"
                    class="text-xs text-base-content/80"
                >
                    {{ save.origin }} : {{ save.label }}
                </p>

                <div v-if="careerMasterySlotCount({ ...choice, skills: filled(choice.skills), expertises: filled(choice.expertises) }) > 0" class="mt-2 space-y-1">
                    <p class="text-xs font-semibold text-base-content/70">
                        Maîtrises ({{ filled(choice.skills).length }} / {{ careerMasterySlotCount({ ...choice, skills: filled(choice.skills), expertises: filled(choice.expertises) }) }})
                    </p>
                    <label
                        v-for="(column, index) in choice.skills"
                        :key="`mastery-${choice.level}-${index}`"
                        class="flex items-center gap-2 text-xs"
                    >
                        <span class="w-24 shrink-0 text-base-content/60">Maîtrise {{ index + 1 }}</span>
                        <select
                            class="select select-bordered select-xs w-full"
                            :value="column"
                            :aria-label="`Maîtrise ${index + 1} du niveau ${choice.level}`"
                            @change="setMastery(choice, index, $event.target.value)"
                        >
                            <option value="">Aucune</option>
                            <option
                                v-for="option in masteryOptions(choice, index)"
                                :key="`${choice.level}-m-${index}-${option.column}`"
                                :value="option.column"
                            >
                                {{ option.label }}
                            </option>
                        </select>
                    </label>
                </div>

                <div v-if="choice.expertise" class="mt-2 space-y-1">
                    <p class="text-xs font-semibold text-base-content/70">
                        Expertises ({{ filled(choice.expertises).length }} / {{ careerExpertiseSlotCount({ ...choice, skills: filled(choice.skills), expertises: filled(choice.expertises) }) }})
                    </p>
                    <p v-if="expertisePool(choice).length === 0" class="text-xs text-base-content/60">
                        Aucune compétence maîtrisée à expertiser.
                    </p>
                    <label
                        v-for="(column, index) in choice.expertises"
                        :key="`expertise-${choice.level}-${index}`"
                        class="flex items-center gap-2 text-xs"
                    >
                        <span class="w-24 shrink-0 text-base-content/60">Expertise {{ index + 1 }}</span>
                        <select
                            class="select select-bordered select-xs w-full"
                            :value="column"
                            :aria-label="`Expertise ${index + 1} du niveau ${choice.level}`"
                            @change="setExpertise(choice, index, $event.target.value)"
                        >
                            <option value="">Aucune</option>
                            <option
                                v-for="option in expertiseOptions(choice, index)"
                                :key="`${choice.level}-e-${index}-${option.column}`"
                                :value="option.column"
                            >
                                {{ option.label }}
                            </option>
                        </select>
                    </label>
                </div>
            </section>
        </div>

        <template #actions>
            <Btn variant="ghost" @click="emit('close')">Annuler</Btn>
            <Btn variant="primary" :disabled="saving || loading" @click="save">Enregistrer</Btn>
        </template>
    </Modal>
</template>
