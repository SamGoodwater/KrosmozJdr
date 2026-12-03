<script setup>
/**
 * Éditeur Inertia des totaux / contextes composables d’une créature liée (monstre ou PNJ).
 *
 * Une catégorie à la fois (onglets collés). Les aides Total / Contexte sont des
 * infobulles. La colonne de droite reprend la vue minimale et suit la saisie.
 */
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import { router, useForm } from "@inertiajs/vue3";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import CharacteristicFormulaField from "@/Pages/Molecules/data-input/CharacteristicFormulaField.vue";
import CreatureComposableCharacteristicRow from "@/Pages/Molecules/entity/CreatureComposableCharacteristicRow.vue";
import LifeDiceCalculatorModal from "@/Pages/Organismes/entity/LifeDiceCalculatorModal.vue";
import CharacteristicsCard from "@/Pages/Organismes/data-display/CharacteristicsCard.vue";
import { buildCharacteristicKeySuggestionsFromStore } from "@/Composables/characteristic/useCharacteristicKeySuggestions";
import { useCreatureEditPreview } from "@/Composables/entity/useCreatureEditPreview";
import {
    provideCreatureLevelSelection,
    useCreatureLevelSelection,
} from "@/Composables/entity/creatureLevelSelection";
import {
    CREATURE_COMPOSABLE_COLUMNS,
    contextColumnForComposable,
} from "@/Support/Creature/creatureComposableColumns";
import { buildCreatureComposableEditSections } from "@/Utils/Entity/buildCreatureComposableEditSections";
import { buildCreatureCharacteristicGroups } from "@/Utils/Entity/buildCreatureCharacteristicGroups";
import { buildCreatureCompetenceGroupsByPrimary } from "@/Utils/Entity/buildCreatureCompetenceGroups";
import { CHARACTERISTIC_CARD_DENSITY } from "@/Utils/Entity/creatureCharacteristicGroups.manifest";
import { getByDbColumn } from "@/Composables/store/useCharacteristicsStore";
import {
    getCharacteristicColorStyle,
    getCharacteristicContainerStyle,
} from "@/Composables/entity/useCharacteristicDisplay";
import { normalizeCharacteristicIcon } from "@/Utils/Entity/characteristicTooltipLabels";

/** Ordre des onglets d’édition (une catégorie à la fois). */
const EDIT_SECTION_ORDER = [
    "combat",
    "control",
    "abilities",
    "resistances",
    "damages",
    "skills",
];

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

const sections = computed(() => {
    const built = buildCreatureComposableEditSections();
    return [...built].sort((a, b) => {
        const ia = EDIT_SECTION_ORDER.indexOf(a.id);
        const ib = EDIT_SECTION_ORDER.indexOf(b.id);
        return (ia === -1 ? 99 : ia) - (ib === -1 ? 99 : ib);
    });
});

const activeSectionId = ref(EDIT_SECTION_ORDER[0]);

const activeSection = computed(
    () => sections.value.find((section) => section.id === activeSectionId.value) || sections.value[0] || null,
);

const statsEntity = computed(() =>
    props.characteristicEntity === "npc" || props.characteristicEntity === "class"
        ? props.characteristicEntity
        : "monster",
);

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

const previewLevel = ref(previewVariables.value.level);

watch(
    () => form.level,
    (value) => {
        const text = String(value ?? "").trim();
        const n = Number(text);
        if (text !== "" && Number.isInteger(n) && n >= 1 && n <= 30) {
            previewLevel.value = n;
        }
    },
);

const draftOverrides = computed(() => {
    /** @type {Record<string, string>} */
    const out = {
        level: form.level == null ? "" : String(form.level),
        life_dice_total: form.life_dice_total == null ? "" : String(form.life_dice_total),
    };
    for (const col of CREATURE_COMPOSABLE_COLUMNS) {
        const ctx = contextColumnForComposable(col);
        out[col] = form[col] == null ? "" : String(form[col]);
        out[ctx] = form[ctx] == null ? "" : String(form[ctx]);
    }
    return out;
});

const safePreviewLevel = computed(() => {
    const n = Number(previewLevel.value);
    if (!Number.isInteger(n) || n < 1 || n > 30) return 1;
    return n;
});

const { runtime: previewRuntime, loading: previewLoading } = useCreatureEditPreview(
    () => props.creature?.id,
    statsEntity,
    draftOverrides,
    safePreviewLevel,
);

provideCreatureLevelSelection(useCreatureLevelSelection({
    levelRaw: () => String(safePreviewLevel.value),
    creatureId: () => props.creature?.id ?? null,
    baseRuntime: () => previewRuntime.value,
    entity: statsEntity,
}));

const previewCardEntity = computed(() => ({
    id: props.creature?.id ?? null,
    level: String(safePreviewLevel.value),
}));

const previewGroups = computed(() =>
    buildCreatureCharacteristicGroups(props.creature, {
        mode: "full",
        runtime: previewRuntime.value,
    }),
);

