<script setup>
/**
 * Éditeur Inertia des totaux / contextes composables d’une créature liée (monstre ou PNJ).
 *
 * Une catégorie à la fois (onglets collés). Les aides Total / Contexte sont des
 * infobulles. La colonne de droite reprend la vue minimale et suit la saisie.
 */
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from "vue";
import { router, useForm } from "@inertiajs/vue3";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import CharacteristicFormulaField from "@/Pages/Molecules/data-input/CharacteristicFormulaField.vue";
import CreatureComposableCharacteristicRow from "@/Pages/Molecules/entity/CreatureComposableCharacteristicRow.vue";
import CreatureLifeDiceToolsControls from "@/Pages/Molecules/entity/CreatureLifeDiceToolsControls.vue";
import LifeDiceCalculatorModal from "@/Pages/Organismes/entity/LifeDiceCalculatorModal.vue";
import CreatureEditRuntimePreviewPanel from "@/Pages/Molecules/entity/CreatureEditRuntimePreviewPanel.vue";
import { buildCharacteristicKeySuggestionsFromStore } from "@/Composables/characteristic/useCharacteristicKeySuggestions";
import { useCreatureEditPreview } from "@/Composables/entity/useCreatureEditPreview";
import { useCreatureLifeDiceToolsBridge } from "@/Composables/entity/creatureLifeDiceToolsBridge";
import {
    provideCreatureLevelSelection,
    useCreatureLevelSelection,
} from "@/Composables/entity/creatureLevelSelection";
import {
    CREATURE_COMPOSABLE_COLUMNS,
    contextColumnForComposable,
} from "@/Support/Creature/creatureComposableColumns";
import {
    PROFILE_SKILL_MASTERY_COLUMNS,
    clampSkillMasteryTier,
    frenchMasteriesFromProfile,
} from "@/Support/Creature/creatureSkillMasteryMap";
import { buildCreatureComposableEditSections } from "@/Utils/Entity/buildCreatureComposableEditSections";
import { buildCreatureCharacteristicGroups } from "@/Utils/Entity/buildCreatureCharacteristicGroups";
import { buildCreatureCompetenceGroupsByPrimary } from "@/Utils/Entity/buildCreatureCompetenceGroups";
import { abilityModKeyForColumn } from "@/Utils/Entity/creatureCharacteristicGroups.manifest";
import { formatSignedModifier } from "@/Utils/Characteristic/signedNormsDisplay";
import { getByDbColumn } from "@/Composables/store/useCharacteristicsStore";
import {
    getCharacteristicColorStyle,
    getCharacteristicContainerStyle,
} from "@/Composables/entity/useCharacteristicDisplay";
import { normalizeCharacteristicIcon } from "@/Utils/Entity/characteristicTooltipLabels";
import { useCharacteristicLevel } from "@/Utils/Entity/useCharacteristicLevel";
import { useEntityEditEmbed } from "@/Composables/entity/useEntityEditEmbed";
import { inertiaErrorsFromAxios, patchEntityStay } from "@/Utils/entity/patchEntityStay";
import { useNotificationStore } from "@/Composables/store/useNotificationStore";

/** Ordre des onglets d’édition (une catégorie à la fois). */
const EDIT_SECTION_ORDER = [
    "combat",
    "control",
    "abilities",
    "resistances",
    "damages",
    "skills",
];

const { isEmbeddedInModal } = useEntityEditEmbed();
const notificationStore = useNotificationStore();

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
    /**
     * Déplace part des dés + calculateur vers l’aside formule de PV (pont, pas Teleport).
     */
    relocateLifeDiceTools: { type: Boolean, default: false },
    /**
     * Retire les six scores de la grille (repli : ils restent la source carrière).
     */
    lockAbilityScores: { type: Boolean, default: false },
    /**
     * Masque l’aperçu interne : la fiche PNJ a déjà un aperçu collé à droite.
     */
    hideRuntimePreview: { type: Boolean, default: false },
    /**
     * PNJ : le niveau se règle dans Identité, pas une seconde fois ici.
     */
    hideLevelField: { type: Boolean, default: false },
    /**
     * Paliers de maîtrise profil (monstre) : `acrobatics_mastery` → 0|1|2.
     * @type {Record<string, number|string>}
     */
    profileMasteries: { type: Object, default: () => ({}) },
});

