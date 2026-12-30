<script setup>
/**
 * TanStackTableFilters Molecule
 *
 * @description
 * UI générique des filtres (menu select / boolean / range) à partir de la config.
 * Les options peuvent venir de `filterOptions` (serveur) ou de la colonne (fallback).
 * Les filtres texte sont ignorés : la recherche globale du tableau suffit.
 * Les pastilles d’état peuvent être masquées (`showStateFilter`) quand elles
 * sont déjà à droite de la recherche.
 */

import ToggleCore from "@/Pages/Atoms/data-input/ToggleCore.vue";
import RangeDualCore from "@/Pages/Atoms/data-input/RangeDualCore.vue";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import Dropdown from "@/Pages/Atoms/action/Dropdown.vue";
import CheckboxCore from "@/Pages/Atoms/data-input/CheckboxCore.vue";
import RadioCore from "@/Pages/Atoms/data-input/RadioCore.vue";
import Badge from "@/Pages/Atoms/data-display/Badge.vue";
import SpellTypeBadge from "@/Pages/Molecules/entity/spell/SpellTypeBadge.vue";
import InputCore from "@/Pages/Atoms/data-input/InputCore.vue";
import { computed, unref, ref, watch } from "vue";
import { buildSelectOptionBadgeProps } from "@/Utils/Entity/selectOptionBadge.js";
import { getEntityStateChipClass, getEntityStateDotClass } from "@/Utils/Entity/SharedConstants.js";
import { resolveTableFilterLayout } from "@/Utils/table/resolveTableFilterLayout.js";
import {
    isTableRangeActive,
    normalizeTableRangeValue,
    rangeBoundsFromFilterOption,
} from "@/Utils/table/tableRangeFilter.js";
import { resolveFilterCharacteristicMeta } from "@/Utils/table/filterCharacteristicMeta.js";
import { getCharacteristicColorStyle } from "@/Composables/entity/useCharacteristicDisplay";
import {
    bonusFilterOptions,
    isPickedRangeActive,
    pickedRangeEntries,
} from "@/Utils/table/bonusFilter.js";

const props = defineProps({
    columns: { type: Array, required: true },
    filterValues: { type: Object, default: () => ({}) }, // { [filterId]: any }
    filterOptions: { type: Object, default: () => ({}) }, // { [filterId]: [{value,label}] }
    /**
     * Couleur UI (Design System) appliquée aux contrôles de filtres.
     */
    uiColor: { type: String, default: "primary" },
    /**
     * Type d’entité du tableau (`spell`, `monster`…) pour icônes / couleurs de caractéristiques.
     */
    entityType: { type: String, default: "" },
    /** Affiche le titre « Filtres » (masqué dans la bibliothèque d’ajout). */
    showHeading: { type: Boolean, default: true },
    /**
     * Pastilles d’état dans l’en-tête des filtres.
     * Désactivé quand l’état est déjà à côté de la recherche.
     */
    showStateFilter: { type: Boolean, default: true },
});

const emit = defineEmits(["update:filters", "reset"]);

const isStateFilterColumn = (col) => String(col?.filter?.id || "") === "state";

const filterableColumns = () =>
    (Array.isArray(props.columns) ? props.columns : []).filter(
        (c) => c?.filter?.id && c?.filter?.type,
    );

const stateFilterColumn = () => filterableColumns().find(isStateFilterColumn) || null;

/** Filtres visibles par défaut (niveau, type, race…) — l’état est dans l’en-tête. */
const mainFilterColumns = () =>
    filterableColumns().filter((c) => c?.filter?.defaultVisible !== false && !isStateFilterColumn(c));

/** Filtres masqués par défaut, affichés via le sélecteur « Ajouter un filtre ». */
const extraFilterColumns = () =>
    filterableColumns().filter((c) => c?.filter?.defaultVisible === false && !isStateFilterColumn(c));

const pickedExtraIds = ref([]);
const extraPickerSearch = ref("");
const extraPickerDropdown = ref(null);
const bonusPickerSearch = ref("");
const bonusPickerDropdown = ref(null);

/**
 * @param {import('vue').Ref} dropdownRef
 */
const closeDropdownRef = (dropdownRef) => {
    const inst = dropdownRef?.value;
    if (!inst) return;
    const list = Array.isArray(inst) ? inst : [inst];
    for (const el of list) {
        el?.close?.();
    }
};

const visibleExtraFilterColumns = () => {
    const extras = extraFilterColumns();
    const picked = new Set(pickedExtraIds.value);
    return extras.filter((c) => picked.has(c.filter.id) || extraFilterIsActive(c));
};

const addableExtraFilterColumns = () => {
    const visibleIds = new Set(visibleExtraFilterColumns().map((c) => c.filter.id));
    const q = normalize(extraPickerSearch.value);
    return extraFilterColumns().filter((c) => {
        if (visibleIds.has(c.filter.id)) return false;
        if (!q) return true;
        return normalize(getFilterLabel(c)).includes(q);
    });
};

const pickExtraFilter = (col) => {
    const id = col?.filter?.id;
    if (!id) return;
    if (!pickedExtraIds.value.includes(id)) {
        pickedExtraIds.value = [...pickedExtraIds.value, id];
    }
    extraPickerSearch.value = "";
    closeDropdownRef(extraPickerDropdown);
};

const unpickExtraFilter = (col) => {
    const id = col?.filter?.id;
    if (!id) return;
    pickedExtraIds.value = pickedExtraIds.value.filter((x) => x !== id);
    updateFilter(id, col?.filter?.type === "multi" ? [] : "");
};

/** Colonnes de filtres actuellement affichées (principales puis extras choisis), hors état. */
const visibleFilterColumns = () => [...mainFilterColumns(), ...visibleExtraFilterColumns()];

const isFirstExtraFilter = (col) => {
    const extras = visibleExtraFilterColumns();
    return extras.length > 0 && extras[0]?.filter?.id === col?.filter?.id;
};

const filterCharMetaById = computed(() => {
    const out = {};
    for (const col of filterableColumns()) {
        const id = col?.filter?.id;
        if (!id) continue;
        out[id] = resolveFilterCharacteristicMeta(id, { entityType: props.entityType });
    }
    return out;
});

const filterCharMeta = (col) => filterCharMetaById.value[col?.filter?.id] ?? null;

const filterCharLabelStyle = (col) => {
    const color = filterCharMeta(col)?.color;
    return color ? getCharacteristicColorStyle(color) : undefined;
};

const filterCharAccent = (col) => filterCharMeta(col)?.cssColor || "";

// Support: le parent peut passer soit un objet, soit un ref({}) (compat).
const values = computed(() => unref(props.filterValues) || {});

const getOptions = (col) => {
    const id = col?.filter?.id;
    if (id && Array.isArray(props.filterOptions?.[id]) && props.filterOptions[id].length > 0) {
        return props.filterOptions[id];
    }
    if (Array.isArray(col?.filter?.options) && col.filter.options.length > 0) {
        return col.filter.options;
    }
    return [];
};

