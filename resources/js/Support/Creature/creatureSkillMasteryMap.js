/**
 * Compétences créature : bonus composable ↔ maîtrise profil (0 / 1 / 2).
 *
 * @description
 * Sur les monstres, le palier vit sur `monsters.*_mastery` (anglais profil).
 * L’édition des compétences (`*_bonus`) affiche un switch Rien / Maîtrise / Expertise.
 * Les colonnes FR `creatures.*_mastery` restent utilisées pour les tags d’affichage.
 *
 * @see app/Support/Profile/ProfileMasteryColumns.php
 * @see resources/js/Utils/Entity/buildCreatureCompetenceGroups.js
 */

/** @type {Readonly<Record<string, string>>} */
export const SKILL_BONUS_TO_PROFILE_MASTERY = Object.freeze({
    acrobatie_bonus: "acrobatics_mastery",
    discretion_bonus: "stealth_mastery",
    escamotage_bonus: "sleight_of_hand_mastery",
    athletisme_bonus: "athletics_mastery",
    intimidation_bonus: "intimidation_mastery",
    dressage_bonus: "animal_handling_mastery",
    medecine_bonus: "medicine_mastery",
    nature_bonus: "nature_mastery",
    perception_bonus: "perception_mastery",
    perspicacite_bonus: "insight_mastery",
    survie_bonus: "survival_mastery",
    arcane_bonus: "arcana_mastery",
    histoire_bonus: "history_mastery",
    investigation_bonus: "investigation_mastery",
    religion_bonus: "religion_mastery",
    supercherie_bonus: "deception_mastery",
    representation_bonus: "performance_mastery",
    persuasion_bonus: "persuasion_mastery",
});

/** @type {Readonly<Record<string, string>>} */
export const CREATURE_MASTERY_TO_PROFILE_MASTERY = Object.freeze({
    acrobatie_mastery: "acrobatics_mastery",
    discretion_mastery: "stealth_mastery",
    escamotage_mastery: "sleight_of_hand_mastery",
    athletisme_mastery: "athletics_mastery",
    intimidation_mastery: "intimidation_mastery",
    dressage_mastery: "animal_handling_mastery",
    medecine_mastery: "medicine_mastery",
    nature_mastery: "nature_mastery",
    perception_mastery: "perception_mastery",
    perspicacite_mastery: "insight_mastery",
    survie_mastery: "survival_mastery",
    arcane_mastery: "arcana_mastery",
    histoire_mastery: "history_mastery",
    investigation_mastery: "investigation_mastery",
    religion_mastery: "religion_mastery",
    supercherie_mastery: "deception_mastery",
    representation_mastery: "performance_mastery",
    persuasion_mastery: "persuasion_mastery",
});

/** @type {Readonly<Record<string, string>>} */
export const PROFILE_MASTERY_TO_CREATURE_MASTERY = Object.freeze(
    Object.fromEntries(
        Object.entries(CREATURE_MASTERY_TO_PROFILE_MASTERY).map(([fr, en]) => [en, fr]),
    ),
);

/** @type {readonly string[]} */
export const PROFILE_SKILL_MASTERY_COLUMNS = Object.freeze([
    ...new Set(Object.values(SKILL_BONUS_TO_PROFILE_MASTERY)),
]);

/**
 * @param {string} bonusColumn
 * @returns {string|null}
 */
export function profileMasteryForSkillBonus(bonusColumn) {
    return SKILL_BONUS_TO_PROFILE_MASTERY[bonusColumn] ?? null;
}

/**
 * @param {unknown} value
 * @returns {0|1|2}
 */
export function clampSkillMasteryTier(value) {
    const n = Number.parseInt(String(value ?? 0), 10);
    if (!Number.isFinite(n) || n <= 0) return 0;
    if (n >= 2) return 2;
    return 1;
}

/**
 * Projette les maîtrises profil (anglais) vers les colonnes FR d’affichage.
 *
 * @param {Record<string, unknown>} profileMasteries
 * @returns {Record<string, number>}
 */
export function frenchMasteriesFromProfile(profileMasteries = {}) {
    /** @type {Record<string, number>} */
    const out = {};
    for (const [profileCol, frenchCol] of Object.entries(PROFILE_MASTERY_TO_CREATURE_MASTERY)) {
        out[frenchCol] = clampSkillMasteryTier(profileMasteries[profileCol]);
    }
    return out;
}

/**
 * Lit les paliers profil sur une fiche monstre (modèle ou `_data`).
 *
 * @param {Object|null|undefined} monster
 * @returns {Record<string, number>}
 */
export function readMonsterProfileSkillMasteries(monster) {
    const raw = monster?._data && typeof monster._data === "object" ? monster._data : monster;
    /** @type {Record<string, number>} */
    const out = {};
    if (!raw || typeof raw !== "object") {
        for (const col of PROFILE_SKILL_MASTERY_COLUMNS) out[col] = 0;
        return out;
    }
    for (const col of PROFILE_SKILL_MASTERY_COLUMNS) {
        out[col] = clampSkillMasteryTier(raw[col] ?? 0);
    }
    return out;
}

/**
 * Fusionne les tags FR de maîtrise issus du profil monstre dans un objet créature.
 *
 * @param {Object|null|undefined} creature
 * @param {Object|null|undefined} monster
 * @returns {Object|null}
 */
export function creatureWithMonsterSkillMasteries(creature, monster) {
    if (!creature || typeof creature !== "object") return creature ?? null;
    return {
        ...creature,
        ...frenchMasteriesFromProfile(readMonsterProfileSkillMasteries(monster)),
    };
}
