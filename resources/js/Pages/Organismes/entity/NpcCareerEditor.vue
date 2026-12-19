<script setup>
/**
 * Édition de la carrière d’un PNJ : un niveau à la fois, choix dans les clous puis ajustements.
 *
 * @description
 * Le rail montre les niveaux 1 à 20. Le niveau ouvert propose les menus de classe et de
 * spécialisation, puis le sac (ajouts, retraits, écart de score). Le payload part avec
 * l’enregistrement du formulaire parent.
 */
import { computed, reactive, watch } from "vue";
import Tooltip from "@/Pages/Atoms/feedback/Tooltip.vue";
import LevelBadge from "@/Pages/Molecules/data-display/LevelBadge.vue";
import SpecializationStyleChip from "@/Pages/Molecules/entity/specialization/SpecializationStyleChip.vue";
import NpcStylePicker from "@/Pages/Molecules/entity/npc/NpcStylePicker.vue";
import { specializationSlugFromName } from "@/Utils/entity/specializationStyles";
import {
    NPC_CAREER_ABILITY_LEVELS,
    NPC_CAREER_LEVELS,
    NPC_CAREER_SPEC_LEVELS,
    asCatalogList,
    emptyCareer,
    offerMatchesStyle,
    pruneCareerLevelsForStyle,
} from "@/Utils/entity/npcCareer";

const props = defineProps({
    career: { type: Object, default: null },
    progression: { type: Object, default: null },
    creatureLevel: { type: [Number, String], default: 1 },
    /** Plus haut niveau décrit par le champ niveau (5, 1|7 → 7). Au-dessus : grisé, toujours éditable. */
    maxDescribedLevel: { type: [Number, String], default: null },
    languages: { type: Array, default: () => [] },
    traits: { type: Array, default: () => [] },
    spells: { type: Array, default: () => [] },
    capabilities: { type: Array, default: () => [] },
    aptitudes: { type: Array, default: () => [] },
});

const state = reactive(emptyCareer(props.career));
const openLevel = reactive({ value: clampLevel(props.creatureLevel) });
const jobDraft = reactive({ value: "" });

watch(
    () => props.career,
    (next) => {
        const fresh = emptyCareer(next);
        state.levels = fresh.levels;
    },
);

const progression = computed(() => props.progression || {});
const classMenu = computed(() => progression.value.class || null);
const specMenu = computed(() => progression.value.specialization || null);
const abilities = computed(() => progression.value.abilities || []);
const allSkills = computed(() => progression.value.skills || []);
const languageOptions = computed(() => asCatalogList(props.languages));
const languageChoices = computed(() => {
    const slots = Array.isArray(offer.value?.language_slots) ? offer.value.language_slots : [];
    if (!slots.length) return languageOptions.value.filter((language) => language.name !== "Commun");
    const names = new Set();
    let restricted = false;
    for (const slot of slots) {
        if (Array.isArray(slot.names) && slot.names.length) {
            restricted = true;
            slot.names.forEach((name) => names.add(String(name).toLowerCase()));
        }
        if (slot.restriction) restricted = true;
    }
    if (!restricted) {
        return languageOptions.value.filter((language) => language.name !== "Commun");
    }
    return languageOptions.value.filter((language) => {
        if (language.name === "Commun") return false;
        if (names.size && names.has(String(language.name).toLowerCase())) return true;
        return names.size === 0;
    });
});
const traitOptions = computed(() => asCatalogList(props.traits));
const spellOptions = computed(() => asCatalogList(props.spells));
const capabilityOptions = computed(() => asCatalogList(props.capabilities));
const aptitudeOptions = computed(() => asCatalogList(props.aptitudes));
const catalogTruncated = computed(() =>
    spellOptions.value.length >= 400
    || capabilityOptions.value.length >= 400
    || aptitudeOptions.value.length >= 400
    || languageOptions.value.length >= 500
    || traitOptions.value.length >= 500,
);
const characterTraits = computed(() =>
    traitOptions.value.filter((trait) => trait.available_for_characters !== false),
);

const describedMax = computed(() => {
    if (props.maxDescribedLevel == null || props.maxDescribedLevel === "") {
        return clampLevel(props.creatureLevel);
    }
    return clampLevel(props.maxDescribedLevel);
});
const currentLevel = computed(() => describedMax.value);
const level = computed(() => openLevel.value);
const row = computed(() => state.levels[String(level.value)] || {});
const offer = computed(() => specMenu.value?.levels?.[level.value] || specMenu.value?.levels?.[String(level.value)] || null);
const styleSlug = computed(() => state.levels["3"]?.style || "");