const getFilterLayout = (col) =>
    resolveTableFilterLayout({
        type: col?.filter?.type,
        uiLayout: getFilterUi(col).layout,
        optionCount: (getOptions(col) || []).length,
        isBooleanSelect: isBooleanSelect(col),
    });

/** Classes littérales (Tailwind n’accepte pas de classes construites). */
const filterShellClass = (col) => {
    const layout = getFilterLayout(col);
    if (layout === "text") return "flex flex-col gap-1 w-full max-w-xs";
    if (layout === "range") return "flex flex-col gap-1 w-full max-w-xs min-w-0 @sm/table:min-w-40";
    if (layout === "picked-range") return "flex flex-col gap-1 w-full @sm/table:w-auto @sm/table:min-w-56";
    if (layout === "skill-profile") return "flex flex-col gap-1 w-full max-w-xs";
    if (layout === "toggle") return "flex flex-col gap-1 w-auto";
    if (layout === "chips") return "flex flex-col gap-1 min-w-0 max-w-full";
    return "flex flex-col gap-1 w-full @sm/table:w-auto";
};

/**
 * UI options badges (opt-in via column config).
 *
 * @example
 * filter: {
 *   id: 'rarity',
 *   type: 'multi',
 *   ui: { optionBadge: { enabled: true, color: 'auto', autoLabelFrom: 'label', variant: 'soft' } }
 * }
 */
const getFilterUi = (col) => (col?.filter?.ui && typeof col.filter.ui === "object" ? col.filter.ui : {});
const getOptionBadgeCfg = (col) => {
    const ui = getFilterUi(col);
    const cfg = ui?.optionBadge;
    return cfg && typeof cfg === "object" ? cfg : null;
};
const isOptionBadgeEnabled = (col) => Boolean(getOptionBadgeCfg(col)?.enabled);
const isSpellTypeBadgeEnabled = (col) => Boolean(getFilterUi(col).spellTypeBadge);
const optionBadgeProps = (col, opt) => {
    const cfg = getOptionBadgeCfg(col);
    if (!cfg) return null;
    return buildSelectOptionBadgeProps(opt, cfg, props.uiColor);
};

/**
 * Détection: un select à 2 choix qui représente un booléen (0/1, true/false).
 * Dans ce cas, on préfère un ToggleCore plutôt qu'un select.
 */
const isBooleanSelect = (col) => {
    if (col?.filter?.type !== "select") return false;
    const opts = (getOptions(col) || []).map((o) => String(o?.value));
    if (opts.length !== 2) return false;
    const set = new Set(opts);
    const is01 = set.has("0") && set.has("1");
    const isTrueFalse = set.has("true") && set.has("false");
    return is01 || isTrueFalse;
};

const updateFilter = (filterId, value) => {
    const next = { ...(values.value || {}), [filterId]: value };
    emit("update:filters", next);
};

const getFilterLabel = (col) => String(col?.filter?.label || col?.label || "");

const getRawFilterValue = (filterId) => String((values.value?.[filterId] ?? ""));
const getRawFilterArrayValue = (filterId) => {
    const raw = values.value?.[filterId];
    if (!Array.isArray(raw)) return [];
    return raw.map((v) => String(v));
};

// Recherche interne par filtre (dropdown multi)
const multiSearch = ref({});
const setMultiSearch = (filterId, value) => {
    multiSearch.value = { ...(multiSearch.value || {}), [filterId]: String(value ?? "") };
};
const getMultiSearch = (filterId) => String(multiSearch.value?.[filterId] ?? "");

const normalize = (s) => String(s ?? "").toLowerCase().normalize("NFD").replace(/\p{Diacritic}/gu, "");

const multiOptions = (col) => {
    const opts = getOptions(col) || [];
    const q = normalize(getMultiSearch(col?.filter?.id));
    if (!q) return opts;
    return opts.filter((o) => normalize(o?.label ?? o?.value).includes(q));
};

// Recherche interne par filtre (dropdown single)
const singleSearch = ref({});
const setSingleSearch = (filterId, value) => {
    singleSearch.value = { ...(singleSearch.value || {}), [filterId]: String(value ?? "") };
};
const getSingleSearch = (filterId) => String(singleSearch.value?.[filterId] ?? "");
const singleOptions = (col) => {
    const opts = getOptions(col) || [];
    const q = normalize(getSingleSearch(col?.filter?.id));
    if (!q) return opts;
    return opts.filter((o) => normalize(o?.label ?? o?.value).includes(q));
};

const getSelectedLabel = (col) => {
    const filterId = col?.filter?.id;
    const raw = getRawFilterValue(filterId);
    if (!raw) return "Tous";
    const opt = (getOptions(col) || []).find((o) => String(o.value) === String(raw));
    return opt?.label ? String(opt.label) : String(raw);
};

const multiSummary = (col) => {
    const filterId = col?.filter?.id;
    const selected = getRawFilterArrayValue(filterId);
    if (!selected.length) return "Tous";
    if (selected.length === 1) {
        const opt = (getOptions(col) || []).find((o) => String(o.value) === String(selected[0]));
        return opt?.label ? String(opt.label) : "1 sélection";
    }
    return `${selected.length} sélectionnés`;
};

const setMultiValues = (filterId, arr) => {
    const next = (Array.isArray(arr) ? arr : []).map((v) => String(v));
    updateFilter(filterId, next);
};

const toggleMultiValue = (filterId, value, checked) => {
    const v = String(value);
    const current = new Set(getRawFilterArrayValue(filterId));
    if (checked) current.add(v);
    else current.delete(v);
    setMultiValues(filterId, Array.from(current));
};

const isMultiValueOn = (col, opt) =>
    getRawFilterArrayValue(col?.filter?.id).includes(String(opt?.value));

const onMultiChipClick = (col, opt) => {
    const v = String(opt?.value);
    toggleMultiValue(col.filter.id, v, !isMultiValueOn(col, opt));
};

const onSelectChipClick = (col, opt) => {
    const v = String(opt?.value);
    if (getRawFilterValue(col.filter.id) === v) {
        handleSelectUpdate(col.filter.id, null);
        return;
    }
    handleSelectUpdate(col.filter.id, v);
};

const chipVariant = (on) => (on ? "glass" : "outline");

const clearMultiFilter = (filterId) => setMultiValues(filterId, []);
const selectAllMulti = (col) => {
    const filterId = col?.filter?.id;
    const all = (getOptions(col) || []).map((o) => String(o.value));
    setMultiValues(filterId, all);
};

/**
 * Adaptateur SelectCore <-> Table:
 * - Table: "" = Tous / pas de filtre
 * - SelectCore: "" => null (voir SelectCore: value === '' ? null : value)
 */
const handleSelectUpdate = (filterId, modelValue) => {
    // SelectCore émet null quand l'utilisateur choisit l'option value=""
    updateFilter(filterId, modelValue === null ? "" : String(modelValue));
};

const getRangeBounds = (col) =>
    rangeBoundsFromFilterOption(
        props.filterOptions?.[col?.filter?.id],
        { min: 0, max: 20 },
        col?.filter?.ui || {},
    );

const getRangeModelValue = (col) => {
    const raw = values.value?.[col?.filter?.id];
    if (!isTableRangeActive(raw, getRangeBounds(col))) {
        return null;
    }
    return normalizeTableRangeValue(raw, getRangeBounds(col));
};

