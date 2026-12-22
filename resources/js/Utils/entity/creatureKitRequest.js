/**
 * Appel JSON d’une mutation de kit (sans visite Inertia).
 *
 * @description
 * Envoie `Accept: application/json` pour que le serveur réponde par un
 * instantané `{ ok, message, creature, panoplies? }` au lieu d’une redirection.
 *
 * @param {"get"|"post"|"patch"|"delete"} method
 * @param {string} url
 * @param {Record<string, unknown>} [data]
 * @returns {Promise<{ ok?: boolean, message?: string, creature?: object, panoplies?: object[] }>}
 *
 * @example
 * const payload = await creatureKitRequest("patch", "/entities/npcs/38/items/12/unequip");
 * // payload.creature.items[0].pivot.equipped === false
 */
import axios from "axios";
import { notifyActionLogsChanged } from "@/Utils/entity/creatureActionLog";

const JSON_HEADERS = Object.freeze({
    Accept: "application/json",
});

/**
 * @param {unknown} error
 * @returns {string}
 */
export function creatureKitErrorMessage(error) {
    const data = error?.response?.data;
    const errors = data?.errors && typeof data.errors === "object" ? data.errors : {};
    const firstListed = Object.values(errors).find((entry) => Array.isArray(entry) && entry[0]);
    const first =
        errors.items?.[0]
        || errors.consumables?.[0]
        || errors.resources?.[0]
        || errors.panoplies?.[0]
        || firstListed?.[0]
        || data?.message;
    return first ? String(first) : "Action impossible.";
}

/**
 * @param {"get"|"post"|"patch"|"delete"} method
 * @param {string} url
 * @param {Record<string, unknown>} [data]
 * @returns {Promise<{ ok?: boolean, message?: string, creature?: object, panoplies?: object[] }>}
 */
export async function creatureKitRequest(method, url, data) {
    const verb = String(method || "get").toLowerCase();
    const config = { headers: JSON_HEADERS };
    if (verb === "delete" || verb === "get") {
        const response = await axios[verb](url, config);
        if (verb !== "get") notifyActionLogsChanged(response.data?.creature?.id ?? null);
        return response.data;
    }
    const response = await axios[verb](url, data ?? {}, config);
    notifyActionLogsChanged(response.data?.creature?.id ?? null);
    return response.data;
}
