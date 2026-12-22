/**
 * Double-clic de fiche vers le journal de jets.
 *
 * @example
 * const { onPlayRollDblClick } = useSheetPlayRoll();
 */
import { usePage } from "@inertiajs/vue3";
import { usePlayLogStore } from "@/Composables/store/usePlayLogStore";

export function useSheetPlayRoll() {
    const page = usePage();
    const playLog = usePlayLogStore();

    /**
     * @param {MouseEvent} event
     * @param {{ source: string, key?: string|null, body?: string }} payload
     */
    function onPlayRollDblClick(event, payload) {
        if (!page.props.auth?.isLogged && !page.props.auth?.user) return;
        event.preventDefault();
        event.stopPropagation();
        void playLog.rollFromSheet(payload);
    }

    return { onPlayRollDblClick, playLog };
}
