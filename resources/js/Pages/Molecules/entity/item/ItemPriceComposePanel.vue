<script setup>
/**
 * Bandeau bas : toggles bonus/ressources + ajustement + total.
 */
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useNotificationStore } from '@/Composables/store/useNotificationStore';
import KamasAmount from '@/Pages/Atoms/data-display/KamasAmount.vue';
import CharacteristicFormulaField from '@/Pages/Molecules/data-input/CharacteristicFormulaField.vue';
import EditActionDock from '@/Pages/Molecules/action/EditActionDock.vue';
import Tooltip from '@/Pages/Atoms/feedback/Tooltip.vue';
import Icon from '@/Pages/Atoms/data-display/Icon.vue';
import {
    buildPriceFormula,
    composeBasePrice,
    hydratePriceCompose,
    previewComposedTotal,
} from '@/Utils/entity/itemPriceCompose.js';

const props = defineProps({
    updateUrl: { type: String, required: true },
    bonusPrice: { type: Number, default: 0 },
    resourcesPrice: { type: Number, default: 0 },
    priceFormula: { type: String, default: null },
    priceTotalForced: { type: Boolean, default: false },
    priceIncludeBonus: { type: Boolean, default: true },
    priceIncludeResources: { type: Boolean, default: false },
    priceCustom: { type: Number, default: null },
});

const notifications = useNotificationStore();

const includeBonus = ref(Boolean(props.priceIncludeBonus));
const includeResources = ref(Boolean(props.priceIncludeResources));
const mode = ref('add');
const adjustValue = ref('');
const totalForced = ref(Boolean(props.priceTotalForced));

function hydrate() {
    includeBonus.value = Boolean(props.priceIncludeBonus);
    includeResources.value = Boolean(props.priceIncludeResources);
    totalForced.value = Boolean(props.priceTotalForced);
    const h = hydratePriceCompose(props.priceFormula, props.priceCustom, props.priceTotalForced);
    mode.value = h.mode;
    adjustValue.value = h.adjustValue;
}

hydrate();

watch(
    () => [
        props.priceFormula,
        props.priceCustom,
        props.priceTotalForced,
        props.priceIncludeBonus,
        props.priceIncludeResources,
    ],
    () => hydrate(),
);

const form = useForm({
    price_formula: null,
    price_total_forced: false,
    price_include_bonus: true,
    price_include_resources: false,
    price_custom: null,
});

const base = computed(() =>
    composeBasePrice(props.bonusPrice, props.resourcesPrice, includeBonus.value, includeResources.value),
);

const totalPreview = computed(() =>
    previewComposedTotal({
        bonusPrice: props.bonusPrice,
        resourcesPrice: props.resourcesPrice,
        includeBonus: includeBonus.value,
        includeResources: includeResources.value,
        mode: mode.value,
        adjustValue: adjustValue.value,
        totalForced: totalForced.value || mode.value === 'custom',
    }),
);

const formulaSuggestions = computed(() => [
    { id: 'bonus_price', name: 'Prix des bonus' },
    { id: 'resources_price', name: 'Prix des ressources' },
    { id: 'combined_price', name: 'Bonus + ressources' },
    { id: 'base_price', name: 'Base (parties incluses)' },
]);

const effectiveFormulaHint = computed(() => {
    const f = buildPriceFormula(mode.value, adjustValue.value, totalForced.value || mode.value === 'custom');
    return f || '[base_price]';
});

function onForcedChange() {
    if (totalForced.value) {
        mode.value = 'custom';
    }
}

function submit() {
    const forced = totalForced.value || mode.value === 'custom';
    form.price_formula = buildPriceFormula(mode.value, adjustValue.value, forced) || null;
    form.price_total_forced = forced && Boolean(String(adjustValue.value || '').trim());
    form.price_include_bonus = includeBonus.value;
    form.price_include_resources = includeResources.value;
    form.price_custom = null;
    form.patch(props.updateUrl, {
        preserveScroll: true,
        onSuccess: () => notifications.success('Prix enregistré.'),
    });
}
</script>

