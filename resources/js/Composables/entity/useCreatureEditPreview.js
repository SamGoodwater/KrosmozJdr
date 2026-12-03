/**
 * Aperçu runtime d’une créature en cours d’édition (colonnes non enregistrées).
 *
 * @description
 * POST `entities.creatures.resolvedStatsPreview` avec les totaux / bonus du formulaire.
 * Le premier appel part tout de suite ; les suivants sont regroupés (280 ms).
 *
 * @param {import('vue').MaybeRefOrGetter<number|string|null>} creatureId
 * @param {import('vue').MaybeRefOrGetter<string>} entityQuery monster | npc | class
 * @param {import('vue').MaybeRefOrGetter<Record<string, string>>} overridesSource
 * @param {import('vue').MaybeRefOrGetter<number>} levelSource
 * @returns {{ runtime: import('vue').ShallowRef<object|null>, loading: import('vue').Ref<boolean> }}
 */
import { onUnmounted, ref, shallowRef, toValue, watch } from "vue";
import axios from "axios";

export function useCreatureEditPreview(creatureId, entityQuery, overridesSource, levelSource) {
    const runtime = shallowRef(null);
    const loading = ref(false);
    let timer = null;
    let ticket = 0;
    let first = true;

    async function run() {
        const id = toValue(creatureId);
        if (id === null || id === undefined || id === "") {
            runtime.value = null;
            return;
        }
        const current = ++ticket;
        loading.value = true;
        try {
            const { data } = await axios.post(
                route("entities.creatures.resolvedStatsPreview", { creature: id }),
                {
                    entity: toValue(entityQuery) || "monster",
                    level: toValue(levelSource),
                    overrides: toValue(overridesSource) || {},
                },
            );
            if (current === ticket) {
                runtime.value = data;
            }
        } catch {
            /* garde le dernier aperçu réussi */
        } finally {
            if (current === ticket) {
                loading.value = false;
            }
        }
    }

    watch(
        () => [toValue(creatureId), toValue(entityQuery), toValue(levelSource), toValue(overridesSource)],
        () => {
            if (timer) clearTimeout(timer);
            const delay = first ? 0 : 280;
            first = false;
            timer = setTimeout(run, delay);
        },
        { deep: true, immediate: true },
    );

    onUnmounted(() => {
        if (timer) clearTimeout(timer);
    });

    return { runtime, loading };
}