const handleRangeUpdate = (col, next) => {
    const bounds = getRangeBounds(col);
    if (!isTableRangeActive(next, bounds)) {
        updateFilter(col.filter.id, "");
        return;
    }
    updateFilter(col.filter.id, normalizeTableRangeValue(next, bounds));
};

const extraFilterIsActive = (col) => {
    const id = col?.filter?.id;
    if (!id) return false;
    const raw = values.value?.[id];
    if (col?.filter?.type === "range") {
        return isTableRangeActive(raw, getRangeBounds(col));
    }
    if (col?.filter?.type === "picked-range") {
        return isPickedRangeActive(raw);
    }
    if (raw === "" || raw == null) return false;
    if (Array.isArray(raw)) return raw.length > 0;
    return true;
};

watch(
    () => extraFilterColumns().filter((c) => extraFilterIsActive(c)).map((c) => c.filter.id),
    (ids) => {
        const next = new Set(pickedExtraIds.value);
        for (const id of ids) {
            next.add(id);
        }
        pickedExtraIds.value = Array.from(next);
    },
    { immediate: true },
);

const isExtraFilterColumn = (col) =>
    extraFilterColumns().some((c) => c?.filter?.id === col?.filter?.id);

const rangeSummary = (col, raw) => {
    const v = normalizeTableRangeValue(raw, getRangeBounds(col));
    return `${v.min}–${v.max}`;
};

const getBonusOptions = (col) =>
    bonusFilterOptions(props.filterOptions?.[col?.filter?.id], { entityType: props.entityType });

const getBonusMap = (filterId) => {
    const raw = values.value?.[filterId];
    return raw && typeof raw === "object" && !Array.isArray(raw) ? { ...raw } : {};
};

const bonusRowLabel = (col, key) => {
    const opt = getBonusOptions(col).find((o) => o.value === key);
    const meta = resolveFilterCharacteristicMeta(key, { entityType: props.entityType });
    return opt?.short_name || meta?.name || opt?.label || key;
};

const addableBonusOptions = (col) => {
    const picked = new Set(pickedRangeEntries(values.value?.[col?.filter?.id]).map((e) => e.key));
    const q = normalize(bonusPickerSearch.value);
    return getBonusOptions(col).filter((opt) => {
        if (picked.has(opt.value)) return false;
        if (!q) return true;
        return normalize(`${opt.label} ${opt.short_name || ""} ${opt.value}`).includes(q);
    });
};

const pickBonusKey = (col, key) => {
    const id = col?.filter?.id;
    if (!id || !key) return;
    const next = getBonusMap(id);
    next[key] = { on: "1" };
    updateFilter(id, next);
    bonusPickerSearch.value = "";
    closeDropdownRef(bonusPickerDropdown);
};

const unpickBonusKey = (col, key) => {
    const id = col?.filter?.id;
    if (!id || !key) return;
    const next = getBonusMap(id);
    delete next[key];
    updateFilter(id, Object.keys(next).length ? next : "");
};

const updateBonusBound = (col, key, side, rawValue) => {
    const id = col?.filter?.id;
    if (!id || !key) return;
    const next = getBonusMap(id);
    const current = next[key] && typeof next[key] === "object" ? { ...next[key] } : { on: "1" };
    current.on = "1";
    const trimmed = rawValue === "" || rawValue == null ? "" : String(rawValue);
    if (trimmed === "") {
        delete current[side];
    } else {
        current[side] = trimmed;
    }
    next[key] = current;
    updateFilter(id, next);
};

const bonusBoundModel = (col, key, side) => {
    const inner = getBonusMap(col?.filter?.id)?.[key];
    if (!inner || typeof inner !== "object") return "";
    const v = inner[side];
    return v === null || typeof v === "undefined" ? "" : String(v);
};

const booleanStateLabel = (raw) => {
    if (raw === "") return "Tous";
    return String(raw) === "1" ? "Oui" : "Non";
};

const isBooleanChecked = (raw) => String(raw) === "1";

const toggleBooleanFilter = (filterId, checked) => {
    const raw = getRawFilterValue(filterId);

    // Etat "Tous" (raw="") : un clic ON => Oui
    if (raw === "" && checked) {
        updateFilter(filterId, "1");
        return;
    }

    // Toggle classique Oui/Non
    updateFilter(filterId, checked ? "1" : "0");
};

const clearBooleanFilter = (filterId) => {
    updateFilter(filterId, "");
};

const skillProfileValue = (filterId) => {
    const raw = values.value?.[filterId];
    return raw && typeof raw === "object" && !Array.isArray(raw) ? raw : {};
};

const patchSkillProfile = (filterId, patch) => {
    const next = { ...skillProfileValue(filterId), ...patch };
    const bonus = next.bonus === null || typeof next.bonus === "undefined" ? "" : String(next.bonus);
    const active = bonus !== "" || next.mastery === "1" || next.mastery === 1 || next.expertise === "1" || next.expertise === 1;
    if (!active) {
        updateFilter(filterId, "");
        return;
    }
    if (bonus === "") delete next.bonus;
    else next.bonus = bonus;
    updateFilter(filterId, next);
};

const hasBooleanFilter = (filterId) => getRawFilterValue(filterId) !== "";

const isBooleanIndeterminate = (raw) => raw === "";

