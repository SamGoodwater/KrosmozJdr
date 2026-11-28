/**
 * Largeur du portable : assez de place pour Favoris dans le dock, ou non.
 *
 * @description
 * Seuil {@link BREAKPOINT_MOBILE_DOCK_COMFORT_PX}. Le dock est plein écran,
 * donc la largeur de la fenêtre est celle du pied de page.
 *
 * @returns {{ isComfort: import('vue').Ref<boolean> }}
 */
import { onMounted, ref } from "vue";
import { MEDIA_QUERY_MOBILE_DOCK_COMFORT } from "@/Composables/layout/viewport-breakpoints";

const isComfort = ref(readComfort());
let bound = false;

function readComfort() {
    if (typeof window === "undefined" || typeof window.matchMedia !== "function") {
        return false;
    }
    return window.matchMedia(MEDIA_QUERY_MOBILE_DOCK_COMFORT).matches;
}

export function useMobileDockComfort() {
    onMounted(() => {
        if (typeof window === "undefined" || bound) {
            isComfort.value = readComfort();
            return;
        }
        bound = true;
        const mq = window.matchMedia(MEDIA_QUERY_MOBILE_DOCK_COMFORT);
        const sync = () => {
            isComfort.value = mq.matches;
        };
        sync();
        mq.addEventListener("change", sync);
    });

    return { isComfort };
}
