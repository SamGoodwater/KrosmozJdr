<script setup>
/**
 * NpcViewFull — Vue Full pour NPC
 *
 * @description
 * Fiche complète d’un PNJ (coquille narrative + kit Creature), sans panneau DofusDB.
 */
import { computed, onBeforeUnmount, ref, watch } from "vue";
import { scenarioIdsFromEntity, usePlayLogStore } from "@/Composables/store/usePlayLogStore";
import { usePlayLogAssignment } from "@/Composables/play/usePlayLogAssignment";
import PlayLogAssignModal from "@/Pages/Organismes/play/PlayLogAssignModal.vue";
import { provideCharacteristicRuntime } from "@/Composables/entity/characteristicRuntimeContext";
import {
    provideCreatureLevelSelection,
    useCreatureLevelSelection,
} from "@/Composables/entity/creatureLevelSelection";
import { router } from "@inertiajs/vue3";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import Badge from "@/Pages/Atoms/data-display/Badge.vue";
import CellRenderer from "@/Pages/Atoms/data-display/CellRenderer.vue";
import Tooltip from "@/Pages/Atoms/feedback/Tooltip.vue";
import EntityActions from "@/Pages/Organismes/entity/EntityActions.vue";
import CreatureSheetHeader from "@/Pages/Molecules/entity/shared/CreatureSheetHeader.vue";
import CreatureSheetMeta from "@/Pages/Molecules/entity/shared/CreatureSheetMeta.vue";
import CreatureSheetCareer from "@/Pages/Molecules/entity/shared/CreatureSheetCareer.vue";
import ImageViewer from "@/Pages/Molecules/data-display/ImageViewer.vue";
import CreatureSheetStats from "@/Pages/Organismes/entity/CreatureSheetStats.vue";
import CreatureSheetEditLayer from "@/Pages/Organismes/entity/CreatureSheetEditLayer.vue";
import CreatureSheetIdentityEditor from "@/Pages/Organismes/entity/CreatureSheetIdentityEditor.vue";
import CreatureSkillBoard from "@/Pages/Molecules/entity/shared/CreatureSkillBoard.vue";
import CreatureTemporaryEffects from "@/Pages/Molecules/entity/shared/CreatureTemporaryEffects.vue";
import { buildCreatureCharacteristicGroups } from "@/Utils/Entity/buildCreatureCharacteristicGroups";
import { buildCreatureCompetenceGroupsByPrimary } from "@/Utils/Entity/buildCreatureCompetenceGroups";
import { useCreatureResolvedStats } from "@/Composables/entity/useCreatureResolvedStats";
import { useRefreshCreatureStatsAfterKitSurface } from "@/Composables/entity/useRefreshCreatureStatsAfterKitSurface";
import { useCopyToClipboard } from "@/Composables/utils/useCopyToClipboard";
import { useDownloadPdf } from "@/Composables/utils/useDownloadPdf";
import { useEntityActionDispatcher } from "@/Composables/entity/useEntityActionDispatcher";
import EntityDofusdbRefreshPanel from "@/Pages/Molecules/entity/EntityDofusdbRefreshPanel.vue";
import { getEntityRouteConfig, resolveEntityRouteUrl } from "@/Composables/entity/entityRouteRegistry";
import { usePermissions } from "@/Composables/permissions/usePermissions";
import { getNpcFieldDescriptors } from "@/Entities/npc/npc-descriptors";
import { resolveEntityFieldUi, resolveEntityBadgeUi } from "@/Utils/Entity/entity-view-ui";
import CreatureLevelSelect from "@/Pages/Molecules/entity/shared/CreatureLevelSelect.vue";
import CreatureMasteriesRead from "@/Pages/Molecules/entity/shared/CreatureMasteriesRead.vue";
import NpcGrimoireRead from "@/Pages/Molecules/entity/npc/NpcGrimoireRead.vue";
import NpcKitRead from "@/Pages/Molecules/entity/npc/NpcKitRead.vue";
import ShopViewText from "@/Pages/Molecules/entity/shop/ShopViewText.vue";
import EntityFullMetadataBlock from "@/Pages/Molecules/entity/shared/EntityFullMetadataBlock.vue";
import RichTextReadonlyView from "@/Pages/Molecules/data-display/RichTextReadonlyView.vue";
import { specializationSlugFromName } from "@/Utils/entity/specializationStyles";
import { creatureHeaderUnknownToDash } from "@/Utils/entity/creatureSheetHeader";
import { applyLifeDiceToEntity, formatLifeDieLabel, resolveCreatureLifeDie } from "@/Utils/entity/creatureLifeDie";
import { breedLogoFemaleUrl } from "@/Utils/entity/breedImages";
import { resolveNpcPortraitUrl } from "@/Utils/entity/entityThumb";
import {
    careerMasterySlotsAtLevel,
    careerRowsAtPlayLevel,
    mergeCareerLinkedItems,
} from "@/Utils/entity/npcCareerSheetLevel";

