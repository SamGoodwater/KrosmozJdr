<script setup>
import { computed, markRaw } from "vue";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import Image from "@/Pages/Atoms/data-display/Image.vue";
import CellRenderer from "@/Pages/Atoms/data-display/CellRenderer.vue";
import OverlayTrigger from "@/Pages/Molecules/overlay/OverlayTrigger.vue";
import { fetchEntityModelById } from "@/Composables/entity/useEntityTableFetch";
import { spellImageFilterStyle } from "@/Utils/Entity/spellImageFilter";
import {
    getSpellInlineChipSurfaceStyle,
    resolveEntityElementValue,
} from "@/Utils/Entity/Elements";

const props = defineProps({
  entity: { type: Object, required: true },
  entityProp: { type: String, required: true },
  minimalComponent: { type: [Object, Function], required: true },
  fallbackIcon: { type: String, default: "fa-solid fa-circle" },
  nameField: { type: String, default: "name" },
  imageField: { type: String, default: "image" },
  imageFallbackField: { type: String, default: "" },
  uiColor: { type: String, default: "primary" },
  hoverWidthClass: { type: String, default: "max-w-[min(92vw,22rem)]" },
  hoverCardClass: { type: String, default: "" },
  /** Placement du « tooltip » (Floating UI). */
  placement: { type: String, default: "bottom-start" },
  /**
   * Affiche le menu d’options sur la vue minimale ouverte (dropdown).
   * Défaut vrai : on ouvre déjà une fiche, les actions doivent rester accessibles.
   */
  showActionsOnHover: { type: Boolean, default: true },
  /**
   * Conservé pour compatibilité ; ignoré pour le rendu : l’aperçu minimal utilise toujours
   * `displayMode: 'extended'` sur la vue cible. Le survol sur le **nom** ouvre déjà le tooltip ;
   * évite d’exiger un second survol sur la carte (`hover`) pour voir le bloc « étendu ».
   * @deprecated Ne plus se fier à cette prop.
   */
  minimalDisplayMode: {
    type: String,
    default: "extended",
    validator: (v) => ["compact", "hover", "extended"].includes(v),
  },
  tableMeta: { type: Object, default: () => ({}) },
  characteristicRuntime: { type: Object, default: null },
  /**
   * Niveau de la créature porteuse. Transmis à la fiche minimale
   * (palier de dégâts du sort).
   */
  creatureLevel: { type: [Number, String], default: null },
  /**
   * Type d’entité API (`spells`, `items`…) : hydrate la fiche complète au clic
   * (payload tableau allégé → vue minimale avec effets).
   */
  hydrateType: { type: String, default: "" },
  /**
   * Déclencheur overlay. Défaut : hover pour les sorts, click sinon.
   * @type {''|'hover'|'click'}
   */
  trigger: {
    type: String,
    default: "",
    validator: (v) => v === "" || ["hover", "click"].includes(v),
  },
  /**
   * `chip` = bordure (listes / tableaux) ; `inline` = puce type kref (texte CMS).
   * @type {'chip'|'inline'}
   */
  appearance: {
    type: String,
    default: "chip",
    validator: (v) => ["chip", "inline"].includes(v),
  },
  /** Icône et texte plus petits (listes denses, vue minimale). */
  compact: { type: Boolean, default: false },
  /**
   * Classe de largeur max sur le nom (ex. `max-w-[7.5rem]`) pour tronquer.
   * À écrire en toutes lettres (Tailwind).
   */
  nameMaxWidthClass: { type: String, default: "" },
  /**
   * Désactive le chrome « sort » (teinte élément / classe spell) pour un rendu neutre
   * (ex. pastilles bonus équipement unifiées trait / capacité / sort).
   */
  neutralChrome: { type: Boolean, default: false },
});

const isInlineAppearance = computed(() => props.appearance === "inline" || props.compact);

const entityName = computed(() => props.entity?.name || props.entity?.title || "");
const imageSrc = computed(() => {
  const primary = props.entity?.[props.imageField] || null;
  if (primary) return primary;
  if (!props.imageFallbackField) return null;
  return props.entity?.[props.imageFallbackField] || null;
});

/** Filtre CSS d’icône (sorts devenus basiques, etc.). */
const imageFilterStyle = computed(() =>
  props.neutralChrome ? undefined : spellImageFilterStyle(props.entity),
);

const isSpellEntity = computed(
    () => props.entityProp === "spell" || props.hydrateType === "spells",
);

/** Chrome visuel sort (sauf `neutralChrome`). */
const isSpellLink = computed(() => isSpellEntity.value && !props.neutralChrome);

const overlayTrigger = computed(() => {
  if (props.trigger === "hover" || props.trigger === "click") return props.trigger;
  return isSpellEntity.value ? "hover" : "click";
});

const spellChipStyle = computed(() => {
    if (!isSpellLink.value) return undefined;
    return getSpellInlineChipSurfaceStyle(resolveEntityElementValue(props.entity));
});

const nameCell = computed(() => {
  let cell;
  if (props.entity && typeof props.entity.toCell === "function") {
    cell = props.entity.toCell(props.nameField, { size: "sm", context: "text" });
  } else {
    cell = {
      type: "text",
      value: props.entity?.[props.nameField] ?? "",
      params: {},
    };
  }
  const params = { ...(cell.params || {}) };
  delete params.tooltip;
  delete params.truncate;
  delete params.truncateClass;
  // En mode overlay click-first, le trigger texte ne doit plus naviguer.
  delete params.href;
  delete params.target;
  return { ...cell, params };
});

const altClickHref = computed(() => {
  if (!props.entity || typeof props.entity.toCell !== "function") return "";
  const rawCell = props.entity.toCell(props.nameField, { size: "sm", context: "text" });
  const href = rawCell?.params?.href;
  return href ? String(href) : "";
});

