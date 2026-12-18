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
import SpecializationStyleChip from "@/Pages/Molecules/entity/specialization/SpecializationStyleChip.vue";
import {
    NPC_CAREER_ABILITY_LEVELS,
    NPC_CAREER_LEVELS,
    NPC_CAREER_SPEC_LEVELS,
    asCatalogList,
    emptyCareer,
} from "@/Utils/entity/npcCareer";

const props = defineProps({
    career: { type: Object, default: null },
    progression: { type: Object, default: null },
    creatureLevel: { type: [Number, String], default: 1 },
    languages: { type: Array, default: () => [] },
    traits: { type: Array, default: () => [] },
    spells: { type: Array, default: () => [] },
});

const state = reactive(emptyCareer(props.career));
const openLevel = reactive({ value: clampLevel(props.creatureLevel) });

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
const traitOptions = computed(() => asCatalogList(props.traits));
const spellOptions = computed(() => asCatalogList(props.spells));
const characterTraits = computed(() =>
    traitOptions.value.filter((trait) => trait.available_for_characters !== false),
);

const currentLevel = computed(() => clampLevel(props.creatureLevel));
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
function levelButtonClass(lvl) {
    if (lvl === openLevel.value) return "btn-primary";
    if (lvl === currentLevel.value) return "btn-outline btn-accent";
    return "btn-ghost";
}

/**
 * @param {Array<object>} offers
 * @returns {Array<object>}
 */
function visibleOffers(offers) {
    const list = Array.isArray(offers) ? offers : [];
    if (!styleSlug.value) return list.filter((item) => item.id);
    return list.filter((item) => item.id && (!item.style || item.style === styleSlug.value));
}

const visibleCapabilities = computed(() => visibleOffers(offer.value?.capabilities).filter((item) => !item.imposed));
const imposedCapabilities = computed(() => (offer.value?.capabilities || []).filter((item) => item.imposed && item.id));
const visibleAptitudes = computed(() => visibleOffers(offer.value?.aptitudes));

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
    const known = allSkills.value.filter((skill) => pool.size === 0 || pool.has(skill.column));
    return known;
});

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
    item.style = slug;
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

function removeAddition(index) {
    const item = ensure(level.value);
    item.additions = (item.additions || []).filter((_, i) => i !== index);
}

/**
 * Payload enregistré avec le formulaire.
 *
 * @returns {object}
 */
/**
 * @param {string} column
 * @returns {string}
 */
function skillLabel(column) {
    return allSkills.value.find((skill) => skill.column === column)?.label || column;
}

function payload() {
    return { levels: structuredClone(state.levels) };
}