const props = defineProps({
    npc: {
        type: Object,
        required: true,
    },
    showActions: {
        type: Boolean,
        default: true,
    },
    inModal: {
        type: Boolean,
        default: false,
    },
    titleTag: {
        type: String,
        default: "h2",
        validator: (v) => ["h1", "h2", "h3"].includes(v),
    },
    tableMeta: {
        type: Object,
        default: () => ({}),
    },
    characteristicRuntime: { type: Object, default: null },
    sheetEditing: { type: Boolean, default: false },
});

const playAssignOpen = ref(false);

const emit = defineEmits(["edit", "copy-link", "download-pdf", "refresh", "view", "quick-view", "delete", "action", "sheet-edit", "sheet-saved", "sheet-cancel", "sheet-deleted"]);

const { copyToClipboard } = useCopyToClipboard();
const { downloadPdf } = useDownloadPdf("npc");
const { dispatchEntityAction, refreshConfirm, confirmPendingRefresh, cancelPendingRefresh, submitAiConvert, submitAiInject, confirmUpdateDiffSave, confirmUpdateDiffRestore } =
    useEntityActionDispatcher("npcs", {
        onRefresh: () => router.reload({ only: ["npc", "characteristicRuntime"] }),
    });
const permissions = usePermissions();

const ctx = computed(() => {
    const capabilities = {
        viewAny: permissions.can("npcs", "viewAny") || permissions.can("npc", "viewAny"),
        createAny: permissions.can("npcs", "createAny") || permissions.can("npc", "createAny"),
        updateAny: permissions.can("npcs", "updateAny") || permissions.can("npc", "updateAny"),
        deleteAny: permissions.can("npcs", "deleteAny") || permissions.can("npc", "deleteAny"),
        manageAny: permissions.can("npcs", "manageAny") || permissions.can("npc", "manageAny"),
    };
    return { capabilities, meta: { capabilities } };
});

const descriptors = computed(() => getNpcFieldDescriptors(ctx.value));

const canShowField = (fieldKey) => {
    const desc = descriptors.value?.[fieldKey];
    if (!desc) return false;
    const visibleIf = desc?.permissions?.visibleIf || desc?.visibleIf;
    if (typeof visibleIf === "function") {
        try {
            return Boolean(visibleIf(ctx.value));
        } catch (e) {
            console.warn("[NpcViewFull] visibleIf failed for", fieldKey, e);
            return false;
        }
    }
    return true;
};

/** Sélecteur de niveau (badge) à côté du titre — un seul emplacement. */
const showLevelSelect = computed(() => canShowField("creature_level"));

const isEmptyMetaCell = (cell) => {
    if (!cell) return true;
    if (cell.type === "chips") return !(cell.params?.items?.length > 0);
    const v = cell.value;
    return v === null || v === undefined || ["", "-", "—"].includes(String(v).trim());
};

const detailFields = computed(() =>
    ["size", "weight", "age", "creature_location"]
        .filter((key) => canShowField(key) && !isEmptyMetaCell(getCell(key))),
);

const resolvedLifeDie = computed(() =>
    resolveCreatureLifeDie({
        lifeDice: creatureData.value?.life_dice ?? creatureData.value?.lifeDice,
        breedLifeDice: breedData.value?.life_dice || breedData.value?.lifeDice,
    }),
);
const lifeDieLabel = computed(() => formatLifeDieLabel(resolvedLifeDie.value));
const lifeDieCell = computed(() => ({ type: "text", value: lifeDieLabel.value || "-" }));

const userCanEditFields = computed(() =>
    ["read_level", "write_level"].filter(canShowField),
);

const technicalFields = computed(() =>
    ["created_at", "updated_at"].filter(canShowField),
);

const hasRelationsChips = computed(() => {
    const cell = props.npc.toCell("npc_summary_relations", {
        size: "lg",
        context: "extended",
    });
    const items = cell?.params?.items;
    return Array.isArray(items) && items.length > 0;
});

const getFieldUi = (fieldKey) =>
    resolveEntityFieldUi({
        fieldKey,
        descriptors: descriptors.value,
        tableMeta: props.tableMeta,
        entityType: "npc",
    });