function handleAltNavigation(event) {
  if (!event.altKey || !altClickHref.value) return;
  event.preventDefault();
  event.stopPropagation();
  window.location.assign(altClickHref.value);
}

function entityAlreadyHasEffects(entity) {
  if (!entity) return false;
  const chips =
    entity.effectUsagesChips ??
    entity._data?.effect_usages_chips ??
    entity.effect_usages_chips;
  if (Array.isArray(chips) && chips.length > 0) return true;
  const defs =
    entity.effectsDefinitions ??
    entity._data?.effects_definitions ??
    entity.effects_definitions;
  if (Array.isArray(defs) && defs.length > 0) return true;
  const degrees =
    entity.spellDegrees?.degrees ??
    entity._data?.spell_degrees?.degrees ??
    entity.spell_degrees?.degrees;
  return Array.isArray(degrees) && degrees.some((d) => Array.isArray(d?.rows) && d.rows.length > 0);
}

function buildMinimalProps(entity) {
  return {
    [props.entityProp]: entity,
    showActions: props.showActionsOnHover,
    displayMode: "extended",
    ...(Object.keys(props.tableMeta || {}).length > 0 ? { tableMeta: props.tableMeta } : {}),
    ...(props.characteristicRuntime != null ? { characteristicRuntime: props.characteristicRuntime } : {}),
    ...(props.creatureLevel != null && props.creatureLevel !== ""
      ? { creatureLevel: props.creatureLevel }
      : {}),
    class: props.hoverCardClass,
  };
}

const overlayContent = computed(() => {
  const hydrateType = String(props.hydrateType || "").trim();
  const entityId = props.entity?.id;
  if (hydrateType && entityId && !entityAlreadyHasEffects(props.entity)) {
    return {
      key: `hydrate:${hydrateType}:${entityId}`,
      loader: async () => {
        let entity = props.entity;
        try {
          const full = await fetchEntityModelById(hydrateType, entityId);
          if (full) entity = full;
        } catch {
          /* payload déjà affiché / allégé en repli */
        }
        return {
          component: markRaw(props.minimalComponent),
          props: buildMinimalProps(entity),
        };
      },
    };
  }
  return {
    component: markRaw(props.minimalComponent),
    props: buildMinimalProps(props.entity),
  };
});
</script>

<template>
  <OverlayTrigger
    :content="overlayContent"
    :trigger="overlayTrigger"
    :placement="placement"
    max-width="auto"
    :interactive="true"
    :close-on-outside="true"
    :close-on-escape="true"
    :chromeless="true"
    :panel-class="hoverWidthClass"
    :focus-trap="false"
  >
    <div
      class="entity-view-text-link inline-flex min-w-0 max-w-full items-center rounded-sm transition-[background-color,border-color]"
      :class="{
        'entity-view-text-link--spell': isSpellLink,
        'entity-view-text-link--chip border gap-1.5 px-1.5 py-0.5': !isInlineAppearance,
        'entity-view-text-link--inline border border-transparent gap-1 px-0.5 py-0': isInlineAppearance && !compact,
        'entity-view-text-link--inline entity-view-text-link--compact border-0 gap-0.5 p-0': compact,
      }"
      :style="spellChipStyle"
      tabindex="0"
      @mousedown.capture="handleAltNavigation"
      @click.capture="handleAltNavigation"
    >
      <span
        v-if="imageSrc"
        class="pointer-events-none inline-flex shrink-0 overflow-hidden rounded-sm"
        :class="compact ? 'h-3 w-3' : 'h-4 w-4'"
        :style="imageFilterStyle"
      >
        <Image
          :src="imageSrc"
          :alt="entityName || 'Image'"
          fit="cover"
          rounded="sm"
          :class="compact ? 'h-3 w-3' : 'h-4 w-4'"
        />
      </span>
      <Icon
        v-else
        :source="fallbackIcon"
        :alt="entityName"
        :size="compact ? 'xs' : 'sm'"
        class="pointer-events-none shrink-0 opacity-80"
        :class="compact ? 'h-3 w-3' : 'h-4 w-4'"
      />

      <span
        class="relative z-0 inline-block min-w-0 cursor-pointer"
        :class="[
          compact ? 'text-[0.65rem] leading-tight' : '',
          nameMaxWidthClass || (compact ? 'max-w-[7.5rem]' : ''),
          (nameMaxWidthClass || compact) ? 'truncate' : '',
        ]"
      >
        <CellRenderer :cell="nameCell" :ui-color="isSpellLink ? 'neutral' : uiColor" />
      </span>
    </div>
  </OverlayTrigger>
</template>

<style scoped>
.entity-view-text-link--spell {
  cursor: pointer;
  text-decoration: none;
}
.entity-view-text-link--spell :deep(a),
.entity-view-text-link--spell :deep(.text-primary),
.entity-view-text-link--spell :deep(.link) {
  color: inherit !important;
  text-decoration: none !important;
}
.entity-view-text-link--spell:hover {
  background-color: var(--spell-chip-hover-bg) !important;
  border-color: color-mix(in oklch, currentColor 35%, transparent);
}
.entity-view-text-link--inline {
  cursor: pointer;
  text-decoration: none;
}
.entity-view-text-link--inline:hover {
  background-color: color-mix(in oklch, hsl(var(--p)) 12%, transparent);
}
.entity-view-text-link--compact :deep(a),
.entity-view-text-link--compact :deep(.link),
.entity-view-text-link--compact :deep(.text-sm),
.entity-view-text-link--compact :deep(.text-xs) {
  font-size: inherit;
  line-height: inherit;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  max-width: 100%;
}
</style>