// Badges "filtres actifs" (en bas)
const activeBadges = computed(() => {
    const cols = filterableColumns();
    const badges = [];

    for (const col of cols) {
        const f = col?.filter;
        if (!f?.id || !f?.type) continue;

        const raw = values.value?.[f.id];

        // multi => un badge par valeur sélectionnée
        if (f.type === "multi") {
            const arr = Array.isArray(raw) ? raw : [];
            for (const v of arr) {
                const vv = String(v);
                if (!vv) continue;
                const opt = (getOptions(col) || []).find((o) => String(o.value) === vv);
                const display = opt?.label ? String(opt.label) : vv;
                const badgeCfg = isOptionBadgeEnabled(col) ? optionBadgeProps(col, opt || { value: vv, label: display }) : null;
                const stBadge =
                    !badgeCfg && isSpellTypeBadgeEnabled(col)
                        ? {
                              name: display,
                              color: opt?.color || null,
                              icon: opt?.icon ?? null,
                          }
                        : null;
                badges.push({
                    key: `${f.id}:${vv}`,
                    filterId: f.id,
                    type: "multi",
                    value: vv,
                    label: `${col.label}: ${display}`,
                    badge: badgeCfg ? { ...badgeCfg } : null,
                    spellTypeBadge: stBadge,
                    filterColumnLabel: getFilterLabel(col),
                });
            }
            continue;
        }

        if (f.type === "toggle") {
            if (raw !== true) continue;
            badges.push({
                key: `${f.id}`,
                filterId: f.id,
                type: "toggle",
                value: "1",
                label: `${getFilterLabel(col)}: ${String(f?.onLabel || "Activé")}`,
            });
            continue;
        }

        if (f.type === "skill-profile") {
            if (!raw || typeof raw !== "object") continue;
            const bits = [];
            if (raw.bonus !== "" && raw.bonus != null) bits.push(`bonus ≥ ${raw.bonus}`);
            if (String(raw.mastery) === "1") bits.push("maîtrise");
            if (String(raw.expertise) === "1") bits.push("expertise");
            if (!bits.length) continue;
            badges.push({
                key: `${f.id}`,
                filterId: f.id,
                type: "skill-profile",
                value: bits.join(", "),
                label: `${getFilterLabel(col)}: ${bits.join(", ")}`,
            });
            continue;
        }

        if (f.type === "range") {
            if (!isTableRangeActive(raw, getRangeBounds(col))) continue;
            badges.push({
                key: `${f.id}`,
                filterId: f.id,
                type: "range",
                value: rangeSummary(col, raw),
                label: `${getFilterLabel(col)}: ${rangeSummary(col, raw)}`,
            });
            continue;
        }

        if (f.type === "picked-range") {
            for (const entry of pickedRangeEntries(raw)) {
                const bounds = entry.bounds;
                const rangeLabel = bounds
                    ? `${bounds.min ?? "…"}–${bounds.max ?? "…"}`
                    : "présent";
                badges.push({
                    key: `${f.id}:${entry.key}`,
                    filterId: f.id,
                    type: "picked-range",
                    value: entry.key,
                    label: `${bonusRowLabel(col, entry.key)}: ${rangeLabel}`,
                });
            }
            continue;
        }

        // text/select/boolean => un badge si valeur non vide
        if (raw === null || typeof raw === "undefined" || String(raw) === "") continue;

        if (f.type === "boolean") {
            badges.push({
                key: `${f.id}`,
                filterId: f.id,
                type: "boolean",
                value: String(raw),
                label: `${getFilterLabel(col)}: ${booleanStateLabel(String(raw))}`,
            });
            continue;
        }

        if (f.type === "text") {
            badges.push({
                key: `${f.id}`,
                filterId: f.id,
                type: "text",
                value: String(raw),
                label: `${getFilterLabel(col)}: ${String(raw)}`,
            });
            continue;
        }

        // select (ou autre) => afficher le label option
        const vv = String(raw);
        const opt = (getOptions(col) || []).find((o) => String(o.value) === vv);
        const display = opt?.label ? String(opt.label) : vv;
        const badgeCfg = isOptionBadgeEnabled(col) ? optionBadgeProps(col, opt || { value: vv, label: display }) : null;
        const stBadge =
            !badgeCfg && isSpellTypeBadgeEnabled(col)
                ? {
                      name: display,
                      color: opt?.color || null,
                      icon: opt?.icon ?? null,
                  }
                : null;
        badges.push({
            key: `${f.id}`,
            filterId: f.id,
            type: "select",
            value: vv,
            label: `${getFilterLabel(col)}: ${display}`,
            badge: badgeCfg ? { ...badgeCfg } : null,
            spellTypeBadge: stBadge,
            filterColumnLabel: getFilterLabel(col),
        });
    }

    return badges;
});

const removeBadge = (badge) => {
    if (!badge?.filterId) return;
    if (badge.type === "multi") {
        const current = new Set(getRawFilterArrayValue(badge.filterId));
        current.delete(String(badge.value));
        setMultiValues(badge.filterId, Array.from(current));
        return;
    }
    if (badge.type === "picked-range") {
        const col = filterableColumns().find((c) => c?.filter?.id === badge.filterId);
        unpickBonusKey(col || { filter: { id: badge.filterId } }, badge.value);
        return;
    }
    if (badge.type === "toggle") {
        updateFilter(badge.filterId, "");
        return;
    }
    // boolean/text/select/range => clear
    updateFilter(badge.filterId, "");
};

const clearAllActiveFilters = () => {
    // On reset via emit dédié (le parent remet activeFilters = {})
    emit("reset");
};
</script>

