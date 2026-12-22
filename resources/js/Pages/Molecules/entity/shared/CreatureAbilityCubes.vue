<script setup>
/**
 * CreatureAbilityCubes — Six tuiles de scores, réutilisables et de taille fixe.
 *
 * @description
 * Chaque caractéristique est une case bordée : icône et modificateur
 * en grand côte à côte, nom en dessous avec le score entre parenthèses.
 * Sauvegarde et DD ont chacun leur case, icône + valeur. Une demi-lune
 * en haut à droite de la sauvegarde indique la maîtrise. Icône, valeur
 * et nom sont centrés. Sur un écran étroit, les cases passent à la ligne
 * pour rester toutes visibles. Le survol reprend le calcul.
 *
 * @props {Array} columns
 * @props {Object|null} runtime
 * @props {number|string|null} levelEffective
 * @props {boolean} [showFormulas]
 */
import { computed } from "vue";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import MasteryToken from "@/Pages/Atoms/data-display/MasteryToken.vue";
import CharacteristicHover from "@/Pages/Molecules/data-display/CharacteristicHover.vue";
import {
    creatureFormulaViewModel,
    creatureMasteryTier,
    saveMasteryProfileKey,
} from "@/Utils/entity/creatureSheetStats";
import { getCharacteristicColorStyle } from "@/Composables/entity/useCharacteristicDisplay";
import { formatSignedModifier } from "@/Utils/Characteristic/signedNormsDisplay";
import { injectCreatureSheetEdit } from "@/Composables/entity/creatureSheetEditContext";
import { CAREER_ABILITY_LABELS, sheetEditColumn } from "@/Utils/entity/creatureSheetEdit";
import CreatureSheetEditButton from "@/Pages/Atoms/action/CreatureSheetEditButton.vue";
import { useSheetPlayRoll } from "@/Composables/entity/useSheetPlayRoll";

const props = defineProps({
    columns: { type: Array, default: () => [] },
    runtime: { type: Object, default: null },
    levelEffective: { type: [Number, String], default: null },
    showFormulas: { type: Boolean, default: false },
});

const list = computed(() => (Array.isArray(props.columns) ? props.columns : []));
const sheetEdit = injectCreatureSheetEdit();
const { onPlayRollDblClick } = useSheetPlayRoll();

/**
 * @param {MouseEvent} event
 * @param {string|null|undefined} key
 * @param {string|null|undefined} [dbColumn]
 */
function onEdit(event, key, dbColumn = null) {
    const column = sheetEditColumn(key, dbColumn);
    if (!sheetEdit?.canEdit?.value || !column) return;
    event.preventDefault();
    sheetEdit.openColumn(column);
}

/**
 * @param {string|null|undefined} key
 * @param {string|null|undefined} [dbColumn]
 */
function openEdit(key, dbColumn = null) {
    const column = sheetEditColumn(key, dbColumn);
    if (!sheetEdit?.canEdit?.value || !column) return;
    sheetEdit.openColumn(column);
}

/**
 * @param {Object} item
 * @returns {Object}
 */
function vm(item) {
    return creatureFormulaViewModel(item, {
        runtime: props.runtime,
        levelEffective: props.levelEffective,
        showFormulas: props.showFormulas,
    });
}

/**
 * @param {Object} column
 * @returns {string}
 */
function scoreName(column) {
    const model = vm(column.score);
    return model.shortName || model.name || CAREER_ABILITY_LABELS[column.stat] || column.stat;
}

/**
 * @param {Object} item
 * @returns {string}
 */
function shown(item) {
    const model = vm(item);
    const raw = model.displayValue;
    if (raw === null || raw === undefined || raw === "") return "—";
    return String(raw);
}

/**
 * @param {Object} item
 * @returns {string}
 */
function signedShown(item) {
    const model = vm(item);
    const n = Number(model.total ?? model.rawValue);
    if (Number.isFinite(n)) return formatSignedModifier(n);
    return shown(item);
}

/**
 * @param {Object} item
 * @returns {Object|undefined}
 */
function colorStyle(item) {
    return getCharacteristicColorStyle(vm(item).color) || undefined;
}

/**
 * @param {Object} column
 * @returns {boolean}
 */
function saveMastered(column) {
    return creatureMasteryTier(
        props.runtime,
        props.levelEffective,
        saveMasteryProfileKey(column.saveKey || column.save?.def?.key),
    ) >= 1;
}
</script>

