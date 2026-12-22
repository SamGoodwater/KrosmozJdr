/**
 * Attribution d’une créature depuis la fiche Full.
 *
 * @example
 * const { assignment, refreshAssignment } = usePlayLogAssignment(creatureId);
 */
import { computed, watch } from "vue";
import { usePlayLogStore } from "@/Composables/store/usePlayLogStore";

/**
 * @param {import('vue').MaybeRefOrGetter<number|string|null>} creatureId
 */
export function usePlayLogAssignment(creatureId) {
    const playLog = usePlayLogStore();

    const resolvedCreatureId = computed(() => {
        const raw = typeof creatureId === "function" ? creatureId() : creatureId?.value ?? creatureId;
        const id = Number(raw);
        return Number.isFinite(id) && id > 0 ? id : null;
    });

    async function refreshAssignment() {
        await playLog.ensureScenarios();
        if (playLog.sheetScenarioIds.length && !playLog.scenarioId) {
            await playLog.preferSheetScenario();
        }
        if (!playLog.scenarioId || !resolvedCreatureId.value) {
            playLog.assignment = null;
            return;
        }
        await playLog.loadAssignment(resolvedCreatureId.value);
    }

    watch(
        [resolvedCreatureId, () => playLog.scenarioId],
        () => {
            void refreshAssignment();
        },
        { immediate: true },
    );

    return {
        playLog,
        assignment: computed(() => playLog.assignment),
        refreshAssignment,
    };
}
