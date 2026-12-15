<script setup>
/**
 * Recette d’équipement : une ressource par ligne (quantité, prix, retirer) + ajout searchable.
 *
 * @example
 * <ItemRecipeResourcesEditor :item-id="item.id" :resources="item.resources" />
 */
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useNotificationStore } from '@/Composables/store/useNotificationStore';
import EntityPickerCore from '@/Pages/Organismes/entity/EntityPickerCore.vue';
import ResourceViewText from '@/Pages/Molecules/entity/resource/ResourceViewText.vue';
import Btn from '@/Pages/Atoms/action/Btn.vue';
import EditActionDock from '@/Pages/Molecules/action/EditActionDock.vue';
import Icon from '@/Pages/Atoms/data-display/Icon.vue';
import { itemRecipePriceLabel } from '@/Utils/entity/itemRecipePriceLabel.js';

const props = defineProps({
    itemId: { type: Number, required: true },
    /** Ressources liées `{ id, name, price?, image?, pivot: { quantity } }`. */
    resources: { type: Array, default: () => [] },
    updateRouteName: {
        type: String,
        default: 'entities.items.updateResources',
    },
});

const notifications = useNotificationStore();

/**
 * @param {unknown} list
 * @returns {Array<{ id: number, name: string, price: number|null, image: string|null, quantity: number }>}
 */
function normalizeRows(list) {
    return (Array.isArray(list) ? list : [])
        .map((raw) => {
            const id = Number(raw?.id ?? raw?._data?.id);
            if (!Number.isFinite(id) || id <= 0) return null;
            const qtyRaw = raw?.pivot?.quantity ?? raw?.quantity ?? 1;
            const qty = Number(qtyRaw);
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
const adding = ref(false);
const pickerValue = ref(null);

watch(
    () => props.resources,
    (next) => {
        rows.value = normalizeRows(next);
        adding.value = false;
        pickerValue.value = null;
    },
    { deep: true },
);

const selectedIds = computed(() => rows.value.map((r) => r.id));

const form = useForm({
    resources: {},
});

const snapshotKey = computed(() =>
    rows.value.map((r) => `${r.id}:${r.quantity}`).sort().join('|'),
);

const originalKey = computed(() =>
    normalizeRows(props.resources)
        .map((r) => `${r.id}:${r.quantity}`)
        .sort()
        .join('|'),
);

const isDirty = computed(() => snapshotKey.value !== originalKey.value);

/**
 * @param {{ price: number|null, quantity: number }} row
 * @returns {string}
 */
function priceCellLabel(row) {
    return itemRecipePriceLabel(row.price, row.quantity);
}

function startAdd() {
    adding.value = true;
    pickerValue.value = null;
}

function cancelAdd() {
    adding.value = false;
    pickerValue.value = null;
}

/**
 * @param {unknown[]} entities
 */
function onPicked(entities) {
    const entity = Array.isArray(entities) ? entities[0] : null;
    const id = Number(entity?.id ?? pickerValue.value);
    if (!Number.isFinite(id) || id <= 0) return;
    if (rows.value.some((r) => r.id === id)) {
        notifications.error('Cette ressource est déjà dans la recette.');
        cancelAdd();
        return;
    }
    const priceRaw = entity?.price;
    const priceNum = priceRaw != null && priceRaw !== '' ? Number(priceRaw) : null;
    rows.value = [
        ...rows.value,
        {
            id,
            name: String(entity?.name || `#${id}`),
            image: entity?.image ?? null,
            price: Number.isFinite(priceNum) ? Math.max(0, Math.round(priceNum)) : null,
            quantity: 1,
        },
    ];
    cancelAdd();
}

/**
 * @param {number} id
 */
function removeRow(id) {
    rows.value = rows.value.filter((r) => r.id !== id);
}

/**
 * @param {number} id
 * @param {Event} event
 */
function onQuantityInput(id, event) {
    const raw = event?.target?.value;
    const n = parseInt(String(raw), 10);
    rows.value = rows.value.map((row) => {
        if (row.id !== id) return row;
        return {
            ...row,
            quantity: Number.isFinite(n) && n >= 1 ? n : 1,
        };
    });
}

function save() {
    const payload = {};
    for (const row of rows.value) {
        payload[row.id] = { quantity: Math.max(1, Math.floor(Number(row.quantity) || 1)) };
    }
    form.resources = payload;
    form.patch(route(props.updateRouteName, { item: props.itemId }), {
        preserveScroll: true,
        onSuccess: () => {
            notifications.success('Recette enregistrée.');
        },
        onError: () => {
            notifications.error('Impossible d’enregistrer la recette.');
        },
    });
}
</script>

<template>
    <div class="space-y-3" data-cy="item-recipe-resources-editor">
        <div class="overflow-x-auto rounded-box border border-base-300">
            <table class="table table-sm">
                <thead>
                    <tr class="text-xs uppercase tracking-wide text-base-content/60">
                        <th class="w-[40%]">Ressource</th>
                        <th class="w-28">Quantité</th>
                        <th>Prix</th>
                        <th class="w-12"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in rows" :key="row.id">
                        <td class="align-middle min-w-0">
                            <ResourceViewText
                                :resource="{
                                    id: row.id,
                                    name: row.name,
                                    image: row.image,
                                    price: row.price,
                                }"
                            />
                        </td>
                        <td class="align-middle">
                            <input
                                type="number"
                                min="1"
                                step="1"
                                class="input input-bordered input-sm w-24"
                                :value="row.quantity"
                                aria-label="Quantité"
                                @input="onQuantityInput(row.id, $event)"
                            />
                        </td>
                        <td class="align-middle text-sm text-base-content/80 whitespace-nowrap">
                            {{ priceCellLabel(row) }}
                        </td>
                        <td class="align-middle text-right">
                            <button
                                type="button"
                                class="btn btn-ghost btn-sm btn-square text-error"
                                title="Retirer de la recette"
                                aria-label="Retirer de la recette"
                                @click="removeRow(row.id)"
                            >
                                <Icon source="fa-solid fa-trash" alt="" size="sm" />
                            </button>
                        </td>
                    </tr>

                    <tr v-if="adding">
                        <td colspan="3" class="align-middle">
                            <EntityPickerCore
                                entity-type="resources"
                                :model-value="pickerValue"
                                variant="compact"
                                size="sm"
                                placeholder="Rechercher une ressource…"
                                :blacklist="selectedIds"
                                @update:model-value="pickerValue = $event"
                                @update:selected-entities="onPicked"
                            />
                        </td>
                        <td class="align-middle text-right">
                            <button
                                type="button"
                                class="btn btn-ghost btn-sm btn-square"
                                title="Annuler"
                                aria-label="Annuler"
                                @click="cancelAdd"
                            >
                                <Icon source="fa-solid fa-xmark" alt="" size="sm" />
                            </button>
                        </td>
                    </tr>

                    <tr v-if="!rows.length && !adding">
                        <td colspan="4" class="text-sm text-base-content/60 py-4 text-center">
                            Aucune ressource dans la recette.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2">
            <Btn
                v-if="!adding"
                type="button"
                color="primary"
                variant="outline"
                size="sm"
                @click="startAdd"
            >
                Ajouter une ressource
            </Btn>
            <span v-else class="text-xs text-base-content/60">Choisissez une ressource ci-dessus.</span>

            <EditActionDock
                v-if="isDirty"
                :processing="form.processing"
                :show-secondary="false"
                :secondary-actions="[]"
                :fixed-on-desktop="false"
                primary-label="Enregistrer la recette"
                @primary="save"
            />
        </div>
    </div>
</template>
