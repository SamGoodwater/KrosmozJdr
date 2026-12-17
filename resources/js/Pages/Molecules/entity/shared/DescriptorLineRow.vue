<script setup>
/**
 * DescriptorLineRow — ligne dense générique (repli quand aucun *LineRow métier).
 *
 * @description
 * Affiche le nom tronqué, une ligne secondaire (description ou premier champ court)
 * et les actions communes. Même contrat que ConditionLineRow / AptitudeLineRow.
 *
 * @props {Object} row - Ligne TanStack (entité via getRowEntity)
 * @props {Boolean} [showActions=true] - Afficher EntityLineRowActions
 * @props {String} [entityType=''] - Type d'entité pour les actions
 *
 * @example
 * <DescriptorLineRow :row="row" entity-type="languages" />
 */
import { computed } from "vue";
import EntityLineRowActions from "@/Pages/Molecules/entity/shared/EntityLineRowActions.vue";
import { emitLineRowClick, emitLineRowDblClick } from "@/Composables/table/useEntityTableRowPointer";
import { getRowEntity } from "@/Utils/Entity/rowEntity";

const props = defineProps({
    row: { type: Object, required: true },
    showActions: { type: Boolean, default: true },
    entityType: { type: String, default: "" },
});

const emit = defineEmits(["row-click", "row-dblclick", "action"]);

const entity = computed(() => getRowEntity(props.row));

const value = (key) => entity.value?.[key] ?? entity.value?._data?.[key] ?? null;

/** Champs courts possibles en sous-ligne si pas de description. */
const SECONDARY_KEYS = ["description", "keyword", "location", "npc_name", "decision", "color"];

const secondaryText = computed(() => {
    for (const key of SECONDARY_KEYS) {
        const raw = value(key);
        if (raw === null || typeof raw === "undefined") continue;
        const text = String(raw).trim();
        if (!text) continue;
        if (key === "color" && !text.startsWith("#")) {
            return `#${text}`;
        }
        return text;
    }
    return "";
});
</script>

<template>
    <div
        class="grid w-full cursor-pointer grid-cols-[minmax(0,1fr)_auto] items-center gap-3 rounded-lg px-3 py-2 text-left hover:bg-base-200/70"
        @click="(e) => emitLineRowClick(emit, row, e)"
        @dblclick="(e) => emitLineRowDblClick(emit, row, e)"
    >
        <span class="min-w-0 flex flex-col">
            <span class="block truncate text-sm font-semibold text-base-content">
                {{ value("name") || "—" }}
            </span>
            <span
                v-if="secondaryText"
                class="block truncate text-xs text-base-content/60"
            >
                {{ secondaryText }}
            </span>
        </span>
        <EntityLineRowActions
            v-if="showActions"
            :entity-type="entityType"
            :entity="entity"
            @action="(k, e) => emit('action', k, e)"
        />
    </div>
</template>