<template>
    <div class="creature-ability-cubes flex w-full min-w-0 max-w-full flex-wrap gap-1.5" role="list" aria-label="Caractéristiques">
        <article
            v-for="column in list"
            :key="column.stat"
            class="flex w-[5.4rem] shrink-0 flex-col gap-1 rounded-box border border-base-300 bg-base-200/35 p-1"
            role="listitem"
        >
            <div
                class="relative"
                @contextmenu="onEdit($event, column.score?.def?.key, column.stat)"
                @dblclick="onPlayRollDblClick($event, {
                    source: 'characteristic',
                    key: column.modifier?.def?.key || column.stat,
                    body: `Jet de ${scoreName(column)}`,
                })"
            >
            <CreatureSheetEditButton
                v-if="sheetEdit?.canEdit?.value"
                class="absolute -right-1 -top-1 z-10"
                :label="`Modifier ${scoreName(column)}`"
                @edit="openEdit(column.score?.def?.key, column.stat)"
            />
            <CharacteristicHover
                :view-model="vm(column.modifier)"
                class="creature-ability-fill"
            >
                <span
                    class="flex w-full items-center justify-center gap-1"
                    :aria-label="`${scoreName(column)} modificateur ${signedShown(column.modifier)}`"
                >
                    <Icon
                        v-if="vm(column.score).icon"
                        :source="vm(column.score).icon"
                        alt=""
                        size="md"
                    />
                    <span class="text-2xl font-bold leading-none tabular-nums" :style="colorStyle(column.modifier)">
                        {{ signedShown(column.modifier) }}
                    </span>
                </span>
            </CharacteristicHover>

            <CharacteristicHover
                :view-model="vm(column.score)"
                class="creature-ability-fill"
            >
                <span
                    class="w-full text-center text-[0.65rem] font-semibold uppercase tracking-wide"
                    :style="colorStyle(column.score)"
                    :aria-label="`${scoreName(column)} ${shown(column.score)}`"
                >
                    {{ scoreName(column) }} ({{ shown(column.score) }})
                </span>
            </CharacteristicHover>
            </div>

            <div
                class="relative flex rounded-box border border-base-300/80 bg-base-100/40 px-1 py-1"
                @contextmenu="onEdit($event, column.save?.def?.key, column.saveBonusColumn)"
                @dblclick="onPlayRollDblClick($event, {
                    source: 'save',
                    key: column.saveKey || column.save?.def?.key,
                    body: `Sauvegarde ${scoreName(column)}`,
                })"
            >
                <CreatureSheetEditButton
                    v-if="sheetEdit?.canEdit?.value"
                    class="absolute -right-1 -top-1 z-10"
                    :label="`Modifier la sauvegarde ${scoreName(column)}`"
                    @edit="openEdit(column.save?.def?.key, column.saveBonusColumn)"
                />
                <MasteryToken
                    v-if="saveMastered(column)"
                    kind="mastery"
                    class="absolute left-0.5 top-0.5 text-base-content/70"
                />
                <CharacteristicHover
                    :view-model="vm(column.save)"
                    class="creature-ability-fill"
                >
                    <span
                        class="flex w-full flex-col items-center"
                        :aria-label="`Sauvegarde ${scoreName(column)} ${signedShown(column.save)}`"
                    >
                        <span class="flex items-center gap-1">
                            <Icon
                                v-if="vm(column.save).icon"
                                :source="vm(column.save).icon"
                                alt=""
                                size="md"
                            />
                            <span class="text-lg font-bold leading-none tabular-nums" :style="colorStyle(column.save)">
                                {{ signedShown(column.save) }}
                            </span>
                        </span>
                        <span class="text-[0.6rem] font-semibold uppercase tracking-wide text-base-content/60">Sauv.</span>
                    </span>
                </CharacteristicHover>
            </div>

            <div class="flex rounded-box border border-base-300/80 bg-base-100/40 px-1 py-1">
                <CharacteristicHover :view-model="vm(column.saveDc)" class="creature-ability-fill">
                    <span
                        class="flex w-full flex-col items-center"
                        :aria-label="`DD de sauvegarde ${scoreName(column)} ${shown(column.saveDc)}`"
                    >
                        <span class="flex items-center gap-1">
                            <Icon
                                v-if="vm(column.saveDc).icon"
                                :source="vm(column.saveDc).icon"
                                alt=""
                                size="md"
                            />
                            <span class="text-lg font-bold leading-none tabular-nums" :style="colorStyle(column.saveDc)">
                                {{ shown(column.saveDc) }}
                            </span>
                        </span>
                        <span class="text-[0.6rem] font-semibold uppercase tracking-wide text-base-content/60">DD</span>
                    </span>
                </CharacteristicHover>
            </div>
        </article>
    </div>
</template>

<style scoped>
.creature-ability-cubes :deep(.creature-ability-fill),
.creature-ability-cubes :deep(.creature-ability-fill > span) {
    display: flex;
    width: 100%;
    min-width: 0;
    justify-content: center;
}
</style>
