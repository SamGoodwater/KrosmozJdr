<script setup>
/**
 * CapabilityViewFull — Vue Full pour Capability
 *
 * @description
 * Alignée sur SpellViewFull : header dense, niveau unique sur l’image, usage étiqueté, effets si renseignés.
 *
 * @props {Capability} capability - Instance du modèle Capability
 * @props {Boolean} showActions - Afficher les actions (défaut: true)
 */
import { computed, ref, watch } from "vue";
import { Link, router } from "@inertiajs/vue3";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import Image from "@/Pages/Atoms/data-display/Image.vue";
import Badge from "@/Pages/Atoms/data-display/Badge.vue";
import CellRenderer from "@/Pages/Atoms/data-display/CellRenderer.vue";
import DegreeValueFlash from "@/Pages/Atoms/feedback/DegreeValueFlash.vue";
import EntityPropertyDisplay from "@/Pages/Molecules/entity/shared/EntityPropertyDisplay.vue";
import MonsterViewText from "@/Pages/Molecules/entity/monster/MonsterViewText.vue";
import EntityActions from "@/Pages/Organismes/entity/EntityActions.vue";
import EntityViewHeader from "@/Pages/Molecules/entity/shared/EntityViewHeader.vue";
import EntityFullMetadataBlock from "@/Pages/Molecules/entity/shared/EntityFullMetadataBlock.vue";
import EntityDegreeTabs from "@/Pages/Molecules/entity/shared/EntityDegreeTabs.vue";
import ImageViewer from "@/Pages/Molecules/data-display/ImageViewer.vue";
import Tooltip from "@/Pages/Atoms/feedback/Tooltip.vue";
import { resolveEntityFieldUi, resolveEntityBadgeUi } from "@/Utils/Entity/entity-view-ui";
import { useCopyToClipboard } from "@/Composables/utils/useCopyToClipboard";
import { useDownloadPdf } from "@/Composables/utils/useDownloadPdf";
import { useEntityActionDispatcher } from "@/Composables/entity/useEntityActionDispatcher";
import { getEntityRouteConfig, resolveEntityRouteUrl } from "@/Composables/entity/entityRouteRegistry";
import { usePermissions } from "@/Composables/permissions/usePermissions";
import { getCapabilityFieldDescriptors } from "@/Entities/capability/capability-descriptors";
import { provideCharacteristicRuntime } from "@/Composables/entity/characteristicRuntimeContext";
import { sanitizeHtml } from "@/Utils/security/sanitizeHtml";
import ConditionBadges from "@/Pages/Molecules/entity/condition/ConditionBadges.vue";
import CapabilityMinimalUsageMetaRow from "@/Pages/Molecules/entity/capability/CapabilityMinimalUsageMetaRow.vue";
import SpellUsageCharacteristicTooltipPanel from "@/Pages/Molecules/entity/spell/SpellUsageCharacteristicTooltipPanel.vue";
import { readSpellField } from "@/Utils/Entity/spellMinimalUsageDisplay";
import {
    resolveSpellUsageCharacteristicVisual,
    spellUsageIconBackdropStyle,
    spellUsageTextColorStyle,
} from "@/Utils/Entity/spellUsageCharacteristicVisual";
import {
    ELEMENT_PRIMARY_LABELS,
    getElementIcon,
    getElementPrimaries,
    resolveEntityElementValue,
} from "@/Utils/Entity/Elements";
import {
    capabilityDegreeLevelNumber,
    capabilityDegreeTabLabel,
    useCapabilityDegrees,
} from "@/Composables/capability/useCapabilityDegrees";
import { buildCapabilityDegreeFlashSnapshot } from "@/Composables/capability/capabilityDegreeFlash";
import { provideDegreeFlash } from "@/Composables/spell/degreeValueFlash";
import { buildCapabilityActiveDegreeEntity } from "@/Utils/Entity/capabilityActiveDegreeEntity";
import { fetchEntityModelById } from "@/Composables/entity/useEntityTableFetch";
import { Capability as CapabilityModel } from "@/Models/Entity/Capability";

