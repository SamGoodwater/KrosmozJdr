/**
 * Historique d’une créature : lecture et journal de séance.
 *
 * @description
 * Les actions de fiche déjà persistées sont écrites par le serveur.
 * Les PV, dés et autres actuels de séance partent du navigateur.
 *
 * @example
 * await postCreatureActionLog(12, { kind: "vitals", summary: "PV : 12 → 8" })
 */

import axios from "axios";

export const ACTION_LOGS_EVENT = "krosmoz:creature-action-logs";

/**
 * Prévient la fiche que l’historique a changé.
 *
 * @param {number|string|null} creatureId
 *
 * @example
 * notifyActionLogsChanged(12)
 */
export function notifyActionLogsChanged(creatureId) {
    if (typeof window === "undefined") return;
    window.dispatchEvent(
        new CustomEvent(ACTION_LOGS_EVENT, {
            detail: { creatureId: Number(creatureId) },
        }),
    );
}

/**
 * Liste paginée de l’historique.
 *
 * @param {number|string} creatureId
 * @param {{ filter?: string, page?: number }} [query]
 * @returns {Promise<{ logs: object[], meta: object }>}
 *
 * @example
 * const page = await fetchCreatureActionLogs(12, { filter: "effects" })
 */
export async function fetchCreatureActionLogs(creatureId, query = {}) {
    const { data } = await axios.get(route("entities.creatures.actionLogs", creatureId), {
        params: {
            filter: query.filter || "all",
            page: query.page || 1,
        },
        headers: { Accept: "application/json" },
    });
    return {
        logs: Array.isArray(data?.logs) ? data.logs : [],
        meta: data?.meta && typeof data.meta === "object" ? data.meta : {},
    };
}

/**
 * Envoie un geste de séance. Un refus (invité, lecture seule) est ignoré.
 *
 * @param {number|string|null} creatureId
 * @param {{ kind: "dice"|"vitals", summary: string, payload?: object }} entry
 * @returns {Promise<void>}
 *
 * @example
 * await postCreatureActionLog(12, { kind: "dice", summary: "Dés de vie : 1d8 = 6" })
 */
export async function postCreatureActionLog(creatureId, entry) {
    const id = Number(creatureId);
    if (!Number.isFinite(id) || id <= 0 || !entry?.summary) return;
    try {
        await axios.post(
            route("entities.creatures.storeActionLog", id),
            {
                kind: entry.kind,
                summary: String(entry.summary).slice(0, 255),
                payload: entry.payload && typeof entry.payload === "object" ? entry.payload : {},
            },
            { headers: { Accept: "application/json" } },
        );
        notifyActionLogsChanged(id);
    } catch {
        // Invité ou fiche non éditable : la séance locale continue.
    }
}