const getFieldLabel = (fieldKey) => getFieldUi(fieldKey).label;
const getFieldTooltip = (fieldKey) => getFieldUi(fieldKey).tooltip;
const getFieldIcon = (fieldKey) => getFieldUi(fieldKey).icon;
const getFieldIconStyle = (fieldKey) => {
    const color = getFieldUi(fieldKey).color;
    return color ? { color } : undefined;
};

/**
 * Cellule secondaire à plat : icône + valeur, sans badge qui alourdit la 2e ligne.
 *
 * @param {string} fieldKey
 * @returns {Object}
 */
const getMetaCell = (fieldKey) => {
    const cell = getCell(fieldKey);
    const items = cell?.type === "chips" ? cell?.params?.items : null;
    if (Array.isArray(items) && items.length === 1) {
        const v = creatureHeaderUnknownToDash(items[0]?.value ?? items[0]?.label ?? "");
        return { type: "text", value: String(v), params: { tooltip: cell?.params?.tooltip } };
    }
    if (cell?.type === "badge") {
        return { type: "text", value: String(cell.value ?? ""), params: { tooltip: cell?.params?.tooltip } };
    }
    const display = creatureHeaderUnknownToDash(cell?.value);
    if (display && display !== String(cell?.value ?? "").trim()) {
        return { ...cell, type: "text", value: display };
    }
    return cell;
};

const getCell = (fieldKey) => {
    return props.npc.toCell(fieldKey, {
        size: "lg",
        context: "extended",
    });
};

const creatureData = computed(() => props.npc?.creature ?? props.npc?._data?.creature ?? null);
const creatureIdForStats = computed(() => creatureData.value?.id ?? null);
const { runtime: creatureRuntimeStats, refresh: refreshCreatureStats } = useCreatureResolvedStats(creatureIdForStats, "npc");
useRefreshCreatureStatsAfterKitSurface({
    refresh: refreshCreatureStats,
    reloadOnly: ["npc", "characteristicRuntime"],
    inModal: () => props.inModal,
});

const levelSelection = useCreatureLevelSelection({
    levelRaw: () => creatureData.value?.level ?? null,
    creatureId: creatureIdForStats,
    baseRuntime: () => props.characteristicRuntime ?? creatureRuntimeStats.value ?? null,
    entity: "npc",
});
provideCreatureLevelSelection(levelSelection);
const effectiveRuntime = levelSelection.runtime;
const levelEffective = levelSelection.levelEffective;
provideCharacteristicRuntime(effectiveRuntime);

const playLog = usePlayLogStore();
watch(
    [creatureIdForStats, levelEffective, () => props.npc?.scenarios],
    () => {
        playLog.setSheetContext({
            creatureId: creatureIdForStats.value,
            level: levelEffective.value,
            scenarioIds: scenarioIdsFromEntity(props.npc?.scenarios),
        });
        if (playLog.sheetScenarioIds.length) {
            void playLog.preferSheetScenario();
        }
    },
    { immediate: true },
);
onBeforeUnmount(() => {
    playLog.clearSheetContext();
});

const { assignment: playAssignment } = usePlayLogAssignment(creatureIdForStats);

const actionsContext = computed(() => {
    const base = props.inModal
        ? { inPanel: false, inModal: true, surface: "modal", viewMode: "full", modalMode: "view" }
        : { inPanel: false, inPage: true, surface: "page", viewMode: "full" };
    return {
        ...base,
        playAssignName: props.npc?.creature?.name || props.npc?.name || "",
        playCanAssignSelf: Boolean(playAssignment.value?.can_assign_self),
        playCanAssignOthers: Boolean(playAssignment.value?.can_assign_others),
        playCanUnassign: Boolean(playAssignment.value?.can_unassign),
    };
});

const creatureCharacteristicsGroups = computed(() =>
    buildCreatureCharacteristicGroups(creatureData.value, {
        runtime: effectiveRuntime.value,
        levelEffective: levelEffective.value,
    }),
);
const competenceGroups = computed(() =>
    buildCreatureCompetenceGroupsByPrimary(creatureData.value, {
        includeZero: true,
        runtime: effectiveRuntime.value,
    }),
);
const hasCreatureCharacteristics = computed(() => !!creatureData.value);

const linkedLanguages = computed(() => {
    const raw = props.npc?._data?.languages ?? props.npc?.languages;
    const linked = Array.isArray(raw) ? raw : [];
    return mergeCareerLinkedItems(linked, careerSheet.value?.presented?.languages, levelEffective.value);
});
const linkedCreatureTraits = computed(() => {
    const raw = Array.isArray(traitOverride.value)
        ? traitOverride.value
        : (
            props.npc?._data?.creature?.creatureTraits ??
            props.npc?.creature?.creatureTraits ??
            []
        );
    const linked = Array.isArray(raw) ? raw : [];
    return mergeCareerLinkedItems(linked, careerSheet.value?.presented?.traits, levelEffective.value);
});

