<script setup>
/**
 * EntityStateFilterChips Molecule
 *
 * @description
 * Pastilles d’état (Brut, Brouillon, Auto, Jouable, Archivé) à poser
 * à droite de la recherche d’un catalogue ou d’une bibliothèque d’ajout.
 *
 * @props {Array} columns - Colonnes du tableau, dont le filtre `state`
 * @props {Object} filterValues - Valeurs de filtres `{ state: string[] }`
 * @props {Object} filterOptions - Options serveur par identifiant de filtre
 * @emit update:filters - Nouveau jeu de filtres après un clic
 *
 * @example
 * <EntityStateFilterChips
 *   :columns="columns"
 *   :filter-values="activeFilters"
 *   :filter-options="resolvedFilterOptions"
 *   @update:filters="setFilters"
 * />
 */
import { computed, unref } from "vue";
import { getEntityStateChipClass, getEntityStateDotClass } from "@/Utils/Entity/SharedConstants.js";

const props = defineProps({
    columns: { type: Array, default: () => [] },
    filterValues: { type: Object, default: () => ({}) },
    filterOptions: { type: Object, default: () => ({}) },
});

const emit = defineEmits(["update:filters"]);

const values = computed(() => unref(props.filterValues) || {});

const stateColumn = computed(() =>
    (Array.isArray(props.columns) ? props.columns : []).find(
        (col) => String(col?.filter?.id || "") === "state",
    ) || null,
);

const stateOptions = computed(() => {
    const col = stateColumn.value;
    if (!col) return [];
    const fromServer = props.filterOptions?.state;
    if (Array.isArray(fromServer) && fromServer.length > 0) return fromServer;
    if (Array.isArray(col.filter?.options) && col.filter.options.length > 0) {
        return col.filter.options;
    }
    return [];
});

const selectedStates = computed(() => {
    const raw = values.value?.state;
    if (!Array.isArray(raw)) return [];
    return raw.map((value) => String(value));
});

const isStateOn = (opt) => selectedStates.value.includes(String(opt?.value));

/**
 * Coche ou décoche un état.
 *
 * @param {{ value: string|number }} opt
 */
const toggleState = (opt) => {
    const nextValue = String(opt?.value ?? "");
    if (!nextValue) return;
    const next = new Set(selectedStates.value);
    if (next.has(nextValue)) next.delete(nextValue);
    else next.add(nextValue);
    emit("update:filters", { ...(values.value || {}), state: Array.from(next) });
};
</script>

<template>
    <div
        v-if="stateColumn && stateOptions.length"
        class="flex flex-wrap items-center justify-end gap-1"
        role="group"
        :aria-label="String(stateColumn.filter?.label || stateColumn.label || 'État')"
    >
        <button
            v-for="opt in stateOptions"
            :key="String(opt.value)"
            type="button"
            class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-medium transition-colors"
            :class="getEntityStateChipClass(opt.value, isStateOn(opt))"
            :aria-pressed="isStateOn(opt)"
            :title="String(opt.label ?? opt.value)"
            @click="toggleState(opt)"
        >
            <span
                class="inline-block h-2 w-2 shrink-0 rounded-full"
                :class="getEntityStateDotClass(opt.value)"
                aria-hidden="true"
            />
            <span>{{ opt.label ?? opt.value }}</span>
        </button>
    </div>
</template>
