<script setup>
/**
 * Branche les modals d’édition de caractéristiques sur la fiche Full.
 *
 * @description
 * Le même modal sert aux PNJ et aux monstres. Seul le PNJ a les choix
 * de carrière : caractéristiques d’un côté, compétences de l’autre.
 * Un gain de modificateur de Vitalité propose de recalculer les PV.
 *
 * @example
 * <CreatureSheetEditLayer kind="npc" :entity-id="38" :can-edit="true" :level="4" @changed="refresh">
 *   …
 * </CreatureSheetEditLayer>
 */
import { computed, ref } from "vue";
import CreatureCharacteristicEditModal from "@/Pages/Organismes/entity/CreatureCharacteristicEditModal.vue";
import NpcCareerAbilityModal from "@/Pages/Organismes/entity/NpcCareerAbilityModal.vue";
import NpcCareerSkillModal from "@/Pages/Organismes/entity/NpcCareerSkillModal.vue";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import { provideCreatureSheetEdit } from "@/Composables/entity/creatureSheetEditContext";
import { creatureKitRequest, creatureKitErrorMessage } from "@/Utils/entity/creatureKitRequest";
import { useNotificationStore } from "@/Composables/store/useNotificationStore";

const props = defineProps({
    kind: { type: String, default: "npc" },
    entityId: { type: [Number, String], default: null },
    canEdit: { type: Boolean, default: false },
    level: { type: [Number, String], default: 1 },
});

const emit = defineEmits(["changed"]);

const notificationStore = useNotificationStore();
const column = ref("");
const characteristicOpen = ref(false);
const careerOpen = ref(false);
const careerSkillsOpen = ref(false);
const vitaCatchUp = ref(null);
const recalculating = ref(false);
const lifeBump = ref({ seq: 0, delta: 0 });

const recalculateRoute = computed(() =>
    props.kind === "monster" ? "entities.monsters.recalculateLife" : "entities.npcs.recalculateLife",
);
const routeParam = computed(() =>
    props.kind === "monster" ? { monster: props.entityId } : { npc: props.entityId },
);

/**
 * @param {string} next
 */
function openColumn(next) {
    if (!props.canEdit || !next) return;
    column.value = next;
    characteristicOpen.value = true;
}

function openCareer() {
    if (!props.canEdit || props.kind !== "npc") return;
    careerOpen.value = true;
}

function openCareerSkills() {
    if (!props.canEdit || props.kind !== "npc") return;
    careerSkillsOpen.value = true;
}

provideCreatureSheetEdit({
    canEdit: computed(() => props.canEdit),
    openColumn,
    openCareer,
    openCareerSkills,
    kind: computed(() => props.kind),
    lifeBump,
});

/**
 * @param {object} payload
 */
function onSaved(payload) {
    const catchUp = payload?.vita_catchup;
    if (catchUp && Number(catchUp.hp_delta) > 0) {
        vitaCatchUp.value = catchUp;
    }
    emit("changed", payload);
}

function dismissCatchUp() {
    vitaCatchUp.value = null;
}

/**
 * @returns {Promise<void>}
 */
async function recalculateLife() {
    const delta = Number(vitaCatchUp.value?.hp_delta) || 0;
    if (recalculating.value || delta <= 0 || !props.entityId) return;
    recalculating.value = true;
    try {
        const payload = await creatureKitRequest("patch", route(recalculateRoute.value, routeParam.value), {
            hp_delta: delta,
        });
        const maxAfter = Number(payload?.characteristic?.computed);
        lifeBump.value = {
            seq: lifeBump.value.seq + 1,
            delta,
            maxAfter: Number.isFinite(maxAfter) ? maxAfter : null,
        };
        vitaCatchUp.value = null;
        if (payload?.message) {
            notificationStore.success(String(payload.message), { duration: 2500 });
        }
        emit("changed", payload);
    } catch (error) {
        notificationStore.error(creatureKitErrorMessage(error), { duration: 4500 });
    } finally {
        recalculating.value = false;
    }
}
</script>

<template>
    <div>
        <div
            v-if="vitaCatchUp"
            class="mb-2 flex flex-wrap items-center gap-2 rounded-box border border-info/40 bg-info/10 px-3 py-2 text-xs"
            data-cy="creature-vita-catchup"
        >
            <p class="min-w-0 flex-1">
                Le modificateur de Vitalité passe de
                {{ vitaCatchUp.previous_mod >= 0 ? "+" : "" }}{{ vitaCatchUp.previous_mod }}
                à
                {{ vitaCatchUp.next_mod >= 0 ? "+" : "" }}{{ vitaCatchUp.next_mod }}.
                Le gain est rétroactif :
                +{{ vitaCatchUp.hp_delta }} PV
                ({{ vitaCatchUp.next_mod - vitaCatchUp.previous_mod }} × niveau {{ vitaCatchUp.level }}).
            </p>
            <Btn size="xs" color="primary" type="button" :disabled="recalculating" @click="recalculateLife">
                Recalculer les PV
            </Btn>
            <Btn size="xs" color="ghost" type="button" @click="dismissCatchUp">Plus tard</Btn>
        </div>
        <slot :open-career="openCareer" :open-career-skills="openCareerSkills" />
        <CreatureCharacteristicEditModal
            :open="characteristicOpen"
            :kind="kind"
            :entity-id="entityId"
            :column="column"
            :level="level"
            @close="characteristicOpen = false"
            @saved="onSaved"
        />
        <NpcCareerAbilityModal
            v-if="kind === 'npc'"
            :open="careerOpen"
            :npc-id="entityId"
            @close="careerOpen = false"
            @saved="onSaved"
        />
        <NpcCareerSkillModal
            v-if="kind === 'npc'"
            :open="careerSkillsOpen"
            :npc-id="entityId"
            @close="careerSkillsOpen = false"
            @saved="onSaved"
        />
    </div>
</template>
