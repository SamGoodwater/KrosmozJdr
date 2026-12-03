/**
 * Sections d’édition des caractéristiques composables (ordre aligné sur le manifeste d’affichage).
 *
 * @see resources/js/Utils/Entity/creatureCharacteristicGroups.manifest.js
 */

import {
    CREATURE_ABILITY_STAT_DEFS,
    CREATURE_CHARACTERISTIC_GROUPS,
} from "@/Utils/Entity/creatureCharacteristicGroups.manifest";
import { CREATURE_COMPOSABLE_COLUMNS } from "@/Support/Creature/creatureComposableColumns";

const RESISTANCE_ELEMENTS = ["neutre", "terre", "feu", "air", "eau"];

/** Bonus de compétence (hors sauvegardes déjà dans abilityStack). */
const CREATURE_SKILL_BONUS_COLUMNS = CREATURE_COMPOSABLE_COLUMNS.filter(
    (col) => col.endsWith("_bonus") && !col.startsWith("save_") && col !== "heal_bonus",
);

/**
 * @typedef {Object} CreatureComposableEditSection
 * @property {string} id
 * @property {string} title
 * @property {string[]} dbColumns
 * @property {string} [icon] - Classe Font Awesome complète
 * @property {string} [accentClass] - Classe Tailwind de couleur (littérale)
 */

/** Icône + teinte DaisyUI par bloc (classes littérales obligatoires pour Tailwind). */
const SECTION_UI = Object.freeze({
    combat: { icon: "fa-solid fa-sword", accentClass: "text-error" },
    control: { icon: "fa-solid fa-hand-fist", accentClass: "text-warning" },
    abilities: { icon: "fa-solid fa-dumbbell", accentClass: "text-info" },
    resistances: { icon: "fa-solid fa-shield-halved", accentClass: "text-success" },
    damages: { icon: "fa-solid fa-bolt", accentClass: "text-secondary" },
    skills: { icon: "fa-solid fa-graduation-cap", accentClass: "text-accent" },
});

/**
 * @param {string} id
 * @returns {{ icon: string, accentClass: string }}
 */
function sectionUi(id) {
    return SECTION_UI[id] || { icon: "fa-solid fa-chart-simple", accentClass: "text-primary" };
}

/**
 * @param {Record<string, { name?: string, short_name?: string }>} [byDbColumn]
 * @returns {CreatureComposableEditSection[]}
 */
export function buildCreatureComposableEditSections(byDbColumn = {}) {
    /** @type {CreatureComposableEditSection[]} */
    const sections = [];

    for (const group of CREATURE_CHARACTERISTIC_GROUPS) {
        if (group.kind === "db" && group.dbColumns?.length) {
            const ui = sectionUi(group.id);
            sections.push({
                id: group.id,
                title: group.title,
                dbColumns: [...group.dbColumns],
                icon: ui.icon,
                accentClass: ui.accentClass,
            });
        }
    }

    const abilityColumns = [];
    for (const row of CREATURE_ABILITY_STAT_DEFS) {
        abilityColumns.push(row.stat, row.saveBonusColumn);
    }
    {
        const ui = sectionUi("abilities");
        sections.push({
            id: "abilities",
            title: "Caractéristiques & sauvegardes",
            dbColumns: abilityColumns,
            icon: ui.icon,
            accentClass: ui.accentClass,
        });
    }

    const resistanceColumns = [];
    for (const el of RESISTANCE_ELEMENTS) {
        resistanceColumns.push(`res_fixe_${el}`, `res_${el}`);
    }
    {
        const ui = sectionUi("resistances");
        sections.push({
            id: "resistances",
            title: "Résistances",
            dbColumns: resistanceColumns,
            icon: ui.icon,
            accentClass: ui.accentClass,
        });
    }

    {
        const ui = sectionUi("damages");
        sections.push({
            id: "damages",
            title: "Dommages",
            dbColumns: [
                "touch",
                "heal_bonus",
                ...RESISTANCE_ELEMENTS.map((el) => `do_fixe_${el}`),
                "do_fixe_multiple",
            ],
            icon: ui.icon,
            accentClass: ui.accentClass,
        });
    }

    if (CREATURE_SKILL_BONUS_COLUMNS.length > 0) {
        const ui = sectionUi("skills");
        sections.push({
            id: "skills",
            title: "Compétences (bonus)",
            dbColumns: [...CREATURE_SKILL_BONUS_COLUMNS],
            icon: ui.icon,
            accentClass: ui.accentClass,
        });
    }

    void byDbColumn;

    return sections;
}
