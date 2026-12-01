<script setup>
/**
 * CharacteristicsCard — Organisme : carte d'affichage des caractéristiques d'une entité.
 *
 * @description
 * Conteneur qui affiche un ou plusieurs CharacteristicGroup. Le niveau de lecture vient de la
 * sélection partagée de la fiche (`provideCreatureLevelSelection`, select dans l'en-tête) ;
 * à défaut, la carte gère sa propre sélection et affiche son select quand le niveau est variable
 * (liste, fourchette, dé ou formule). Les valeurs qui changent avec le niveau s'allument brièvement.
 * Densités : `icon` (minimal), `labeled` (modal), `spacious` (page).
 *
 * @props {Object} [entity] - Entité avec au minimum level (et id pour le niveau personnalisé)
 * @props {Array<{title?: string, characteristics: Array}>} groups
 * @props {'icon'|'labeled'|'spacious'} [density]
 * @props {boolean} [dense] - Alias BC : true → density icon
 */
import { computed, watch } from "vue";
import CharacteristicGroup from "@/Pages/Molecules/data-display/CharacteristicGroup.vue";
import CreatureLevelSelect from "@/Pages/Molecules/entity/shared/CreatureLevelSelect.vue";
import {
    injectCreatureLevelSelection,
    useCreatureLevelSelection,
} from "@/Composables/entity/creatureLevelSelection";
import { provideDegreeFlash } from "@/Composables/spell/degreeValueFlash";
import { CHARACTERISTIC_CARD_DENSITY } from "@/Utils/Entity/creatureCharacteristicGroups.manifest";

const props = defineProps({
    entity: { type: Object, default: null },
    groups: { type: Array, default: () => [] },
    /** @deprecated Préférer `density`. true → icon */
    dense: { type: Boolean, default: false },
    density: {
        type: String,
        default: "",
        validator: (v) => v === "" || Object.values(CHARACTERISTIC_CARD_DENSITY).includes(v),
    },
    runtime: { type: Object, default: null },
});

const emit = defineEmits(["update:levelEffective"]);

const resolvedDensity = computed(() => {
    if (props.density && Object.values(CHARACTERISTIC_CARD_DENSITY).includes(props.density)) {
        return props.density;
    }
    return props.dense ? CHARACTERISTIC_CARD_DENSITY.icon : CHARACTERISTIC_CARD_DENSITY.labeled;
});

const cardClass = computed(() => {
    const d = resolvedDensity.value;
    if (d === CHARACTERISTIC_CARD_DENSITY.icon) {
        return "characteristics-card rounded-box border border-base-300 bg-base-100 p-2 shadow-sm";
    }
    if (d === CHARACTERISTIC_CARD_DENSITY.spacious) {
        return "characteristics-card rounded-box border border-base-300 bg-base-100 p-5 shadow-sm";
    }
    return "characteristics-card rounded-box border border-base-300 bg-base-100 p-4 shadow-sm";
});

const spaceClass = computed(() => {
    const d = resolvedDensity.value;
    if (d === CHARACTERISTIC_CARD_DENSITY.icon) return "space-y-1";
    if (d === CHARACTERISTIC_CARD_DENSITY.spacious) return "space-y-5";
    return "space-y-3";
});

const shared = injectCreatureLevelSelection();
const local = shared
    ? null
    : useCreatureLevelSelection({
          levelRaw: () => props.entity?.level ?? null,
          creatureId: () => props.entity?.id ?? null,
          baseRuntime: () => props.runtime,
          entity: () => props.runtime?.entity ?? "monster",
      });
const selection = shared ?? local;

const hasLocalSelector = computed(
    () => Boolean(local) && (local.options.value.length > 1 || local.isFormula.value),
);

const levelEffective = computed(() => selection.levelEffective.value);
const showFormulas = computed(() => selection.showFormulas.value);
const effectiveRuntime = computed(() => selection.runtime.value ?? props.runtime);

watch(levelEffective, (v) => emit("update:levelEffective", v), { immediate: true });

const groupsList = computed(() => (Array.isArray(props.groups) ? props.groups : []));

/** Instantané clé → valeur au niveau lu : chaque valeur modifiée s'allume au changement de niveau. */
provideDegreeFlash(
    computed(() => {
        const levels = effectiveRuntime.value?.levels;
        const row = Array.isArray(levels)
            ? levels.find((entry) => Number(entry.level) === Number(levelEffective.value))
            : null;
        const snap = {};
        for (const [key, rc] of Object.entries(row?.characteristics ?? {})) {
            snap[key] = showFormulas.value && rc?.total_raw ? `f:${rc.total_raw}` : String(rc?.total ?? "");
        }
        return snap;
    }),
);
</script>

<template>
    <div :class="cardClass">
        <div v-if="hasLocalSelector" class="mb-2 flex items-center gap-2">
            <CreatureLevelSelect :selection="local" size="sm" />
        </div>

        <div :class="spaceClass">
            <CharacteristicGroup
                v-for="(group, i) in groupsList"
                :key="i"
                :title="group.title"
                :kind="group.kind || ''"
                :spread="Boolean(group.spread)"
                :characteristics="group.characteristics"
                :level-effective="levelEffective"
                :show-formulas="showFormulas"
                :density="resolvedDensity"
                :runtime="effectiveRuntime"
            />
        </div>
    </div>
</template>