const lifeDiceBridge = useCreatureLifeDiceToolsBridge();

const showSkillMasterySwitch = computed(
    () => props.characteristicEntity === "monster",
);

const LOCKED_ABILITY_SCORES = ["strong", "intel", "agi", "chance", "sagesse", "vitality"];

const sections = computed(() => {
    const built = buildCreatureComposableEditSections().map((section) => {
        if (!props.lockAbilityScores) {
            return section;
        }
        return {
            ...section,
            dbColumns: section.dbColumns.filter((column) => !LOCKED_ABILITY_SCORES.includes(column)),
        };
    }).filter((section) => section.dbColumns.length > 0);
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

/**
 * Un 0 numérique n’est pas un total forcé : le champ reste vide.
 *
 * @param {unknown} value
 * @returns {string}
 */
function blankNumericZero(value) {
    const text = value == null ? "" : String(value).trim();
    if (text !== "" && Number(text) === 0 && /^-?\d+(\.\d+)?$/.test(text)) return "";
    return value == null ? "" : String(value);
}

/**
 * @param {Object|null|undefined} creature
 * @param {Record<string, unknown>} [masteries]
 * @returns {Record<string, string|number|null>}
 */
function buildInitialData(creature, masteries = {}) {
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
        data[col] = blankNumericZero(creature?.[col]);
        data[ctx] = creature?.[ctx] ?? "";
    }
    for (const col of PROFILE_SKILL_MASTERY_COLUMNS) {
        data[col] = clampSkillMasteryTier(masteries?.[col] ?? 0);
    }
    return data;
}

const form = useForm(buildInitialData(props.creature, props.profileMasteries));

/**
 * Synchronise le pont aside monstre ↔ formulaire (évite Teleport dans l’arbre aperçu).
 */
function syncLifeDiceBridgeFromForm() {
    if (!props.relocateLifeDiceTools) {
        lifeDiceBridge.active = false;
        lifeDiceBridge.openCalculator = null;
        lifeDiceBridge.lifeDiceTotalError = "";
        return;
    }
    lifeDiceBridge.active = true;
    const next = form.life_dice_total ?? "";
    if (String(lifeDiceBridge.lifeDiceTotal ?? "") !== String(next)) {
        lifeDiceBridge.lifeDiceTotal = next;
    }
    lifeDiceBridge.lifeDiceTotalError = form.errors?.life_dice_total
        ? String(form.errors.life_dice_total)
        : "";
    lifeDiceBridge.openCalculator = () => {
        calculatorOpen.value = true;
    };
}

watch(
    () => [props.creature, props.profileMasteries],
    ([creature, masteries]) => {
        if (!creature) return;
        const next = buildInitialData(creature, masteries || {});
        Object.keys(next).forEach((key) => {
            form[key] = next[key];
        });
    },
    { deep: true },
);

watch(
    () => [props.relocateLifeDiceTools, form.life_dice_total, form.errors?.life_dice_total],
    () => syncLifeDiceBridgeFromForm(),
    { immediate: true },
);

watch(
    () => lifeDiceBridge.lifeDiceTotal,
    (value) => {
        if (!props.relocateLifeDiceTools) return;
        const next = value == null ? "" : value;
        if (String(form.life_dice_total ?? "") !== String(next)) {
            form.life_dice_total = next;
        }
    },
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
    if (showSkillMasterySwitch.value) {
        for (const col of PROFILE_SKILL_MASTERY_COLUMNS) {
            out[col] = String(clampSkillMasteryTier(form[col]));
        }
    }
    return out;
});

/** Créature + paliers FR pour tags M/E de l’aperçu compétences. */
const creatureForCompetencePreview = computed(() => {
    if (!showSkillMasterySwitch.value) {
        return props.creature;
    }
    /** @type {Record<string, number>} */
    const profile = {};
    for (const col of PROFILE_SKILL_MASTERY_COLUMNS) {
        profile[col] = clampSkillMasteryTier(form[col]);
    }
    return {
        ...props.creature,
        ...frenchMasteriesFromProfile(profile),
    };
});

const safePreviewLevel = computed(() => {
    const n = Number(previewLevel.value);
    if (!Number.isInteger(n) || n < 1 || n > 30) return 1;
    return n;
});

