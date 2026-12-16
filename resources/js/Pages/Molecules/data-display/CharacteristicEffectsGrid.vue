<script setup>
/**
 * CharacteristicEffectsGrid — Grille d'effets/caractéristiques responsive.
 *
 * @description
 * Affiche une liste d'items (icône + nom + valeur + unité) en grille responsive.
 * Chaque ligne ouvre la fiche joueur unifiée (CharacteristicInfoPanel).
 * `density=comfortable` (full) : boxes serrées, nom coloré, valeur blanche plus grande.
 *
 * @props {Array} items - [{ key, icon, color, name, shortLabel, value, unit, tooltip }]
 * @props {String} labelMode - 'full' | 'short' | 'icon-only'
 * @props {String} [group] - Groupe API pour la fiche (object, consumable…)
 * @props {String} [density] - 'compact' | 'comfortable'
 */
import { computed } from "vue";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import Tooltip from "@/Pages/Atoms/feedback/Tooltip.vue";
import CharacteristicInfoPanel from "@/Pages/Molecules/data-display/CharacteristicInfoPanel.vue";
import { getCharacteristicColorStyle } from "@/Composables/entity/useCharacteristicDisplay";
import { normalizeCharacteristicIcon } from "@/Utils/Entity/characteristicTooltipLabels";
import { formatSignedBonusValue } from "@/Utils/entity/itemBonusEntries.js";

const props = defineProps({
    items: {
        type: Array,
        default: () => [],
    },
    labelMode: {
        type: String,
        default: "full",
        validator: (v) => ["full", "short", "icon-only"].includes(v),
    },
    group: {
        type: String,
        default: "",
    },
    density: {
        type: String,
        default: "compact",
        validator: (v) => ["compact", "comfortable"].includes(v),
    },
});

const isComfortable = computed(() => props.density === "comfortable");

const chipItems = computed(() =>
    (props.items || []).filter((item) => item && item.value != null && item.value !== ""),
);

const gridClass = computed(() => {
    if (props.labelMode === "icon-only") {
        return "flex flex-wrap items-center gap-x-2 gap-y-1";
    }
    if (isComfortable.value) {
        return "flex flex-wrap items-stretch gap-2";
    }
    return "flex flex-wrap items-center gap-x-3 gap-y-1.5";
});

const getColorStyle = (item) => getCharacteristicColorStyle(item?.color);

/**
 * @param {object} item
 * @returns {string}
 */
function iconSource(item) {
    return normalizeCharacteristicIcon(item?.icon || "") || String(item?.icon || "");
}

const displayLabel = (item) => {
    if (props.labelMode === "full") return item?.name ?? item?.label ?? "";
    if (props.labelMode === "short") return item?.shortLabel ?? item?.name ?? item?.label ?? "";
    return "";
};

/** Valeur signée (+/−) + unité si disponible. */
const signedValue = (item) => formatSignedBonusValue(item?.value);

/** Valeur avec unité si disponible */
const displayValueWithUnit = (item) => {
    const signed = signedValue(item);
    const v = signed.text || item?.value || "";
    const unit = item?.unit;
    return unit ? `${v} ${unit}` : v;
};

const valueClass = (item) => {
    if (!isComfortable.value) {
        return "text-xs font-medium";
    }
    return signedValue(item).kind === "malus"
        ? "text-base font-semibold text-error"
        : "text-base font-semibold text-base-content";
};

/**
 * @param {object} item
 * @returns {object}
 */
function infoModel(item) {
    return {
        key: item?.key || item?.characteristic_key || "",
        name: item?.name || item?.label || "",
        shortName: item?.shortLabel || item?.name || "",
        icon: item?.icon || "",
        color: item?.color || "",
        helper: item?.helper || "",
        descriptions: item?.descriptions || "",
        displayValue: displayValueWithUnit(item),
        formulaDisplay: item?.formula_display || item?.formulaDisplay || "",
        limitMin: item?.limit_min ?? item?.limitMin ?? null,
        limitMax: item?.limit_max ?? item?.limitMax ?? null,
        defaultValue: item?.default_value ?? item?.defaultValue ?? null,
    };
}

const showLabel = computed(() => props.labelMode !== "icon-only");
</script>

<template>
    <div :class="gridClass">
        <Tooltip
            v-for="(item, idx) in chipItems"
            :key="idx"
            placement="top"
            class="min-w-0"
            :class="
                isComfortable
                    ? 'inline-flex flex-col rounded-lg bg-base-100/35 px-2.5 py-1.5'
                    : 'inline-flex items-center gap-1.5'
            "
        >
            <template #content>
                <CharacteristicInfoPanel
                    v-if="item.key || item.characteristic_key"
                    :model="infoModel(item)"
                    :group="group"
                    tone="dark"
                />
                <span v-else class="text-xs text-white/90">
                    {{ item.tooltip || `${item.name || item.label || ""}: ${displayValueWithUnit(item)}` }}
                </span>
            </template>
            <span
                class="inline-flex min-w-0 items-center"
                :class="isComfortable ? 'gap-2' : 'gap-1.5'"
            >
                <Icon
                    v-if="iconSource(item)"
                    :source="iconSource(item)"
                    :alt="item.name || item.label || ''"
                    :size="isComfortable ? 'sm' : 'xs'"
                    class="shrink-0 self-center"
                    :class="isComfortable ? '' : 'opacity-80'"
                    :style="getColorStyle(item)"
                />
                <template v-if="showLabel">
                    <span
                        v-if="displayLabel(item)"
                        class="min-w-0 truncate"
                        :class="isComfortable ? 'text-sm font-medium' : 'text-xs'"
                        :style="getColorStyle(item)"
                    >
                        {{ displayLabel(item) }}
                    </span>
                </template>
                <span
                    class="min-w-0 shrink-0 tabular-nums"
                    :class="valueClass(item)"
                    :style="isComfortable || signedValue(item).kind === 'malus' ? undefined : getColorStyle(item)"
                >
                    {{ displayValueWithUnit(item) }}
                </span>
            </span>
        </Tooltip>
        <span
            v-if="!chipItems.length"
            class="text-base-content/40 col-span-full"
            :class="isComfortable ? 'text-sm' : 'text-xs'"
        >—</span>
    </div>
</template>
