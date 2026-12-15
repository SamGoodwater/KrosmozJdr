<script setup>
/**
 * Carte ressource de recette : vue texte, quantité, prix, retirer.
 */
import { computed } from 'vue';
import ResourceViewText from '@/Pages/Molecules/entity/resource/ResourceViewText.vue';
import KamasAmount from '@/Pages/Atoms/data-display/KamasAmount.vue';
import Icon from '@/Pages/Atoms/data-display/Icon.vue';
import { itemRecipePriceParts } from '@/Utils/entity/itemRecipePriceLabel.js';

const props = defineProps({
    resource: {
        type: Object,
        required: true,
    },
});

const emit = defineEmits(['update:quantity', 'remove']);

const parts = computed(() =>
    itemRecipePriceParts(props.resource.price, props.resource.quantity),
);

function onQuantity(event) {
    const n = parseInt(String(event?.target?.value ?? ''), 10);
    emit('update:quantity', Number.isFinite(n) && n >= 1 ? n : 1);
}
</script>

<template>
    <div
        class="item-recipe-resource-card relative min-h-[11rem] rounded-box border border-base-300 bg-base-200/40 p-3 flex flex-col gap-2"
        data-cy="item-recipe-resource-card"
    >
        <button
            type="button"
            class="btn btn-ghost btn-xs btn-square absolute top-1.5 right-1.5 text-error"
            title="Retirer de la recette"
            aria-label="Retirer de la recette"
            @click="emit('remove')"
        >
            <Icon source="fa-solid fa-trash" alt="" size="xs" />
        </button>

        <div class="pr-7 min-w-0">
            <ResourceViewText
                :resource="{
                    id: resource.id,
                    name: resource.name,
                    image: resource.image,
                    price: resource.price,
                }"
            />
        </div>

        <label class="form-control w-full">
            <span class="label-text text-[0.65rem] uppercase tracking-wide text-base-content/50 py-0">
                Quantité
            </span>
            <input
                type="number"
                min="1"
                step="1"
                class="input input-bordered input-sm w-full"
                :value="resource.quantity"
                @change="onQuantity"
                @blur="onQuantity"
            />
        </label>

        <div class="mt-auto space-y-0.5 text-xs text-base-content/70">
            <div class="flex items-center justify-between gap-1">
                <span>Total</span>
                <KamasAmount :value="parts.total" size="xs" />
            </div>
            <div class="flex items-center justify-between gap-1 text-base-content/55">
                <span>/ unité</span>
                <KamasAmount :value="parts.unit" size="xs" />
            </div>
        </div>
    </div>
</template>