/** Niveau envoyé au calcul : null tant qu’il est dans le domaine, pour obtenir tout le tableau. */
const previewRequestLevel = computed(() => {
    const options = useCharacteristicLevel(String(form.level ?? "")).options;
    if (options.includes(safePreviewLevel.value)) return null;
    return safePreviewLevel.value;
});

const { runtime: previewRuntime, loading: previewLoading } = useCreatureEditPreview(
    () => props.creature?.id,
    statsEntity,
    draftOverrides,
    previewRequestLevel,
);

/**
 * Formule affichée et totaux par niveau, lus sur l’aperçu runtime.
 * Pour les 6 scores, ajoute aussi les modificateurs dérivés (lecture seule).
 *
 * @param {string} column
 * @returns {{
 *   formulaDisplay: string,
 *   levelRows: Array<{ level: number, total: string }>,
 *   modifierRows: Array<{ level: number, total: string }>,
 * }}
 */
function previewForColumn(column) {
    const def = getByDbColumn(
        "creature",
        column,
        props.characteristicEntity === "*" ? "" : props.characteristicEntity,
    );
    const key = def?.key || `${column}_creature`;
    const levels = previewRuntime.value?.levels;
    const list = Array.isArray(levels) ? levels : [];
    const read = (entry) => entry?.characteristics?.[key] || entry?.characteristics?.[`${column}_creature`];
    const first = read(list[0]);
    const modKey = abilityModKeyForColumn(column);
    return {
        formulaDisplay: first?.formula_display ? String(first.formula_display) : "",
        levelRows: list.map((entry) => {
            const total = read(entry)?.total;
            const shown =
                total == null || total === ""
                    ? "—"
                    : Number.isFinite(Number(total))
                      ? String(Math.round(Number(total)))
                      : String(total);
            return { level: entry.level, total: shown };
        }),
        modifierRows: modKey
            ? list.map((entry) => {
                  const total = entry?.characteristics?.[modKey]?.total;
                  return {
                      level: entry.level,
                      total: formatSignedModifier(
                          total == null || total === ""
                              ? null
                              : Number.isFinite(Number(total))
                                ? Math.round(Number(total))
                                : total,
                      ),
                  };
              })
            : [],
    };
}

const columnPreviews = computed(() => {
    /** @type {Record<string, { formulaDisplay: string, levelRows: Array<{ level: number, total: string }>, modifierRows: Array<{ level: number, total: string }> }>} */
    const out = {};
    for (const column of CREATURE_COMPOSABLE_COLUMNS) {
        out[column] = previewForColumn(column);
    }
    return out;
});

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
        levelEffective: safePreviewLevel.value,
    }),
);

const previewCompetenceGroups = computed(() =>
    buildCreatureCompetenceGroupsByPrimary(creatureForCompetencePreview.value, {
        runtime: previewRuntime.value,
        includeZero: true,
        preferShortName: true,
    }),
);

const stickyTop = ref(8);
const layoutRootRef = ref(null);
const previewAnchorRef = ref(null);
const previewPanelRef = ref(null);
/** Position simulée « sticky » enfermée dans le bloc caractéristiques. */
const previewBox = ref({
    left: 0,
    width: 0,
    top: 0,
    maxHeight: 0,
    visible: false,
});
/** L’aperçu ne réserve plus de colonne : les cartes ont la même largeur que le niveau. */
const previewFits = ref(false);
const previewOpen = ref(false);
let headerResizeObserver = null;
let layoutResizeObserver = null;
let panelResizeObserver = null;
let mainScrollEl = null;

/**
 * Sticky CSS cassé par overflow-x-clip : sticky simulé dans le bloc caracs.
 *
 * Plancher = hauteur nav site + hauteur entête d’édition (+ marge).
 * Jamais de getBoundingClientRect().bottom seul : trop fragile au montage.
 */