<template>
    <div
        class="item-price-compose-panel rounded-box border border-base-300 bg-base-100 p-4 space-y-4"
        data-cy="item-price-compose-panel"
    >
        <div class="flex flex-wrap items-center gap-2">
            <h3 class="text-sm font-semibold">Composition du prix</h3>
            <Tooltip
                content="Désactiver une part l’exclut de la base Ajouter/Multiplier. En formule, les variables restent disponibles."
                placement="top"
            >
                <button type="button" class="btn btn-ghost btn-xs btn-circle opacity-70" aria-label="Aide composition">
                    <Icon source="fa-solid fa-circle-info" alt="" size="xs" />
                </button>
            </Tooltip>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <label class="flex items-center justify-between gap-2 rounded-box border border-base-300 bg-base-200/30 px-3 py-2">
                <span class="text-sm">
                    Prix des bonus
                    <KamasAmount :value="bonusPrice" size="xs" class="ml-1" />
                </span>
                <input v-model="includeBonus" type="checkbox" class="toggle toggle-sm toggle-primary" />
            </label>
            <label class="flex items-center justify-between gap-2 rounded-box border border-base-300 bg-base-200/30 px-3 py-2">
                <span class="text-sm">
                    Prix des ressources
                    <KamasAmount :value="resourcesPrice" size="xs" class="ml-1" />
                </span>
                <input v-model="includeResources" type="checkbox" class="toggle toggle-sm toggle-primary" />
            </label>
            <div class="rounded-box border border-base-300 bg-base-200/30 px-3 py-2 flex items-center justify-between">
                <span class="text-sm text-base-content/70">Base</span>
                <KamasAmount :value="base" size="sm" />
            </div>
            <div class="rounded-box border border-primary/30 bg-primary/5 px-3 py-2 flex items-center justify-between">
                <span class="text-sm font-medium">Total</span>
                <KamasAmount :value="totalPreview" size="md" />
            </div>
        </div>

        <div class="grid gap-3 lg:grid-cols-[auto_1fr_auto] items-end">
            <div class="join" role="group" aria-label="Mode d’ajustement">
                <button
                    type="button"
                    class="btn btn-sm join-item"
                    :class="mode === 'add' && !totalForced ? 'btn-primary' : 'btn-ghost'"
                    :disabled="totalForced"
                    @click="mode = 'add'"
                >
                    Ajouter
                </button>
                <button
                    type="button"
                    class="btn btn-sm join-item"
                    :class="mode === 'multiply' && !totalForced ? 'btn-primary' : 'btn-ghost'"
                    :disabled="totalForced"
                    @click="mode = 'multiply'"
                >
                    Multiplier
                </button>
                <button
                    type="button"
                    class="btn btn-sm join-item"
                    :class="mode === 'custom' || totalForced ? 'btn-primary' : 'btn-ghost'"
                    @click="mode = 'custom'"
                >
                    Formule
                </button>
            </div>

            <div class="min-w-0">
                <CharacteristicFormulaField
                    v-if="mode === 'custom' || totalForced"
                    v-model="adjustValue"
                    label=""
                    compact
                    placeholder="[bonus_price] + [resources_price]"
                    :preview-variables="{
                        bonus_price: bonusPrice,
                        resources_price: resourcesPrice,
                        combined_price: bonusPrice + resourcesPrice,
                        base_price: base,
                        calculated_price: bonusPrice,
                    }"
                    :suggestions="formulaSuggestions"
                />
                <input
                    v-else
                    v-model="adjustValue"
                    type="text"
                    class="input input-bordered input-sm w-full"
                    :placeholder="mode === 'multiply' ? '2' : '500'"
                />
                <p class="text-[0.65rem] text-base-content/50 mt-1 truncate">
                    Formule : {{ effectiveFormulaHint }}
                </p>
            </div>

            <label class="label cursor-pointer justify-start gap-2 py-0">
                <input
                    v-model="totalForced"
                    type="checkbox"
                    class="checkbox checkbox-sm"
                    @change="onForcedChange"
                />
                <span class="label-text text-sm">Fixer le total</span>
            </label>
        </div>

        <div class="flex justify-end">
            <EditActionDock
                :processing="form.processing"
                :show-secondary="false"
                :secondary-actions="[]"
                :fixed-on-desktop="false"
                primary-label="Enregistrer le prix"
                @primary="submit"
            />
        </div>
    </div>
</template>
