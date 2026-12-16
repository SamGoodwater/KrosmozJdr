<script setup>
/**
 * Affichage lecture de l’accès général d’un consommable (portée, zone, durée, délai).
 *
 * @example
 * <ConsumableAccessFacts :consumable="consumable" density="full" />
 */
import { computed } from 'vue';
import Icon from '@/Pages/Atoms/data-display/Icon.vue';
import AreaDisplay from '@/Pages/Molecules/entity/spell/AreaDisplay.vue';
import { buildConsumableAccessFacts } from '@/Utils/Entity/consumableAccessFacts.js';

const props = defineProps({
    consumable: { type: Object, required: true },
    density: {
        type: String,
        default: 'full',
        validator: (v) => ['full', 'compact'].includes(v),
    },
    /** Affiche le titre « Accès ». */
    showTitle: { type: Boolean, default: true },
});

const facts = computed(() => buildConsumableAccessFacts(props.consumable));
const isFull = computed(() => props.density === 'full');
</script>

<template>
    <div
        v-if="facts.hasAny"
        class="consumable-access-facts"
        :class="isFull ? 'space-y-2' : 'space-y-1'"
        data-cy="consumable-access-facts"
    >
        <h3
            v-if="showTitle && isFull"
            class="text-xs font-semibold uppercase tracking-wide text-primary-300"
        >
            Accès
        </h3>
        <div
            class="flex flex-wrap items-center gap-x-3 gap-y-1 text-primary-200"
            :class="isFull ? 'gap-x-4 gap-y-2 text-sm' : 'text-[0.7rem] leading-snug'"
        >
            <span v-if="facts.poLabel" class="inline-flex min-w-0 items-center gap-1">
                <Icon source="fa-solid fa-crosshairs" alt="Portée" size="xs" class="shrink-0" />
                <span class="min-w-0 break-words">Portée {{ facts.poLabel }}</span>
            </span>
            <span v-if="facts.area" class="inline-flex min-w-0 items-center gap-1">
                <AreaDisplay :area="facts.area" icon-size="sm" />
                <span class="min-w-0 break-words">{{ facts.areaLabel }}</span>
            </span>
            <span v-if="facts.duration" class="inline-flex min-w-0 items-center gap-1">
                <Icon source="fa-solid fa-hourglass-half" alt="Durée" size="xs" class="shrink-0" />
                <span class="min-w-0 break-words">{{ facts.duration }}</span>
            </span>
            <span v-if="facts.castingTime" class="inline-flex min-w-0 items-center gap-1">
                <Icon source="fa-solid fa-clock" alt="Temps d’effet" size="xs" class="shrink-0" />
                <span class="min-w-0 break-words">{{ facts.castingTime }}</span>
            </span>
        </div>
    </div>
</template>