function measurePreviewFloorPx() {
    const gap = 12;
    const main = document.getElementById("main-content");
    // Nav site ouverte → #main-content a pt-18 (h-18) ; fermée → 0.
    const siteHeaderH = main
        ? Number.parseFloat(window.getComputedStyle(main).paddingTop) || 0
        : 0;

    // Spacer in-flow de EntityEditHeader = hauteur réelle de la barre d’édition.
    const editSpacer = document.querySelector(".entity-edit-header-anchor");
    const editFixed = document.querySelector("[data-cy='entity-edit-header']");
    const spacerStyleH = editSpacer
        ? Number.parseFloat(editSpacer.style.height) || 0
        : 0;
    const editHeaderH = Math.max(
        editSpacer?.offsetHeight || 0,
        spacerStyleH,
        editFixed?.offsetHeight || 0,
        editFixed ? editFixed.getBoundingClientRect().height : 0,
        72, // repli EntityEditHeader (anchorStyle)
    );

    // Ceinture : bas réel de la barre fixed si elle est déjà posée.
    const editBottom = editFixed ? editFixed.getBoundingClientRect().bottom : 0;
    const bySum = siteHeaderH + editHeaderH + gap;
    const byBottom = editBottom > 0 ? editBottom + gap : 0;

    return Math.round(Math.max(bySum, byBottom, siteHeaderH + gap));
}

function syncStickyTop() {
    stickyTop.value = measurePreviewFloorPx();
}

function ensureHeaderObservers() {
    if (typeof ResizeObserver === "undefined") return;
    const editSpacer = document.querySelector(".entity-edit-header-anchor");
    const editFixed = document.querySelector("[data-cy='entity-edit-header']");
    if (!editSpacer && !editFixed) return;
    if (headerResizeObserver) return;
    headerResizeObserver = new ResizeObserver(() => syncPreviewBox());
    if (editSpacer) headerResizeObserver.observe(editSpacer);
    if (editFixed) headerResizeObserver.observe(editFixed);
    const main = document.getElementById("main-content");
    if (main) headerResizeObserver.observe(main);
}

function syncPreviewBox() {
    ensureHeaderObservers();
    syncStickyTop();
    const blockEl = layoutRootRef.value;
    const anchorEl = previewAnchorRef.value;
    if (!blockEl || !anchorEl || !previewOpen.value || !previewFits.value) {
        previewBox.value = { left: 0, width: 0, top: 0, maxHeight: 0, visible: false };
        return;
    }

    const block = blockEl.getBoundingClientRect();
    const anchor = anchorEl.getBoundingClientRect();
    const floor = stickyTop.value;
    const gap = 8;

    // Jamais au-dessus du plancher (nav + entête édition) ; suit le bloc sinon.
    const top = Math.max(floor, block.top);
    const maxHeight = Math.max(
        0,
        Math.min(window.innerHeight - top - gap, block.bottom - top),
    );

    const visible =
        previewFits.value
        && block.bottom > floor
        && block.top < window.innerHeight
        && maxHeight > 32;

    previewBox.value = {
        left: Math.round(anchor.left),
        width: Math.round(anchor.width),
        top: Math.round(top),
        maxHeight: Math.round(maxHeight),
        visible,
    };
}

const previewFixedStyle = computed(() => ({
    position: "fixed",
    top: `${previewBox.value.top}px`,
    left: `${previewBox.value.left}px`,
    width: `${Math.max(previewBox.value.width, 1)}px`,
    maxHeight: `${Math.max(previewBox.value.maxHeight, 1)}px`,
    zIndex: "35",
    // Garder le nœud mesurable (pas display:none) pour calculer l’arrêt en bas du bloc.
    visibility: previewBox.value.visible ? "visible" : "hidden",
    pointerEvents: previewBox.value.visible ? "auto" : "none",
}));

/**
 * @param {number} width
 */
function syncPreviewFits() {
    previewFits.value = false;
}

function togglePreview() {
    previewOpen.value = !previewOpen.value;
}

onMounted(() => {
    syncPreviewBox();
    window.addEventListener("resize", syncPreviewBox);
    mainScrollEl = document.getElementById("main-content");
    mainScrollEl?.addEventListener("scroll", syncPreviewBox, { passive: true });

    if (layoutRootRef.value && typeof ResizeObserver !== "undefined") {
        layoutResizeObserver = new ResizeObserver((entries) => {
            const entry = entries[0];
            if (!entry) return;
            syncPreviewFits();
            syncPreviewBox();
        });
        layoutResizeObserver.observe(layoutRootRef.value);
        syncPreviewFits();
    }

    // Entête édition téléportée : souvent absente au 1er tick.
    requestAnimationFrame(() => {
        ensureHeaderObservers();
        syncPreviewBox();
        requestAnimationFrame(() => syncPreviewBox());
    });
});