/**
 * @param {object} payload
 */
function onSheetStatsChanged(payload) {
    if (payload?.career_sheet) careerSheetOverride.value = payload.career_sheet;
    if (Array.isArray(payload?.creature_traits)) traitOverride.value = payload.creature_traits;
    refreshCreatureStats();
    if (payload?.life_dice !== undefined || payload?.life_dice_total !== undefined) {
        applyLifeDiceToEntity(props.npc, payload);
        if (!props.inModal) {
            router.reload({ only: ["npc", "characteristicRuntime"] });
        }
    }
}

const linkedSpells = computed(() => {
    const fromNpc = props.npc?.spells ?? props.npc?._data?.spells;
    if (Array.isArray(fromNpc) && fromNpc.length > 0) return fromNpc;
    const raw = creatureData.value?.spells;
    return Array.isArray(raw) ? raw : [];
});
const npcGrimoire = computed(
    () => props.npc?.grimoire || props.npc?._data?.grimoire || null,
);
const hasGrimoireSection = computed(() => {
    if (canEditKit.value) return true;
    const sheet = npcGrimoire.value;
    if (!sheet) return linkedSpells.value.length > 0;
    return (
        (sheet.class_spells?.length || 0)
        + (sheet.extra_spells?.length || 0)
        + (sheet.capabilities?.length || 0)
        + (sheet.extra_capabilities?.length || 0)
        + (sheet.aptitudes?.length || 0)
        + (sheet.extra_aptitudes?.length || 0)
    ) > 0;
});
const npcPortraitUrl = computed(() => resolveNpcPortraitUrl(props.npc));
const breedData = computed(() => props.npc?.breed ?? props.npc?._data?.breed ?? null);
const specializationData = computed(
    () => props.npc?.specialization ?? props.npc?._data?.specialization ?? null,
);
const specializationStyleKey = computed(() => {
    const raw =
        props.npc?.specializationStyle
        ?? props.npc?._data?.specialization_style
        ?? null;
    return raw && String(raw).trim() ? String(raw).trim() : "";
});
const specializationSlug = computed(() =>
    specializationSlugFromName(specializationData.value?.name),
);
const breedIcon = computed(() => breedLogoFemaleUrl(breedData.value) || "");
const specializationIcon = computed(() => {
    const spec = specializationData.value;
    return spec?.image || spec?._data?.image || "";
});
const showCareerInline = computed(() =>
    Boolean(breedData.value?.name || specializationData.value?.name),
);

const careerSheetOverride = ref(null);
const traitOverride = ref(null);
const careerSheet = computed(() => {
    if (careerSheetOverride.value) return careerSheetOverride.value;
    return props.npc?.career_sheet || props.npc?._data?.career_sheet || null;
});
watch(
    () => props.npc?.career_sheet || props.npc?._data?.career_sheet || null,
    () => {
        careerSheetOverride.value = null;
        traitOverride.value = null;
    },
);

const careerMasteryExtras = computed(() =>
    careerRowsAtPlayLevel(careerSheet.value?.presented?.extras || careerSheet.value?.active?.extras, levelEffective.value),
);

const careerMasteryNotes = computed(() =>
    careerRowsAtPlayLevel(careerSheet.value?.presented?.notes || careerSheet.value?.active?.notes, levelEffective.value),
);

const careerMasterySlots = computed(() =>
    careerMasterySlotsAtLevel(careerSheet.value?.masteries || {}, levelEffective.value),
);

const linkedPanoplies = computed(() => {
    const raw = props.npc?._data?.panoplies ?? props.npc?.panoplies;
    return Array.isArray(raw) ? raw : [];
});
const canEditKit = computed(() => Boolean(props.npc?.canUpdate ?? props.npc?.can?.update ?? props.npc?._data?.can?.update));
const npcEntityId = computed(() => Number(props.npc?.id ?? props.npc?._data?.id ?? 0));
const hasLinkedKit = computed(() => {
    const items = creatureData.value?.items;
    const consumables = creatureData.value?.consumables;
    return (
        canEditKit.value
        || linkedPanoplies.value.length > 0
        || (Array.isArray(items) && items.length > 0)
        || (Array.isArray(consumables) && consumables.length > 0)
        || (Array.isArray(creatureData.value?.resources) && creatureData.value.resources.length > 0)
    );
});

