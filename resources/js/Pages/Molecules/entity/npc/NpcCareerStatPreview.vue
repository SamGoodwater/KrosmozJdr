<script setup>
/**
 * Aperçu lecture seule des caractéristiques d’un PNJ au niveau choisi.
 *
 * La carrière fournit les scores légitimes ; les écarts et le runtime
 * de caractéristiques recouvrent le reste. Le niveau affiché ne change
 * pas le niveau enregistré.
 */
import { computed, ref, watch } from "vue";
import CharacteristicsCard from "@/Pages/Organismes/data-display/CharacteristicsCard.vue";
import { useCreatureEditPreview } from "@/Composables/entity/useCreatureEditPreview";
import {
    provideCreatureLevelSelection,
    useCreatureLevelSelection,
} from "@/Composables/entity/creatureLevelSelection";
import { buildCreatureCharacteristicGroups } from "@/Utils/Entity/buildCreatureCharacteristicGroups";
import { CHARACTERISTIC_CARD_DENSITY } from "@/Utils/Entity/creatureCharacteristicGroups.manifest";
import { NPC_CAREER_ABILITIES, scoresByLevel } from "@/Utils/entity/npcCareerScores";

const props = defineProps({
    creature: { type: Object, required: true },
    career: { type: Object, default: null },
    draftOverrides: { type: Object, default: () => ({}) },
    statOverrides: { type: Array, default: () => [] },
    initialLevel: { type: Number, default: 1 },
});

const previewLevel = ref(clampLevel(props.initialLevel));

watch(
    () => props.initialLevel,
    (value) => {
        previewLevel.value = clampLevel(value);
    },
);

const careerScores = computed(() => scoresByLevel(props.career)[previewLevel.value] || {});

/**
 * Texte comparable d’une colonne de caractéristique.
 *
 * @param {unknown} value
 * @returns {string}
 */
function cellText(value) {
    const text = value == null ? "" : String(value).trim();
    if (text !== "" && Number(text) === 0 && /^-?\d+(\.\d+)?$/.test(text)) {
        return "";
    }
    return text;
}

const previewOverrides = computed(() => {
    const draft = props.draftOverrides || {};
    const out = { ...draft };
    const overridden = new Set((props.statOverrides || []).map(String));
    const draftReady = Object.keys(draft).length > 0;
    for (const ability of NPC_CAREER_ABILITIES) {
        const context = `${ability}_context`;
        const savedOverride = overridden.has(ability) || overridden.has(context);
        const liveEdit = draftReady && (
            cellText(draft[ability]) !== cellText(props.creature?.[ability])
            || cellText(draft[context]) !== cellText(props.creature?.[context])
        );
        if (savedOverride || liveEdit) {
            continue;
        }
        const cell = careerScores.value[ability];
        if (!cell) continue;
        if (cell.forced) {
            out[ability] = String(cell.value);
            out[context] = "";
        } else {
            out[ability] = "";
            const delta = Number(cell.value) - 8;
            out[context] = delta === 0 ? "" : String(delta);
        }
    }
    return out;
});

const { runtime, loading } = useCreatureEditPreview(
    () => props.creature?.id,
    "npc",
    previewOverrides,
    previewLevel,
);

provideCreatureLevelSelection(useCreatureLevelSelection({
    levelRaw: () => String(previewLevel.value),
    creatureId: () => props.creature?.id ?? null,
    baseRuntime: () => runtime.value,
    entity: "npc",
}));

const groups = computed(() =>
    buildCreatureCharacteristicGroups(props.creature, {
        mode: "summary",
        runtime: runtime.value,
        levelEffective: previewLevel.value,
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
</script>

<template>
    <div class="space-y-2" data-cy="npc-career-stat-preview">
        <div class="flex items-center justify-between gap-2">
            <p class="text-[10px] font-semibold uppercase tracking-wide text-primary-300/90">
                Caractéristiques
                <span v-if="loading" class="font-normal normal-case tracking-normal text-base-content/50">
                    · calcul…
                </span>
            </p>
            <label class="flex items-center gap-1 text-[10px] text-base-content/70">
                Niv.
                <select
                    v-model.number="previewLevel"
                    class="select select-bordered select-xs w-16 font-mono"
                    data-cy="npc-career-stat-preview-level"
                >
                    <option v-for="lvl in 20" :key="lvl" :value="lvl">{{ lvl }}</option>
                </select>
            </label>
        </div>
        <CharacteristicsCard
            v-if="groups.length"
            :entity="creature"
            :groups="groups"
            :runtime="runtime"
            :density="CHARACTERISTIC_CARD_DENSITY.icon"
            class="border-0 bg-transparent p-0 shadow-none ring-0"
        />
    </div>
</template>
