/**
 * Recalcule les stats d’une fiche créature après fermeture d’un modal de kit.
 *
 * @description
 * L’édition d’un équipement, consommable ou panoplie depuis le paperdoll
 * laisse le kit Inertia et le runtime éventuellement périmés. À la fermeture
 * de la pile de surfaces, on recharge les totaux ; hors modal, on relit aussi
 * la fiche (`npc` / `monster` + `characteristicRuntime`).
 *
 * @param {object} options
 * @param {() => void} options.refresh Relance `resolved-stats`.
 * @param {string[]} options.reloadOnly Props Inertia à recharger hors modal.
 * @param {() => boolean} [options.inModal] True si la fiche est déjà dans un modal.
 *
 * @example
 * useRefreshCreatureStatsAfterKitSurface({
 *   refresh: refreshCreatureStats,
 *   reloadOnly: ['npc', 'characteristicRuntime'],
 *   inModal: () => props.inModal,
 * });
 */
import { watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { useEntitySurfaceStore } from '@/Composables/store/useEntitySurfaceStore';

const KIT_SURFACE_TYPES = new Set(['items', 'consumables', 'panoplies']);

/**
 * @param {Array<{ entityType?: string }>} stack
 * @returns {boolean}
 */
function stackHasKitSurface(stack) {
    return Array.isArray(stack) && stack.some((entry) => KIT_SURFACE_TYPES.has(String(entry?.entityType || '')));
}

export function useRefreshCreatureStatsAfterKitSurface({ refresh, reloadOnly, inModal }) {
    const surfaceStore = useEntitySurfaceStore();
    let kitSurfaceWasOpen = stackHasKitSurface(surfaceStore.stack);

    watch(
        () => surfaceStore.stack.map((entry) => `${entry.entityType}:${entry.id}`).join('|'),
        () => {
            const kitOpen = stackHasKitSurface(surfaceStore.stack);
            if (kitOpen) {
                kitSurfaceWasOpen = true;
                return;
            }
            if (!kitSurfaceWasOpen || surfaceStore.stack.length > 0) {
                return;
            }
            kitSurfaceWasOpen = false;
            refresh();
            if (!inModal?.()) {
                router.reload({ only: reloadOnly });
            }
        },
    );
}