onUnmounted(() => {
    window.removeEventListener("resize", syncPreviewBox);
    mainScrollEl?.removeEventListener("scroll", syncPreviewBox);
    mainScrollEl = null;
    headerResizeObserver?.disconnect();
    layoutResizeObserver?.disconnect();
    panelResizeObserver?.disconnect();
    headerResizeObserver = null;
    layoutResizeObserver = null;
    panelResizeObserver = null;
    if (props.relocateLifeDiceTools) {
        lifeDiceBridge.active = false;
        lifeDiceBridge.openCalculator = null;
        lifeDiceBridge.lifeDiceTotalError = "";
    }
});

watch([previewOpen, previewFits], async () => {
    await nextTick();
    requestAnimationFrame(() => {
        if (previewPanelRef.value && typeof ResizeObserver !== "undefined") {
            panelResizeObserver?.disconnect();
            panelResizeObserver = new ResizeObserver(() => syncPreviewBox());
            panelResizeObserver.observe(previewPanelRef.value);
        }
        syncPreviewBox();
    });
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
        if (props.hideLevelField) {
            const rest = { ...data };
            delete rest.level;
            return rest;
        }
        return data;
    }

    // Header Enregistrer : n’envoyer que les écarts, sinon les "" vident PM/PO en base.
    const initial = buildInitialData(props.creature, props.profileMasteries);
    /** @type {Record<string, unknown>} */
    const payload = {};
    Object.keys(data).forEach((key) => {
        if (props.hideLevelField && key === "level") {
            return;
        }
        const next = data[key] == null ? "" : String(data[key]);
        const prev = initial[key] == null ? "" : String(initial[key]);
        if (next !== prev) {
            payload[key] = data[key];
        }
    });
    return payload;
}

function updateUrl() {
    return route(props.updateRouteName, { [props.updateRouteParamName]: props.entityId });
}

/**
 * Enregistre sans quitter l’édition (modal : JSON ; page : retour sur Modifier).
 *
 * @param {Record<string, unknown>} payload
 * @param {boolean} [trackForm=false]
 */
async function persistWithoutLeaving(payload, trackForm = false) {
    if (isEmbeddedInModal.value) {
        if (trackForm) {
            form.processing = true;
            form.clearErrors();
        }
        try {
            await patchEntityStay(updateUrl(), payload);
            if (trackForm) {
                form.defaults();
            }
            notificationStore.success("Modifications enregistrées avec succès", {
                duration: 3000,
                placement: "top-right",
            });
        } catch (error) {
            const errors = inertiaErrorsFromAxios(error);
            if (errors && trackForm) {
                form.setError(errors);
            }
            const first = errors ? Object.values(errors).find((msg) => String(msg).trim() !== "") : null;
            notificationStore.error(first || "Erreur lors de la sauvegarde.", {
                duration: 8000,
                placement: "top-right",
            });
        } finally {
            if (trackForm) {
                form.processing = false;
            }
        }
        return;
    }
    if (trackForm) {
        form.transform((data) => ({ ...data, redirect_after_update: "edit" }));
        form.patch(updateUrl(), {
            preserveScroll: true,
            onFinish: () => form.transform((data) => data),
        });
        return;
    }
    router.patch(updateUrl(), { ...payload, redirect_after_update: "edit" }, { preserveScroll: true });
}

function submit() {
    ensureLevel();
    persistWithoutLeaving(form.data(), true);
}

defineExpose({
    getSubmitPayload,
    draftOverrides,
    submit,
});

/**
 * @param {{ lifeDiceTotal: number, clearExplicitLife: boolean, lifeFormula: string|null }} payload
 */
function onCalculatorApply(payload) {
    if (payload.lifeDiceTotal !== null && payload.lifeDiceTotal !== undefined && payload.lifeDiceTotal !== "") {
        form.life_dice_total = payload.lifeDiceTotal;
    }
    if (payload.clearExplicitLife) {
        form.life = "";
    }
    /** @type {Record<string, number|string|null>} */
    const data = {};
    if (payload.lifeDiceTotal !== null && payload.lifeDiceTotal !== undefined && payload.lifeDiceTotal !== "") {
        data.life_dice_total = payload.lifeDiceTotal;
    }
    if (payload.clearExplicitLife) {
        data.life = "";
    }
    if (props.lifeDiceSource === "formula" && payload.lifeFormula) {
        data.life_formula = payload.lifeFormula;
    }
    if (props.lifeDiceSource === "class" && payload.lifeDice) {
        data.life_dice = payload.lifeDice;
    }
    persistWithoutLeaving(data, false);
}
</script>

