<script setup>
/**
 * MonsterViewFull — Vue Full pour Monster
 * 
 * @description
 * Vue complète d'un monstre avec toutes les informations affichées.
 * Utilisée dans les grandes modals ou directement dans le main.
 * 
 * @props {Monster} monster - Instance du modèle Monster
 * @props {Boolean} showActions - Afficher les actions (défaut: true)
 */
import { computed, onBeforeUnmount, ref, watch } from "vue";
import { scenarioIdsFromEntity, usePlayLogStore } from "@/Composables/store/usePlayLogStore";
import { usePlayLogAssignment } from "@/Composables/play/usePlayLogAssignment";
import PlayLogAssignModal from "@/Pages/Organismes/play/PlayLogAssignModal.vue";
import { provideCharacteristicRuntime } from "@/Composables/entity/characteristicRuntimeContext";
import { router } from '@inertiajs/vue3';
import Icon from '@/Pages/Atoms/data-display/Icon.vue';
import Badge from '@/Pages/Atoms/data-display/Badge.vue';
import CellRenderer from "@/Pages/Atoms/data-display/CellRenderer.vue";
import Tooltip from "@/Pages/Atoms/feedback/Tooltip.vue";
import EntityActions from '@/Pages/Organismes/entity/EntityActions.vue';
import CreatureSheetHeader from "@/Pages/Molecules/entity/shared/CreatureSheetHeader.vue";
import CreatureSheetMeta from "@/Pages/Molecules/entity/shared/CreatureSheetMeta.vue";
import CreatureSheetCareer from "@/Pages/Molecules/entity/shared/CreatureSheetCareer.vue";
import { creatureHeaderUnknownToDash } from "@/Utils/entity/creatureSheetHeader";
import { applyLifeDiceToEntity, formatLifeDieLabel, resolveCreatureLifeDie } from "@/Utils/entity/creatureLifeDie";
import ImageViewer from "@/Pages/Molecules/data-display/ImageViewer.vue";
import CreatureSheetStats from "@/Pages/Organismes/entity/CreatureSheetStats.vue";
import CreatureSheetEditLayer from "@/Pages/Organismes/entity/CreatureSheetEditLayer.vue";
import CreatureSheetIdentityEditor from "@/Pages/Organismes/entity/CreatureSheetIdentityEditor.vue";
import CreatureSkillBoard from "@/Pages/Molecules/entity/shared/CreatureSkillBoard.vue";
import CreatureTemporaryEffects from "@/Pages/Molecules/entity/shared/CreatureTemporaryEffects.vue";
import { buildCreatureCharacteristicGroups } from "@/Utils/Entity/buildCreatureCharacteristicGroups";
import { buildCreatureCompetenceGroupsByPrimary } from "@/Utils/Entity/buildCreatureCompetenceGroups";
import { creatureWithMonsterSkillMasteries } from "@/Support/Creature/creatureSkillMasteryMap";
import { useCreatureResolvedStats } from "@/Composables/entity/useCreatureResolvedStats";
import { useRefreshCreatureStatsAfterKitSurface } from "@/Composables/entity/useRefreshCreatureStatsAfterKitSurface";
import {
    provideCreatureLevelSelection,
    useCreatureLevelSelection,
} from "@/Composables/entity/creatureLevelSelection";
import CreatureLevelSelect from "@/Pages/Molecules/entity/shared/CreatureLevelSelect.vue";
import { useCopyToClipboard } from '@/Composables/utils/useCopyToClipboard';
import { useDownloadPdf } from '@/Composables/utils/useDownloadPdf';
import { useEntityActionDispatcher } from '@/Composables/entity/useEntityActionDispatcher';
import EntityDofusdbRefreshPanel from '@/Pages/Molecules/entity/EntityDofusdbRefreshPanel.vue';
import { getEntityRouteConfig, resolveEntityRouteUrl } from '@/Composables/entity/entityRouteRegistry';
import { usePermissions } from "@/Composables/permissions/usePermissions";
import { getMonsterFieldDescriptors } from "@/Entities/monster/monster-descriptors";
import { resolveEntityFieldUi, resolveEntityBadgeUi } from "@/Utils/Entity/entity-view-ui";
import MonsterBossMark from "@/Pages/Molecules/entity/monster/MonsterBossMark.vue";
import CreatureMasteriesRead from "@/Pages/Molecules/entity/shared/CreatureMasteriesRead.vue";
import MonsterCreatureKitList from "@/Pages/Molecules/entity/monster/MonsterCreatureKitList.vue";
import CreatureGrimoireRead from "@/Pages/Molecules/entity/shared/CreatureGrimoireRead.vue";
import CreatureKitPaperdoll from "@/Pages/Molecules/entity/shared/CreatureKitPaperdoll.vue";
import MonsterInvokedBySpells from "@/Pages/Molecules/entity/monster/MonsterInvokedBySpells.vue";
import { filterEntitiesUsableAtLevel } from "@/Utils/Entity/entityUsableAtLevel";
import EntityFullMetadataBlock from "@/Pages/Molecules/entity/shared/EntityFullMetadataBlock.vue";

