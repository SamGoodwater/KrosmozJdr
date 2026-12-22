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
     * @returns {Promise<object|null>|undefined}
     */
    function onPlayRollDblClick(event, payload) {
        if (!page.props.auth?.isLogged && !page.props.auth?.user) return undefined;
        event.preventDefault();
        event.stopPropagation();
        return playLog.rollFromSheet(payload);
    }

    return { onPlayRollDblClick, playLog };
}
