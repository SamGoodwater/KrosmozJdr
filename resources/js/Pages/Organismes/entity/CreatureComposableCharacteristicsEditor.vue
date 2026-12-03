<script setup>
/**
 * Éditeur Inertia des totaux / contextes composables d’une créature liée (monstre ou PNJ).
 *
 * Un seul champ niveau (pas de sélecteur + aperçu redondant). Les sections et lignes
 * portent icône / couleur issues du manifeste et des définitions.
 */
import { computed, ref, watch } from "vue";
import { router, useForm } from "@inertiajs/vue3";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import CharacteristicFormulaField from "@/Pages/Molecules/data-input/CharacteristicFormulaField.vue";
import CreatureComposableCharacteristicRow from "@/Pages/Molecules/entity/CreatureComposableCharacteristicRow.vue";
import LifeDiceCalculatorModal from "@/Pages/Organismes/entity/LifeDiceCalculatorModal.vue";
import { buildCharacteristicKeySuggestionsFromStore } from "@/Composables/characteristic/useCharacteristicKeySuggestions";
import {
    CREATURE_COMPOSABLE_COLUMNS,
    contextColumnForComposable,
} from "@/Support/Creature/creatureComposableColumns";
import { buildCreatureComposableEditSections } from "@/Utils/Entity/buildCreatureComposableEditSections";
import { getByDbColumn } from "@/Composables/store/useCharacteristicsStore";
import {
    getCharacteristicColorStyle,
    getCharacteristicContainerStyle,
} from "@/Composables/entity/useCharacteristicDisplay";
import { normalizeCharacteristicIcon } from "@/Utils/Entity/characteristicTooltipLabels";

const props = defineProps({
    creature: { type: Object, required: true },
    entityId: { type: [Number, String], required: true },
    updateRouteName: { type: String, required: true },
    updateRouteParamName: { type: String, required: true },
    /** Pivot meta / panneau MJ : `*` (défaut) ou `monster`. */
    characteristicEntity: { type: String, default: "*" },
    /** 'class' (PNJ) ou 'formula' (monstre) */
    lifeDiceSource: { type: String, default: "class" },
    classLifeDice: { type: String, default: "1d8" },
    lifeFormula: { type: String, default: "" },
    vitalityModifier: { type: [Number, String], default: 0 },
});

const sections = computed(() => buildCreatureComposableEditSections());

const suggestions = computed(() => buildCharacteristicKeySuggestionsFromStore());

const calculatorOpen = ref(false);

const levelDef = computed(() => getByDbColumn("creature", "level", "") || {});
const levelIcon = computed(() =>
    normalizeCharacteristicIcon(levelDef.value._resolvedIcon || levelDef.value.icon || "level.webp"),
);
const levelColorToken = computed(
    () => levelDef.value._resolvedColor || levelDef.value.color || "gray",
);
const levelColorStyle = computed(() => getCharacteristicColorStyle(levelColorToken.value) || {});
const levelContainerStyle = computed(
    () => getCharacteristicContainerStyle(levelColorToken.value) || {},
);

function buildInitialData(creature) {
    /** @type {Record<string, string|number|null>} */
    const rawLevel = creature?.level;
    const level =
        rawLevel !== null && rawLevel !== undefined && String(rawLevel).trim() !== ""
            ? rawLevel
            : "1";
    const data = {
        level,
        life_dice_total: creature?.life_dice_total ?? "",
    };
    for (const col of CREATURE_COMPOSABLE_COLUMNS) {
        const ctx = contextColumnForComposable(col);
        data[col] = creature?.[col] ?? "";
        data[ctx] = creature?.[ctx] ?? "";
    }
    return data;
}

const form = useForm(buildInitialData(props.creature));

watch(
    () => props.creature,
    (creature) => {
        if (!creature) return;
        const next = buildInitialData(creature);
        Object.keys(next).forEach((key) => {
            form[key] = next[key];
        });
    },
    { deep: true },
);

const previewVariables = computed(() => {
    const lvl = parseInt(String(form.level || props.creature?.level || "1"), 10);
    return { level: Number.isFinite(lvl) ? lvl : 1, niveau: Number.isFinite(lvl) ? lvl : 1 };
});

const explicitLifeFilled = computed(() => {
    const raw = form.life;
    return raw !== null && raw !== undefined && String(raw).trim() !== "";
});

function ensureLevel() {
    if (form.level === null || form.level === undefined || String(form.level).trim() === "") {
        form.level = props.creature?.level || "1";
    }
}

/**
 * Payload caracs (niveau, PM/PO…).
 *
 * @param {{ onlyChanged?: boolean }} [options]
 * @returns {Record<string, unknown>}
 */
