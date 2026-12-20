/**
 * Colonnes éditables de la fiche Full et points de carrière.
 *
 * @example sheetEditColumn("modifier_strong_creature") // "strong"
 */

export const CAREER_ABILITY_COLUMNS = Object.freeze([
    "strong",
    "intel",
    "agi",
    "chance",
    "sagesse",
    "vitality",
]);

export const CAREER_ABILITY_LABELS = Object.freeze({
    strong: "Force",
    intel: "Intelligence",
    agi: "Agilité",
    chance: "Chance",
    sagesse: "Sagesse",
    vitality: "Vitalité",
});

const DERIVED_TO_COLUMN = Object.freeze({
    life: "life",
    life_points_creature: "life",
    pa: "pa",
    action_points_creature: "pa",
    pm: "pm",
    movement_points_creature: "pm",
    po: "po",
    range_creature: "po",
    wakfu_reserve: "wakfu_reserve",
    wakfu_reserve_creature: "wakfu_reserve",
    ini: "ini",
    invocation: "invocation",
    touch: "touch",
    ca: "ca",
    strong: "strong",
    intel: "intel",
    agi: "agi",
    chance: "chance",
    sagesse: "sagesse",
    vitality: "vitality",
    modifier_strength_creature: "strong",
    modifier_strong_creature: "strong",
    modifier_intelligence_creature: "intel",
    modifier_intel_creature: "intel",
    modifier_agility_creature: "agi",
    modifier_agi_creature: "agi",
    modifier_chance_creature: "chance",
    modifier_wisdom_creature: "sagesse",
    modifier_sagesse_creature: "sagesse",
    modifier_vitality_creature: "vitality",
    save_strength_creature: "save_strength_bonus",
    save_intelligence_creature: "save_intelligence_bonus",
    save_agility_creature: "save_agility_bonus",
    save_chance_creature: "save_chance_bonus",
    save_wisdom_creature: "save_wisdom_bonus",
    save_vitality_creature: "save_vitality_bonus",
    acrobatics_creature: "acrobatie_bonus",
    stealth_creature: "discretion_bonus",
    sleight_of_hand_creature: "escamotage_bonus",
    athletics_creature: "athletisme_bonus",
    intimidation_creature: "intimidation_bonus",
    animal_handling_creature: "dressage_bonus",
    medicine_creature: "medecine_bonus",
    nature_creature: "nature_bonus",
    perception_creature: "perception_bonus",
    insight_creature: "perspicacite_bonus",
    survival_creature: "survie_bonus",
    arcana_creature: "arcane_bonus",
    history_creature: "histoire_bonus",
    investigation_creature: "investigation_bonus",
    religion_creature: "religion_bonus",
    deception_creature: "supercherie_bonus",
    performance_creature: "representation_bonus",
    persuasion_creature: "persuasion_bonus",
});

/**
 * Colonne stockée derrière une clé affichée. Les DD et la maîtrise restent calculés.
 *
 * @param {string|null|undefined} key
 * @param {string|null|undefined} [dbColumn]
 * @returns {string|null}
 */
export function sheetEditColumn(key, dbColumn = null) {
    const column = dbColumn != null ? String(dbColumn).trim() : "";
    if (column && !column.endsWith("_creature")) return column;
    const raw = key != null ? String(key).trim() : "";
    if (!raw) return null;
    if (DERIVED_TO_COLUMN[raw]) return DERIVED_TO_COLUMN[raw];
    if (raw.endsWith("_bonus") || raw.startsWith("res_") || raw.startsWith("do_")) return raw;
    return null;
}

/**
 * Points encore disponibles au niveau 1. Une caractéristique à 6 rend 2 points.
 *
 * @param {Record<string, number>} scores
 * @returns {number}
 */
export function remainingScorePoints(scores) {
    let spent = 0;
    for (const ability of CAREER_ABILITY_COLUMNS) {
        spent += Number(scores?.[ability] ?? 8) - 8;
    }
    return 10 - spent;
}

/**
 * Points encore à placer sur un palier de 2 points.
 *
 * @param {Record<string, number>} grants
 * @returns {number}
 */
export function remainingGrantPoints(grants) {
    let spent = 0;
    for (const ability of CAREER_ABILITY_COLUMNS) {
        spent += Number(grants?.[ability] ?? 0);
    }
    return 2 - spent;
}

/**
 * Nombre de sélecteurs de maîtrise à ce palier : offertes, plus les points encore libres.
 *
 * @param {object} choice
 * @returns {number}
 */
export function careerMasterySlotCount(choice) {
    const skills = filledColumns(choice?.skills);
    const pick = Number(choice?.skill_pick || 0);
    const remaining = remainingCareerSkillPoints(choice);
    return Math.max(pick + remaining, skills.length, pick);
}

/**
 * Nombre de sélecteurs d’expertise : 2 points chacun, sur le budget restant.
 *
 * @param {object} choice
 * @returns {number}
 */
export function careerExpertiseSlotCount(choice) {
    if (!choice?.expertise) return 0;
    const skills = filledColumns(choice?.skills);
    const pick = Number(choice?.skill_pick || 0);
    const paid = Math.max(0, skills.length - pick);
    const remaining = Math.max(0, Number(choice?.points || 0) - Number(choice?.other_points || 0) - paid);
    return Math.max(Math.floor(remaining / 2), filledColumns(choice?.expertises).length);
}

