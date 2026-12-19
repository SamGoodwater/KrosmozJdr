<script setup>
/**
 * CreatureSkillBoard — Compétences condensées par caractéristique.
 *
 * @description
 * Titre de section, légende maîtrise / expertise à l’opposé.
 * Titre coloré avec icône, puis chaque compétence : bonus, jeton
 * (demi-lune maîtrise, disque expertise) et valeur passive entre parenthèses.
 * Sur grand format les groupes restent en colonne ; ils passent à la ligne
 * sur les petits écrans. Le survol ouvre le détail de calcul.
 *
 * @props {Array<{ title: string, characteristics: Array }>} groups
 * @props {Object|null} runtime
 * @props {number|string|null} levelEffective
 * @props {boolean} [showFormulas]
 */
import { computed } from "vue";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import MasteryToken from "@/Pages/Atoms/data-display/MasteryToken.vue";
import CharacteristicHover from "@/Pages/Molecules/data-display/CharacteristicHover.vue";
import {
    creatureCharacteristicDef,
    creatureFormulaItem,
    creatureFormulaViewModel,
    creatureMasteryTier,
    creatureStatTotal,
    skillMasteryProfileKey,
    skillPassiveKey,
} from "@/Utils/entity/creatureSheetStats";
import { getCharacteristicColorStyle } from "@/Composables/entity/useCharacteristicDisplay";
import { formatCreatureSkillDisplay } from "@/Utils/Entity/buildCreatureCompetenceGroups";
import { CREATURE_ABILITY_STAT_DEFS } from "@/Utils/Entity/creatureCharacteristicGroups.manifest";

const props = defineProps({
    groups: { type: Array, default: () => [] },
    runtime: { type: Object, default: null },
    levelEffective: { type: [Number, String], default: null },
    showFormulas: { type: Boolean, default: false },
});

const TITLE_TO_STAT = Object.freeze({
    Force: "strong",
    Agilité: "agi",
    Intelligence: "intel",
    Sagesse: "sagesse",
    Chance: "chance",
});

const list = computed(() => (Array.isArray(props.groups) ? props.groups : []));

/**
 * @param {string} title
 * @returns {Object}
 */
function headerModel(title) {
    const stat = TITLE_TO_STAT[title];
    const defRow = CREATURE_ABILITY_STAT_DEFS.find((row) => row.stat === stat);
    const def = creatureCharacteristicDef(defRow?.stat || stat || title);
    return creatureFormulaViewModel(
        {
            type: "formula",
            def: { ...def, key: def.key || stat || title, hide_when_empty: false },
            value: "",
            formulaResolved: "",
            formulaRaw: "",
        },
        {
            runtime: props.runtime,
            levelEffective: props.levelEffective,
            showFormulas: props.showFormulas,
        },
    );
}

/**
 * @param {Object} item
 * @returns {Object}
 */
function skillModel(item) {
    return creatureFormulaViewModel(item, {
        runtime: props.runtime,
        levelEffective: props.levelEffective,
        showFormulas: props.showFormulas,
    });
}

/**
 * Palier 0 / 1 / 2 : profil runtime, sinon tag M/E déjà posé sur l’item.
 *
 * @param {Object} item
 * @returns {0|1|2}
 */
function skillTier(item) {
    const profileKey = skillMasteryProfileKey(item.def?.key);
    if (props.runtime && profileKey) {
        return creatureMasteryTier(props.runtime, props.levelEffective, profileKey);
    }
    if (item.skillTag === "E") return 2;
    if (item.skillTag === "M") return 1;
    return 0;
}

/**
 * @param {Object} item
 * @returns {string}
 */
function skillBonus(item) {
    const model = skillModel(item);
    const total = model.total ?? model.rawValue;
    const n = Number(total);
    return formatCreatureSkillDisplay(Number.isFinite(n) ? n : null, "");
}

/**
 * @param {Object} item
 * @returns {Object}
 */
function passiveModel(item) {
    const key = skillPassiveKey(item.def?.key);
    const total = key ? creatureStatTotal(props.runtime, props.levelEffective, key) : null;
    return creatureFormulaViewModel(creatureFormulaItem(key || "skill_passive", total), {
        runtime: props.runtime,
        levelEffective: props.levelEffective,
        showFormulas: props.showFormulas,
    });
}

/**
 * @param {Object} item
 * @returns {string}
 */
function passiveText(item) {
    const key = skillPassiveKey(item.def?.key);
    if (!key) return "";
    const total = creatureStatTotal(props.runtime, props.levelEffective, key);
    if (total == null) return "";
    return `(${total})`;
}
</script>

<template>
    <div class="creature-skill-board flex flex-col gap-1.5">
        <div class="flex items-center justify-between gap-2">
            <h3 class="text-xs font-semibold uppercase tracking-wide text-primary-300">
                Compétences
            </h3>
            <div class="flex items-center gap-2 text-[0.65rem] text-base-content/70">
                <span class="inline-flex items-center gap-1">
                    <MasteryToken kind="mastery" />
                    Maîtrise
                </span>
                <span class="inline-flex items-center gap-1">
                    <MasteryToken kind="expertise" />
                    Expertise
                </span>
            </div>
        </div>
        <div class="flex flex-wrap items-start gap-x-3 gap-y-2">
            <section
                v-for="group in list"
                :key="group.title"
                class="min-w-36"
            >
                <header class="mb-0.5 flex items-center gap-1">
                    <Icon
                        v-if="headerModel(group.title).icon"
                        :source="headerModel(group.title).icon"
                        alt=""
                        size="xs"
                    />
                    <h4
                        class="text-xs font-semibold"
                        :style="getCharacteristicColorStyle(headerModel(group.title).color) || undefined"
                    >{{ group.title }}</h4>
                </header>
                <ul>
                    <li v-for="item in group.characteristics" :key="item.def?.key || item.skillName">
                        <CharacteristicHover :view-model="skillModel(item)" class="flex w-full">
                            <span class="flex w-full items-center justify-between gap-2 text-xs leading-tight">
                                <span class="flex min-w-0 items-center gap-1">
                                    <Icon
                                        v-if="skillModel(item).icon"
                                        :source="skillModel(item).icon"
                                        alt=""
                                        size="xs"
                                    />
                                    <span class="truncate">{{ item.skillName }}</span>
                                </span>
                                <span class="flex shrink-0 items-center gap-1">
                                    <span
                                        class="font-semibold tabular-nums"
                                        :style="getCharacteristicColorStyle(skillModel(item).color) || undefined"
                                    >{{ skillBonus(item) }}</span>
                                    <MasteryToken
                                        v-if="skillTier(item) === 1"
                                        kind="mastery"
                                    />
                                    <MasteryToken
                                        v-else-if="skillTier(item) === 2"
                                        kind="expertise"
                                    />
                                    <CharacteristicHover
                                        v-if="passiveText(item)"
                                        :view-model="passiveModel(item)"
                                    >
                                        <span class="tabular-nums text-base-content/70">{{ passiveText(item) }}</span>
                                    </CharacteristicHover>
                                </span>
                            </span>
                        </CharacteristicHover>
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>
