<script setup>
/**
 * Carte d’ajout de ressource : picker, quantité, aperçu prix, bouton Ajouter.
 */
import { computed, ref } from 'vue';
import EntityPickerCore from '@/Pages/Organismes/entity/EntityPickerCore.vue';
import KamasAmount from '@/Pages/Atoms/data-display/KamasAmount.vue';
import Btn from '@/Pages/Atoms/action/Btn.vue';
import { itemRecipePriceParts } from '@/Utils/entity/itemRecipePriceLabel.js';

const props = defineProps({
    blacklist: { type: Array, default: () => [] },
});

const emit = defineEmits(['add']);

const pickedId = ref(null);
const pickedEntity = ref(null);
const quantity = ref(1);

const parts = computed(() =>
    itemRecipePriceParts(pickedEntity.value?.price, quantity.value),
);

const canAdd = computed(() => Number(pickedId.value) > 0);

/**
 * @param {unknown[]} entities
 */
function onSelected(entities) {
    const first = Array.isArray(entities) ? entities[0] : null;
    pickedEntity.value = first || null;
}

function commit() {
    if (!canAdd.value) return;
    const id = Number(pickedId.value);
    const qty = Math.max(1, Math.floor(Number(quantity.value) || 1));
    const priceRaw = pickedEntity.value?.price;
    const priceNum = priceRaw != null && priceRaw !== '' ? Number(priceRaw) : null;
    emit('add', {
        id,
        name: String(pickedEntity.value?.name || `#${id}`),
        image: pickedEntity.value?.image ?? null,
        price: Number.isFinite(priceNum) ? Math.max(0, Math.round(priceNum)) : null,
        quantity: qty,
    });
    pickedId.value = null;
    pickedEntity.value = null;
    quantity.value = 1;
}
</script>

<template>
    <div
        class="item-recipe-resource-add-card min-h-[11rem] rounded-box border border-dashed border-base-300 bg-base-100/60 p-3 flex flex-col gap-2"
        data-cy="item-recipe-resource-add-card"
    >
        <p class="text-[0.65rem] uppercase tracking-wide text-base-content/50">
            Ajouter une ressource
        </p>

        <EntityPickerCore
            entity-type="resources"
            :model-value="pickedId"
            variant="compact"
            size="sm"
            placeholder="Rechercher…"
            :blacklist="blacklist"
            @update:model-value="pickedId = $event"
            @update:selected-entities="onSelected"
        />

        <label class="form-control w-full">
            <span class="label-text text-[0.65rem] uppercase tracking-wide text-base-content/50 py-0">
                Quantité
            </span>
            <input
                v-model.number="quantity"
                type="number"
                min="1"
                step="1"
                class="input input-bordered input-sm w-full"
            />
        </label>

        <div class="flex items-center justify-between gap-1 text-xs text-base-content/60">
            <span>Aperçu</span>
            <KamasAmount :value="parts.total" size="xs" />
        </div>

        <Btn
            type="button"
            color="primary"
            size="sm"
            class="mt-auto"
            :disabled="!canAdd"
            @click="commit"
        >
            Ajouter
        </Btn>
    </div>
</template>
