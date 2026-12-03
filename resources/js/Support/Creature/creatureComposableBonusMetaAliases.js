/**
 * Alias colonnes composables de stockage (`*_bonus`) → clé caractéristique calculée (meta UI).
 *
 * Miroir de `App\Support\Creature\CreatureComposableBonusMetaAliases`.
 *
 * @see app/Support/Creature/CreatureComposableBonusMetaAliases.php
 */

/** @type {Readonly<Record<string, string>>} */
export const SAVE_BONUS_TO_CHARACTERISTIC_KEY = Object.freeze({
    save_strength_bonus: "save_strength_creature",
    save_intelligence_bonus: "save_intelligence_creature",
    save_agility_bonus: "save_agility_creature",
    save_chance_bonus: "save_chance_creature",
    save_vitality_bonus: "save_vitality_creature",
    save_wisdom_bonus: "save_wisdom_creature",
});

/** @type {Readonly<Record<string, string>>} */
export const SKILL_BONUS_TO_CHARACTERISTIC_KEY = Object.freeze({
    acrobatie_bonus: "acrobatics_creature",
    discretion_bonus: "stealth_creature",
    escamotage_bonus: "sleight_of_hand_creature",
    athletisme_bonus: "athletics_creature",
    intimidation_bonus: "intimidation_creature",
    dressage_bonus: "animal_handling_creature",
    medecine_bonus: "medicine_creature",
    nature_bonus: "nature_creature",
    perception_bonus: "perception_creature",
    perspicacite_bonus: "insight_creature",
    survie_bonus: "survival_creature",
    arcane_bonus: "arcana_creature",
    histoire_bonus: "history_creature",
    investigation_bonus: "investigation_creature",
    religion_bonus: "religion_creature",
    supercherie_bonus: "deception_creature",
    representation_bonus: "performance_creature",
    persuasion_bonus: "persuasion_creature",
});

/** @type {Readonly<Record<string, string>>} */
export const COMPOSABLE_BONUS_TO_CHARACTERISTIC_KEY = Object.freeze({
    ...SAVE_BONUS_TO_CHARACTERISTIC_KEY,
    ...SKILL_BONUS_TO_CHARACTERISTIC_KEY,
});

/**
 * @param {string} column
 * @returns {string|null}
 */
export function characteristicKeyForComposableBonus(column) {
    if (!column || typeof column !== "string") return null;
    return COMPOSABLE_BONUS_TO_CHARACTERISTIC_KEY[column] ?? null;
}