<template>
    <div class="creature-composable-editor space-y-3">
        <div
            class="flex flex-wrap items-end gap-3 rounded-lg border border-base-300/70 bg-base-100/40 p-2"
            :style="levelContainerStyle"
        >
            <div v-if="!hideLevelField" class="flex min-w-0 flex-1 items-start gap-2">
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
                    hint="Nombre 6, liste 2;4;5;7, fourchette 1|7 ou {[agilite]}|{[force]} (la première borne est la plus petite). Le tiret est une soustraction, pas une fourchette. Dé 2d6 ou {[niveau] - 1}d{[force] + 2}. Pas un dé et une fourchette ensemble. Formule {[invocateur]/2}."
                    :allow-domains="true"
                    placeholder="6 ou 2;4;7 ou 1|5"
                    :preview-variables="previewVariables"
                    class="min-w-0 flex-1"
                />
            </div>
            <CreatureLifeDiceToolsControls
                v-if="!relocateLifeDiceTools"
                v-model="form.life_dice_total"
                :error="form.errors.life_dice_total || ''"
                @open-calculator="calculatorOpen = true"
            />
        </div>
        <p v-if="!hideLevelField && form.errors.level" class="text-xs text-error">{{ form.errors.level }}</p>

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
                            v-if="!hideRuntimePreview"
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
                        :formula-display="columnPreviews[col]?.formulaDisplay || ''"
                        :level-rows="columnPreviews[col]?.levelRows || []"
                        :modifier-level-rows="columnPreviews[col]?.modifierRows || []"
                        :level-rows-loading="previewLoading"
                        :advice-level="safePreviewLevel"
                        :show-mastery-switch="showSkillMasterySwitch"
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
                        v-if="!hideRuntimePreview && previewOpen && !previewFits"
                        id="creature-edit-runtime-preview"
                        class="creature-edit-runtime-preview absolute inset-x-0 top-0 z-40 max-h-[min(70vh,calc(100vh-8rem))] overflow-y-auto overscroll-contain scrollbar-hide rounded-lg border border-primary/20 bg-base-100 p-2 shadow-xl"
                        data-cy="creature-edit-runtime-preview"
                        aria-label="Vue d'ensemble des caractéristiques"
                    >
                        <CreatureEditRuntimePreviewPanel
                            v-model:preview-level="previewLevel"
                            :preview-loading="previewLoading"
                            :preview-card-entity="previewCardEntity"
                            :preview-groups="previewGroups"
                            :preview-competence-groups="previewCompetenceGroups"
                            :preview-runtime="previewRuntime"
                        />
                    </aside>
                </div>
            </div>

            <!-- Ancre de colonne : largeur + borne du sticky simulé (Teleport/fixed). -->
            <div
                v-if="!hideRuntimePreview && previewOpen && previewFits"
                ref="previewAnchorRef"
                class="pointer-events-none min-h-full w-full"
                aria-hidden="true"
            />
        </div>

        <Teleport to="body">
            <aside
                v-if="!hideRuntimePreview && previewOpen && previewFits"
                ref="previewPanelRef"
                id="creature-edit-runtime-preview"
                class="creature-edit-runtime-preview overflow-y-auto overscroll-contain scrollbar-hide rounded-lg border border-primary/20 bg-base-100 p-2 shadow-lg"
                :style="previewFixedStyle"
                data-cy="creature-edit-runtime-preview"
                aria-label="Vue d'ensemble des caractéristiques"
            >
                <CreatureEditRuntimePreviewPanel
                    v-model:preview-level="previewLevel"
                    :preview-loading="previewLoading"
                    :preview-card-entity="previewCardEntity"
                    :preview-groups="previewGroups"
                    :preview-competence-groups="previewCompetenceGroups"
                    :preview-runtime="previewRuntime"
                />
            </aside>
        </Teleport>

        <LifeDiceCalculatorModal
            :open="calculatorOpen"
            :source-type="lifeDiceSource"
            :class-life-dice="classLifeDice"
            :life-formula="lifeFormula"
            :level="form.level || creature?.level || 1"
            :vitality-modifier="vitalityModifier"
            :equipment-bonus="0"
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
