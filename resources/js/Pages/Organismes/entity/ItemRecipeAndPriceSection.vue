<script setup>
/**
 * Section Recette et prix : colonnes bonus + cartes ressources + bandeau composition.
 */
import { computed, onMounted, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { useNotificationStore } from '@/Composables/store/useNotificationStore';
import { useCharacteristicsPiniaStore } from '@/Composables/store/useCharacteristicsPiniaStore.js';
import Btn from '@/Pages/Atoms/action/Btn.vue';
import ItemBonusPriceCard from '@/Pages/Molecules/entity/item/ItemBonusPriceCard.vue';
import ItemRecipeResourceCard from '@/Pages/Molecules/entity/item/ItemRecipeResourceCard.vue';
import ItemRecipeResourceAddCard from '@/Pages/Molecules/entity/item/ItemRecipeResourceAddCard.vue';
import ItemPriceComposePanel from '@/Pages/Molecules/entity/item/ItemPriceComposePanel.vue';
import KamasAmount from '@/Pages/Atoms/data-display/KamasAmount.vue';

const props = defineProps({
    itemId: { type: Number, required: true },
    resources: { type: Array, default: () => [] },
    priceCalculated: { type: Number, default: null },
    priceCustom: { type: Number, default: null },
    priceFormula: { type: String, default: null },
    priceTotalForced: { type: Boolean, default: false },
    priceIncludeBonus: { type: Boolean, default: true },
    priceIncludeResources: { type: Boolean, default: false },
    priceResources: { type: Number, default: null },
    priceBonusBreakdown: { type: Object, default: () => ({}) },
    updateUrl: { type: String, required: true },
    recalculateUrl: { type: String, required: true },
    updateResourcesRouteName: {
        type: String,
        default: 'entities.items.updateResources',
    },
    /** Clé Ziggy du paramètre route (item | consumable). */
    updateResourcesRouteParam: {
        type: String,
        default: 'item',
    },
    /** Carte « Prix des bonus » (masquée pour les consommables = recette seule). */
    showBonusCard: { type: Boolean, default: true },
    allowRecalculate: { type: Boolean, default: true },
});

const notifications = useNotificationStore();
const characteristicsStore = useCharacteristicsPiniaStore();

/**
 * @param {unknown} list
 */
function normalizeRows(list) {
    return (Array.isArray(list) ? list : [])
        .map((raw) => {
            const id = Number(raw?.id ?? raw?._data?.id);
            if (!Number.isFinite(id) || id <= 0) return null;
            const qty = Number(raw?.pivot?.quantity ?? raw?.quantity ?? 1);
            const priceRaw = raw?.price ?? raw?._data?.price;
            const priceNum = priceRaw != null && priceRaw !== '' ? Number(priceRaw) : null;
            return {
                id,
                name: String(raw?.name ?? raw?._data?.name ?? `#${id}`),
                image: raw?.image ?? raw?._data?.image ?? null,
                price: Number.isFinite(priceNum) ? Math.max(0, Math.round(priceNum)) : null,
                quantity: Number.isFinite(qty) && qty >= 1 ? Math.floor(qty) : 1,
            };
        })
        .filter(Boolean);
}

const rows = ref(normalizeRows(props.resources));
let quantityTimer = null;

watch(
    () => props.resources,
    (next) => {
        rows.value = normalizeRows(next);
    },
    { deep: true },
);

onMounted(() => {
    characteristicsStore.fetchOnce().catch(() => {});
});

const selectedIds = computed(() => rows.value.map((r) => r.id));

const resourcesPrice = computed(() => {
    if (props.priceResources != null && Number.isFinite(Number(props.priceResources))) {
        // Prefer live sum from local rows when editing quantities
        const live = rows.value.reduce((acc, row) => {
            const unit = row.price != null ? Number(row.price) : 0;
            return acc + unit * Math.max(0, Number(row.quantity) || 0);
        }, 0);
        return Math.max(0, Math.round(live));
    }
    return rows.value.reduce((acc, row) => {
        const unit = row.price != null ? Number(row.price) : 0;
        return acc + unit * Math.max(0, Number(row.quantity) || 0);
    }, 0);
});

const bonusPrice = computed(() => {
    if (!props.showBonusCard) {
        return 0;
    }
    if (props.priceBonusBreakdown?.total != null) {
        return Number(props.priceBonusBreakdown.total) || 0;
    }
    return props.priceCalculated != null ? Number(props.priceCalculated) || 0 : 0;
});

function recalculateRecipePrice() {
    if (!props.recalculateUrl || !props.allowRecalculate) return;
    router.post(
        props.recalculateUrl,
        {},
        {
            preserveScroll: true,
            onSuccess: () => notifications.success('Prix recalculé depuis la recette.'),
        },
    );
}

const resourcesForm = useForm({
    resources: {},
});

function persistResources() {
    const payload = {};
    for (const row of rows.value) {
        payload[row.id] = { quantity: Math.max(1, Math.floor(Number(row.quantity) || 1)) };
    }
    resourcesForm.resources = payload;
    resourcesForm.patch(
        route(props.updateResourcesRouteName, {
            [props.updateResourcesRouteParam]: props.itemId,
        }),
        {
            preserveScroll: true,
            onError: () => notifications.error('Impossible d’enregistrer la recette.'),
        },
    );
}

/**
 * @param {{ id: number, name: string, image?: string|null, price?: number|null, quantity: number }} payload
 */
function onAddResource(payload) {
    if (rows.value.some((r) => r.id === payload.id)) {
        notifications.error('Cette ressource est déjà dans la recette.');
        return;
    }
    rows.value = [...rows.value, payload];
    persistResources();
}

/**
 * @param {number} id
 */
function onRemoveResource(id) {
    rows.value = rows.value.filter((r) => r.id !== id);
    persistResources();
}

/**
 * @param {number} id
 * @param {number} quantity
 */
function onQuantityChange(id, quantity) {
    rows.value = rows.value.map((row) =>
        row.id === id ? { ...row, quantity: Math.max(1, Math.floor(quantity) || 1) } : row,
    );
    if (quantityTimer) clearTimeout(quantityTimer);
    quantityTimer = setTimeout(() => persistResources(), 400);
}
</script>

<template>
    <div class="item-recipe-and-price-section space-y-4" data-cy="item-recipe-and-price-section">
        <div class="grid gap-4 lg:grid-cols-12 items-start">
            <div v-if="showBonusCard" class="lg:col-span-4">
                <ItemBonusPriceCard
                    :breakdown="priceBonusBreakdown"
                    :price-calculated="priceCalculated"
                    :recalculate-url="recalculateUrl"
                    :allow-recalculate="allowRecalculate"
                />
            </div>

            <div :class="showBonusCard ? 'lg:col-span-8' : 'lg:col-span-12'">
                <div
                    v-if="!showBonusCard"
                    class="mb-3 flex flex-wrap items-center justify-between gap-2 rounded-box border border-base-300 bg-base-100 px-3 py-2"
                >
                    <span class="text-sm text-base-content/80">
                        Prix de la recette
                        <KamasAmount :value="resourcesPrice" size="xs" class="ml-1" />
                    </span>
                    <Btn
                        v-if="allowRecalculate && recalculateUrl"
                        size="xs"
                        variant="outline"
                        color="primary"
                        type="button"
                        @click="recalculateRecipePrice"
                    >
                        Recalculer
                    </Btn>
                </div>
                <div
                    class="grid gap-3"
                    style="grid-template-columns: repeat(auto-fill, minmax(11rem, 1fr))"
                >
                    <ItemRecipeResourceCard
                        v-for="row in rows"
                        :key="row.id"
                        :resource="row"
                        @update:quantity="onQuantityChange(row.id, $event)"
                        @remove="onRemoveResource(row.id)"
                    />
                    <ItemRecipeResourceAddCard
                        :blacklist="selectedIds"
                        @add="onAddResource"
                    />
                </div>
                <p v-if="resourcesForm.processing" class="text-xs text-base-content/50 mt-2">
                    Enregistrement de la recette…
                </p>
            </div>
        </div>

        <ItemPriceComposePanel
            :update-url="updateUrl"
            :bonus-price="bonusPrice"
            :resources-price="resourcesPrice"
            :price-formula="priceFormula"
            :price-total-forced="priceTotalForced"
            :price-include-bonus="priceIncludeBonus"
            :price-include-resources="priceIncludeResources"
            :price-custom="priceCustom"
        />
    </div>
</template>