defineExpose({ payload });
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
        </div>

        <div class="flex flex-wrap gap-1" role="tablist" aria-label="Niveaux de la carrière">
            <button
                v-for="lvl in NPC_CAREER_LEVELS"
                :key="lvl"
                type="button"
                class="btn btn-xs min-w-8"
                :class="levelButtonClass(lvl)"
                :aria-selected="lvl === openLevel.value"
                @click="openLevel.value = lvl"
            >
                {{ lvl }}
            </button>
        </div>

        <section class="space-y-3 rounded-box border border-base-300 p-3">
            <h3 class="text-xs font-semibold uppercase tracking-wide text-primary-300">
                Niveau {{ level }}
            </h3>

            <div v-if="spellSlots.length" class="space-y-2">
                <p class="text-xs font-semibold text-base-content/70">Sorts de classe</p>
                <div v-for="slot in spellSlots" :key="`${slot.character_level}-${slot.slot_index}`" class="flex flex-wrap items-center gap-2">
                    <span class="text-xs text-base-content/60">Emplacement {{ slot.slot_index }}</span>
                    <select
                        class="select select-bordered select-xs max-w-xs"
                        :value="spellValue(slot.slot_index)"
                        @change="setSpell(slot.slot_index, $event.target.value)"
                    >
                        <option value="">— vide —</option>
                        <option v-for="spell in slot.spells" :key="spell.id" :value="String(spell.id)">
                            {{ spell.name }}
                        </option>
                    </select>
                </div>
            </div>

            <div v-if="level === 1 && classMenu" class="space-y-2">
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

            <template v-if="offer && NPC_CAREER_SPEC_LEVELS.includes(level)">
                <p class="text-xs text-base-content/60">{{ offer.prose }}</p>
                <div v-if="level === 3 && specMenu?.styles?.length" class="flex flex-wrap gap-2">
                    <button type="button" class="btn btn-xs btn-ghost" @click="setStyle('')">Sans style</button>
                    <button
                        v-for="style in specMenu.styles"
                        :key="style.slug"
                        type="button"
                        class="btn btn-xs btn-ghost px-1"
                        @click="setStyle(style.slug)"
                    >
                        <SpecializationStyleChip :style-key="style.slug" :label="style.name" size="xs" appearance="badge" />
                    </button>
                </div>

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
                        Capacités ({{ (row.capabilities || []).length }} / {{ Math.max(0, (offer.capacity_pick || 0) - imposedCapabilities.length) }})
                    </p>
                    <label v-for="capability in visibleCapabilities" :key="capability.id" class="flex items-center gap-2 text-sm">
                        <input type="checkbox" class="checkbox checkbox-xs" :checked="hasId('capabilities', capability.id)" @change="toggleId('capabilities', capability.id)" />
                        {{ capability.name }}
                        <span v-if="capability.style" class="text-xs text-base-content/50">{{ capability.style }}</span>
                    </label>
                </div>

                <div v-if="visibleAptitudes.length" class="space-y-1">
                    <p class="text-xs font-semibold text-base-content/70">Aptitudes ({{ (row.aptitudes || []).length }} / {{ offer.aptitude_pick || 0 }})</p>
                    <label v-for="aptitude in visibleAptitudes" :key="aptitude.id" class="flex items-center gap-2 text-sm">
                        <input type="checkbox" class="checkbox checkbox-xs" :checked="hasId('aptitudes', aptitude.id)" @change="toggleId('aptitudes', aptitude.id)" />
                        {{ aptitude.name }}
                    </label>
                </div>

                <div v-if="languageOptions.length" class="space-y-1">
                    <p class="text-xs font-semibold text-base-content/70">Langues (1 point)</p>
                    <label v-for="language in languageOptions" :key="language.id" class="mr-3 inline-flex items-center gap-1 text-sm">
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
            </template>

            <div class="space-y-2 border-t border-base-300 pt-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-warning">Ajustements</p>
                <div class="flex flex-wrap gap-2">
                    <label v-for="ability in abilities" :key="`stat-${ability.column}`" class="flex items-center gap-1 text-xs">
                        {{ ability.label }}
                        <select
                            class="select select-bordered select-xs"
                            :value="row.stats?.[ability.column]?.mode || ''"
                            @change="setStat(ability.column, $event.target.value, row.stats?.[ability.column]?.value || 0)"
                        >
                            <option value="">—</option>
                            <option value="bonus">Bonus</option>
                            <option value="forced">Total forcé</option>
                        </select>
                        <input
                            v-if="row.stats?.[ability.column]"
                            type="number"
                            class="input input-bordered input-xs w-16"
                            :value="row.stats[ability.column].value"
                            @change="setStat(ability.column, row.stats[ability.column].mode, $event.target.value)"
                        />
                    </label>
                </div>

                <div v-for="(addition, index) in row.additions || []" :key="index" class="flex flex-wrap items-center gap-2">
                    <select
                        class="select select-bordered select-xs"
                        :value="addition.type"
                        @change="addition.type = $event.target.value"
                    >
                        <option value="language">Langue</option>
                        <option value="spell">Sort</option>
                        <option value="creature_spell">Sort de créature</option>
                        <option value="capability">Capacité</option>
                        <option value="aptitude">Aptitude</option>
                        <option value="trait">Trait</option>
                        <option value="skill">Maîtrise</option>
                        <option value="expertise">Expertise</option>
                        <option value="tool">Outil</option>
                        <option value="job">Métier</option>
                    </select>
                    <select
                        v-if="addition.type === 'language'"
                        class="select select-bordered select-xs max-w-xs"
                        :value="addition.id || ''"
                        @change="addition.id = Number($event.target.value)"
                    >
                        <option value="">Langue</option>
                        <option v-for="language in languageOptions" :key="language.id" :value="language.id">{{ language.name }}</option>
                    </select>
                    <select
                        v-else-if="addition.type === 'spell' || addition.type === 'creature_spell'"
                        class="select select-bordered select-xs max-w-xs"
                        :value="addition.spell_id || ''"
                        @change="addition.spell_id = Number($event.target.value)"
                    >
                        <option value="">Sort</option>
                        <option v-for="spell in spellOptions" :key="spell.id" :value="spell.id">{{ spell.name }}</option>
                    </select>
                    <select
                        v-else-if="addition.type === 'trait'"
                        class="select select-bordered select-xs max-w-xs"
                        :value="addition.id || ''"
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
                    <input
                        v-else-if="addition.type === 'tool' || addition.type === 'job'"
                        type="text"
                        class="input input-bordered input-xs max-w-xs"
                        :value="addition.label || ''"
                        placeholder="Libellé"
                        @input="addition.label = $event.target.value"
                    />
                    <input
                        v-else
                        type="number"
                        class="input input-bordered input-xs w-24"
                        :value="addition.id || ''"
                        placeholder="Id"
                        @input="addition.id = Number($event.target.value)"
                    />
                    <button type="button" class="btn btn-xs btn-ghost" @click="removeAddition(index)">Retirer</button>
                </div>
                <button type="button" class="btn btn-xs btn-outline" @click="addAddition">Ajouter hors menu</button>
            </div>
        </section>
    </div>
</template>
