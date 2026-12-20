/**
 * Filtres supplémentaires de la bibliothèque PNJ, et aide du champ niveau.
 *
 * Les compétences portent un bonus, une maîtrise et une expertise.
 * Les sauvegardes portent un bonus et une maîtrise.
 */

/** Même notation que le niveau d’un monstre. */
export const NPC_LEVEL_HELP =
    "Nombre 6, liste 2;4;5;7, fourchette 1|7 ou {[agilite]}|{[force]} (la première borne est la plus petite). Le tiret est une soustraction, pas une fourchette. Dé 2d6 ou {[niveau] - 1}d{[force] + 2}. Pas un dé et une fourchette ensemble.";

/** Colonnes créature déjà proposées ailleurs dans les descripteurs PNJ. */
const ALREADY_FILTERED = new Set([
    "life",
    "pa",
    "pm",
    "po",
    "ini",
    "ca",
    "strong",
    "intel",
    "agi",
    "chance",
    "vitality",
    "critical_hit",
    "failure_hit",
    "heal_bonus",
    "hostility",
]);

/** Bonus de compétence ou de sauvegarde : ils vivent dans le filtre maîtrise, pas en double. */
const PROFILE_BONUS_COLUMNS = new Set([
    "acrobatie_bonus",
    "discretion_bonus",
    "escamotage_bonus",
    "athletisme_bonus",
    "intimidation_bonus",
    "arcane_bonus",
    "histoire_bonus",
    "investigation_bonus",
    "nature_bonus",
    "religion_bonus",
    "dressage_bonus",
    "medecine_bonus",
    "perception_bonus",
    "perspicacite_bonus",
    "survie_bonus",
    "persuasion_bonus",
    "representation_bonus",
    "supercherie_bonus",
    "save_vitality_bonus",
    "save_wisdom_bonus",
    "save_strength_bonus",
    "save_intelligence_bonus",
    "save_chance_bonus",
    "save_agility_bonus",
]);

/** @type {Record<string, string>} */
const COLUMN_LABELS = {
    invocation: "Invocations",
    touch: "Toucher",
    dodge_pa: "Esquive PA",
    dodge_pm: "Esquive PM",
    fuite: "Fuite",
    tacle: "Tacle",
    sagesse: "Sagesse",
    do_fixe_neutre: "Dommages fixes Neutre",
    do_fixe_terre: "Dommages fixes Terre",
    do_fixe_feu: "Dommages fixes Feu",
    do_fixe_air: "Dommages fixes Air",
    do_fixe_eau: "Dommages fixes Eau",
    do_fixe_multiple: "Dommages fixes multiples",
    res_fixe_neutre: "Résistance fixe Neutre",
    res_fixe_terre: "Résistance fixe Terre",
    res_fixe_feu: "Résistance fixe Feu",
    res_fixe_air: "Résistance fixe Air",
    res_fixe_eau: "Résistance fixe Eau",
    res_neutre: "Résistance Neutre",
    res_terre: "Résistance Terre",
    res_feu: "Résistance Feu",
    res_air: "Résistance Air",
    res_eau: "Résistance Eau",
};

/**
 * @param {string} id
 * @param {string} label
 * @param {boolean} expertise
 * @returns {object}
 */
function skillProfileDescriptor(id, label, expertise) {
    return {
        key: id,
        label,
        icon: expertise ? "fa-solid fa-award" : "fa-solid fa-shield-halved",
        table: {
            sortable: false,
            filterable: {
                id,
                type: "skill-profile",
                defaultVisible: false,
                ui: { expertise },
            },
            defaultVisible: { xs: false, sm: false, md: false, lg: false, xl: false },
            cell: { sizes: { xs: { mode: "text" }, sm: { mode: "text" }, md: { mode: "text" }, lg: { mode: "text" }, xl: { mode: "text" } } },
        },
    };
}

/**
 * Descripteurs de filtre seulement (colonnes masquées).
 *
 * @param {readonly string[]} columns
 * @returns {Record<string, object>}
 */
export function extraNpcCatalogDescriptors(columns) {
    /** @type {Record<string, object>} */
    const out = {};

    for (const column of columns) {
        if (ALREADY_FILTERED.has(column) || PROFILE_BONUS_COLUMNS.has(column)) continue;
        const id = `creature_${column}`;
        out[id] = {
            key: id,
            label: COLUMN_LABELS[column] || column,
            icon: "fa-solid fa-sliders",
            table: {
                sortable: false,
                filterable: {
                    id,
                    type: "range",
                    defaultVisible: false,
                    ui: { min: -50, max: 400, step: 1 },
                },
                defaultVisible: { xs: false, sm: false, md: false, lg: false, xl: false },
                cell: { sizes: { xs: { mode: "text" }, sm: { mode: "text" }, md: { mode: "text" }, lg: { mode: "text" }, xl: { mode: "text" } } },
            },
        };
    }

    out.languages = {
        key: "languages",
        label: "Langues",
        icon: "fa-solid fa-language",
        table: {
            sortable: false,
            filterable: { id: "languages", type: "multi", defaultVisible: false },
            defaultVisible: { xs: false, sm: false, md: false, lg: false, xl: false },
            cell: { sizes: { xs: { mode: "text" }, sm: { mode: "text" }, md: { mode: "text" }, lg: { mode: "text" }, xl: { mode: "text" } } },
        },
    };

    const skills = [
        ["skill_acrobatics", "Acrobaties"],
        ["skill_animal_handling", "Dressage"],
        ["skill_arcana", "Arcanes"],
        ["skill_athletics", "Athlétisme"],
        ["skill_deception", "Supercherie"],
        ["skill_history", "Histoire"],
        ["skill_insight", "Perspicacité"],
        ["skill_intimidation", "Intimidation"],
        ["skill_investigation", "Investigation"],
        ["skill_medicine", "Médecine"],
        ["skill_nature", "Nature"],
        ["skill_perception", "Perception"],
        ["skill_performance", "Représentation"],
        ["skill_persuasion", "Persuasion"],
        ["skill_religion", "Religion"],
        ["skill_sleight", "Escamotage"],
        ["skill_stealth", "Discrétion"],
        ["skill_survival", "Survie"],
    ];
    for (const [id, label] of skills) {
        out[id] = skillProfileDescriptor(id, label, true);
    }

    const saves = [
        ["save_strength", "Sauvegarde Force"],
        ["save_intelligence", "Sauvegarde Intelligence"],
        ["save_agility", "Sauvegarde Agilité"],
        ["save_chance", "Sauvegarde Chance"],
        ["save_vitality", "Sauvegarde Vitalité"],
        ["save_wisdom", "Sauvegarde Sagesse"],
    ];
    for (const [id, label] of saves) {
        out[id] = skillProfileDescriptor(id, label, false);
    }

    return out;
}