const props = defineProps({
    monster: {
        type: Object,
        required: true
    },
    showActions: {
        type: Boolean,
        default: true
    },
    inModal: {
        type: Boolean,
        default: false,
    },
    /** Meta du tableau (ex. characteristics.creature.byDbColumn) pour la carte caractéristiques */
    tableMeta: {
        type: Object,
        default: () => ({})
    },
    /** Runtime caractéristiques / formules (optionnel, aligné autres entités). */
    characteristicRuntime: { type: Object, default: null },
    sheetEditing: { type: Boolean, default: false },
});


const playAssignOpen = ref(false);


provideCharacteristicRuntime(computed(() => props.characteristicRuntime));

const emit = defineEmits(['edit', 'copy-link', 'download-pdf', 'refresh', 'view', 'quick-view', 'delete', 'action', 'sheet-edit', 'sheet-saved', 'sheet-cancel', 'sheet-deleted']);

const { copyToClipboard } = useCopyToClipboard();
const { downloadPdf } = useDownloadPdf('monster');
const { dispatchEntityAction, refreshConfirm, confirmPendingRefresh, cancelPendingRefresh, submitAiConvert, submitAiInject, confirmUpdateDiffSave, confirmUpdateDiffRestore } =
    useEntityActionDispatcher('monsters', {
        onRefresh: () => router.reload({ only: ['monster', 'characteristicRuntime'] }),
    });
const permissions = usePermissions();

const ctx = computed(() => {
    const capabilities = {
        viewAny: permissions.can('monsters', 'viewAny'),
        createAny: permissions.can('monsters', 'createAny'),
        updateAny: permissions.can('monsters', 'updateAny'),
        deleteAny: permissions.can('monsters', 'deleteAny'),
        manageAny: permissions.can('monsters', 'manageAny'),
    };
    return { capabilities, meta: { capabilities } };
});

const descriptors = computed(() => getMonsterFieldDescriptors(ctx.value));

const autoUpdateValue = computed(() => {
    const v = props.monster?.auto_update ?? props.monster?._data?.auto_update;
    return typeof v === 'boolean' ? v : null;
});

const canShowField = (fieldKey) => {
    const desc = descriptors.value?.[fieldKey];
    if (!desc) return false;
    const visibleIf = desc?.permissions?.visibleIf;
    if (typeof visibleIf === 'function') {
        try {
            return Boolean(visibleIf(ctx.value));
        } catch (e) {
            console.warn('[MonsterViewFull] visibleIf failed for', fieldKey, e);
            return false;
        }
    }
    return true;
};

/** Sélecteur de niveau (badge) à côté du titre — un seul emplacement. */
const showLevelSelect = computed(() => canShowField("creature_level"));

const isBoss = computed(() =>
    Boolean(props.monster?.isBoss ?? props.monster?._data?.is_boss),
);

const legendaryPa = computed(
    () => props.monster?.bossPa ?? props.monster?._data?.boss_pa ?? null,
);

const detailFields = computed(() =>
    ["size", "creature_location", "creature_hostility"].filter(
        (key) => canShowField(key) && !isEmptyMetaCell(getCell(key)),
    ),
);