const previewCompetenceGroups = computed(() =>
    buildCreatureCompetenceGroupsByPrimary(props.creature, {
        runtime: previewRuntime.value,
        includeZero: true,
    }),
);

/** Seuil : colonne minmax(16rem,22rem) à côté des champs. */
const PREVIEW_COLUMN_MIN_WIDTH = 720;

const stickyTop = ref(8);
const layoutRootRef = ref(null);
const previewFits = ref(true);
const previewOpen = ref(true);
let headerResizeObserver = null;
let layoutResizeObserver = null;

function syncStickyTop() {
    const header = document.querySelector("[data-cy='entity-edit-header']");
    stickyTop.value = header ? Math.round(header.getBoundingClientRect().bottom + 8) : 8;
}

/**
 * @param {number} width
 */
function syncPreviewFits(width) {
    const fits = width >= PREVIEW_COLUMN_MIN_WIDTH;
    if (fits !== previewFits.value) {
        previewFits.value = fits;
        previewOpen.value = fits;
    }
}

function togglePreview() {
    previewOpen.value = !previewOpen.value;
}

onMounted(() => {
    syncStickyTop();
    window.addEventListener("scroll", syncStickyTop, { passive: true, capture: true });
    window.addEventListener("resize", syncStickyTop);

    const header = document.querySelector("[data-cy='entity-edit-header']");
    if (header && typeof ResizeObserver !== "undefined") {
        headerResizeObserver = new ResizeObserver(() => syncStickyTop());
        headerResizeObserver.observe(header);
    }

    if (layoutRootRef.value && typeof ResizeObserver !== "undefined") {
        layoutResizeObserver = new ResizeObserver((entries) => {
            const entry = entries[0];
            if (!entry) return;
            syncPreviewFits(entry.contentRect.width);
        });
        layoutResizeObserver.observe(layoutRootRef.value);
        syncPreviewFits(layoutRootRef.value.getBoundingClientRect().width);
    }
});