const spellSlots = computed(() =>
    (classMenu.value?.spell_slots || []).filter((slot) => Number(slot.character_level) === level.value),
);

const adjusted = computed(() =>
    NPC_CAREER_LEVELS.some((lvl) => {
        const item = state.levels[String(lvl)];
        if (!item) return false;
        return (item.removals || []).length > 0 || (item.additions || []).length > 0 || Object.keys(item.stats || {}).length > 0;
    }),
);

/**
 * @param {unknown} value
 * @returns {number}
 */
function clampLevel(value) {
    const n = Number(value);
    if (!Number.isFinite(n)) return 1;
    return Math.min(20, Math.max(1, Math.round(n)));
}

/**
 * @param {number} lvl
 * @returns {object}
 */
function ensure(lvl) {
    const key = String(lvl);
    if (!state.levels[key]) state.levels[key] = {};
    return state.levels[key];
}

/**
 * @param {number} lvl
 * @returns {string}
 */
function levelWrapClass(lvl) {
    if (lvl > describedMax.value) return "opacity-40";
    if (lvl === openLevel.value) return "ring-2 ring-primary rounded-full";
    return "";
}

/**
 * @param {Array<object>} offers
 * @returns {Array<object>}
 */
function visibleOffers(offers) {
    const list = Array.isArray(offers) ? offers : [];
    return list.filter((item) => item.id && offerMatchesStyle(item, styleSlug.value));
}

const visibleCapabilities = computed(() => visibleOffers(offer.value?.capabilities).filter((item) => !item.imposed));
const imposedCapabilities = computed(() => visibleOffers(offer.value?.capabilities).filter((item) => item.imposed));
const visibleAptitudes = computed(() => visibleOffers(offer.value?.aptitudes));
const specializationSlug = computed(() => specializationSlugFromName(specMenu.value?.name));

const masteredSkills = computed(() => {
    const columns = [];
    for (const lvl of NPC_CAREER_LEVELS) {
        if (lvl > level.value) break;
        for (const column of state.levels[String(lvl)]?.skills || []) columns.push(column);
    }
    return [...new Set(columns)];
});

const skillChoices = computed(() => {
    const pool = new Set([...(offer.value?.skills || [])]);
    const byStyle = offer.value?.style_skills || {};
    if (styleSlug.value && Array.isArray(byStyle[styleSlug.value])) {
        byStyle[styleSlug.value].forEach((column) => pool.add(column));
    } else {
        Object.values(byStyle).forEach((columns) => {
            if (Array.isArray(columns)) columns.forEach((column) => pool.add(column));
        });
    }
    return allSkills.value.filter((skill) => pool.size === 0 || pool.has(skill.column));
});

/**
 * @param {string} kind
 * @returns {string[]}
 */
function labelPool(kind) {
    const base = [...(offer.value?.[kind] || [])];
    const byStyle = offer.value?.[`style_${kind}`] || {};
    if (styleSlug.value && Array.isArray(byStyle[styleSlug.value])) {
        byStyle[styleSlug.value].forEach((label) => base.push(label));
    } else {
        Object.values(byStyle).forEach((labels) => {
            if (Array.isArray(labels)) labels.forEach((label) => base.push(label));
        });
    }
    return [...new Set(base.filter(Boolean))];
}

const toolChoices = computed(() => labelPool("tools"));
const instrumentChoices = computed(() => labelPool("instruments"));
const gameChoices = computed(() => labelPool("games"));
const jobChoices = computed(() => labelPool("jobs"));

/**
 * @param {string} listName
 * @param {number} id
 * @returns {boolean}
 */
function hasId(listName, id) {
    return (row.value[listName] || []).map(Number).includes(Number(id));
}

/**
 * @param {string} listName
 * @param {number} id
 */
function toggleId(listName, id) {
    const item = ensure(level.value);
    const current = new Set((item[listName] || []).map(Number));
    if (current.has(Number(id))) current.delete(Number(id));
    else current.add(Number(id));
    item[listName] = [...current];
}

/**
 * @param {string} listName
 * @param {string} column
 */
function toggleColumn(listName, column) {
    const item = ensure(level.value);
    const current = new Set(item[listName] || []);
    if (current.has(column)) current.delete(column);
    else current.add(column);
    item[listName] = [...current];
}

/**
 * @param {string} listName
 * @param {string} label
 */
function toggleLabel(listName, label) {
    toggleColumn(listName, label);
}