function getSubmitPayload(options = {}) {
    ensureLevel();
    const data = form.data();
    if (!options.onlyChanged) {
        return data;
    }

    // Header Enregistrer : n’envoyer que les écarts, sinon les "" vident PM/PO en base.
    const initial = buildInitialData(props.creature);
    /** @type {Record<string, unknown>} */
    const payload = {};
    Object.keys(data).forEach((key) => {
        const next = data[key] == null ? "" : String(data[key]);
        const prev = initial[key] == null ? "" : String(initial[key]);
        if (next !== prev) {
            payload[key] = data[key];
        }
    });
    return payload;
}

function submit() {
    ensureLevel();
    form.patch(
        route(props.updateRouteName, { [props.updateRouteParamName]: props.entityId }),
        { preserveScroll: true },
    );
}

defineExpose({
    getSubmitPayload,
    submit,
});

/**
 * @param {{ lifeDiceTotal: number, clearExplicitLife: boolean, lifeFormula: string|null }} payload
 */
function onCalculatorApply(payload) {
    form.life_dice_total = payload.lifeDiceTotal;
    if (payload.clearExplicitLife) {
        form.life = "";
    }
    /** @type {Record<string, number|string|null>} */
    const data = {
        life_dice_total: payload.lifeDiceTotal,
    };
    if (payload.clearExplicitLife) {
        data.life = "";
    }
    if (props.lifeDiceSource === "formula" && payload.lifeFormula) {
        data.life_formula = payload.lifeFormula;
    }
    router.patch(
        route(props.updateRouteName, { [props.updateRouteParamName]: props.entityId }),
        data,
        { preserveScroll: true },
    );
}
</script>

<template>
    <div class="creature-composable-editor space-y-4">
        <p class="text-xs text-base-content/70">
            Un <strong>total explicite</strong> non vide est affiché tel quel. Sinon le moteur compose
            base système + bonus d’objets + bonus contextuel.
        </p>

        <div
            class="flex flex-wrap items-end gap-3 rounded-lg border border-base-300/70 bg-base-100/40 p-3"
            :style="levelContainerStyle"
        >
            <div class="flex min-w-0 flex-1 items-start gap-2">
                <Icon
                    v-if="levelIcon"
                    :source="levelIcon"
                    alt="Niveau"
                    size="sm"
                    class="mt-1 shrink-0"
                    :style="levelColorStyle"
                />
                <CharacteristicFormulaField
                    v-model="form.level"
                    label="Niveau"
                    hint="Écritures acceptées (1–30) : fixe `6`, liste `1,2,5,12`, plage `1-4` / `{[5-8]}`, dé `1d4+5` / `{8+[1d4]}`, formule `{[invocateur]/2}`."
                    :allow-domains="true"
                    placeholder="6 ou 1,2,5 ou {[5-8]}"
                    :preview-variables="previewVariables"
                    class="min-w-0 flex-1"
                />
            </div>
            <div class="form-control">
                <label class="label py-0">
                    <span class="label-text text-xs">Part des dés</span>
                </label>
                <input
                    v-model="form.life_dice_total"
                    type="number"
                    min="0"
                    class="input input-bordered input-sm w-28"
                    placeholder="—"
                />
            </div>
            <Btn
                color="secondary"
                size="sm"
                type="button"
                @click="calculatorOpen = true"
            >
                Calculateur de PV
            </Btn>
        </div>
        <p v-if="form.errors.level" class="text-xs text-error">{{ form.errors.level }}</p>
        <p v-if="form.errors.life_dice_total" class="text-xs text-error">
            {{ form.errors.life_dice_total }}
        </p>

        <div v-for="section in sections" :key="section.id" class="space-y-3">
            <h3
                class="flex items-center gap-2 border-b border-base-300 pb-1 text-sm font-bold"
                :class="section.accentClass || 'text-primary'"
            >
                <i
                    v-if="section.icon"
                    :class="section.icon"
                    class="text-sm"
                    aria-hidden="true"
                />
                <span>{{ section.title }}</span>
            </h3>
            <CreatureComposableCharacteristicRow
                v-for="col in section.dbColumns"
                :key="col"
                :db-column="col"
                :form="form"
                :preview-variables="previewVariables"
                :suggestions="suggestions"
                :errors="form.errors"
                :entity="characteristicEntity"
            />
        </div>

        <div class="flex justify-end pt-2">
            <Btn
                color="primary"
                size="sm"
                type="button"
                :disabled="form.processing"
                @click="submit"
            >
                Enregistrer les caractéristiques seulement
            </Btn>
        </div>

        <LifeDiceCalculatorModal
            :open="calculatorOpen"
            :source-type="lifeDiceSource"
            :class-life-dice="classLifeDice"
            :life-formula="lifeFormula"
            :level="form.level || creature?.level || 1"
            :vitality-modifier="vitalityModifier"
            :current-life-dice-total="form.life_dice_total"
            :explicit-life-filled="explicitLifeFilled"
            @close="calculatorOpen = false"
            @apply="onCalculatorApply"
        />
    </div>
</template>