/**
 * @param {unknown} list
 * @returns {string[]}
 */
function filledColumns(list) {
    if (!Array.isArray(list)) return [];
    return list.filter((column) => typeof column === "string" && column !== "");
}

/**
 * Colonnes de compétence déjà renseignées, sans doublon.
 *
 * @param {unknown} list
 * @returns {string[]}
 * @example filledCareerSkillColumns(["", "deception_mastery", "deception_mastery"]) // ["deception_mastery"]
 */
export function filledCareerSkillColumns(list) {
    return [...new Set(filledColumns(list))];
}

/**
 * Points encore disponibles après les expertises et les autres dépenses du palier.
 * Les maîtrises payantes se retirent ensuite, une par point.
 *
 * @param {object} choice
 * @returns {number}
 * @example remainingCareerSkillPoints({ points: 6, other_points: 2, expertises: ["deception_mastery"] }) // 2
 */
export function remainingCareerSkillPoints(choice) {
    const expertises = filledColumns(choice?.expertises).length;
    return Math.max(0, Number(choice?.points || 0) - Number(choice?.other_points || 0) - 2 * expertises);
}

/**
 * @param {unknown} selected
 * @param {number} count
 * @returns {string[]}
 */
function padCareerSlots(selected, count) {
    const next = Array.isArray(selected)
        ? selected.map((column) => (typeof column === "string" ? column : ""))
        : [];
    while (next.length < count) next.push("");
    while (next.length > count) {
        const empty = next.lastIndexOf("");
        if (empty >= 0) next.splice(empty, 1);
        else next.pop();
    }
    return next;
}

/**
 * Compétences déjà maîtrisées à ce palier, classe comprise.
 *
 * Une maîtrise d’un palier plus tardif ne compte pas. Une expertise d’un palier
 * antérieur passe le rang à 2.
 *
 * @param {object[]} choices
 * @param {object} choice
 * @returns {Array<{ column: string, label: string, rank: number }>}
 * @example careerMasteredSkills([{ level: 6, skills: ["deception_mastery"] }], { level: 9 })
 */
export function careerMasteredSkills(choices, choice) {
    const rows = Array.isArray(choices) ? choices : [];
    const labels = new Map();
    for (const row of rows) {
        for (const option of row.options || []) {
            labels.set(option.column, option.label);
        }
        for (const fixed of row.class_masteries || row.fixed || []) {
            labels.set(fixed.column, fixed.label);
        }
    }
    const ranks = new Map();
    for (const row of rows) {
        for (const fixed of row.class_masteries || []) {
            ranks.set(fixed.column, Math.max(ranks.get(fixed.column) || 0, Number(fixed.rank || 0)));
        }
    }
    const palier = Number(choice?.level || 0);
    for (const row of rows) {
        if (Number(row.level) > palier) continue;
        for (const column of filledCareerSkillColumns(row.skills)) {
            ranks.set(column, Math.max(ranks.get(column) || 0, 1));
        }
        if (Number(row.level) < palier) {
            for (const column of filledCareerSkillColumns(row.expertises)) {
                ranks.set(column, 2);
            }
        }
    }
    return [...ranks.entries()]
        .filter(([, rank]) => rank >= 1)
        .map(([column, rank]) => ({
            column,
            label: labels.get(column) || column,
            rank,
        }));
}

/**
 * Compétences encore maîtrisées au rang 1 : seules offertes à l’expertise.
 *
 * @param {object[]} choices
 * @param {object} choice
 * @returns {Array<{ column: string, label: string, rank: number }>}
 * @example careerExpertisePool([{ level: 6, skills: ["deception_mastery"] }], { level: 9 })
 */
export function careerExpertisePool(choices, choice) {
    return careerMasteredSkills(choices, choice).filter((option) => option.rank < 2);
}

/**
 * Recalcule les slots et retire les expertises qui ne sont plus maîtrisées.
 *
 * @param {object[]} choices
 * @returns {object[]}
 * @example syncCareerSkillChoices([{ level: 6, skills: [""], expertises: [] }])
 */
export function syncCareerSkillChoices(choices) {
    if (!Array.isArray(choices)) return [];
    const ordered = [...choices].sort((left, right) => Number(left.level) - Number(right.level));
    const slotChoice = (choice) => ({
        ...choice,
        skills: filledCareerSkillColumns(choice.skills),
        expertises: filledCareerSkillColumns(choice.expertises),
    });
    for (const choice of ordered) {
        choice.skills = padCareerSlots(choice.skills, careerMasterySlotCount(slotChoice(choice)));
    }
    for (let pass = 0; pass < 2; pass += 1) {
        for (const choice of ordered) {
            if (!choice.expertise) {
                choice.expertises = [];
                continue;
            }
            const allowed = new Set(careerExpertisePool(choices, choice).map((option) => option.column));
            const kept = [];
            for (const column of filledCareerSkillColumns(choice.expertises)) {
                if (allowed.has(column) && !kept.includes(column)) kept.push(column);
            }
            choice.expertises = padCareerSlots(
                kept,
                careerExpertiseSlotCount({
                    ...choice,
                    skills: filledCareerSkillColumns(choice.skills),
                    expertises: kept,
                }),
            );
        }
        for (const choice of ordered) {
            choice.skills = padCareerSlots(choice.skills, careerMasterySlotCount(slotChoice(choice)));
        }
    }
    return choices;
}