function addJobDraft() {
    const label = String(jobDraft.value || "").trim();
    if (!label) return;
    const item = ensure(level.value);
    const current = new Set(item.jobs || []);
    current.add(label);
    item.jobs = [...current];
    jobDraft.value = "";
}

/**
 * @param {number} slot
 * @param {string|number} spellId
 */
function setSpell(slot, spellId) {
    const item = ensure(level.value);
    const spells = (item.spells || []).filter((spell) => Number(spell.slot) !== Number(slot));
    const id = Number(spellId);
    if (id > 0) spells.push({ slot: Number(slot), spell_id: id });
    item.spells = spells;
}

/**
 * @param {number} slot
 * @returns {string}
 */
function spellValue(slot) {
    const found = (row.value.spells || []).find((spell) => Number(spell.slot) === Number(slot));
    return found ? String(found.spell_id) : "";
}

function setStyle(slug) {
    const item = ensure(3);
    const next = String(slug || "").trim();
    if (next) item.style = next;
    else delete item.style;
    if (next) pruneCareerLevelsForStyle(state.levels, specMenu.value, next);
}

function setScore(column, raw) {
    const item = ensure(1);
    if (!item.scores) {
        item.scores = { strong: 8, intel: 8, agi: 8, chance: 8, sagesse: 8, vitality: 8 };
    }
    item.scores[column] = Number(raw);
}

function setAbilityMode(mode) {
    const item = ensure(level.value);
    if (mode === "") {
        delete item.ability;
        return;
    }
    if (mode === "trait") {
        item.ability = { mode: "trait", trait_id: item.ability?.trait_id || null };
        return;
    }
    item.ability = { mode: "points", grants: item.ability?.grants || {} };
}

function setGrant(column, raw) {
    const item = ensure(level.value);
    if (!item.ability || item.ability.mode !== "points") {
        item.ability = { mode: "points", grants: {} };
    }
    const amount = Number(raw);
    if (!amount) delete item.ability.grants[column];
    else item.ability.grants[column] = amount;
}

function setStat(column, mode, raw) {
    const item = ensure(level.value);
    if (!item.stats) item.stats = {};
    if (mode === "") {
        delete item.stats[column];
        return;
    }
    item.stats[column] = { mode, value: Number(raw) || 0 };
}

function toggleRemoval(removal) {
    const item = ensure(level.value);
    const list = item.removals || [];
    const index = list.findIndex((entry) => JSON.stringify(entry) === JSON.stringify(removal));
    if (index >= 0) list.splice(index, 1);
    else list.push(removal);
    item.removals = [...list];
}

function removalOn(removal) {
    return (row.value.removals || []).some((entry) => JSON.stringify(entry) === JSON.stringify(removal));
}

function addAddition() {
    const item = ensure(level.value);
    item.additions = [...(item.additions || []), { type: "language", id: null, label: "" }];
}

/**
 * Change le type d’un ajout hors menu et vide l’ancienne cible.
 *
 * @param {object} addition
 * @param {string} type
 */
function setAdditionType(addition, type) {
    addition.type = type;
    addition.id = null;
    addition.spell_id = null;
    addition.column = "";
    addition.label = "";
}

function removeAddition(index) {
    const item = ensure(level.value);
    item.additions = (item.additions || []).filter((_, i) => i !== index);
}

/**
 * @param {string} column
 * @returns {string}
 */
function skillLabel(column) {
    return allSkills.value.find((skill) => skill.column === column)?.label || column;
}

function payload() {
    return emptyCareer({ levels: state.levels });
}

function clearClassChoices() {
    for (const key of Object.keys(state.levels)) {
        const item = state.levels[key];
        if (!item) continue;
        delete item.spells;
        delete item.scores;
        delete item.ability;
        item.removals = (item.removals || []).filter(
            (removal) => !["passive", "class_capability"].includes(removal?.type),
        );
    }
}

function clearSpecChoices() {
    for (const key of Object.keys(state.levels)) {
        const item = state.levels[key];
        if (!item) continue;
        for (const field of [
            "style",
            "capabilities",
            "aptitudes",
            "skills",
            "expertises",
            "languages",
            "tools",
            "instruments",
            "games",
            "jobs",
            "saves",
            "trait_id",
        ]) {
            delete item[field];
        }
        item.removals = (item.removals || []).filter(
            (removal) => !["signature", "skill", "save", "capability"].includes(removal?.type),
        );
    }
}

