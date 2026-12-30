/**
 * Règles de repos appliquées aux actuels de séance.
 *
 * @description
 * Le repos long rend les PV, PA, PM et le Wakfu, récupère la moitié des dés
 * de vie (arrondi inférieur) et retire un niveau d’épuisement. Le bouclier
 * et les PV temporaires prennent fin. Le repos court soigne par les
 * consommables choisis et les dés de vie dépensés. On peut manger autant
 * de consommables que de dés de vie.
 *
 * @example
 * hitDiceRecoveredOnLongRest(8) // 4
 */

import { clampExhaustion, clampHitDice } from "@/Utils/entity/creaturePlaySurvival";

const REST_STORAGE_PREFIX = "krosmoz.creature-play-rest.";

/**
 * Plafond de consommables d’un repos court : autant que de dés de vie.
 *
 * @param {unknown} maxHitDice
 * @returns {number}
 *
 * @example
 * consumableLimitOnShortRest(4) // 4
 */
export function consumableLimitOnShortRest(maxHitDice) {
    return Math.max(0, Math.round(Number(maxHitDice) || 0));
}

/**
 * Dés de vie récupérés après un repos long.
 *
 * @param {unknown} max
 * @returns {number}
 *
 * @example
 * hitDiceRecoveredOnLongRest(8) // 4
 */
export function hitDiceRecoveredOnLongRest(max) {
    const total = Math.max(0, Math.round(Number(max) || 0));
    return Math.floor(total / 2);
}

/**
 * Dés de vie après un repos long, sans dépasser le maximum.
 *
 * @param {unknown} remaining
 * @param {unknown} max
 * @returns {number}
 *
 * @example
 * hitDiceAfterLongRest(3, 8) // 7
 */
export function hitDiceAfterLongRest(remaining, max) {
    const cap = Math.max(0, Math.round(Number(max) || 0));
    const current = clampHitDice(remaining, cap);
    return clampHitDice(current + hitDiceRecoveredOnLongRest(cap), cap);
}

/**
 * Épuisement après un repos long : un niveau de moins, sans passer sous 0.
 *
 * @param {unknown} level
 * @returns {number}
 *
 * @example
 * exhaustionAfterLongRest(3) // 2
 */
export function exhaustionAfterLongRest(level) {
    return clampExhaustion(clampExhaustion(level) - 1);
}

/**
 * Dernier repos noté dans la session, ou null.
 *
 * @param {unknown} creatureId
 * @returns {'short'|'long'|null}
 *
 * @example
 * readLastRestKind(12)
 */
export function readLastRestKind(creatureId) {
    const key = restStorageKey(creatureId);
    if (!key || typeof sessionStorage === "undefined") return null;
    const value = sessionStorage.getItem(key);
    return value === "short" || value === "long" ? value : null;
}

/**
 * Note le repos qui vient d’être pris.
 *
 * @param {unknown} creatureId
 * @param {'short'|'long'} kind
 *
 * @example
 * writeLastRestKind(12, "short")
 */
export function writeLastRestKind(creatureId, kind) {
    const key = restStorageKey(creatureId);
    if (!key || typeof sessionStorage === "undefined") return;
    if (kind !== "short" && kind !== "long") return;
    sessionStorage.setItem(key, kind);
}

/**
 * @param {unknown} creatureId
 * @returns {string|null}
 */
function restStorageKey(creatureId) {
    const id = Number(creatureId);
    if (!Number.isFinite(id) || id <= 0) return null;
    return `${REST_STORAGE_PREFIX}${id}`;
}
