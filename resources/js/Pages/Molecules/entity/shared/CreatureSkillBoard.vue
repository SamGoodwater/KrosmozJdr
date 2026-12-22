<script setup>
/**
 * CreatureSkillBoard — Compétences condensées par caractéristique.
 *
 * @description
 * Titre de section, légende à l’opposé.
 * Titre coloré avec icône, puis chaque compétence : jeton à la place
 * de l’icône (cercle noir, demi-lune blanche, disque blanc), bonus
 * et valeur passive entre parenthèses.
 * Dès `xl`, les groupes restent en une colonne, à droite des caractéristiques.
 * En dessous, les groupes passent à la ligne et peuvent être côte à côte.
 * Le survol ouvre le détail de calcul.
 * Un PNJ éditable a « Choix de carrière » pour les maîtrises et expertises.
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
import { injectCreatureSheetEdit } from "@/Composables/entity/creatureSheetEditContext";
import { sheetEditColumn } from "@/Utils/entity/creatureSheetEdit";
import CreatureSheetEditButton from "@/Pages/Atoms/action/CreatureSheetEditButton.vue";
import { useSheetPlayRoll } from "@/Composables/entity/useSheetPlayRoll";

const props = defineProps({
    groups: { type: Array, default: () => [] },
    runtime: { type: Object, default: null },
    levelEffective: { type: [Number, String], default: null },
    showFormulas: { type: Boolean, default: false },
});

const sheetEdit = injectCreatureSheetEdit();
const { onPlayRollDblClick } = useSheetPlayRoll();
const showCareer = computed(() => Boolean(sheetEdit?.canEdit?.value) && sheetEdit?.kind?.value === "npc");

/**
 * @param {MouseEvent} event
 * @param {Object} item
 */
function onEdit(event, item) {
    if (!sheetEdit?.canEdit?.value) return;
    const column = sheetEditColumn(item?.def?.key, item?.dbColumn);
    if (!column) return;
    event.preventDefault();
    sheetEdit.openColumn(column);
}

/**
 * @param {Object} item
 */
function openEdit(item) {
    if (!sheetEdit?.canEdit?.value) return;
    const column = sheetEditColumn(item?.def?.key, item?.dbColumn);
    if (!column) return;
    sheetEdit.openColumn(column);
}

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
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-xs font-semibold uppercase tracking-wide text-primary-300">
                Compétences
            </h3>
            <div class="flex flex-wrap items-center gap-2 text-[0.65rem] text-base-content/70">
                <span class="inline-flex items-center gap-1">
                    <MasteryToken kind="none" tone="sheet" />
                    Aucune
                </span>
                <span class="inline-flex items-center gap-1">
                    <MasteryToken kind="mastery" tone="sheet" />
                    Maîtrise
                </span>
                <span class="inline-flex items-center gap-1">
                    <MasteryToken kind="expertise" tone="sheet" />
                    Expertise
                </span>
                <button
                    v-if="showCareer"
                    type="button"
                    class="btn btn-ghost btn-xs"
                    @click="sheetEdit?.openCareerSkills?.()"
                >
                    Compétences de carrière
                </button>
            </div>
        </div>
        <div class="flex flex-wrap items-start gap-x-3 gap-y-2 xl:flex-col">
            <section
                v-for="group in list"
                :key="group.title"
                class="min-w-36 xl:w-full"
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
                    <li
                        v-for="item in group.characteristics"
                        :key="item.def?.key || item.skillName"
                        class="flex items-center gap-1"
                        @contextmenu="onEdit($event, item)"
                        @dblclick="onPlayRollDblClick($event, {
                            source: 'skill',
                            key: item.def?.key,
                            body: item.skillName || 'Compétence',
                        })"
                    >
                        <CreatureSheetEditButton
                            v-if="sheetEdit?.canEdit?.value"
                            :label="`Modifier ${item.skillName}`"
                            @edit="openEdit(item)"
                        />
                        <CharacteristicHover :view-model="skillModel(item)" class="flex w-full">
                            <span class="flex w-full items-center justify-between gap-2 text-xs leading-tight">
                                <span class="flex min-w-0 items-center gap-1">
                                    <MasteryToken
                                        :kind="skillTier(item) === 2 ? 'expertise' : skillTier(item) === 1 ? 'mastery' : 'none'"
                                        tone="sheet"
                                    />
                                    <span class="truncate">{{ item.skillName }}</span>
                                </span>
                                <span class="flex shrink-0 items-center gap-1">
                                    <span
                                        class="font-semibold tabular-nums"
                                        :style="getCharacteristicColorStyle(skillModel(item).color) || undefined"
                                    >{{ skillBonus(item) }}</span>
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
