<script setup>
/**
 * CreatureSheetMeta — Pastille d’info de l’en-tête Full.
 *
 * @description
 * Icône et valeur, libellé en infobulle. Utilisée sur les lignes
 * d’identité de `CreatureSheetHeader`.
 *
 * @props {string} fieldKey - Clé du champ.
 * @props {Object} cell - Cellule à afficher.
 * @props {string} [label=''] - Libellé (infobulle de repli).
 * @props {string} [icon=''] - Icône du champ.
 * @props {Object|string|null} [iconStyle=null] - Style d’icône.
 * @props {string} [tooltip=''] - Infobulle.
 * @props {boolean} [emphasis=false] - Mise en avant (ligne d’identité).
 *
 * @example
 * <CreatureSheetMeta field-key="breed" :cell="cell" label="Classe" icon="fa-solid fa-hat-wizard" emphasis />
 */
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import CellRenderer from "@/Pages/Atoms/data-display/CellRenderer.vue";
import Tooltip from "@/Pages/Atoms/feedback/Tooltip.vue";

const props = defineProps({
    fieldKey: { type: String, required: true },
    cell: { type: Object, required: true },
    label: { type: String, default: "" },
    icon: { type: String, default: "" },
    iconStyle: { type: [Object, String], default: null },
    tooltip: { type: String, default: "" },
    emphasis: { type: Boolean, default: false },
});
</script>

<template>
    <Tooltip :content="tooltip || label" placement="top">
        <span
            class="inline-flex min-w-0 max-w-full items-center gap-1"
            :class="emphasis ? 'text-sm font-semibold text-primary-50' : 'text-xs text-primary-200'"
            :data-field="props.fieldKey"
        >
            <Icon
                v-if="icon"
                :source="icon"
                :alt="label"
                size="xs"
                class="shrink-0 text-primary-300"
                :style="iconStyle || undefined"
            />
            <CellRenderer
                :cell="cell"
                ui-color="primary"
                class="min-w-0 whitespace-normal break-words [&_.inline-flex]:min-w-0"
                :class="emphasis ? 'text-sm' : 'text-xs'"
            />
        </span>
    </Tooltip>
</template>