onUnmounted(() => {
    window.removeEventListener("scroll", syncStickyTop, true);
    window.removeEventListener("resize", syncStickyTop);
    headerResizeObserver?.disconnect();
    layoutResizeObserver?.disconnect();
    headerResizeObserver = null;
    layoutResizeObserver = null;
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
    <div class="creature-composable-editor space-y-3">
        <div
            class="flex flex-wrap items-end gap-3 rounded-lg border border-base-300/70 bg-base-100/40 p-2"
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

        <div
            ref="layoutRootRef"
            class="creature-edit-layout"
            :class="previewFits && previewOpen
                ? 'grid grid-cols-[minmax(0,1fr)_minmax(16rem,22rem)] items-start gap-4'
                : ''"
        >
            <div class="min-w-0 space-y-3">
                <div
                    class="sticky z-30 rounded-lg border border-base-300/80 bg-base-100/95 p-1 shadow-sm backdrop-blur"
                    :style="{ top: `${stickyTop}px` }"
                    data-cy="creature-edit-characteristic-tabs"
                >
                    <div class="flex items-center gap-1">
                        <div
                            class="flex min-w-0 flex-1 gap-1 overflow-x-auto"
                            role="tablist"
                            aria-label="Catégories de caractéristiques"
                        >
                            <button
                                v-for="section in sections"
                                :key="section.id"
                                type="button"
                                role="tab"
                                class="btn btn-xs shrink-0 gap-1.5"
                                :class="section.id === activeSection?.id ? 'btn-primary' : 'btn-ghost'"
                                :aria-selected="section.id === activeSection?.id"
                                @click="activeSectionId = section.id"
                            >
                                <i
                                    v-if="section.icon"
                                    :class="[section.icon, section.id === activeSection?.id ? '' : section.accentClass]"
                                    aria-hidden="true"
                                />
                                <span>{{ section.title }}</span>
                            </button>
                        </div>
                        <button
                            type="button"
                            class="btn btn-xs btn-ghost shrink-0 gap-1"
                            :aria-expanded="previewOpen"
                            aria-controls="creature-edit-runtime-preview"
                            data-cy="creature-edit-preview-toggle"
                            :title="previewOpen ? 'Réduire la vue minimale' : 'Développer la vue minimale'"
                            @click="togglePreview"
                        >
                            <i
                                class="fa-solid"
                                :class="previewOpen ? 'fa-eye-slash' : 'fa-eye'"
                                aria-hidden="true"
                            />
                            <span class="sr-only">
                                {{ previewOpen ? 'Réduire la vue minimale' : 'Développer la vue minimale' }}
                            </span>
                        </button>
                    </div>
                </div>

                <div class="relative space-y-3">
                    <CreatureComposableCharacteristicRow
                        v-for="col in activeSection?.dbColumns || []"
                        :key="col"
                        :db-column="col"
                        :form="form"
                        :preview-variables="previewVariables"
                        :suggestions="suggestions"
                        :errors="form.errors"
                        :entity="characteristicEntity"
                    />

                    <div class="flex justify-end pt-1">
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

                    <!-- Surimpression : seulement si la colonne ne tient pas à côté. -->
                    <aside
                        v-if="previewOpen && !previewFits"
                        id="creature-edit-runtime-preview"
                        class="creature-edit-runtime-preview absolute inset-x-0 top-0 z-40 max-h-[min(70vh,calc(100vh-8rem))] overflow-y-auto overscroll-contain rounded-lg border border-primary/20 bg-base-100 p-2 shadow-xl"
                        data-cy="creature-edit-runtime-preview"
                        aria-label="Vue d'ensemble des caractéristiques"
                    >
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <p class="text-[10px] font-semibold uppercase tracking-wide text-primary-300/90">
                                Vue d'ensemble
                                <span
                                    v-if="previewLoading"
                                    class="font-normal normal-case tracking-normal text-base-content/50"
                                >
                                    · calcul…
                                </span>
                            </p>
                            <label class="flex items-center gap-1 text-[10px] text-base-content/70">
                                Niv.
                                <input
                                    v-model.number="previewLevel"
                                    type="number"
                                    min="1"
                                    max="30"
                                    class="input input-bordered input-xs w-14 font-mono"
                                />
                            </label>
                        </div>
                        <CharacteristicsCard
                            v-if="previewGroups.length"
                            :entity="previewCardEntity"
                            :groups="previewGroups"
                            :runtime="previewRuntime"
                            :density="CHARACTERISTIC_CARD_DENSITY.icon"
                            class="border-0 bg-transparent p-0 shadow-none ring-0"
                        />
                        <div
                            v-if="previewCompetenceGroups.length"
                            class="mt-1.5 border-t border-base-300/80 pt-1"
                        >
                            <p class="mb-0.5 text-[10px] font-semibold uppercase tracking-wide text-primary-300/90 leading-none">
                                Compétences
                            </p>
                            <CharacteristicsCard
                                :entity="previewCardEntity"
                                :groups="previewCompetenceGroups"
                                :runtime="previewRuntime"
                                :density="CHARACTERISTIC_CARD_DENSITY.icon"
                                class="border-0 bg-transparent p-0 shadow-none ring-0"
                            />
                        </div>
                    </aside>
                </div>
            </div>

            <!-- Colonne collante : assez de place pour l’afficher à côté. -->
            <aside
                v-if="previewOpen && previewFits"
                id="creature-edit-runtime-preview"
                class="creature-edit-runtime-preview sticky z-20 max-h-[calc(100vh-6rem)] overflow-y-auto overscroll-contain rounded-lg border border-primary/20 bg-primary/5 p-2"
                :style="{ top: `${stickyTop}px` }"
                data-cy="creature-edit-runtime-preview"
                aria-label="Vue d'ensemble des caractéristiques"
            >
                <div class="mb-1.5 flex items-center justify-between gap-2">
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-primary-300/90">
                        Vue d'ensemble
                        <span v-if="previewLoading" class="font-normal normal-case tracking-normal text-base-content/50">
                            · calcul…
                        </span>
                    </p>
                    <label class="flex items-center gap-1 text-[10px] text-base-content/70">
                        Niv.
                        <input
                            v-model.number="previewLevel"
                            type="number"
                            min="1"
                            max="30"
                            class="input input-bordered input-xs w-14 font-mono"
                        />
                    </label>
                </div>
                <CharacteristicsCard
                    v-if="previewGroups.length"
                    :entity="previewCardEntity"
                    :groups="previewGroups"
                    :runtime="previewRuntime"
                    :density="CHARACTERISTIC_CARD_DENSITY.icon"
                    class="border-0 bg-transparent p-0 shadow-none ring-0"
                />
                <div v-if="previewCompetenceGroups.length" class="mt-1.5 border-t border-base-300/80 pt-1">
                    <p class="mb-0.5 text-[10px] font-semibold uppercase tracking-wide text-primary-300/90 leading-none">
                        Compétences
                    </p>
                    <CharacteristicsCard
                        :entity="previewCardEntity"
                        :groups="previewCompetenceGroups"
                        :runtime="previewRuntime"
                        :density="CHARACTERISTIC_CARD_DENSITY.icon"
                        class="border-0 bg-transparent p-0 shadow-none ring-0"
                    />
                </div>
            </aside>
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

<style scoped>
.creature-edit-runtime-preview :deep(.characteristics-card) {
    padding: 0;
}
.creature-edit-runtime-preview :deep(.characteristic-group) {
    margin-bottom: 0.15rem;
}
.creature-edit-runtime-preview :deep(.characteristic-group:last-child) {
    margin-bottom: 0;
}
.creature-edit-runtime-preview :deep(.characteristic-group h4) {
    margin-bottom: 0.1rem;
    font-size: 0.6rem;
    line-height: 1.1;
    letter-spacing: 0.04em;
}
.creature-edit-runtime-preview :deep(.characteristic-group__items) {
    gap: 0.15rem 0.35rem;
}
</style>