const resolvedLifeDie = computed(() =>
    resolveCreatureLifeDie({
        lifeDice: creatureData.value?.life_dice ?? creatureData.value?.lifeDice,
        lifeFormula: props.monster?.lifeFormula ?? props.monster?._data?.life_formula,
    }),
);
const lifeDieLabel = computed(() => formatLifeDieLabel(resolvedLifeDie.value));
const lifeDieCell = computed(() => ({ type: "text", value: lifeDieLabel.value || "-" }));

const monsterRaceData = computed(
    () => props.monster?.monsterRace ?? props.monster?._data?.monsterRace ?? null,
);
const monsterRaceName = computed(() => {
    const race = monsterRaceData.value;
    return String(race?.name || race?.label || "").trim();
});
const monsterRaceIcon = computed(() => {
    const race = monsterRaceData.value;
    return race?.image || race?.icon || race?._data?.image || "fa-solid fa-dragon";
});
const showCareerInline = computed(() => Boolean(monsterRaceName.value));

/**
 * Cellule meta à plat : le libellé court est déjà affiché à gauche, on ne garde que la valeur
 * (évite « Hostilité : Hostilité: Amical »).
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

const isEmptyMetaCell = (cell) => {
    if (!cell) return true;
    if (cell.type === "chips") return !(cell.params?.items?.length > 0);
    const v = cell.value;
    return v === null || v === undefined || ["", "-", "—"].includes(String(v).trim());
};

const monsterDescription = computed(() => {
    const value = props.monster?.creature?.description ?? props.monster?._data?.creature?.description;
    return value && String(value).trim() ? String(value) : "";
});

const userCanEditFields = computed(() =>
    ["read_level", "write_level", "dofus_version", "auto_update"].filter(canShowField),
);

const hasRelationsChips = computed(() => {
    const cell = props.monster.toCell("monster_summary_relations", {
        size: "lg",
        context: "extended",
    });
    const items = cell?.params?.items;
    return Array.isArray(items) && items.length > 0;
});

const technicalFields = computed(() => ([
    'dofusdb_id',
    'official_id',
    'created_at',
    'updated_at',
].filter(canShowField)));

const getFieldLabel = (fieldKey) => {
    return resolveEntityFieldUi({
        fieldKey,
        descriptors: descriptors.value,
        tableMeta: props.tableMeta,
        entityType: 'monster',
    }).label;
};

const getFieldTooltip = (fieldKey) => resolveEntityFieldUi({
    fieldKey,
    descriptors: descriptors.value,
    tableMeta: props.tableMeta,
    entityType: 'monster',
}).tooltip;

const getFieldUi = (fieldKey) =>
    resolveEntityFieldUi({
        fieldKey,
        descriptors: descriptors.value,
        tableMeta: props.tableMeta,
        entityType: 'monster',
    });

const getFieldIcon = (fieldKey) => getFieldUi(fieldKey).icon;

const getFieldIconStyle = (fieldKey) => {
    const color = resolveEntityFieldUi({
        fieldKey,
        descriptors: descriptors.value,
        tableMeta: props.tableMeta,
        entityType: 'monster',
    }).color;
    return color ? { color } : undefined;
};

const getCell = (fieldKey) => {
    return props.monster.toCell(fieldKey, {
        size: 'lg',
        context: 'extended',
    });
};

const creatureData = computed(() => {
    const m = props.monster;
    const raw = m?.creature ?? m?.data?.creature ?? null;
    return creatureWithMonsterSkillMasteries(raw, m);
});

const creatureIdForStats = computed(() => creatureData.value?.id ?? null);
const { runtime: baseRuntimeStats, refresh: refreshCreatureStats } = useCreatureResolvedStats(creatureIdForStats);
useRefreshCreatureStatsAfterKitSurface({
    refresh: refreshCreatureStats,
    reloadOnly: ["monster", "characteristicRuntime"],
    inModal: () => props.inModal,
});

const levelSelection = useCreatureLevelSelection({
    levelRaw: () => creatureData.value?.level ?? null,
    creatureId: creatureIdForStats,
    baseRuntime: baseRuntimeStats,
});
provideCreatureLevelSelection(levelSelection);
const creatureRuntimeStats = levelSelection.runtime;
const levelEffective = levelSelection.levelEffective;

const playLog = usePlayLogStore();
watch(
    [creatureIdForStats, levelEffective, () => props.monster?.scenarios],
    () => {
        playLog.setSheetContext({
            creatureId: creatureIdForStats.value,
            level: levelEffective.value,
            scenarioIds: scenarioIdsFromEntity(props.monster?.scenarios),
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
        ? { inPanel: false, inModal: true, surface: 'modal', viewMode: 'full', modalMode: 'view' }
        : { inPanel: false, inPage: true, surface: 'page', viewMode: 'full' };
    return {
        ...base,
        playAssignName: props.monster?.creature?.name || props.monster?.name || '',
        playCanAssignSelf: Boolean(playAssignment.value?.can_assign_self),
        playCanAssignOthers: Boolean(playAssignment.value?.can_assign_others),
        playCanUnassign: Boolean(playAssignment.value?.can_unassign),
    };
});

const creatureCharacteristicsGroups = computed(() =>
    buildCreatureCharacteristicGroups(creatureData.value, {
        runtime: creatureRuntimeStats.value,
        levelEffective: levelEffective.value,
    }),
);
const competenceGroups = computed(() =>
    buildCreatureCompetenceGroupsByPrimary(creatureData.value, {
        includeZero: true,
        runtime: creatureRuntimeStats.value,
    }),
);
const hasCreatureCharacteristics = computed(() => !!creatureData.value);

const linkedLanguages = computed(() => {
    const raw = props.monster?._data?.languages ?? props.monster?.languages;
    return Array.isArray(raw) ? raw : [];
});

const linkedCreatureTraits = computed(() => {
    const c = creatureData.value;
    const raw =
        c?.creatureTraits ??
        c?.creature_traits ??
        props.monster?.creatureTraits ??
        [];
    return Array.isArray(raw) ? raw : [];
});

const linkedSpells = computed(() => {
    const raw = creatureData.value?.spells;
    return Array.isArray(raw) ? raw : [];
});

const hasLinkedSpells = computed(
    () => filterEntitiesUsableAtLevel(linkedSpells.value, levelEffective.value).length > 0,
);
const hasLinkedAptitudes = computed(
    () => (Array.isArray(creatureData.value?.aptitudes) ? creatureData.value.aptitudes : []).length > 0,
);
const hasGrimoireSection = computed(
    () => canEditKit.value || hasLinkedSpells.value || hasLinkedCapabilities.value || hasLinkedAptitudes.value,
);

const linkedItems = computed(() => {
    const raw = creatureData.value?.items;
    return Array.isArray(raw) ? raw : [];
});

const hasLinkedItems = computed(() => linkedItems.value.length > 0);
const canEditKit = computed(() => Boolean(props.monster?.canUpdate ?? props.monster?.can?.update ?? props.monster?._data?.can?.update));
const monsterEntityId = computed(() => Number(props.monster?.id ?? props.monster?._data?.id ?? 0));

const relationCount = (key) => {
    const raw = creatureData.value?.[key];
    return Array.isArray(raw) ? raw.length : 0;
};
const hasLinkedCapabilities = computed(
    () =>
        filterEntitiesUsableAtLevel(
            Array.isArray(creatureData.value?.capabilities) ? creatureData.value.capabilities : [],
            levelEffective.value,
        ).length > 0,
);
const hasLinkedConsumables = computed(() => relationCount("consumables") > 0);
const hasLinkedResources = computed(() => relationCount("resources") > 0);

const linkedSpellInvocations = computed(() => {
    const raw = props.monster?._data?.spellInvocations ?? props.monster?.spellInvocations;
    return Array.isArray(raw) ? raw : [];
});

const hasSpellInvocations = computed(() => linkedSpellInvocations.value.length > 0);

/**
 * @param {object} payload
 */