<template>
    <div class="flex flex-col gap-4">
        <div
            v-if="showHeading || (showStateFilter && stateFilterColumn())"
            class="flex flex-wrap items-center gap-2"
        >
            <slot name="header-leading" />
            <div v-if="showHeading" class="text-sm font-semibold">Filtres</div>
            <div
                v-if="showStateFilter && stateFilterColumn()"
                class="flex flex-wrap items-center gap-1"
                :class="showHeading ? 'ml-auto justify-end' : ''"
                role="group"
                :aria-label="getFilterLabel(stateFilterColumn())"
            >
                <button
                    v-for="opt in getOptions(stateFilterColumn())"
                    :key="String(opt.value)"
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-medium transition-colors"
                    :class="
                        getEntityStateChipClass(
                            opt.value,
                            isMultiValueOn(stateFilterColumn(), opt),
                        )
                    "
                    :aria-pressed="isMultiValueOn(stateFilterColumn(), opt)"
                    :title="String(opt.label ?? opt.value)"
                    @click="onMultiChipClick(stateFilterColumn(), opt)"
                >
                    <span
                        class="inline-block h-2 w-2 shrink-0 rounded-full"
                        :class="getEntityStateDotClass(opt.value)"
                        aria-hidden="true"
                    />
                    <span>{{ opt.label ?? opt.value }}</span>
                </button>
            </div>
            <slot name="header-trailing" />
        </div>

        <div class="flex flex-wrap items-end gap-x-6 gap-y-5">
            <template v-for="col in visibleFilterColumns()" :key="col.id">
                <div
                    v-if="isFirstExtraFilter(col)"
                    class="basis-full w-full h-0"
                    aria-hidden="true"
                />
            <div :class="filterShellClass(col)">
                <div
                    class="flex items-center gap-1 text-xs"
                    :class="filterCharMeta(col) ? 'font-medium' : 'opacity-70'"
                    :style="filterCharLabelStyle(col)"
                >
                    <Icon
                        v-if="filterCharMeta(col)?.icon"
                        :source="filterCharMeta(col).icon"
                        :alt="getFilterLabel(col)"
                        size="xs"
                        class="shrink-0"
                    />
                    <span>{{ getFilterLabel(col) }}</span>
                    <Btn
                        v-if="isExtraFilterColumn(col)"
                        type="button"
                        size="xs"
                        variant="ghost"
                        square
                        class="w-6 h-6 min-h-0 px-0 flex items-center justify-center ml-auto"
                        title="Retirer ce filtre"
                        @click="unpickExtraFilter(col)"
                    >
                        ✕
                    </Btn>
                </div>

                <!-- toggle (switch ON=actif, OFF=pas de filtre) -->
                <div
                    v-if="col.filter.type === 'toggle'"
                    class="inline-flex items-center gap-2"
                >
                    <div class="flex items-center gap-3">
                        <div class="w-12 flex items-center justify-center shrink-0">
                            <ToggleCore
                                :model-value="Boolean(values?.[col.filter.id]) === true"
                                size="sm"
                                :color="uiColor"
                                :aria-label="getFilterLabel(col)"
                                @update:model-value="(v) => updateFilter(col.filter.id, Boolean(v) ? true : '')"
                            />
                        </div>
                        <span class="text-sm opacity-80">
                            {{ Boolean(values?.[col.filter.id]) === true ? (col.filter?.onLabel || 'Activé') : (col.filter?.offLabel || 'Tous') }}
                        </span>
                    </div>
                    <Btn
                        type="button"
                        size="xs"
                        variant="ghost"
                        square
                        class="w-7 h-7 min-h-0 px-0 flex items-center justify-center"
                        title="Retirer le filtre"
                        :disabled="Boolean(values?.[col.filter.id]) !== true"
                        :class="{ 'opacity-40 cursor-default': Boolean(values?.[col.filter.id]) !== true }"
                        @click="updateFilter(col.filter.id, '')"
                    >
                        ✕
                    </Btn>
                </div>

                <!-- boolean (switch) -->
                <div
                    v-else-if="col.filter.type === 'boolean'"
                    class="inline-flex items-center gap-2"
                >
                    <div class="flex items-center gap-3">
                        <!-- wrapper fixe pour éviter tout micro-shift de layout -->
                        <div class="w-12 flex items-center justify-center shrink-0">
                            <ToggleCore
                                :model-value="isBooleanChecked(getRawFilterValue(col.filter.id))"
                                :indeterminate="isBooleanIndeterminate(getRawFilterValue(col.filter.id))"
                                size="sm"
                                :color="uiColor"
                                :aria-label="getFilterLabel(col)"
                                @update:model-value="(v) => toggleBooleanFilter(col.filter.id, v)"
                            />
                        </div>

                        <span
                            class="text-sm min-w-10"
                            :class="{ 'opacity-70 italic': !hasBooleanFilter(col.filter.id) }"
                        >
                            {{ booleanStateLabel(getRawFilterValue(col.filter.id)) }}
                        </span>
                    </div>

                    <Btn
                        type="button"
                        size="xs"
                        variant="ghost"
                        square
                        class="w-7 h-7 min-h-0 px-0 flex items-center justify-center"
                        title="Retirer le filtre"
                        :disabled="!hasBooleanFilter(col.filter.id)"
                        :class="{ 'opacity-40 cursor-default': !hasBooleanFilter(col.filter.id) }"
                        @click="clearBooleanFilter(col.filter.id)"
                    >
                        ✕
                    </Btn>
                </div>

                <div
                    v-else-if="col.filter.type === 'select' && !isBooleanSelect(col) && getFilterLayout(col) === 'chips'"
                    class="flex flex-wrap items-center gap-1.5"
                    role="radiogroup"
                    :aria-label="getFilterLabel(col)"
                >
                    <Btn
                        type="button"
                        size="xs"
                        :variant="chipVariant(getRawFilterValue(col.filter.id) === '')"
                        :color="uiColor"
                        :active="getRawFilterValue(col.filter.id) === ''"
                        role="radio"
                        :aria-checked="getRawFilterValue(col.filter.id) === ''"
                        title="Tous"
                        @click="handleSelectUpdate(col.filter.id, null)"
                    >
                        Tous
                    </Btn>
                    <Btn
                        v-for="opt in getOptions(col)"
                        :key="String(opt.value)"
                        type="button"
                        size="xs"
                        :variant="chipVariant(getRawFilterValue(col.filter.id) === String(opt.value))"
                        :color="uiColor"
                        :active="getRawFilterValue(col.filter.id) === String(opt.value)"
                        role="radio"
                        :aria-checked="getRawFilterValue(col.filter.id) === String(opt.value)"
                        :title="String(opt.label ?? opt.value)"
                        @click="onSelectChipClick(col, opt)"
                    >
                        <span
                            v-if="isOptionBadgeEnabled(col)"
                            class="inline-flex items-center gap-1.5 min-w-0"
                        >
                            <span
                                v-if="optionBadgeProps(col, opt).stateDotClass"
                                class="w-2 h-2 rounded-full shrink-0 ring-1 ring-base-300 opacity-90"
                                :class="optionBadgeProps(col, opt).stateDotClass"
                                aria-hidden="true"
                            />
                            <Badge
                                :color="optionBadgeProps(col, opt).color"
                                :auto-label="optionBadgeProps(col, opt).autoLabel"
                                :auto-scheme="optionBadgeProps(col, opt).autoScheme || undefined"
                                :auto-tone="optionBadgeProps(col, opt).autoTone || undefined"
                                :variant="optionBadgeProps(col, opt).variant"
                                :glassy="Boolean(optionBadgeProps(col, opt).glassy)"
                                :strong="Boolean(optionBadgeProps(col, opt).strong)"
                                :text-color="optionBadgeProps(col, opt).textColor || ''"
                                size="sm"
                            >
                                {{ opt.label }}
                            </Badge>
                        </span>
                        <SpellTypeBadge
                            v-else-if="isSpellTypeBadgeEnabled(col)"
                            :name="String(opt.label ?? opt.value ?? '')"
                            :color="opt.color || null"
                            :icon-hint="opt.icon ?? null"
                            size="sm"
                        />
                        <span v-else>{{ opt.label }}</span>
                    </Btn>
                </div>

                <!-- select => dropdown single -->
                <div
                    v-else-if="col.filter.type === 'select' && !isBooleanSelect(col)"
                    class="inline-flex items-center gap-1 @sm/table:w-auto w-full"
                >
                    <Dropdown placement="bottom-start" :close-on-content-click="false">
                        <template #trigger>
                            <Btn
                                size="sm"
                                variant="outline"
                                :color="uiColor"
                                opacity="lg"
                                class="gap-2 @sm/table:w-auto w-full max-w-full"
                                title="Choisir une valeur"
                            >
                                <Icon source="fa-solid fa-filter" alt="Filtre" size="sm" />
                                <span class="truncate max-w-40">{{ getSelectedLabel(col) }}</span>
                            </Btn>
                        </template>
                        <template #content>
                            <div class="p-3 w-72 space-y-2">
                                <InputCore
                                    type="search"
                                    variant="glass"
                                    :color="uiColor"
                                    size="sm"
                                    class="w-full"
                                    placeholder="Rechercher…"
                                    :model-value="getSingleSearch(col.filter.id)"
                                    @update:model-value="(v) => setSingleSearch(col.filter.id, v)"
                                />

                                <label class="flex items-center gap-2 cursor-pointer">
                                    <RadioCore
                                        :name="`filter-${col.filter.id}`"
                                        value=""
                                        :model-value="getRawFilterValue(col.filter.id)"
                                        size="sm"
                                        :color="uiColor"
                                        @update:model-value="() => handleSelectUpdate(col.filter.id, null)"
                                    />
                                    <span class="text-sm">Tous</span>
                                </label>

                                <div class="max-h-64 overflow-y-auto pr-1 space-y-1">
                                    <label
                                        v-for="opt in singleOptions(col)"
                                        :key="String(opt.value)"
                                        class="flex items-center gap-2 cursor-pointer"
                                    >
                                        <RadioCore
                                            :name="`filter-${col.filter.id}`"
                                            :value="String(opt.value)"
                                            :model-value="getRawFilterValue(col.filter.id)"
                                            size="sm"
                                            :color="uiColor"
                                            @update:model-value="(v) => handleSelectUpdate(col.filter.id, v)"
                                        />
                                        <span
                                            v-if="isOptionBadgeEnabled(col)"
                                            class="inline-flex items-center gap-1.5 min-w-0"
                                        >
                                            <span
                                                v-if="optionBadgeProps(col, opt).stateDotClass"
                                                class="w-2 h-2 rounded-full shrink-0 ring-1 ring-base-300 opacity-90"
                                                :class="optionBadgeProps(col, opt).stateDotClass"
                                                aria-hidden="true"
                                            />
                                            <Badge
                                                :color="optionBadgeProps(col, opt).color"
                                                :auto-label="optionBadgeProps(col, opt).autoLabel"
                                                :auto-scheme="optionBadgeProps(col, opt).autoScheme || undefined"
                                                :auto-tone="optionBadgeProps(col, opt).autoTone || undefined"
                                                :variant="optionBadgeProps(col, opt).variant"
                                                :glassy="Boolean(optionBadgeProps(col, opt).glassy)"
                                                :strong="Boolean(optionBadgeProps(col, opt).strong)"
                                                :text-color="optionBadgeProps(col, opt).textColor || ''"
                                                size="sm"
                                            >
                                                {{ opt.label }}
                                            </Badge>
                                        </span>
                                        <SpellTypeBadge
                                            v-else-if="isSpellTypeBadgeEnabled(col)"
                                            :name="String(opt.label ?? opt.value ?? '')"
                                            :color="opt.color || null"
                                            :icon-hint="opt.icon ?? null"
                                            size="sm"
                                        />
                                        <span v-else class="text-sm">{{ opt.label }}</span>
                                    </label>
                                </div>
                            </div>
                        </template>
                    </Dropdown>

                    <Btn
                        type="button"
                        size="xs"
                        variant="ghost"
                        square
                        class="w-7 h-7 min-h-0 px-0 flex items-center justify-center"
                        title="Retirer le filtre"
                        :disabled="getRawFilterValue(col.filter.id) === ''"
                        :class="{ 'opacity-40 cursor-default': getRawFilterValue(col.filter.id) === '' }"
                        @click="handleSelectUpdate(col.filter.id, null)"
                    >
                        ✕
                    </Btn>
                </div>

                <!-- select(2 choix booléen) => toggle -->
                <div
                    v-else-if="col.filter.type === 'select' && isBooleanSelect(col)"
                    class="inline-flex items-center gap-2"
                >
                    <div class="flex items-center gap-3">
                        <div class="w-12 flex items-center justify-center shrink-0">
                            <ToggleCore
                                :model-value="isBooleanChecked(getRawFilterValue(col.filter.id))"
                                :indeterminate="isBooleanIndeterminate(getRawFilterValue(col.filter.id))"
                                size="sm"
                                :color="uiColor"
                                :aria-label="getFilterLabel(col)"
                                @update:model-value="(v) => toggleBooleanFilter(col.filter.id, v)"
                            />
                        </div>

                        <span
                            class="text-sm min-w-10"
                            :class="{ 'opacity-70 italic': !hasBooleanFilter(col.filter.id) }"
                        >
                            {{ booleanStateLabel(getRawFilterValue(col.filter.id)) }}
                        </span>
                    </div>

                    <Btn
                        type="button"
                        size="xs"
                        variant="ghost"
                        square
                        class="w-7 h-7 min-h-0 px-0 flex items-center justify-center"
                        title="Retirer le filtre"
                        :disabled="!hasBooleanFilter(col.filter.id)"
                        :class="{ 'opacity-40 cursor-default': !hasBooleanFilter(col.filter.id) }"
                        @click="clearBooleanFilter(col.filter.id)"
                    >
                        ✕
                    </Btn>
                </div>

                <div
                    v-else-if="col.filter.type === 'multi' && getFilterLayout(col) === 'chips'"
                    class="flex flex-wrap items-center gap-1.5"
                    role="group"
                    :aria-label="getFilterLabel(col)"
                >
                    <Btn
                        v-for="opt in getOptions(col)"
                        :key="String(opt.value)"
                        type="button"
                        size="xs"
                        :variant="chipVariant(isMultiValueOn(col, opt))"
                        :color="uiColor"
                        :active="isMultiValueOn(col, opt)"
                        :aria-pressed="isMultiValueOn(col, opt)"
                        :title="String(opt.label ?? opt.value)"
                        @click="onMultiChipClick(col, opt)"
                    >
                        <span
                            v-if="isOptionBadgeEnabled(col)"
                            class="inline-flex items-center gap-1.5 min-w-0"
                        >
                            <span
                                v-if="optionBadgeProps(col, opt).stateDotClass"
                                class="w-2 h-2 rounded-full shrink-0 ring-1 ring-base-300 opacity-90"
                                :class="optionBadgeProps(col, opt).stateDotClass"
                                aria-hidden="true"
                            />
                            <Badge
                                :color="optionBadgeProps(col, opt).color"
                                :auto-label="optionBadgeProps(col, opt).autoLabel"
                                :auto-scheme="optionBadgeProps(col, opt).autoScheme || undefined"
                                :auto-tone="optionBadgeProps(col, opt).autoTone || undefined"
                                :variant="optionBadgeProps(col, opt).variant"
                                :glassy="Boolean(optionBadgeProps(col, opt).glassy)"
                                :strong="Boolean(optionBadgeProps(col, opt).strong)"
                                :text-color="optionBadgeProps(col, opt).textColor || ''"
                                size="sm"
                            >
                                {{ opt.label }}
                            </Badge>
                        </span>
                        <SpellTypeBadge
                            v-else-if="isSpellTypeBadgeEnabled(col)"
                            :name="String(opt.label ?? opt.value ?? '')"
                            :color="opt.color || null"
                            :icon-hint="opt.icon ?? null"
                            size="sm"
                        />
                        <span v-else>{{ opt.label }}</span>
                    </Btn>
                </div>

                <!-- multi (dropdown + checkboxes) -->
                <div
                    v-else-if="col.filter.type === 'multi'"
                    class="inline-flex items-center gap-1 @sm/table:w-auto w-full"
                >
                    <Dropdown
                        placement="bottom-start"
                        :close-on-content-click="false"
                    >
                        <template #trigger>
                            <Btn
                                size="sm"
                                variant="outline"
                                :color="uiColor"
                                opacity="lg"
                                class="gap-2 @sm/table:w-auto w-full max-w-full"
                                title="Choisir plusieurs valeurs"
                            >
                                <Icon source="fa-solid fa-filter" alt="Filtre" size="sm" />
                                <span class="truncate max-w-40">{{ multiSummary(col) }}</span>
                            </Btn>
                        </template>
                        <template #content>
                            <div class="p-3 w-72 space-y-2">
                                <InputCore
                                    v-if="getFilterUi(col).searchable !== false"
                                    type="search"
                                    variant="glass"
                                    :color="uiColor"
                                    size="sm"
                                    class="w-full"
                                    placeholder="Rechercher…"
                                    :model-value="getMultiSearch(col.filter.id)"
                                    @update:model-value="(v) => setMultiSearch(col.filter.id, v)"
                                />

                                <div class="flex items-center justify-between gap-2">
                                    <Btn size="xs" variant="ghost" type="button" @click="selectAllMulti(col)">
                                        Tout
                                    </Btn>
                                    <Btn size="xs" variant="ghost" type="button" @click="clearMultiFilter(col.filter.id)">
                                        Aucun
                                    </Btn>
                                </div>

                                <div class="max-h-64 overflow-y-auto pr-1 space-y-1">
                                    <label
                                        v-for="opt in multiOptions(col)"
                                        :key="String(opt.value)"
                                        class="flex items-center gap-2 cursor-pointer"
                                    >
                                        <CheckboxCore
                                            :model-value="getRawFilterArrayValue(col.filter.id).includes(String(opt.value))"
                                            size="sm"
                                            :color="uiColor"
                                            @update:model-value="(checked) => toggleMultiValue(col.filter.id, opt.value, Boolean(checked))"
                                        />
                                        <span
                                            v-if="isOptionBadgeEnabled(col)"
                                            class="inline-flex items-center gap-1.5 min-w-0"
                                        >
                                            <span
                                                v-if="optionBadgeProps(col, opt).stateDotClass"
                                                class="w-2 h-2 rounded-full shrink-0 ring-1 ring-base-300 opacity-90"
                                                :class="optionBadgeProps(col, opt).stateDotClass"
                                                aria-hidden="true"
                                            />
                                            <Badge
                                                :color="optionBadgeProps(col, opt).color"
                                                :auto-label="optionBadgeProps(col, opt).autoLabel"
                                                :auto-scheme="optionBadgeProps(col, opt).autoScheme || undefined"
                                                :auto-tone="optionBadgeProps(col, opt).autoTone || undefined"
                                                :variant="optionBadgeProps(col, opt).variant"
                                                :glassy="Boolean(optionBadgeProps(col, opt).glassy)"
                                                :strong="Boolean(optionBadgeProps(col, opt).strong)"
                                                :text-color="optionBadgeProps(col, opt).textColor || ''"
                                                size="sm"
                                            >
                                                {{ opt.label }}
                                            </Badge>
                                        </span>
                                        <SpellTypeBadge
                                            v-else-if="isSpellTypeBadgeEnabled(col)"
                                            :name="String(opt.label ?? opt.value ?? '')"
                                            :color="opt.color || null"
                                            :icon-hint="opt.icon ?? null"
                                            size="sm"
                                        />
                                        <span v-else class="text-sm">{{ opt.label }}</span>
                                    </label>
                                </div>
                            </div>
                        </template>
                    </Dropdown>

                    <Btn
                        type="button"
                        size="xs"
                        variant="ghost"
                        square
                        class="w-7 h-7 min-h-0 px-0 flex items-center justify-center"
                        title="Retirer le filtre"
                        :disabled="getRawFilterArrayValue(col.filter.id).length === 0"
                        :class="{ 'opacity-40 cursor-default': getRawFilterArrayValue(col.filter.id).length === 0 }"
                        @click="clearMultiFilter(col.filter.id)"
                    >
                        ✕
                    </Btn>
                </div>

                <!-- picked-range (bonus : liste → min/max) -->
                <div
                    v-else-if="col.filter.type === 'picked-range'"
                    class="flex flex-col gap-2 w-full"
                >
                    <div
                        v-for="entry in pickedRangeEntries(values?.[col.filter.id])"
                        :key="entry.key"
                        class="flex flex-nowrap items-center gap-1.5"
                    >
                        <Icon
                            v-if="resolveFilterCharacteristicMeta(entry.key, { entityType })?.icon"
                            :source="resolveFilterCharacteristicMeta(entry.key, { entityType }).icon"
                            :alt="bonusRowLabel(col, entry.key)"
                            size="xs"
                            class="shrink-0"
                        />
                        <span class="text-xs font-medium min-w-10 shrink-0">{{ bonusRowLabel(col, entry.key) }}</span>
                        <div class="w-16 shrink-0">
                            <InputCore
                                type="number"
                                size="xs"
                                variant="glass"
                                :color="uiColor"
                                placeholder="Min"
                                :aria-label="`Minimum ${bonusRowLabel(col, entry.key)}`"
                                :model-value="bonusBoundModel(col, entry.key, 'min')"
                                @update:model-value="(v) => updateBonusBound(col, entry.key, 'min', v)"
                            />
                        </div>
                        <div class="w-16 shrink-0">
                            <InputCore
                                type="number"
                                size="xs"
                                variant="glass"
                                :color="uiColor"
                                placeholder="Max"
                                :aria-label="`Maximum ${bonusRowLabel(col, entry.key)}`"
                                :model-value="bonusBoundModel(col, entry.key, 'max')"
                                @update:model-value="(v) => updateBonusBound(col, entry.key, 'max', v)"
                            />
                        </div>
                        <Btn
                            type="button"
                            size="xs"
                            variant="ghost"
                            square
                            class="w-7 h-7 min-h-0 px-0 flex items-center justify-center"
                            title="Retirer cette caractéristique"
                            @click="unpickBonusKey(col, entry.key)"
                        >
                            ✕
                        </Btn>
                    </div>
                    <Dropdown
                        ref="bonusPickerDropdown"
                        placement="bottom-start"
                        :close-on-content-click="false"
                    >
                        <template #trigger>
                            <Btn
                                size="sm"
                                variant="outline"
                                :color="uiColor"
                                opacity="lg"
                                class="gap-2"
                                title="Ajouter une caractéristique"
                            >
                                <Icon source="fa-solid fa-plus" alt="" size="sm" />
                                <span>Caractéristique</span>
                            </Btn>
                        </template>
                        <template #content>
                            <div class="p-3 w-72 space-y-2">
                                <InputCore
                                    type="search"
                                    variant="glass"
                                    :color="uiColor"
                                    size="sm"
                                    class="w-full"
                                    placeholder="Rechercher une caractéristique…"
                                    :model-value="bonusPickerSearch"
                                    @update:model-value="(v) => (bonusPickerSearch = String(v ?? ''))"
                                />
                                <div class="max-h-64 overflow-y-auto pr-1 space-y-1">
                                    <button
                                        v-for="opt in addableBonusOptions(col)"
                                        :key="opt.value"
                                        type="button"
                                        class="flex w-full items-center gap-2 rounded-lg px-2 py-1 text-left text-sm hover:bg-base-content/10"
                                        @click="pickBonusKey(col, opt.value)"
                                    >
                                        <Icon
                                            v-if="resolveFilterCharacteristicMeta(opt.value, { entityType })?.icon"
                                            :source="resolveFilterCharacteristicMeta(opt.value, { entityType }).icon"
                                            :alt="opt.label"
                                            size="xs"
                                        />
                                        <span class="truncate">{{ opt.label }}</span>
                                        <span v-if="opt.short_name" class="ml-auto text-xs opacity-60">{{ opt.short_name }}</span>
                                    </button>
                                    <p v-if="addableBonusOptions(col).length === 0" class="text-xs opacity-60 px-1">
                                        Aucune caractéristique
                                    </p>
                                </div>
                            </div>
                        </template>
                    </Dropdown>
                </div>

                <!-- range (min / max) -->
                <div
                    v-else-if="col.filter.type === 'skill-profile'"
                    class="flex flex-wrap items-center gap-2"
                >
                    <input
                        type="number"
                        class="input input-bordered input-xs w-16"
                        placeholder="Bonus"
                        :aria-label="`Bonus ${getFilterLabel(col)}`"
                        :value="skillProfileValue(col.filter.id).bonus ?? ''"
                        @input="patchSkillProfile(col.filter.id, { bonus: $event.target.value })"
                    />
                    <label class="flex items-center gap-1 text-xs">
                        <input
                            type="checkbox"
                            class="checkbox checkbox-xs"
                            :checked="String(skillProfileValue(col.filter.id).mastery) === '1'"
                            @change="patchSkillProfile(col.filter.id, { mastery: $event.target.checked ? '1' : '' })"
                        />
                        Maîtrise
                    </label>
                    <label v-if="col.filter.ui?.expertise" class="flex items-center gap-1 text-xs">
                        <input
                            type="checkbox"
                            class="checkbox checkbox-xs"
                            :checked="String(skillProfileValue(col.filter.id).expertise) === '1'"
                            @change="patchSkillProfile(col.filter.id, { expertise: $event.target.checked ? '1' : '' })"
                        />
                        Expertise
                    </label>
                </div>

                <RangeDualCore
                    v-else-if="col.filter.type === 'range'"
                    :model-value="getRangeModelValue(col)"
                    :min="getRangeBounds(col).min"
                    :max="getRangeBounds(col).max"
                    :step="Number(col.filter?.ui?.step) || 1"
                    :color="uiColor"
                    :accent="filterCharAccent(col)"
                    size="sm"
                    @update:model-value="(v) => handleRangeUpdate(col, v)"
                />

                <label
                    v-else-if="col.filter.type === 'text'"
                    class="form-control w-full max-w-xs"
                >
                    <span class="label py-1">
                        <span class="label-text text-xs font-medium">{{ getFilterLabel(col) }}</span>
                    </span>
                    <input
                        type="search"
                        class="input input-bordered input-sm w-full"
                        :placeholder="col.filter.placeholder || `Filtrer ${getFilterLabel(col).toLowerCase()}…`"
                        :value="getRawFilterValue(col.filter.id)"
                        @input="(e) => updateFilter(col.filter.id, e.target.value || '')"
                    />
                </label>

                <!-- unsupported (Phase 1) -->
                <div v-else class="text-xs opacity-50">
                    Filtre non supporté ({{ col.filter.type }})
                </div>
            </div>
            </template>
        </div>

        <div v-if="extraFilterColumns().length" class="flex flex-wrap items-center gap-2">
            <Dropdown
                ref="extraPickerDropdown"
                placement="bottom-start"
                :close-on-content-click="false"
            >
                <template #trigger>
                    <Btn
                        size="xs"
                        variant="ghost"
                        type="button"
                        title="Ajouter un filtre"
                    >
                        <Icon source="fa-solid fa-plus" alt="" size="xs" />
                        <span>Ajouter un filtre</span>
                    </Btn>
                </template>
                <template #content>
                    <div class="p-3 w-72 space-y-2">
                        <InputCore
                            type="search"
                            variant="glass"
                            :color="uiColor"
                            size="sm"
                            class="w-full"
                            placeholder="Rechercher un filtre…"
                            :model-value="extraPickerSearch"
                            @update:model-value="(v) => (extraPickerSearch = String(v ?? ''))"
                        />
                        <div class="max-h-64 overflow-y-auto pr-1 space-y-1">
                            <button
                                v-for="col in addableExtraFilterColumns()"
                                :key="col.filter.id"
                                type="button"
                                class="flex w-full items-center gap-2 rounded-lg px-2 py-1 text-left text-sm hover:bg-base-content/10"
                                @click="pickExtraFilter(col)"
                            >
                                <Icon
                                    v-if="filterCharMeta(col)?.icon"
                                    :source="filterCharMeta(col).icon"
                                    :alt="getFilterLabel(col)"
                                    size="xs"
                                />
                                <span class="truncate">{{ getFilterLabel(col) }}</span>
                            </button>
                            <p v-if="addableExtraFilterColumns().length === 0" class="text-xs opacity-60 px-1">
                                Tous les filtres sont affichés
                            </p>
                        </div>
                    </div>
                </template>
            </Dropdown>
        </div>

        <!-- Filtres actifs (chips / badges) -->
        <div
            v-if="activeBadges.length"
            class="flex flex-col gap-2 pt-2"
        >
            <div class="flex items-center justify-between gap-2">
                <div class="inline-flex items-center gap-2 text-xs font-semibold opacity-80">
                    <Icon source="fa-solid fa-filter-circle-xmark" alt="Filtres actifs" size="xs" />
                    <span>Filtres actifs</span>
                </div>
                <Btn
                    type="button"
                    size="xs"
                    variant="ghost"
                    class="gap-2"
                    title="Réinitialiser tous les filtres"
                    @click="clearAllActiveFilters"
                >
                    <Icon source="fa-solid fa-rotate-left" alt="Réinitialiser" size="xs" />
                    <span class="hidden md:inline">Tout effacer</span>
                </Btn>
            </div>

            <div class="rounded-box border border-base-300 bg-base-200/30 p-2 flex flex-wrap items-center gap-2">
                <div
                    v-for="b in activeBadges"
                    :key="b.key"
                    class="inline-flex items-center gap-1"
                >
                    <div
                        v-if="b.spellTypeBadge"
                        class="inline-flex max-w-88 min-w-0 items-center gap-1.5 rounded-lg border border-base-300/80 bg-base-100/80 px-1.5 py-0.5"
                    >
                        <span class="truncate text-xs opacity-80">{{ b.filterColumnLabel }} :</span>
                        <SpellTypeBadge
                            :name="b.spellTypeBadge.name"
                            :color="b.spellTypeBadge.color"
                            :icon-hint="b.spellTypeBadge.icon ?? null"
                            size="sm"
                        />
                    </div>
                    <Badge
                        v-else
                        :color="b.badge?.color || uiColor"
                        :auto-label="b.badge?.autoLabel || ''"
                        :auto-scheme="b.badge?.autoScheme || undefined"
                        :auto-tone="b.badge?.autoTone || undefined"
                        :glassy="Boolean(b.badge?.glassy)"
                        :variant="b.badge?.variant || 'soft'"
                        :strong="Boolean(b.badge?.strong)"
                        :text-color="b.badge?.textColor || ''"
                        size="sm"
                        class="max-w-88"
                    >
                        <span class="truncate">{{ b.label }}</span>
                    </Badge>
                    <Btn
                        type="button"
                        size="xs"
                        variant="ghost"
                        square
                        class="w-6 h-6 min-h-0 px-0 flex items-center justify-center"
                        title="Retirer"
                        @click="removeBadge(b)"
                    >
                        <Icon source="fa-solid fa-xmark" alt="Retirer" size="xs" />
                    </Btn>
                </div>
            </div>
        </div>
    </div>
</template>


