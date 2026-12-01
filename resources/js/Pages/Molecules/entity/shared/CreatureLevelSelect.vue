<script setup>
/**
 * CreatureLevelSelect — sélecteur du niveau de lecture d'une créature.
 *
 * @description
 * Options : niveaux du domaine, « Personnalisé » (1–30, affichage seulement) et « Brut »
 * (formules / tables des stats telles quelles) dès qu’une stat porte un total_raw ou que le
 * niveau lui-même est une formule.
 * Lit la sélection fournie par `provideCreatureLevelSelection`, ou celle passée en prop.
 *
 * @example
 * <CreatureLevelSelect size="sm" />
 */
import { computed, useId } from "vue";
import Tooltip from "@/Pages/Atoms/feedback/Tooltip.vue";
import {
    LEVEL_MODE_CUSTOM,
    LEVEL_MODE_FORMULA,
    injectCreatureLevelSelection,
} from "@/Composables/entity/creatureLevelSelection";
import { MAX_PLAYABLE_LEVEL, MIN_PLAYABLE_LEVEL } from "@/Utils/Entity/useCharacteristicLevel";

const props = defineProps({
    /** Sélection explicite (sinon injectée). */
    selection: { type: Object, default: null },
    size: { type: String, default: "sm", validator: (v) => ["xs", "sm"].includes(v) },
    /** Masque le libellé « Niveau ». */
    hideLabel: { type: Boolean, default: false },
});

const injected = injectCreatureLevelSelection();
const state = computed(() => props.selection ?? injected);

const selectId = useId();

const selected = computed({
    get: () => state.value?.selection.value ?? null,
    set: (value) => {
        if (!state.value) return;
        state.value.selection.value = value === LEVEL_MODE_CUSTOM || value === LEVEL_MODE_FORMULA ? value : Number(value);
    },
});

const customLevel = computed({
    get: () => state.value?.customLevel.value ?? MIN_PLAYABLE_LEVEL,
    set: (value) => {
        if (state.value) state.value.customLevel.value = value;
    },
});

const isCustom = computed(() => selected.value === LEVEL_MODE_CUSTOM);
const selectClass = computed(() => (props.size === "xs" ? "select select-bordered select-xs" : "select select-bordered select-sm"));
const inputClass = computed(() => (props.size === "xs" ? "input input-bordered input-xs w-14" : "input input-bordered input-sm w-16"));
</script>

<template>
    <div v-if="state" class="creature-level-select inline-flex items-center gap-1.5" data-cy="creature-level-select">
        <label v-if="!hideLabel" :for="selectId" class="text-xs font-medium opacity-90">Niveau</label>
        <Tooltip
            :content="
                selected === LEVEL_MODE_FORMULA
                    ? 'Formules et tableaux tels que saisis sur la fiche'
                    : state.isFormula.value
                      ? `Niveau : ${state.raw.value}`
                      : ''
            "
            placement="top"
        >
            <select :id="selectId" v-model="selected" :class="selectClass" class="max-w-44">
                <option v-for="opt in state.options.value" :key="opt" :value="opt">{{ opt }}</option>
                <option :value="LEVEL_MODE_CUSTOM">Personnalisé…</option>
                <option v-if="state.showBrutOption?.value ?? state.isFormula.value" :value="LEVEL_MODE_FORMULA">
                    Brut
                </option>
            </select>
        </Tooltip>
        <input
            v-if="isCustom"
            v-model.number="customLevel"
            type="number"
            :min="MIN_PLAYABLE_LEVEL"
            :max="MAX_PLAYABLE_LEVEL"
            step="1"
            :class="inputClass"
            aria-label="Niveau personnalisé (1 à 30)"
            data-cy="creature-level-custom"
        />
    </div>
</template>