function onSheetStatsChanged(payload) {
    refreshCreatureStats();
    if (
        payload?.life_dice !== undefined
        || payload?.life_dice_total !== undefined
        || payload?.life_formula !== undefined
    ) {
        applyLifeDiceToEntity(props.monster, payload);
        if (!props.inModal) {
            router.reload({ only: ["monster", "characteristicRuntime"] });
        }
    }
}

const getBadgeColor = (fieldKey) => {
    const colorMap = {
        creature_level: "warning",
        monster_race: "info",
        size: "secondary",
        is_boss: "warning",
        state: "neutral",
        creature_hostility: "neutral",
        boss_pa: "warning",
        read_level: "primary",
        write_level: "secondary",
        dofus_version: "secondary",
        auto_update: "warning",
        dofusdb_id: "neutral",
        official_id: "neutral",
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
            entityType: 'monster',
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
            entityType: 'monster',
        }),
    });
    return { autoLabel, autoScheme, autoTone };
};

const asTextCell = (cell) => {
    if (!cell) return { type: 'text', value: '-', params: {} };
    const v = cell?.value;
    return { type: 'text', value: (v === null || typeof v === 'undefined' || String(v) === '') ? '-' : String(v), params: cell?.params || {} };
};

const handleAction = async (actionKey) => {
    const monsterId = props.monster.id;
    if (!monsterId) return;

    switch (actionKey) {
        case 'view':
            router.visit(route('entities.monsters.show', { monster: monsterId }));
            emit('view', props.monster);
            break;
        case 'quick-view':
            emit('quick-view', props.monster);
            break;
        case 'edit':
            emit('sheet-edit', props.monster);
            emit('edit', props.monster);
            break;
        
        case 'copy-link': {
            const cfg = getEntityRouteConfig('monster');
            const url = resolveEntityRouteUrl('monster', 'show', monsterId, cfg);
            if (url) {
                await copyToClipboard(`${window.location.origin}${url}`, "Lien du monstre copié !");
            }
            emit('copy-link', props.monster);
            break;
        }
        case 'download-pdf':
            await downloadPdf(monsterId);
            emit('download-pdf', props.monster);
            break;
        case 'refresh': {
            await dispatchEntityAction('refresh', props.monster);
            break;
        }
        case 'delete':
            emit('delete', props.monster);
            break;
        case 'play-assign-self':
            if (creatureIdForStats.value) {
                await playLog.assignCreature(creatureIdForStats.value);
            }
            break;
        case 'play-assign':
            playAssignOpen.value = true;
            break;
        case 'play-unassign':
            if (creatureIdForStats.value) {
                await playLog.unassignCreature(creatureIdForStats.value);
            }
            break;
        default:
            await dispatchEntityAction(actionKey, props.monster);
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
            kind="monster"
            :entity="monster"
            :portrait-url="monster.creature?.image || ''"
            :can-delete="Boolean(monster?.can?.delete ?? monster?._data?.can?.delete)"
            @saved="emit('sheet-saved')"
            @cancel="emit('sheet-cancel')"
            @deleted="emit('sheet-deleted')"
        />
        <CreatureSheetHeader
            v-else
            :has-description="Boolean(monsterDescription)"
            :has-history="false"
        >
            <template #media>
                <div
                    class="group relative size-full overflow-hidden rounded-lg"
                    data-cy="monster-full-media"
                >
                    <ImageViewer
                        v-if="monster.creature?.image"
                        :src="monster.creature.image"
                        :alt="monster.creature?.name || 'Monstre'"
                        :caption="monster.creature?.name || ''"
                        preload="hover"
                        :image-props="{
                            rounded: 'lg',
                            fit: 'cover',
                            class: 'h-full w-full',
                        }"
                    />
                    <div
                        v-else
                        class="flex size-full items-center justify-center border border-base-300 bg-base-200 entity-radius-box"
                    >
                        <Icon source="fa-solid fa-dragon" :alt="monster.creature?.name || 'Monstre'" size="lg" class="text-primary-400" />
                    </div>
                </div>
            </template>

            <template #title>
                <div class="flex min-w-0 items-center gap-2">
                    <MonsterBossMark
                        v-if="isBoss && canShowField('is_boss')"
                        :tooltip="getFieldTooltip('is_boss')"
                        :legendary-pa="legendaryPa"
                        size-class="h-8 w-8"
                        class="shrink-0"
                    />
                    <h2 class="min-w-0 break-words text-xl font-bold text-primary-100 md:text-2xl">
                        <CellRenderer :cell="getCell('creature_name')" ui-color="primary" />
                    </h2>
                </div>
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
                    kind="monster"
                    :race-name="monsterRaceName"
                    :race-icon="monsterRaceIcon"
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

            <template v-if="monsterDescription" #description>
                <p class="text-sm leading-snug whitespace-pre-wrap break-words text-primary-200">
                    {{ monsterDescription }}
                </p>
            </template>

            <template #actions>
                <div v-if="showActions" class="flex items-center gap-1.5">
                    <EntityActions
                        entity-type="monsters"
                        :entity="monster"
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

        <CreatureSheetEditLayer
            kind="monster"
            :entity-id="monsterEntityId"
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
                    :runtime="creatureRuntimeStats"
                    :can-edit-vitals="canEditKit"
                    :in-modal="inModal"
                    creature-kind="monster"
                    :hit-die="resolvedLifeDie"
                    section="generality"
                />
            </section>
            <div class="order-4 min-w-0 xl:col-start-1 xl:row-start-2">
                <CreatureTemporaryEffects
                    :creature-id="creatureIdForStats"
                    :can-edit="canEditKit"
                    entity-kind="monster"
                    :entity-id="monsterEntityId"
                    :runtime="creatureRuntimeStats"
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
                    :runtime="creatureRuntimeStats"
                    :can-edit-vitals="canEditKit"
                    :in-modal="inModal"
                    creature-kind="monster"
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
                    :runtime="creatureRuntimeStats"
                    :level-effective="levelEffective"
                />
            </section>
            <div class="order-5 min-w-0 xl:col-span-2 xl:col-start-1 xl:row-start-3">
                <CreatureMasteriesRead
                    :languages="linkedLanguages"
                    :traits="linkedCreatureTraits"
                    :level="levelEffective"
                    :can-edit="canEditKit"
                    :monster-id="monsterEntityId"
                />
            </div>
        </div>

        <section
            v-if="hasGrimoireSection"
            class="border-t border-base-300 pt-3"
            role="region"
            aria-label="Sorts, capacités et aptitudes"
        >
            <CreatureGrimoireRead
                :creature="creatureData"
                :entity-id="monsterEntityId"
                :can-edit="canEditKit"
                :table-meta="tableMeta"
                :characteristic-runtime="characteristicRuntime || creatureRuntimeStats"
                :level-effective="levelEffective"
                layout="sheet"
            />
        </section>

        <section
            v-if="hasLinkedItems || hasLinkedConsumables || hasLinkedResources || canEditKit"
            class="space-y-3 border-t border-base-300 pt-3"
            role="region"
            aria-label="Inventaire de la créature"
        >
            <h3 class="text-xs font-semibold uppercase tracking-wide text-primary-300">
                Inventaire
            </h3>
            <div class="rounded-box border border-base-300 bg-base-100/40 p-3 space-y-2">
                <CreatureKitPaperdoll
                    v-if="creatureData && monsterEntityId"
                    :creature="creatureData"
                    :silhouette-src="creatureData.image || creatureData._data?.image || ''"
                    entity-kind="monster"
                    :entity-id="monsterEntityId"
                    :can-edit="canEditKit"
                    :table-meta="tableMeta"
                    :characteristic-runtime="characteristicRuntime || creatureRuntimeStats"
                    :level-effective="levelEffective"
                    @kit-changed="refreshCreatureStats"
                />
            </div>
        </section>
        </CreatureSheetEditLayer>

        <MonsterInvokedBySpells
            v-if="hasSpellInvocations"
            class="pt-2"
            :spells="linkedSpellInvocations"
            label="Invoqué par"
            hint="Sorts dont un effet peut faire apparaître ce monstre (lien inverse, géré côté sort)."
        />

        <section
            v-if="hasLinkedResources"
            class="pt-3 border-t border-base-300 space-y-3"
            role="region"
            aria-label="Butin de la créature"
        >
            <h3 class="text-xs font-semibold uppercase tracking-wide text-primary-300">
                Butin
            </h3>
            <MonsterCreatureKitList
                :creature="creatureData"
                kind="resources"
                title="Ressources"
                :table-meta="tableMeta"
                section-class="rounded-box border border-base-300 bg-base-100/40 p-4"
            />
        </section>

        <div
            v-if="canShowField('monster_summary_relations') && hasRelationsChips"
            class="w-full min-w-0 rounded-lg border border-base-300/50 bg-base-100/15 p-2.5"
        >
            <p class="mb-2 text-[11px] font-semibold uppercase tracking-wide text-primary-400">
                Relations & contenus
            </p>
            <CellRenderer
                :cell="getCell('monster_summary_relations')"
                ui-color="primary"
                class="text-sm [&_.inline-flex]:max-w-full [&_.inline-flex]:flex-wrap"
            />
        </div>

        <EntityFullMetadataBlock
            :show="technicalFields.length > 0 || userCanEditFields.length > 0"
            entity-type="monsters"
            :entity="monster"
        >
            <div class="min-w-0 w-full">
                <div v-if="technicalFields.length > 0" class="flex flex-wrap gap-x-6 gap-y-2 text-xs text-primary-200/80">
                    <template v-for="fieldKey in technicalFields" :key="fieldKey">
                        <Tooltip :content="getFieldTooltip(fieldKey)" placement="top">
                            <div class="inline-flex items-center gap-2 min-w-0">
                                <Icon :source="getFieldIcon(fieldKey)" :alt="getFieldLabel(fieldKey)" size="xs" class="text-primary-300 flex-shrink-0" :style="getFieldIconStyle(fieldKey)" />
                                <span class="uppercase tracking-wide text-primary-300">{{ getFieldLabel(fieldKey) }}</span>
                                <span class="min-w-0 break-words">
                                    <CellRenderer :cell="asTextCell(getCell(fieldKey))" ui-color="primary" />
                                </span>
                            </div>
                        </Tooltip>
                    </template>
                </div>

                <div v-if="userCanEditFields.length > 0" class="mt-4">
                    <div class="text-xs font-semibold uppercase tracking-wide text-primary-300 mb-2">Paramètres</div>
                    <div class="flex flex-wrap gap-x-6 gap-y-2 text-xs text-primary-200/80">
                        <template v-for="fieldKey in userCanEditFields" :key="fieldKey">
                            <Tooltip :content="getFieldTooltip(fieldKey)" placement="top">
                                <div class="inline-flex items-center gap-2 min-w-0">
                                    <Icon :source="getFieldIcon(fieldKey)" :alt="getFieldLabel(fieldKey)" size="xs" class="text-primary-300 flex-shrink-0" :style="getFieldIconStyle(fieldKey)" />
                                    <span class="uppercase tracking-wide text-primary-300">{{ getFieldLabel(fieldKey) }}</span>
                                    <span class="min-w-0 break-words">
                                        <template v-if="fieldKey === 'auto_update'">
                                            <Icon
                                                v-if="autoUpdateValue !== null"
                                                :source="autoUpdateValue ? 'fa-solid fa-check' : 'fa-solid fa-xmark'"
                                                :alt="autoUpdateValue ? 'Oui' : 'Non'"
                                                size="sm"
                                                :class="autoUpdateValue ? 'text-success-800' : 'text-error-800'"
                                            />
                                            <span v-else>—</span>
                                        </template>
                                        <template v-else>
                                            <Badge
                                                :color="getBadgeColor(fieldKey)"
                                                :auto-label="getBadgeAutoParams(fieldKey).autoLabel"
                                                :auto-scheme="getBadgeAutoParams(fieldKey).autoScheme"
                                                :auto-tone="getBadgeAutoParams(fieldKey).autoTone"
                                                size="sm"
                                            >
                                                <CellRenderer :cell="asTextCell(getCell(fieldKey))" ui-color="primary" />
                                            </Badge>
                                        </template>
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
            :creature-name="props.monster?.creature?.name || ''"
            @close="playAssignOpen = false"
            @assign="onPlayAssignTo"
        />
</template>

<style scoped>
.entity-radius-box {
    border-radius: var(--radius-box, 0.1rem);
}
</style>