const linkedShop = computed(() => props.npc?._data?.shop ?? props.npc?.shop ?? null);

const storyText = computed(() => {
    const v = props.npc?.story ?? props.npc?._data?.story;
    return v && String(v).trim() ? String(v) : "";
});
const temperamentText = computed(() => {
    const v = props.npc?.temperament ?? props.npc?._data?.temperament;
    return v && String(v).trim() ? String(v) : "";
});
const npcRoleText = computed(() => {
    const v = props.npc?.npc_role ?? props.npc?._data?.npc_role;
    return v && String(v).trim() ? String(v) : "";
});
const canDeleteSheet = computed(() =>
    Boolean(props.npc?.can?.delete ?? props.npc?._data?.can?.delete),
);
const physicalDescription = computed(() => {
    const v = props.npc?.creature?.description ?? props.npc?._data?.creature?.description;
    return v && String(v).trim() ? String(v) : "";
});

const getBadgeColor = (fieldKey) => {
    const colorMap = {
        creature_level: "warning",
        breed: "info",
        size: "secondary",
        state: "neutral",
        read_level: "primary",
        write_level: "secondary",
        created_at: "neutral",
        updated_at: "neutral",
    };
    return resolveEntityBadgeUi({
        fieldKey,
        cell: getCell(fieldKey),
        fieldUi: resolveEntityFieldUi({
            fieldKey,
            descriptors: descriptors.value,
            tableMeta: props.tableMeta,
            entityType: "npc",
        }),
        localColorMap: colorMap,
    }).color;
};

const getBadgeAutoParams = (fieldKey) => {
    const { autoLabel, autoScheme, autoTone } = resolveEntityBadgeUi({
        fieldKey,
        cell: getCell(fieldKey),
        fieldUi: resolveEntityFieldUi({
            fieldKey,
            descriptors: descriptors.value,
            tableMeta: props.tableMeta,
            entityType: "npc",
        }),
    });
    return { autoLabel, autoScheme, autoTone };
};

const asTextCell = (cell) => {
    if (!cell) return { type: "text", value: "-", params: {} };
    const v = cell?.value;
    return {
        type: "text",
        value: v === null || typeof v === "undefined" || String(v) === "" ? "-" : String(v),
        params: cell?.params || {},
    };
};

const handleAction = async (actionKey) => {
    const npcId = props.npc.id;
    if (!npcId) return;

    switch (actionKey) {
        case "view":
            router.visit(route("entities.npcs.show", { npc: npcId }));
            emit("view", props.npc);
            break;
        case "quick-view":
            emit("quick-view", props.npc);
            break;
        case "edit":
            emit("sheet-edit", props.npc);
            emit("edit", props.npc);
            break;
        case "copy-link": {
            const cfg = getEntityRouteConfig("npc");
            const url = resolveEntityRouteUrl("npc", "show", npcId, cfg);
            if (url) {
                await copyToClipboard(`${window.location.origin}${url}`, "Lien du PNJ copié !");
            }
            emit("copy-link", props.npc);
            break;
        }
        case "download-pdf":
            await downloadPdf(npcId);
            emit("download-pdf", props.npc);
            break;
        case "refresh":
            await dispatchEntityAction("refresh", props.npc);
            emit("refresh", props.npc);
            break;
        case "delete":
            emit("delete", props.npc);
            break;
        case "play-assign-self":
            if (creatureIdForStats.value) {
                await playLog.assignCreature(creatureIdForStats.value);
            }
            break;
        case "play-assign":
            playAssignOpen.value = true;
            break;
        case "play-unassign":
            if (creatureIdForStats.value) {
                await playLog.unassignCreature(creatureIdForStats.value);
            }
            break;
        default:
            await dispatchEntityAction(actionKey, props.npc);
    }
};

async function onPlayAssignTo(userId) {
    if (!creatureIdForStats.value) return;
    await playLog.assignCreature(creatureIdForStats.value, userId);
    playAssignOpen.value = false;
}
</script>