const capabilityQuota = computed(() =>
    Math.max(0, (offer.value?.capacity_pick || 0) - imposedCapabilities.value.length),
);

const remainingPoints = computed(() => {
    if (!offer.value) return null;
    const current = row.value;
    const paidSkills = Math.max(0, (current.skills || []).length - (offer.value.skill_pick || 0));
    let cost =
        paidSkills
        + (current.languages || []).length
        + (current.tools || []).length
        + (current.instruments || []).length
        + (current.games || []).length
        + 2 * (current.jobs || []).length
        + 2 * (current.expertises || []).length;
    if (level.value === 20) {
        cost += 2 * (current.capabilities || []).length;
        cost += 2 * (current.aptitudes || []).length;
        cost += current.trait_id ? 2 : 0;
    }
    return (offer.value.points || 0) - cost;
});

function capabilityLocked(id) {
    return !hasId("capabilities", id) && (row.value.capabilities || []).length >= capabilityQuota.value;
}

defineExpose({ payload, state, styleSlug, setStyle, clearClassChoices, clearSpecChoices });
</script>

<template>
    <div class="space-y-3" data-cy="npc-career-editor">
        <div class="flex flex-wrap items-center gap-2">
            <span class="badge badge-sm" :class="adjusted ? 'badge-warning' : 'badge-success'">
                {{ adjusted ? "Ajusté" : "Légitime" }}
            </span>
            <span class="text-xs text-base-content/60">
                Le niveau {{ currentLevel }} est celui de la fiche. Les niveaux au-dessus restent préparés.
            </span>
            <span v-if="remainingPoints !== null && NPC_CAREER_SPEC_LEVELS.includes(level)" class="text-xs" :class="remainingPoints < 0 ? 'text-error' : 'text-base-content/60'">
                {{ remainingPoints }} point{{ Math.abs(remainingPoints) > 1 ? "s" : "" }} restant{{ Math.abs(remainingPoints) > 1 ? "s" : "" }}
            </span>
        </div>

        <div class="flex flex-wrap gap-1" role="tablist" aria-label="Niveaux de la carrière">
            <button
                v-for="lvl in NPC_CAREER_LEVELS"
                :key="lvl"
                type="button"
                class="rounded-full p-0.5"
                :class="levelWrapClass(lvl)"
                role="tab"
                :aria-selected="lvl === openLevel.value"
                :aria-label="`Niveau ${lvl}`"
                :data-cy="`npc-career-level-${lvl}`"
                @click="openLevel.value = lvl"
            >
                <LevelBadge :level="lvl" size="xs" hide-tooltip />
            </button>
        </div>

        <section class="space-y-3 rounded-box border border-base-300 p-3">
            <h3 class="text-xs font-semibold uppercase tracking-wide text-primary-300">
                Niveau {{ level }}
            </h3>

            <div class="grid gap-3 lg:grid-cols-2">
                <p v-if="!classMenu" class="text-xs text-base-content/60">
                    Choisis une classe pour voir les sorts et les points de ce niveau.
                </p>
                <div v-if="classMenu" class="space-y-2 rounded-box border border-base-300/70 p-2">
                    <p class="text-xs font-semibold text-base-content/70">Classe</p>
                    <div v-if="spellSlots.length" class="space-y-2">
                        <p class="text-xs text-base-content/60">Sorts de classe</p>
                        <div v-for="slot in spellSlots" :key="`${slot.character_level}-${slot.slot_index}`" class="space-y-1">
                            <p class="text-xs text-base-content/60">Emplacement {{ slot.slot_index }}</p>
                            <label class="mr-3 inline-flex items-center gap-1 text-sm">
                                <input
                                    type="radio"
                                    class="radio radio-xs"
                                    :name="`npc-spell-${level}-${slot.slot_index}`"
                                    :checked="spellValue(slot.slot_index) === ''"
                                    @change="setSpell(slot.slot_index, '')"
                                />
                                Vide
                            </label>
                            <label
                                v-for="spell in slot.spells"
                                :key="spell.id"
                                class="mr-3 inline-flex items-center gap-1 text-sm"
                            >
                                <input
                                    type="radio"
                                    class="radio radio-xs"
                                    :name="`npc-spell-${level}-${slot.slot_index}`"
                                    :checked="spellValue(slot.slot_index) === String(spell.id)"
                                    @change="setSpell(slot.slot_index, spell.id)"
                                />
                                {{ spell.name }}
                            </label>
                        </div>
                    </div>

                    <div v-if="level === 1" class="space-y-2">
                        <p class="text-xs font-semibold text-base-content/70">
                            <Tooltip content="10 points, toutes les caractéristiques partent de 8. Une seule peut descendre à 6." placement="top">
                                <span>Répartition des caractéristiques</span>
                            </Tooltip>
                        </p>
                        <div class="flex flex-wrap gap-2">
                            <label v-for="ability in abilities" :key="ability.column" class="flex items-center gap-1 text-xs">
                                {{ ability.label }}
                                <input
                                    type="number"
                                    min="6"
                                    max="14"
                                    class="input input-bordered input-xs w-16"
                                    :value="row.scores?.[ability.column] ?? 8"
                                    @change="setScore(ability.column, $event.target.value)"
                                />
                            </label>
                        </div>
                    </div>

                    <div v-if="NPC_CAREER_ABILITY_LEVELS.includes(level) && level !== 1" class="space-y-2">
                        <p class="text-xs font-semibold text-base-content/70">2 points ou 1 trait</p>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="btn btn-xs" :class="!row.ability ? 'btn-primary' : 'btn-ghost'" @click="setAbilityMode('')">Vide</button>
                            <button type="button" class="btn btn-xs" :class="row.ability?.mode === 'points' ? 'btn-primary' : 'btn-ghost'" @click="setAbilityMode('points')">2 points</button>
                            <button type="button" class="btn btn-xs" :class="row.ability?.mode === 'trait' ? 'btn-primary' : 'btn-ghost'" @click="setAbilityMode('trait')">1 trait</button>
                        </div>
                        <div v-if="row.ability?.mode === 'points'" class="flex flex-wrap gap-2">
                            <label v-for="ability in abilities" :key="`grant-${ability.column}`" class="flex items-center gap-1 text-xs">
                                {{ ability.label }}
                                <input
                                    type="number"
                                    min="0"
                                    max="2"
                                    class="input input-bordered input-xs w-14"
                                    :value="row.ability.grants?.[ability.column] || 0"
                                    @change="setGrant(ability.column, $event.target.value)"
                                />
                            </label>
                        </div>
                        <select
                            v-if="row.ability?.mode === 'trait'"
                            class="select select-bordered select-xs max-w-xs"
                            :value="row.ability.trait_id || ''"
                            @change="ensure(level).ability.trait_id = Number($event.target.value) || null"
                        >
                            <option value="">Choisir un trait de personnage</option>
                            <option v-for="trait in characterTraits" :key="trait.id" :value="trait.id">{{ trait.name }}</option>
                        </select>
                    </div>

                    <div v-if="classMenu?.passive && level === 1" class="flex items-center gap-2 text-sm">
                        <span>{{ classMenu.passive.name }}</span>
                        <label class="flex items-center gap-1 text-xs">
                            <input type="checkbox" class="checkbox checkbox-xs" :checked="removalOn({ type: 'passive' })" @change="toggleRemoval({ type: 'passive' })" />
                            Retirer le passif
                        </label>
                    </div>

                    <div v-for="capability in (classMenu?.capabilities || []).filter((item) => Number(item.level) === level)" :key="capability.id" class="flex items-center gap-2 text-sm">
                        <span>{{ capability.name }}</span>
                        <label class="flex items-center gap-1 text-xs">
                            <input
                                type="checkbox"
                                class="checkbox checkbox-xs"
                                :checked="removalOn({ type: 'class_capability', id: capability.id })"
                                @change="toggleRemoval({ type: 'class_capability', id: capability.id })"
                            />
                            Retirer
                        </label>
                    </div>
                </div>

                <p v-if="!offer && NPC_CAREER_SPEC_LEVELS.includes(level)" class="text-xs text-base-content/60">
                    Choisis une spécialisation pour les menus de ce palier.
                </p>
                <div v-if="offer && NPC_CAREER_SPEC_LEVELS.includes(level)" class="space-y-2 rounded-box border border-base-300/70 p-2">
                    <p class="text-xs font-semibold text-base-content/70">Spécialisation</p>
                    <p class="text-xs text-base-content/60">{{ offer.prose }}</p>
                    <p
                        v-if="specMenu?.styles?.length && !styleSlug"
                        class="text-xs text-warning"
                    >
                        Choisis un style dans le profil pour réduire ces menus.
                    </p>
                    <NpcStylePicker
                        v-if="level === 3 && specMenu?.styles?.length"
                        :styles="specMenu.styles"
                        :model-value="styleSlug"
                        :specialization-slug="specializationSlug"
                        @update:model-value="setStyle"
                    />
                    <p v-else-if="NPC_CAREER_SPEC_LEVELS.includes(level) && specMenu?.styles?.length && styleSlug" class="flex items-center gap-2 text-xs text-base-content/70">
                        Style
                        <SpecializationStyleChip
                            :style-key="styleSlug"
                            :specialization-slug="specializationSlug"
                            size="xs"
                            appearance="badge"
                        />
                    </p>

                    <div v-if="imposedCapabilities.length" class="space-y-1">
                        <p class="text-xs font-semibold text-base-content/70">Signature</p>
                        <label v-for="capability in imposedCapabilities" :key="capability.id" class="flex items-center gap-2 text-sm">
                            {{ capability.name }}
                            <input
                                type="checkbox"
                                class="checkbox checkbox-xs"
                                :checked="removalOn({ type: 'signature' })"
                                @change="toggleRemoval({ type: 'signature' })"
                            />
                            <span class="text-xs">Retirer</span>
                        </label>
                    </div>

                    <div v-if="visibleCapabilities.length" class="space-y-1">
                        <p class="text-xs font-semibold text-base-content/70">
                            <Tooltip :content="`Quota ${Math.max(0, (offer.capacity_pick || 0) - imposedCapabilities.length)}.`" placement="top">
                                <span>Capacités ({{ (row.capabilities || []).length }} / {{ Math.max(0, (offer.capacity_pick || 0) - imposedCapabilities.length) }})</span>
                            </Tooltip>
                        </p>
                        <label v-for="capability in visibleCapabilities" :key="capability.id" class="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                class="checkbox checkbox-xs"
                                :checked="hasId('capabilities', capability.id)"
                                :disabled="capabilityLocked(capability.id)"
                                @change="toggleId('capabilities', capability.id)"
                            />
                            {{ capability.name }}
                        </label>
                    </div>

                    <div v-if="offer.trait_instead" class="space-y-1">
                        <p class="text-xs font-semibold text-base-content/70">Trait de personnage à la place d’une capacité</p>
                        <select
                            class="select select-bordered select-xs max-w-xs"
                            :value="row.trait_id || ''"
                            @change="ensure(level).trait_id = Number($event.target.value) || null"
                        >
                            <option value="">Aucun</option>
                            <option v-for="trait in characterTraits" :key="`spec-trait-${trait.id}`" :value="trait.id">{{ trait.name }}</option>
                        </select>
                    </div>

                    <div v-if="visibleAptitudes.length" class="space-y-1">
                        <p class="text-xs font-semibold text-base-content/70">Aptitudes ({{ (row.aptitudes || []).length }} / {{ offer.aptitude_pick || 0 }})</p>
                        <label v-for="aptitude in visibleAptitudes" :key="aptitude.id" class="flex items-center gap-2 text-sm">
                            <input type="checkbox" class="checkbox checkbox-xs" :checked="hasId('aptitudes', aptitude.id)" @change="toggleId('aptitudes', aptitude.id)" />
                            {{ aptitude.name }}
                        </label>
                    </div>

                    <div v-if="offer.languages_open && languageChoices.length" class="space-y-1">
                        <p class="text-xs font-semibold text-base-content/70">Langues (1 point)</p>
                        <label v-for="language in languageChoices" :key="language.id" class="mr-3 inline-flex items-center gap-1 text-sm">
                            <input type="checkbox" class="checkbox checkbox-xs" :checked="hasId('languages', language.id)" @change="toggleId('languages', language.id)" />
                            {{ language.name }}
                        </label>
                    </div>

                    <div v-if="offer.expertise && masteredSkills.length" class="space-y-1">
                        <p class="text-xs font-semibold text-base-content/70">Expertise (2 points, compétence déjà maîtrisée)</p>
                        <label v-for="column in masteredSkills" :key="`exp-${column}`" class="mr-3 inline-flex items-center gap-1 text-sm">
                            <input type="checkbox" class="checkbox checkbox-xs" :checked="(row.expertises || []).includes(column)" @change="toggleColumn('expertises', column)" />
                            {{ skillLabel(column) }}
                        </label>
                    </div>

                    <div v-if="skillChoices.length" class="space-y-1">
                        <p class="text-xs font-semibold text-base-content/70">
                            <Tooltip :content="`Budget ${offer.points} points. ${offer.skill_pick || 0} compétence(s) offerte(s).`" placement="top">
                                <span>Compétences</span>
                            </Tooltip>
                        </p>
                        <label v-for="skill in skillChoices" :key="skill.column" class="mr-3 inline-flex items-center gap-1 text-sm">
                            <input type="checkbox" class="checkbox checkbox-xs" :checked="(row.skills || []).includes(skill.column)" @change="toggleColumn('skills', skill.column)" />
                            {{ skill.label }}
                        </label>
                    </div>

                    <div v-if="toolChoices.length" class="space-y-1">
                        <p class="text-xs font-semibold text-base-content/70">Outils (1 point)</p>
                        <p v-if="(offer.granted_tools || []).length" class="text-xs text-base-content/50">
                            Offert : {{ offer.granted_tools.join(", ") }}
                        </p>
                        <label v-for="tool in toolChoices" :key="tool" class="mr-3 inline-flex items-center gap-1 text-sm">
                            <input type="checkbox" class="checkbox checkbox-xs" :checked="(row.tools || []).includes(tool)" @change="toggleLabel('tools', tool)" />
                            {{ tool }}
                        </label>
                    </div>

                    <div v-if="instrumentChoices.length" class="space-y-1">
                        <p class="text-xs font-semibold text-base-content/70">Instruments (1 point)</p>
                        <label v-for="instrument in instrumentChoices" :key="instrument" class="mr-3 inline-flex items-center gap-1 text-sm">
                            <input type="checkbox" class="checkbox checkbox-xs" :checked="(row.instruments || []).includes(instrument)" @change="toggleLabel('instruments', instrument)" />
                            {{ instrument }}
                        </label>
                    </div>

                    <div v-if="gameChoices.length" class="space-y-1">
                        <p class="text-xs font-semibold text-base-content/70">Jeux (1 point)</p>
                        <label v-for="game in gameChoices" :key="game" class="mr-3 inline-flex items-center gap-1 text-sm">
                            <input type="checkbox" class="checkbox checkbox-xs" :checked="(row.games || []).includes(game)" @change="toggleLabel('games', game)" />
                            {{ game }}
                        </label>
                    </div>

                    <div v-if="jobChoices.length || offer.jobs_open" class="space-y-1">
                        <p class="text-xs font-semibold text-base-content/70">Métiers (2 points)</p>
                        <label v-for="job in jobChoices" :key="job" class="mr-3 inline-flex items-center gap-1 text-sm">
                            <input type="checkbox" class="checkbox checkbox-xs" :checked="(row.jobs || []).includes(job)" @change="toggleLabel('jobs', job)" />
                            {{ job }}
                        </label>
                        <div v-if="offer.jobs_open && !jobChoices.length" class="flex flex-wrap gap-2">
                            <input v-model="jobDraft.value" type="text" class="input input-bordered input-xs max-w-xs" placeholder="Métier" aria-label="Métier" />
                            <button type="button" class="btn btn-xs" @click="addJobDraft">Ajouter</button>
                            <span v-for="job in row.jobs || []" :key="job" class="badge badge-sm">{{ job }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="space-y-2 border-t border-base-300 pt-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-warning">Ajustements</p>
                <p class="text-xs text-base-content/60">Bonus, malus ou total forcé de ce niveau. Ils restent ensuite.</p>
                <p v-if="catalogTruncated" class="text-xs text-base-content/50">
                    Les listes du sac sont limitées aux premiers noms du catalogue. Un identifiant connu reste acceptable à l’enregistrement.
                </p>
                <div class="flex flex-wrap gap-2">
                    <label v-for="ability in abilities" :key="`stat-${ability.column}`" class="flex items-center gap-1 text-xs">
                        {{ ability.label }}
                        <select
                            class="select select-bordered select-xs"
                            :value="row.stats?.[ability.column]?.mode || ''"
                            @change="setStat(ability.column, $event.target.value, row.stats?.[ability.column]?.value || 0)"
                        >
                            <option value="">—</option>
                            <option value="bonus">Bonus / malus</option>
                            <option value="forced">Total forcé</option>
                        </select>
                        <input
                            v-if="row.stats?.[ability.column]"
                            type="number"
                            class="input input-bordered input-xs w-16"
                            :min="row.stats[ability.column].mode === 'forced' ? 1 : -10"
                            :max="row.stats[ability.column].mode === 'forced' ? 30 : 10"
                            :value="row.stats[ability.column].value"
                            @change="setStat(ability.column, row.stats[ability.column].mode, $event.target.value)"
                        />
                    </label>
                </div>

                <div v-for="(addition, index) in row.additions || []" :key="index" class="flex flex-wrap items-center gap-2">
                    <select
                        class="select select-bordered select-xs"
                        :value="addition.type"
                        aria-label="Type d’ajustement"
                        @change="setAdditionType(addition, $event.target.value)"
                    >
                        <option value="language">Langue</option>
                        <option value="spell">Sort</option>
                        <option value="creature_spell">Sort de créature</option>
                        <option value="capability">Capacité</option>
                        <option value="aptitude">Aptitude</option>
                        <option value="trait">Trait</option>
                        <option value="skill">Maîtrise</option>
                        <option value="expertise">Expertise</option>
                        <option value="save">Sauvegarde</option>
                        <option value="tool">Outil</option>
                        <option value="instrument">Instrument</option>
                        <option value="game">Jeu</option>
                        <option value="job">Métier</option>
                    </select>
                    <select
                        v-if="addition.type === 'language'"
                        class="select select-bordered select-xs max-w-xs"
                        :value="addition.id || ''"
                        aria-label="Langue ajoutée"
                        @change="addition.id = Number($event.target.value)"
                    >
                        <option value="">Langue</option>
                        <option v-for="language in languageOptions" :key="language.id" :value="language.id">{{ language.name }}</option>
                    </select>
                    <select
                        v-else-if="addition.type === 'spell' || addition.type === 'creature_spell'"
                        class="select select-bordered select-xs max-w-xs"
                        :value="addition.spell_id || ''"
                        aria-label="Sort ajouté"
                        @change="addition.spell_id = Number($event.target.value)"
                    >
                        <option value="">Sort</option>
                        <option v-for="spell in spellOptions" :key="spell.id" :value="spell.id">{{ spell.name }}</option>
                    </select>
                    <select
                        v-else-if="addition.type === 'capability'"
                        class="select select-bordered select-xs max-w-xs"
                        :value="addition.id || ''"
                        aria-label="Capacité ajoutée"
                        @change="addition.id = Number($event.target.value)"
                    >
                        <option value="">Capacité</option>
                        <option v-for="capability in capabilityOptions" :key="capability.id" :value="capability.id">{{ capability.name }}</option>
                    </select>
                    <select
                        v-else-if="addition.type === 'aptitude'"
                        class="select select-bordered select-xs max-w-xs"
                        :value="addition.id || ''"
                        aria-label="Aptitude ajoutée"
                        @change="addition.id = Number($event.target.value)"
                    >
                        <option value="">Aptitude</option>
                        <option v-for="aptitude in aptitudeOptions" :key="aptitude.id" :value="aptitude.id">{{ aptitude.name }}</option>
                    </select>
                    <select
                        v-else-if="addition.type === 'trait'"
                        class="select select-bordered select-xs max-w-xs"
                        :value="addition.id || ''"
                        aria-label="Trait ajouté"
                        @change="addition.id = Number($event.target.value)"
                    >
                        <option value="">Trait</option>
                        <option v-for="trait in traitOptions" :key="trait.id" :value="trait.id">{{ trait.name }}</option>
                    </select>
                    <select
                        v-else-if="addition.type === 'skill' || addition.type === 'expertise'"
                        class="select select-bordered select-xs max-w-xs"
                        :value="addition.column || ''"
                        @change="addition.column = $event.target.value"
                    >
                        <option value="">Compétence</option>
                        <option v-for="skill in allSkills" :key="skill.column" :value="skill.column">{{ skill.label }}</option>
                    </select>
                    <select
                        v-else-if="addition.type === 'save'"
                        class="select select-bordered select-xs max-w-xs"
                        :value="addition.column || ''"
                        @change="addition.column = $event.target.value"
                    >
                        <option value="">Sauvegarde</option>
                        <option value="save_strength_mastery">Force</option>
                        <option value="save_intelligence_mastery">Intelligence</option>
                        <option value="save_agility_mastery">Agilité</option>
                        <option value="save_chance_mastery">Chance</option>
                        <option value="save_wisdom_mastery">Sagesse</option>
                        <option value="save_vitality_mastery">Vitalité</option>
                    </select>
                    <input
                        v-else
                        type="text"
                        class="input input-bordered input-xs max-w-xs"
                        :value="addition.label || ''"
                        placeholder="Libellé"
                        @input="addition.label = $event.target.value"
                    />
                    <button type="button" class="btn btn-xs btn-ghost" @click="removeAddition(index)">Retirer</button>
                </div>
                <button type="button" class="btn btn-xs btn-outline" @click="addAddition">Ajouter hors menu</button>
            </div>
        </section>
    </div>
</template>
