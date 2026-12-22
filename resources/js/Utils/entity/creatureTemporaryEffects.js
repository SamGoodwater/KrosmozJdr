/**
 * Effets temporaires affichés sur la fiche Full.
 *
 * @description
 * Un effet a une icône, un texte court, une durée et une origine.
 * L’épuisement de séance s’ajoute à la liste persistée (consommable, sort, capacité).
 *
 * @example
 * exhaustionTemporaryEffect(2)?.name // "Épuisement 2"
 */

import { EXHAUSTION_MALUSES, clampExhaustion } from "@/Utils/entity/creaturePlaySurvival";

export const TEMPORARY_EFFECTS_EVENT = "krosmoz:creature-temporary-effects";

/**
 * @typedef {Object} CreatureTemporaryEffect
 * @property {string|number} id
 * @property {string} name
 * @property {string} text
 * @property {string} icon
 * @property {string} duration
 * @property {string} origin
 * @property {string} detail
 */

/**
 * Effet d’épuisement, ou null si le niveau est 0.
 *
 * @param {unknown} level
 * @returns {CreatureTemporaryEffect|null}
 *
 * @example
 * exhaustionTemporaryEffect(0) // null
 */
export function exhaustionTemporaryEffect(level) {
    const current = clampExhaustion(level);
    if (current <= 0) return null;
    const maluses = EXHAUSTION_MALUSES
        .filter((malus) => malus.level <= current)
        .map((malus) => malus.label);
    return {
        id: "exhaustion",
        name: `Épuisement ${current}`,
        text: maluses.join(". "),
        icon: "fa-solid fa-battery-quarter",
        duration: "En cours",
        origin: "Épuisement",
        detail: `Niveau ${current} sur 6. ${maluses.join(". ")}.`,
    };
}

/**
 * Prévient la fiche qu’un effet a été posé, retiré ou consommé.
 *
 * @param {number|string|null} creatureId
 * @param {object} [payload]
 *
 * @example
 * notifyTemporaryEffectsChanged(12, { immediate_heal: 8 })
 */
export function notifyTemporaryEffectsChanged(creatureId, payload = {}) {
    if (typeof window === "undefined") return;
    window.dispatchEvent(
        new CustomEvent(TEMPORARY_EFFECTS_EVENT, {
            detail: { creatureId: Number(creatureId), ...payload },
        }),
    );
}
