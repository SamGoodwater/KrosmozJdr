/**
 * Lecture des champs d’identité d’une fiche Full PNJ / monstre.
 *
 * @example
 * readCreatureSheetIdentity("npc", npc).name
 */

import { normalizeClassDie } from "@/Utils/entity/creatureLifeDie";

/**
 * @param {unknown} value
 * @returns {string}
 */
function text(value) {
    if (value === null || value === undefined) return "";
    return String(value);
}

/**
 * @param {object|null|undefined} entity
 * @returns {object}
 */
function creatureOf(entity) {
    return entity?.creature ?? entity?._data?.creature ?? {};
}

/**
 * @param {"npc"|"monster"} kind
 * @param {object|null|undefined} entity
 * @returns {Record<string, string|number|boolean|null>}
 */
export function readCreatureSheetIdentity(kind, entity) {
    const creature = creatureOf(entity);
    const root = entity?._data && typeof entity._data === "object" ? entity._data : entity || {};
    const shared = {
        name: text(creature.name || root.name),
        description: text(creature.description),
        level: text(creature.level || "1"),
        location: text(creature.location),
        life_dice: normalizeClassDie(creature.life_dice || creature.lifeDice) || "",
        image: text(creature.image),
        read_level: Number(root.read_level ?? 0),
        write_level: Number(root.write_level ?? 3),
        created_by: creature.created_by ?? root.created_by ?? null,
    };

    if (kind === "monster") {
        return {
            ...shared,
            size: root.size ?? 2,
            hostility: Number(creature.hostility ?? 3),
            monster_race_id: root.monster_race_id ?? root.monsterRace?.id ?? null,
            is_boss: Boolean(root.is_boss),
            boss_pa: text(root.boss_pa),
            life_formula: text(root.life_formula),
            auto_update: Boolean(root.auto_update),
        };
    }

    return {
        ...shared,
        size: text(root.size),
        weight: text(root.weight),
        age: text(root.age),
        npc_role: text(root.npc_role),
        story: text(root.story),
        temperament: text(root.temperament),
        breed_id: root.breed_id ?? root.breed?.id ?? null,
        specialization_id: root.specialization_id ?? root.specialization?.id ?? null,
        specialization_style: text(root.specialization_style || entity?.specializationStyle),
    };
}

/**
 * @param {"npc"|"monster"} kind
 * @param {Record<string, unknown>} draft
 * @param {boolean} isAdmin
 * @returns {Record<string, unknown>}
 */
export function creatureSheetIdentityPayload(kind, draft, isAdmin) {
    const payload = {
        name: String(draft.name || "").trim(),
        description: draft.description ?? "",
        level: String(draft.level || "").trim(),
        location: draft.location ?? "",
        life_dice: normalizeClassDie(draft.life_dice) || null,
        redirect_after_update: "stay",
    };

    if (kind === "monster") {
        payload.size = draft.size === "" || draft.size === null ? null : Number(draft.size);
        payload.hostility = draft.hostility === "" || draft.hostility === null ? null : Number(draft.hostility);
        payload.monster_race_id = draft.monster_race_id ? Number(draft.monster_race_id) : null;
        payload.is_boss = Boolean(draft.is_boss);
        payload.boss_pa = draft.is_boss ? String(draft.boss_pa || "") : "";
        payload.life_formula = draft.life_formula ?? "";
        payload.auto_update = Boolean(draft.auto_update);
    } else {
        payload.size = draft.size ?? "";
        payload.weight = draft.weight ?? "";
        payload.age = draft.age ?? "";
        payload.npc_role = draft.npc_role ?? "";
        payload.story = draft.story ?? "";
        payload.temperament = draft.temperament ?? "";
        payload.breed_id = draft.breed_id ? Number(draft.breed_id) : null;
        payload.specialization_id = draft.specialization_id ? Number(draft.specialization_id) : null;
        payload.specialization_style = String(draft.specialization_style || "").trim() || null;
    }

    if (isAdmin) {
        payload.read_level = Number(draft.read_level ?? 0);
        payload.write_level = Number(draft.write_level ?? 3);
        if (draft.created_by) {
            payload.created_by = Number(draft.created_by);
        }
    }

    return payload;
}

export const LIFE_DICE_OPTIONS = Object.freeze([
    { value: "", label: "—" },
    { value: "1d6", label: "d6" },
    { value: "1d8", label: "d8" },
    { value: "1d10", label: "d10" },
    { value: "1d12", label: "d12" },
]);

/**
 * @param {unknown} entityType
 * @returns {boolean}
 */
export function usesCreatureSheetInlineEdit(entityType) {
    const type = String(entityType || "");
    return type === "npcs" || type === "npc" || type === "monsters" || type === "monster";
}
