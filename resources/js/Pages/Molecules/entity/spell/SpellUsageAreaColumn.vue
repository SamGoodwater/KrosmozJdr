<script setup>
/**
 * Colonne zone d’un degré : icône + libellé, schéma visible ou en infobulle.
 *
 * @example
 * <SpellUsageAreaColumn area="line-1x3" :show-schema="true" />
 */
import { computed } from "vue";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import AreaDisplay from "@/Pages/Molecules/entity/spell/AreaDisplay.vue";
import SpellZonePreview from "@/Pages/Molecules/entity/spell/SpellZonePreview.vue";
import {
    getAreaDisplayShape,
    getAreaIcon,
    getAreaShapeLabel,
} from "@/Utils/Entity/Areas";

const props = defineProps({
    area: {
        type: String,
        default: "",
    },
    /** true = page / modal : schéma inline ; false = minimal : schéma dans AreaDisplay tooltip. */
    showSchema: {
        type: Boolean,
        default: false,
    },
});

const normalized = computed(() => (props.area != null ? String(props.area).trim() : ""));
const isPoint = computed(() => getAreaDisplayShape(normalized.value) === "point");
</script>

<template>
    <div
        v-if="normalized"
        class="spell-usage-area-column flex shrink-0 flex-col items-end gap-1 self-stretch"
        data-cy="spell-usage-area"
    >
        <template v-if="isPoint">
            <span
                class="inline-flex items-center gap-1 text-xs font-medium text-primary-200"
                data-cy="spell-usage-area-unique"
            >
                <Icon
                    :source="getAreaIcon(normalized)"
                    :alt="getAreaShapeLabel('point')"
                    size="sm"
                    class="shrink-0 opacity-90"
                />
                <span>Unique</span>
            </span>
        </template>
        <template v-else-if="showSchema">
            <div class="flex items-start gap-2">
                <AreaDisplay :area="normalized" icon-size="sm" />
                <SpellZonePreview
                    :area="normalized"
                    :max-viewport-px="120"
                    :cell-size-min-px="10"
                    class="shrink-0"
                />
            </div>
        </template>
        <AreaDisplay v-else :area="normalized" icon-size="sm" />
    </div>
</template>