<template>
    <div class="space-y-3">
        <CreatureSheetIdentityEditor
            v-if="sheetEditing"
            kind="npc"
            :entity="npc"
            :portrait-url="npcPortraitUrl"
            :can-delete="canDeleteSheet"
            @saved="emit('sheet-saved')"
            @cancel="emit('sheet-cancel')"
            @deleted="emit('sheet-deleted')"
        />
        <CreatureSheetHeader
            v-else
            :has-description="Boolean(physicalDescription)"
            :has-history="Boolean(storyText)"
        >
            <template #media>
                <div
                    class="group relative size-full overflow-hidden rounded-lg"
                    data-cy="npc-full-media"
                >
                    <ImageViewer
                        v-if="npcPortraitUrl"
                        :src="npcPortraitUrl"
                        :alt="npc.creature?.name || 'PNJ'"
                        :caption="npc.creature?.name || ''"
                        preload="hover"
                        :image-props="{
                            rounded: 'lg',
                            fit: 'cover',
                            class: 'h-full w-full',
                        }"
                    />
                    <div
                        v-else
                        class="entity-radius-box flex size-full items-center justify-center border border-base-300 bg-base-200"
                    >
                        <Icon source="fa-solid fa-user" :alt="npc.creature?.name || 'PNJ'" size="lg" class="text-primary-400" />
                    </div>
                </div>
            </template>

            <template #title>
                <component
                    :is="titleTag"
                    class="min-w-0 break-words text-xl font-bold text-primary-100 md:text-2xl"
                >
                    <CellRenderer :cell="getCell('creature_name')" ui-color="primary" />
                </component>
            </template>

            <template v-if="showLevelSelect" #level>
                <CreatureLevelSelect
                    size="lg"
                    hide-label
                    class="shrink-0"
                />
            </template>

            <template v-if="showCareerInline" #career>
                <CreatureSheetCareer
                    kind="npc"
                    :breed-name="breedData?.name || ''"
                    :breed-icon="breedIcon"
                    :specialization-name="specializationData?.name || ''"
                    :specialization-icon="specializationIcon"
                    :style-key="specializationStyleKey"
                    :specialization-slug="specializationSlug"
                />
            </template>

            <template v-if="detailFields.length || lifeDieLabel" #secondary>
                <CreatureSheetMeta
                    v-for="fieldKey in detailFields"
                    :key="fieldKey"
                    :field-key="fieldKey"
                    :cell="getMetaCell(fieldKey)"
                    :label="getFieldLabel(fieldKey)"
                    :icon="getFieldIcon(fieldKey)"
                    :icon-style="getFieldIconStyle(fieldKey)"
                    :tooltip="getFieldTooltip(fieldKey)"
                />
                <CreatureSheetMeta
                    v-if="lifeDieLabel"
                    field-key="life_dice"
                    :cell="lifeDieCell"
                    label="Dé de vie"
                    icon="fa-solid fa-dice-d8"
                    tooltip="Dé de vie"
                />
            </template>

            <template v-if="physicalDescription" #description>
                <RichTextReadonlyView
                    :html="physicalDescription"
                    class="text-sm leading-snug text-primary-200"
                />
            </template>

            <template v-if="storyText" #history>
                <RichTextReadonlyView :html="storyText" class="text-sm text-primary-100" />
            </template>

            <template #actions>
                <div v-if="showActions">
                    <EntityActions
                        entity-type="npcs"
                        :entity="npc"
                        format="buttons"
                        display="icon-only"
                        size="sm"
                        color="primary"
                        :context="actionsContext"
                        @action="handleAction"
                    />
                </div>
            </template>
        </CreatureSheetHeader>

        <section v-if="!sheetEditing && npcRoleText" class="space-y-2" aria-label="Rôle">
            <h3 class="text-xs font-semibold uppercase tracking-wide text-primary-300">Rôle</h3>
            <RichTextReadonlyView :html="npcRoleText" class="text-sm text-primary-100" />
        </section>

        <section v-if="!sheetEditing && temperamentText" class="space-y-2" aria-label="Caractère">
            <h3 class="text-xs font-semibold uppercase tracking-wide text-primary-300">Caractère</h3>
            <RichTextReadonlyView :html="temperamentText" class="text-sm text-primary-100" />
        </section>

        <CreatureSheetEditLayer
            kind="npc"
            :entity-id="npcEntityId"
            :can-edit="canEditKit"
            :level="levelEffective"
            @changed="onSheetStatsChanged"
        >
        <div class="grid grid-cols-1 gap-2 border-t border-base-300 pt-3 xl:grid-cols-[minmax(22.5rem,1fr)_auto_14rem] xl:items-start">
            <section
                v-if="hasCreatureCharacteristics"
                class="order-1 flex w-full min-w-0 justify-center xl:col-start-1 xl:row-start-1"
            >
                <CreatureSheetStats
                    :entity="creatureData"
                    :groups="creatureCharacteristicsGroups"
                    :runtime="effectiveRuntime"
                    :can-edit-vitals="canEditKit"
                    :in-modal="inModal"
                    creature-kind="npc"
                    :hit-die="resolvedLifeDie"
                    :npc-id="npcEntityId"
                    section="generality"
                />
            </section>
            <div class="order-4 min-w-0 xl:col-start-1 xl:row-start-2">
                <CreatureTemporaryEffects
                    :creature-id="creatureIdForStats"
                    :can-edit="canEditKit"
                    entity-kind="npc"
                    :entity-id="npcEntityId"
                    :runtime="effectiveRuntime"
                    :level-effective="levelEffective"
                    @changed="refreshCreatureStats"
                />
            </div>
            <section
                v-if="hasCreatureCharacteristics"
                class="order-2 flex w-full min-w-0 flex-col items-center xl:col-start-2 xl:row-span-2 xl:row-start-1 xl:w-fit xl:max-w-full"
                aria-label="Caractéristiques"
            >
                <CreatureSheetStats
                    :entity="creatureData"
                    :groups="creatureCharacteristicsGroups"
                    :runtime="effectiveRuntime"
                    :can-edit-vitals="canEditKit"
                    :in-modal="inModal"
                    creature-kind="npc"
                    :hit-die="resolvedLifeDie"
                    :npc-id="npcEntityId"
                    section="details"
                    fit
                />
            </section>
            <section
                v-if="competenceGroups.length"
                class="order-3 w-full min-w-0 xl:col-start-3 xl:row-span-3 xl:row-start-1 xl:w-56"
                role="region"
                aria-label="Compétences"
            >
                <CreatureSkillBoard
                    :groups="competenceGroups"
                    :runtime="effectiveRuntime"
                    :level-effective="levelEffective"
                />
            </section>
            <div class="order-5 min-w-0 xl:col-span-2 xl:col-start-1 xl:row-start-3">
                <CreatureMasteriesRead
                    :languages="linkedLanguages"
                    :traits="linkedCreatureTraits"
                    :extras="careerMasteryExtras"
                    :notes="careerMasteryNotes"
                    :language-origins="careerSheet?.presented?.languages || []"
                    :trait-origins="careerSheet?.presented?.traits || []"
                    :language-slots="careerMasterySlots.language_slots || []"
                    :job-slots="careerMasterySlots.job_slots || []"
                    :job-limit="careerMasterySlots.job_limit || 6"
                    :level="levelEffective"
                    :can-edit="canEditKit"
                    :npc-id="npcEntityId"
                />
            </div>
        </div>

        <section
            v-if="hasGrimoireSection"
            class="border-t border-base-300 pt-3"
            role="region"
            aria-label="Sorts, capacités et aptitudes"
        >
            <NpcGrimoireRead
                :npc-id="npcEntityId"
                :grimoire="npcGrimoire"
                :can-edit="canEditKit"
                :table-meta="tableMeta"
                :characteristic-runtime="effectiveRuntime"
                :level-effective="levelEffective"
                layout="sheet"
            />
        </section>

        <section
            v-if="hasLinkedKit"
            class="space-y-3 border-t border-base-300 pt-3"
            role="region"
            aria-label="Inventaire"
        >
            <h3 class="text-xs font-semibold uppercase tracking-wide text-primary-300">Inventaire</h3>
            <NpcKitRead
                :creature="creatureData"
                :panoplies="linkedPanoplies"
                :breed="breedData"
                :table-meta="tableMeta"
                :characteristic-runtime="effectiveRuntime"
                :level-effective="levelEffective"
                paperdoll
                :can-edit="canEditKit"
                :entity-id="npcEntityId"
                section-class="rounded-box border border-base-300 bg-base-100/40 p-3"
                @kit-changed="refreshCreatureStats"
            />
        </section>
        </CreatureSheetEditLayer>

        <section
            v-if="linkedShop"
            class="space-y-2 border-t border-base-300 pt-4"
            role="region"
            aria-label="Boutique"
        >
            <h3 class="text-xs font-semibold uppercase tracking-wide text-primary-300">Boutique</h3>
            <ShopViewText :shop="linkedShop" />
        </section>

        <div
            v-if="canShowField('npc_summary_relations') && hasRelationsChips"
            class="w-full min-w-0 rounded-lg border border-base-300/50 bg-base-100/15 p-2.5"
        >
            <p class="mb-2 text-[11px] font-semibold uppercase tracking-wide text-primary-400">
                Relations & contenus
            </p>
            <CellRenderer
                :cell="getCell('npc_summary_relations')"
                ui-color="primary"
                class="text-sm [&_.inline-flex]:max-w-full [&_.inline-flex]:flex-wrap"
            />
        </div>

        <EntityFullMetadataBlock
            :show="technicalFields.length > 0 || userCanEditFields.length > 0"
            entity-type="npcs"
            :entity="npc"
        >
            <div class="min-w-0 w-full">
                <div v-if="technicalFields.length > 0" class="flex flex-wrap gap-x-6 gap-y-2 text-xs text-primary-200/80">
                    <template v-for="fieldKey in technicalFields" :key="fieldKey">
                        <Tooltip :content="getFieldTooltip(fieldKey)" placement="top">
                            <div class="inline-flex min-w-0 items-center gap-2">
                                <Icon
                                    :source="getFieldIcon(fieldKey)"
                                    :alt="getFieldLabel(fieldKey)"
                                    size="xs"
                                    class="flex-shrink-0 text-primary-300"
                                    :style="getFieldIconStyle(fieldKey)"
                                />
                                <span class="uppercase tracking-wide text-primary-300">{{ getFieldLabel(fieldKey) }}</span>
                                <span class="min-w-0 break-words">
                                    <CellRenderer :cell="asTextCell(getCell(fieldKey))" ui-color="primary" />
                                </span>
                            </div>
                        </Tooltip>
                    </template>
                </div>

                <div v-if="userCanEditFields.length > 0" class="mt-4">
                    <div class="mb-2 text-xs font-semibold uppercase tracking-wide text-primary-300">Paramètres</div>
                    <div class="flex flex-wrap gap-x-6 gap-y-2 text-xs text-primary-200/80">
                        <template v-for="fieldKey in userCanEditFields" :key="fieldKey">
                            <Tooltip :content="getFieldTooltip(fieldKey)" placement="top">
                                <div class="inline-flex min-w-0 items-center gap-2">
                                    <Icon
                                        :source="getFieldIcon(fieldKey)"
                                        :alt="getFieldLabel(fieldKey)"
                                        size="xs"
                                        class="flex-shrink-0 text-primary-300"
                                        :style="getFieldIconStyle(fieldKey)"
                                    />
                                    <span class="uppercase tracking-wide text-primary-300">{{ getFieldLabel(fieldKey) }}</span>
                                    <span class="min-w-0 break-words">
                                        <Badge
                                            :color="getBadgeColor(fieldKey)"
                                            :auto-label="getBadgeAutoParams(fieldKey).autoLabel"
                                            :auto-scheme="getBadgeAutoParams(fieldKey).autoScheme"
                                            :auto-tone="getBadgeAutoParams(fieldKey).autoTone"
                                            size="sm"
                                        >
                                            <CellRenderer :cell="asTextCell(getCell(fieldKey))" ui-color="primary" />
                                        </Badge>
                                    </span>
                                </div>
                            </Tooltip>
                        </template>
                    </div>
                </div>
            </div>
        </EntityFullMetadataBlock>
    </div>
    <EntityDofusdbRefreshPanel
        :open="refreshConfirm.open"
        :loading="refreshConfirm.loading"
        :applying="refreshConfirm.applying"
        :preview="refreshConfirm.preview"
        :error="refreshConfirm.error"
        :playable="refreshConfirm.playable"
        :entity-label="refreshConfirm.entityLabel"
        :entity-type="refreshConfirm.entityType"
        :show-dofusdb="refreshConfirm.showDofusdb"
        :show-ai="refreshConfirm.showAi"
        :show-json="refreshConfirm.showJson"
        :ai-brief="refreshConfirm.aiBrief"
        :ai-submitting="refreshConfirm.aiSubmitting"
        :ai-error="refreshConfirm.aiError"
        :ai-success="refreshConfirm.aiSuccess"
        :ai-estimate="refreshConfirm.aiEstimate"
        :ai-usage="refreshConfirm.aiUsage"
        :ai-action-label="refreshConfirm.aiActionLabel"
        :diff="refreshConfirm.diff"
        :diff-busy="refreshConfirm.diffBusy"
        @confirm="confirmPendingRefresh"
        @save-diff="confirmUpdateDiffSave"
        @restore-diff="confirmUpdateDiffRestore"
        @close="cancelPendingRefresh"
        @update:ai-brief="(v) => (refreshConfirm.aiBrief = v)"
        @convert="submitAiConvert"
        @inject="submitAiInject"
    />
        <PlayLogAssignModal
            :open="playAssignOpen"
            :members="playAssignment?.members || []"
            :creature-name="props.npc?.creature?.name || ''"
            @close="playAssignOpen = false"
            @assign="onPlayAssignTo"
        />
</template>

<style scoped>
.entity-radius-box {
    border-radius: var(--radius-box, 0.1rem);
}
</style>
