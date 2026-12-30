/**
 * Instantané d’inventaire après une mutation hors paperdoll.
 *
 * @description
 * Le paperdoll garde son propre état. Un repos qui consomme des soins
 * lui renvoie le même instantané qu’une consommation directe.
 *
 * @example
 * notifyCreatureKitChanged(12, { creature: { id: 12, consumables: [] } })
 */

export const CREATURE_KIT_EVENT = "krosmoz:creature-kit";

/**
 * Prévient l’inventaire qu’un instantané a changé.
 *
 * @param {number|string|null} creatureId
 * @param {object} [payload]
 *
 * @example
 * notifyCreatureKitChanged(12, payload)
 */
export function notifyCreatureKitChanged(creatureId, payload = {}) {
    if (typeof window === "undefined") return;
    window.dispatchEvent(
        new CustomEvent(CREATURE_KIT_EVENT, {
            detail: { creatureId: Number(creatureId), ...payload },
        }),
    );
}