const props = defineProps({
    capability: {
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
    tableMeta: {
        type: Object,
        default: () => ({}),
    },
    characteristicRuntime: { type: Object, default: null },
    /** Balise du titre principal (h1 sur page fiche, h2 en modal). */
    titleTag: {
        type: String,
        default: "h2",
        validator: (v) => ["h1", "h2", "h3"].includes(v),
    },
});


const actionsContext = computed(() =>
    props.inModal
        ? { inPanel: false, inModal: true, surface: 'modal', viewMode: 'full', modalMode: 'view' }
        : { inPanel: false, inPage: true, surface: 'page', viewMode: 'full' },
);

const headerMode = computed(() => (props.inModal ? 'compact' : 'full'));

provideCharacteristicRuntime(computed(() => props.characteristicRuntime));

const emit = defineEmits([
    "edit",
    "copy-link",
    "download-pdf",
    "refresh",
    "view",
    "quick-view",
    "delete",
    "action",
]);

const { copyToClipboard } = useCopyToClipboard();
const { dispatchEntityAction } = useEntityActionDispatcher("capabilities");
const { downloadPdf } = useDownloadPdf("capability");
const permissions = usePermissions();

const hydratedCapability = ref(null);

function capabilityHasDegreePayload(cap) {
    const payload = cap?.capabilityDegrees ?? cap?.capability_degrees ?? cap?._data?.capability_degrees;
    return Array.isArray(payload?.degrees) && payload.degrees.length > 0;
}

watch(
    () => props.capability,
    async (incoming) => {
        hydratedCapability.value = null;
        const id = incoming?.id ?? incoming?._data?.id;
        if (!id || capabilityHasDegreePayload(incoming)) return;
        try {
            const full = await fetchEntityModelById("capabilities", id);
            if (full && capabilityHasDegreePayload(full)) {
                hydratedCapability.value =
                    full instanceof CapabilityModel ? full : new CapabilityModel(full);
            }
        } catch {
            /* payload allégé en repli */
        }
    },
    { immediate: true },
);

const capabilityEntity = computed(() => hydratedCapability.value || props.capability);

const { degrees: displayDegrees } = useCapabilityDegrees(capabilityEntity);
const activeDegreeIndex = ref(0);
const activeDegree = computed(() => displayDegrees.value[activeDegreeIndex.value] || null);

watch(
    displayDegrees,
    (list) => {
        if (!list.length) {
            activeDegreeIndex.value = 0;
            return;
        }
        if (activeDegreeIndex.value >= list.length) {
            activeDegreeIndex.value = 0;
        }
    },
    { immediate: true },
);

const usageEntity = computed(() =>
    buildCapabilityActiveDegreeEntity(capabilityEntity.value, activeDegree.value),
);

provideDegreeFlash(
    computed(() => buildCapabilityDegreeFlashSnapshot(usageEntity.value, activeDegree.value)),
);

const activeDegreeNote = computed(() => {
    const note = activeDegree.value?.note;
    return note && String(note).trim() ? String(note).trim() : "";
});

const ctx = computed(() => {
    const capabilities = {
        viewAny: permissions.can("capabilities", "viewAny"),
        createAny: permissions.can("capabilities", "createAny"),
        updateAny: permissions.can("capabilities", "updateAny"),
        deleteAny: permissions.can("capabilities", "deleteAny"),
        manageAny: permissions.can("capabilities", "manageAny"),
    };
    return { capabilities, meta: { capabilities } };
});

const descriptors = computed(() => getCapabilityFieldDescriptors(ctx.value));

const mediaSrc = computed(() => {
    const c = capabilityEntity.value;
    const u = c?.image ?? c?._data?.image;
    return u && String(u).trim() ? String(u) : "";
});

const canShowField = (fieldKey) => {
    const desc = descriptors.value?.[fieldKey];
    if (!desc) return false;
    const visibleIf = desc?.permissions?.visibleIf ?? desc?.visibleIf;
    if (typeof visibleIf === "function") {
        try {
            return Boolean(visibleIf(ctx.value));
        } catch (e) {
            console.warn("[CapabilityViewFull] visibleIf failed for", fieldKey, e);
            return false;
        }
    }
    return true;
};

/** Niveau uniquement sur l’image (pas dans la grille méta). */
const showLevelBadgeOnImage = computed(() => canShowField("level"));

/** Chips d’identité hors coût/portée/timing et hors nature Wakfu/Physique (puce dédiée). */
const identityMetaFields = computed(() =>
    ["is_passive"].filter((fieldKey) => canShowField(fieldKey)),
);

const showPowerfulChip = computed(
    () => canShowField("powerful") && String(usageEntity.value?.powerful ?? usageEntity.value?._data?.powerful ?? "").trim() !== "",
);

const MAGIC_IMG_PX = "16";

const isMagicRaw = computed(() => readSpellField(capabilityEntity.value, "isMagic", "is_magic"));
const isMagicDefined = computed(
    () => capabilityEntity.value != null && isMagicRaw.value !== null && isMagicRaw.value !== undefined,
);
const isMagicOn = computed(() => Boolean(isMagicRaw.value));
const magicUsageVisual = computed(() =>
    isMagicDefined.value
        ? resolveSpellUsageCharacteristicVisual("is_magic", isMagicOn.value)
        : resolveSpellUsageCharacteristicVisual("is_magic"),
);
const magicKindLabel = computed(() => (isMagicOn.value ? "Wakfu" : "Physique"));
const magicStatusLabel = computed(() =>
    !isMagicDefined.value
        ? ""
        : isMagicOn.value
          ? "Capacité Wakfu : puise dans le Wakfu (équivalent du magique côté Dofus)."
          : "Capacité physique : puise dans la force physique.",
);
const magicAffixMuted = computed(
    () =>
        isMagicDefined.value &&
        !isMagicOn.value &&
        magicUsageVisual.value.hasIcon &&
        !magicUsageVisual.value.hasDistinctFalseIcon,
);
const magicTooltipAccent = computed(() => {
    const c = magicUsageVisual.value?.color;
    return typeof c === "string" && c.startsWith("#") ? { "--color": c } : {};
});
const showMagicKindChip = computed(() => canShowField("is_magic") && isMagicDefined.value);
const showIdentityMetaRow = computed(
    () => identityMetaFields.value.length > 0 || showMagicKindChip.value || showPowerfulChip.value,
);

const elementOverlay = computed(() => {
    const primaries = getElementPrimaries(resolveEntityElementValue(capabilityEntity.value));
    if (!primaries.length) return null;
    const first = primaries[0];
    if (first === 0 && primaries.length === 1) return null;
    return {
        icon: getElementIcon(first),
        label: ELEMENT_PRIMARY_LABELS[first] ?? "",
    };
});

const userCanEditFields = computed(() => ["read_level", "write_level"].filter(canShowField));

const technicalFields = computed(() => ["created_by", "created_at", "updated_at"].filter(canShowField));

const specializationLinks = computed(() => {
    const raw =
        capabilityEntity.value?.specializations
        ?? capabilityEntity.value?._data?.specializations
        ?? [];
    const list = Array.isArray(raw) ? raw : [];
    return list
        .map((s) => ({
            id: s?.id,
            name: s?.name ?? `#${s?.id}`,
        }))
        .filter((x) => x.id != null);
});

const creatureLinks = computed(() => {
    const raw =
        capabilityEntity.value?.creatures ?? capabilityEntity.value?._data?.creatures ?? [];
    const list = Array.isArray(raw) ? raw : [];
    return list
        .map((c) => ({
            id: c?.id,
            name: c?.name ?? `#${c?.id}`,
        }))
        .filter((x) => x.id != null);
});

const invocationMonsters = computed(() => creatureLinks.value);

const linkedConditions = computed(() => {
    if (Array.isArray(activeDegree.value?.conditions)) {
        return activeDegree.value.conditions;
    }
    const raw =
        usageEntity.value?.conditions
        ?? usageEntity.value?._data?.conditions
        ?? capabilityEntity.value?.conditions
        ?? capabilityEntity.value?._data?.conditions
        ?? [];
    return Array.isArray(raw) ? raw : [];
});

const hasLinkedConditions = computed(() => linkedConditions.value.length > 0);

/** Effets : HTML riche (pas d’éditeur d’effets structurés comme pour les sorts). */
const effectHtml = computed(() => {
    const raw = usageEntity.value?.effect ?? usageEntity.value?._data?.effect;
    if (raw === null || raw === undefined || String(raw).trim() === "") return "";
    return sanitizeHtml(String(raw));
});

const getFieldUi = (fieldKey) =>
    resolveEntityFieldUi({
        fieldKey,
        descriptors: descriptors.value,
        tableMeta: props.tableMeta,
        entityType: "capability",
    });

const getFieldLabel = (fieldKey) => getFieldUi(fieldKey).label;

const getFieldIcon = (fieldKey) => getFieldUi(fieldKey).icon;

const getFieldTooltip = (fieldKey) => getFieldUi(fieldKey).tooltip;

const getFieldIconStyle = (fieldKey) => {
    const color = getFieldUi(fieldKey).color;
    return color ? { color } : undefined;
};

const getCell = (fieldKey) => {
    const entity = fieldKey === "level" ? capabilityEntity.value : usageEntity.value;
    if (typeof entity?.toCell === "function") {
        return entity.toCell(fieldKey, {
            size: "lg",
            context: "extended",
        });
    }
    return props.capability.toCell?.(fieldKey, {
        size: "lg",
        context: "extended",
    });
};

const getBadgeColor = (fieldKey) => {
    const colorMap = {
        level: "warning",
        read_level: "primary",
        write_level: "secondary",
        created_by: "neutral",
        created_at: "neutral",
        updated_at: "neutral",
    };
    return resolveEntityBadgeUi({
        fieldKey,
        cell: getCell(fieldKey),
        fieldUi: getFieldUi(fieldKey),
        localColorMap: colorMap,
    }).color;
};

const getBadgeAutoParams = (fieldKey) => {
    const { autoLabel, autoScheme, autoTone } = resolveEntityBadgeUi({
        fieldKey,
        cell: getCell(fieldKey),
        fieldUi: getFieldUi(fieldKey),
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
    const capabilityId = props.capability.id;
    if (!capabilityId) return;

    switch (actionKey) {
        case "view":
            router.visit(route("entities.capabilities.show", { capability: capabilityId }));
            emit("view", props.capability);
            break;
        case "edit":
            router.visit(route("entities.capabilities.edit", { capability: capabilityId }));
            emit("edit", props.capability);
            break;
        
        case "copy-link": {
            const cfg = getEntityRouteConfig("capability");
            const url = resolveEntityRouteUrl("capability", "show", capabilityId, cfg);
            if (url) {
                await copyToClipboard(`${window.location.origin}${url}`, "Lien de la capacité copié !");
            }
            emit("copy-link", props.capability);
            break;
        }
        case "download-pdf":
            await downloadPdf(capabilityId);
            emit("download-pdf", props.capability);
            break;
        case "refresh":
            router.reload({ only: ["capabilities"] });
            emit("refresh", props.capability);
            break;
        case "delete":
            emit("delete", props.capability);
            break;
        default:
            await dispatchEntityAction(actionKey, props.capability);
    }
};
</script>

<template>
    <div class="space-y-3">
        <EntityViewHeader :mode="headerMode">
            <template #media>
                <div
                    class="group relative size-24 shrink-0 sm:size-28 md:size-32"
                    data-cy="capability-full-media"
                >
                    <div
                        v-if="showLevelBadgeOnImage"
                        class="absolute top-1.5 left-1.5 z-20 transition-opacity duration-150 group-hover:opacity-0"
                    >
                        <Badge
                            :color="getBadgeColor('level')"
                            :auto-label="getBadgeAutoParams('level').autoLabel"
                            :auto-scheme="getBadgeAutoParams('level').autoScheme"
                            :auto-tone="getBadgeAutoParams('level').autoTone"
                            size="sm"
                        >
                            <CellRenderer :cell="asTextCell(getCell('level'))" ui-color="primary" />
                        </Badge>
                    </div>

                    <ImageViewer
                        v-if="mediaSrc"
                        :source="mediaSrc"
                        :alt="capability.name || 'Capacité'"
                        :caption="capability.name || ''"
                        preload="hover"
                        :image-props="{
                            size: 'lg',
                            rounded: 'lg',
                            fit: 'cover',
                            class: 'w-full h-full',
                        }"
                    />

                    <div v-else class="flex size-full items-center justify-center bg-base-200 entity-radius-box">
                        <Icon source="fa-solid fa-bolt" :alt="capability.name" size="lg" />
                    </div>

                    <span
                        v-if="elementOverlay"
                        class="pointer-events-none absolute top-1.5 right-1.5 z-20 inline-flex size-7 items-center justify-center rounded-full bg-base-100/90 shadow-sm ring-1 ring-base-content/15"
                        data-cy="capability-full-element-overlay"
                    >
                        <Icon
                            :source="elementOverlay.icon"
                            :alt="elementOverlay.label"
                            size="xs"
                            class="shrink-0"
                        />
                    </span>
                </div>
            </template>

            <template #title>
                <component :is="titleTag" class="text-xl font-bold break-words text-primary-100 md:text-2xl">
                    {{ capabilityEntity.name }}
                </component>
            </template>

            <template #mainInfos>
                <div v-if="showIdentityMetaRow" class="flex flex-wrap items-center gap-x-3 gap-y-1.5">
                    <EntityPropertyDisplay
                        v-for="fieldKey in identityMetaFields"
                        :key="fieldKey"
                        :field-key="fieldKey"
                        :entity="capabilityEntity"
                        entity-type="capability"
                        display-mode="extended"
                        :descriptors="descriptors"
                        :table-meta="tableMeta"
                        :variant="fieldKey === 'is_passive' ? 'icon' : 'inline'"
                        size="sm"
                        class="max-w-[18rem] whitespace-normal break-words"
                    />

                    <DegreeValueFlash
                        v-if="showPowerfulChip"
                        name="powerful"
                    >
                        <EntityPropertyDisplay
                            field-key="powerful"
                            :entity="usageEntity"
                            entity-type="capability"
                            display-mode="extended"
                            :descriptors="descriptors"
                            :table-meta="tableMeta"
                            variant="inline"
                            size="sm"
                            class="max-w-[18rem] whitespace-normal break-words"
                        />
                    </DegreeValueFlash>

                    <Tooltip
                        v-if="showMagicKindChip"
                        placement="top"
                        color="neutral"
                        :accent-style="magicTooltipAccent"
                    >
                        <template #content>
                            <SpellUsageCharacteristicTooltipPanel
                                :visual="magicUsageVisual"
                                :status-text="magicStatusLabel"
                                :show-boolean-glyph="isMagicDefined"
                                :boolean-on="isMagicOn"
                            />
                        </template>
                        <span
                            class="inline-flex shrink-0 cursor-default items-center gap-1.5 text-sm font-medium"
                            tabindex="0"
                            data-cy="capability-full-magic-kind"
                        >
                            <span
                                v-if="magicUsageVisual.hasIcon"
                                class="inline-flex shrink-0 items-center justify-center p-px"
                                :class="{ 'opacity-[0.42]': magicAffixMuted }"
                                :style="spellUsageIconBackdropStyle(magicUsageVisual.color)"
                            >
                                <Image
                                    :source="magicUsageVisual.source"
                                    :alt="magicKindLabel"
                                    :width="MAGIC_IMG_PX"
                                    :height="MAGIC_IMG_PX"
                                    fit="contain"
                                    class="block shrink-0"
                                />
                            </span>
                            <span :style="spellUsageTextColorStyle(magicUsageVisual.color)">
                                {{ magicKindLabel }}
                            </span>
                        </span>
                    </Tooltip>
                </div>
            </template>

            <template v-if="capabilityEntity.description" #subtitle>
                <p class="text-sm leading-relaxed whitespace-pre-wrap break-words text-primary-200 md:text-base">
                    {{ capabilityEntity.description }}
                </p>
            </template>

            <template #actions>
                <div v-if="showActions">
                    <EntityActions
                        entity-type="capabilities"
                        :entity="capabilityEntity"
                        format="buttons"
                        display="icon-only"
                        size="sm"
                        color="primary"
                        :context="actionsContext"
                        @action="handleAction"
                    />
                </div>
            </template>
        </EntityViewHeader>

        <section class="space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-xs font-semibold uppercase tracking-wide text-primary-300">Utilisation</h3>
                <EntityDegreeTabs
                    v-if="displayDegrees.length > 0"
                    v-model="activeDegreeIndex"
                    :degrees="displayDegrees"
                    appearance="buttons"
                    size="sm"
                    :tab-label="capabilityDegreeTabLabel"
                    :level-number="capabilityDegreeLevelNumber"
                    data-cy="capability-degree-tabs"
                />
            </div>
            <p
                v-if="activeDegreeNote"
                class="text-xs italic text-primary-300"
                data-cy="capability-degree-note"
            >
                {{ activeDegreeNote }}
            </p>
            <div class="min-w-0 space-y-2 p-3 bg-base-200 entity-radius-box">
                <DegreeValueFlash name="pa">
                    <CapabilityMinimalUsageMetaRow
                        :entity="usageEntity"
                        :descriptors="descriptors"
                        :table-meta="tableMeta"
                        :can-show-field="canShowField"
                        :show-magic-kind="false"
                        property-size="sm"
                        row-class="text-sm gap-x-3 gap-y-2"
                        hover-inner-gap-class="gap-1.5"
                    />
                </DegreeValueFlash>
            </div>
        </section>

        <div
            v-if="invocationMonsters.length > 0"
            class="flex flex-wrap items-center gap-2 rounded-xl border border-base-300/60 bg-glass-2xl p-3 text-sm"
            style="--bg-color: var(--color-base-100)"
        >
            <span class="text-xs font-semibold uppercase tracking-wide text-primary-300">Invocation</span>
            <MonsterViewText
                v-for="monster in invocationMonsters"
                :key="monster.id ?? monster.name"
                :monster="monster"
                :table-meta="tableMeta"
                :characteristic-runtime="characteristicRuntime"
            />
        </div>

        <section
            v-if="specializationLinks.length > 0"
            class="space-y-2 rounded-xl border border-base-300/60 bg-glass-2xl p-4"
            style="--bg-color: var(--color-base-100)"
        >
            <h3 class="text-xs font-semibold uppercase tracking-wide text-primary-300">Relations</h3>
            <div class="flex flex-wrap gap-2 items-center">
                <span class="text-xs text-primary-400 shrink-0">Spécialisations</span>
                <Link
                    v-for="s in specializationLinks"
                    :key="`sp-${s.id}`"
                    :href="route('entities.specializations.show', { specialization: s.id })"
                    class="badge badge-sm badge-outline border-primary/40 text-primary-200 hover:border-primary"
                >
                    {{ s.name }}
                </Link>
            </div>
        </section>

        <section v-if="effectHtml" class="space-y-3">
            <h3 class="text-xs font-semibold uppercase tracking-wide text-primary-300">Effets</h3>
            <DegreeValueFlash name="effect">
                <!-- eslint-disable-next-line vue/no-v-html -- contenu éditeur riche, sanitizé côté client -->
                <article class="prose prose-sm prose-invert max-w-none text-primary-100 capability-effect-prose" v-html="effectHtml" />
            </DegreeValueFlash>
        </section>

        <section v-if="hasLinkedConditions" class="space-y-3">
            <h3 class="text-xs font-semibold uppercase tracking-wide text-primary-300">Conditions</h3>
            <DegreeValueFlash name="conditions">
                <ConditionBadges :conditions="linkedConditions" size="sm" />
            </DegreeValueFlash>
        </section>

        <EntityFullMetadataBlock
            :show="technicalFields.length > 0 || userCanEditFields.length > 0"
            entity-type="capabilities"
            :entity="capability"
        >
            <div v-if="technicalFields.length > 0" class="flex flex-wrap gap-x-6 gap-y-2 text-xs text-primary-200/80">
                <template v-for="fieldKey in technicalFields" :key="fieldKey">
                    <Tooltip :content="getFieldTooltip(fieldKey)" placement="top">
                        <div class="inline-flex items-center gap-2 min-w-0">
                            <Icon
                                :source="getFieldIcon(fieldKey)"
                                size="xs"
                                class="text-primary-300 shrink-0"
                                :style="getFieldIconStyle(fieldKey)"
                            />
                            <span class="uppercase tracking-wide text-primary-300">{{ getFieldLabel(fieldKey) }}</span>
                            <span class="min-w-0 wrap-break-word">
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
                                <Icon
                                    :source="getFieldIcon(fieldKey)"
                                    size="xs"
                                    class="text-primary-300 shrink-0"
                                    :style="getFieldIconStyle(fieldKey)"
                                />
                                <span class="uppercase tracking-wide text-primary-300">{{ getFieldLabel(fieldKey) }}</span>
                                <span class="min-w-0 wrap-break-word">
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
        </EntityFullMetadataBlock>
    </div>
</template>

<style scoped>
.entity-radius-box {
    border-radius: var(--radius-box, 0.1rem);
}

:deep(.capability-effect-prose a) {
    color: var(--color-primary-300, inherit);
    text-decoration: underline;
}
</style>
