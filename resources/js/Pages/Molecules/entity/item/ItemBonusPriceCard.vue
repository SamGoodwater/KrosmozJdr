<script setup>
/**
 * Carte « Prix des bonus » : total + détail formule niveau / rareté / caractéristiques.
 */
import { computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { useNotificationStore } from '@/Composables/store/useNotificationStore';
import { useCharacteristicsPiniaStore } from '@/Composables/store/useCharacteristicsPiniaStore.js';
import { resolveCharacteristicMetaFromCatalog } from '@/Utils/characteristic/collectCharacteristicOptions.js';
import { getCharacteristicColorStyle } from '@/Composables/entity/useCharacteristicDisplay.js';
import { normalizeCharacteristicIcon } from '@/Utils/Entity/characteristicTooltipLabels.js';
import KamasAmount from '@/Pages/Atoms/data-display/KamasAmount.vue';
import Icon from '@/Pages/Atoms/data-display/Icon.vue';
import Tooltip from '@/Pages/Atoms/feedback/Tooltip.vue';
import Btn from '@/Pages/Atoms/action/Btn.vue';

const props = defineProps({
    breakdown: {
        type: Object,
        default: () => ({
            total: 0,
            characteristics_subtotal: 0,
            level: 0,
            level_kamas: 0,
            rarity: 0,
            rarity_kamas: 0,
            characteristic_lines: [],
            kamas_per_level: 150,
            kamas_per_rarity: 200,
        }),
    },
    priceCalculated: { type: Number, default: null },
    recalculateUrl: { type: String, default: '' },
    allowRecalculate: { type: Boolean, default: true },
});

const notifications = useNotificationStore();
const characteristicsStore = useCharacteristicsPiniaStore();

const total = computed(() => {
    if (props.breakdown?.total != null) return Number(props.breakdown.total) || 0;
    return props.priceCalculated != null ? Number(props.priceCalculated) || 0 : 0;
});

const formulaTitle = computed(
    () =>
        `Bonus de caractéristiques + ${props.breakdown?.kamas_per_level ?? 150} × niveau + ${props.breakdown?.kamas_per_rarity ?? 200} × rareté`,
);

function characteristicMeta(key) {
    return resolveCharacteristicMetaFromCatalog(characteristicsStore.characteristics, key) || {};
}

function characteristicLabel(key) {
    const meta = characteristicMeta(key);
    return meta.short_name || meta.name || key;
}

function characteristicIcon(key) {
    return normalizeCharacteristicIcon(characteristicMeta(key).icon || '');
}

function characteristicColorStyle(key) {
    return getCharacteristicColorStyle(characteristicMeta(key).color) || {};
}

function recalculate() {
    if (!props.recalculateUrl) return;
    router.post(
        props.recalculateUrl,
        {},
        {
            preserveScroll: true,
            onSuccess: () => notifications.success('Prix des bonus recalculé.'),
        },
    );
}
</script>

<template>
    <div
        class="item-bonus-price-card h-full min-h-[11rem] rounded-box border border-primary/30 bg-primary/5 p-3 flex flex-col gap-3"
        data-cy="item-bonus-price-card"
    >
        <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <Icon source="fa-solid fa-sparkles" alt="" size="sm" class="text-primary" />
                    <h3 class="text-sm font-semibold text-primary">Prix des bonus</h3>
                    <Tooltip :content="formulaTitle" placement="top">
                        <button
                            type="button"
                            class="btn btn-ghost btn-xs btn-circle opacity-70"
                            aria-label="Formule du prix des bonus"
                        >
                            <Icon source="fa-solid fa-circle-info" alt="" size="xs" />
                        </button>
                    </Tooltip>
                </div>
                <p class="text-xs text-base-content/55 mt-0.5 line-clamp-2">
                    Issu des caractéristiques, du niveau et de la rareté.
                </p>
            </div>
            <KamasAmount :value="total" size="md" class="shrink-0" />
        </div>

        <ul class="space-y-1 text-xs text-base-content/75 flex-1">
            <li class="flex justify-between gap-2">
                <span>Caractéristiques</span>
                <KamasAmount :value="breakdown.characteristics_subtotal ?? 0" size="xs" />
            </li>
            <li
                v-for="line in breakdown.characteristic_lines || []"
                :key="line.key"
                class="flex justify-between gap-2 pl-2 text-base-content/55"
            >
                <span class="flex min-w-0 items-center gap-1.5 truncate">
                    <Icon
                        v-if="characteristicIcon(line.key)"
                        :source="characteristicIcon(line.key)"
                        :alt="characteristicLabel(line.key)"
                        size="xs"
                        class="shrink-0"
                    />
                    <span class="truncate" :style="characteristicColorStyle(line.key)">
                        {{ characteristicLabel(line.key) }} × {{ line.value }}
                    </span>
                </span>
                <KamasAmount :value="line.subtotal" size="xs" />
            </li>
            <li class="flex justify-between gap-2">
                <span>Niveau ({{ breakdown.level ?? 0 }} × {{ breakdown.kamas_per_level ?? 150 }})</span>
                <KamasAmount :value="breakdown.level_kamas ?? 0" size="xs" />
            </li>
            <li class="flex justify-between gap-2">
                <span>Rareté ({{ breakdown.rarity ?? 0 }} × {{ breakdown.kamas_per_rarity ?? 200 }})</span>
                <KamasAmount :value="breakdown.rarity_kamas ?? 0" size="xs" />
            </li>
        </ul>

        <div v-if="allowRecalculate && recalculateUrl" class="pt-1 border-t border-primary/20">
            <Btn type="button" color="neutral" variant="ghost" size="xs" @click="recalculate">
                Recalculer
            </Btn>
        </div>
    </div>
</template>
