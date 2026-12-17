<script setup>
/**
 * Kit porté du PNJ : panoplies (ensembles) → équipement → consommables.
 *
 * @description
 * Une panoplie est un ensemble d’équipements. On l’associe, puis on peut
 * « Équiper » pour remplir les emplacements portés. Les consommables restent
 * le kit de scène à part, dans le même bloc.
 */
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { useNotificationStore } from '@/Composables/store/useNotificationStore';
import EntityRelationsManager from '@/Pages/Organismes/entity/EntityRelationsManager.vue';
import Btn from '@/Pages/Atoms/action/Btn.vue';
import Tooltip from '@/Pages/Atoms/feedback/Tooltip.vue';
import { warnDev } from '@/Utils/dev-logger';

const props = defineProps({
    entityId: { type: Number, required: true },
    panoplies: { type: Array, default: () => [] },
    items: { type: Array, default: () => [] },
    consumables: { type: Array, default: () => [] },
    availablePanoplies: { type: Array, default: () => [] },
    availableItems: { type: Array, default: () => [] },
    availableConsumables: { type: Array, default: () => [] },
});

const notificationStore = useNotificationStore();
const equippingId = ref(null);

const itemCount = computed(() => (Array.isArray(props.items) ? props.items.length : 0));
const consumableCount = computed(() =>
    (Array.isArray(props.consumables) ? props.consumables.length : 0),
);
const panoplyCount = computed(() =>
    (Array.isArray(props.panoplies) ? props.panoplies.length : 0),
);

/**
 * @param {number|string} panoplyId
 */
function equipPanoply(panoplyId) {
    const id = Number(panoplyId);
    if (!Number.isFinite(id) || id <= 0 || equippingId.value != null) return;
    equippingId.value = id;
    router.post(
        route('entities.npcs.equipPanoply', { npc: props.entityId, panoply: id }),
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                notificationStore.success('Ensemble équipé sur le kit porté.', {
                    duration: 2500,
                    placement: 'top-center',
                });
            },
            onError: (errors) => {
                const msg =
                    errors?.panoplies
                    || errors?.items
                    || 'Impossible d’équiper cette panoplie.';
                notificationStore.error(String(msg), {
                    duration: 5000,
                    placement: 'top-center',
                });
                warnDev('[NpcKitEditor] equipPanoply', errors);
            },
            onFinish: () => {
                equippingId.value = null;
            },
        },
    );
}
</script>

<template>
    <div class="npc-kit-editor space-y-5" data-cy="npc-kit-editor">
        <p class="text-sm text-base-content/70">
            Une <strong class="font-semibold text-base-content/85">panoplie</strong> est un ensemble
            d’équipements. Associez-la, puis
            <strong class="font-semibold text-base-content/85">Équiper</strong>
            pour remplir les emplacements portés (les pièces hors set déjà portées sont gardées).
            Les consommables complètent le kit de scène.
        </p>

        <section class="space-y-2" aria-labelledby="npc-kit-panoplies">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h3
                    id="npc-kit-panoplies"
                    class="text-sm font-semibold text-base-content/90"
                >
                    Panoplies
                    <span class="font-normal text-base-content/50">({{ panoplyCount }})</span>
                </h3>
                <span class="text-[11px] text-base-content/50">Ensembles liés au PNJ</span>
            </div>
            <EntityRelationsManager
                :relations="panoplies"
                :available-items="availablePanoplies"
                :entity-id="entityId"
                entity-type="npcs"
                relation-type="panoplies"
                relation-name="Panoplies"
                :show-title="false"
                :config="{
                    displayFields: ['name', 'description'],
                    searchFields: ['name', 'description'],
                    itemLabel: 'panoplie',
                    itemLabelPlural: 'panoplies',
                    searchApiEntityType: 'panoplies',
                }"
            >
                <template #item-actions="{ item }">
                    <Tooltip content="Remplir le kit porté avec les pièces de cet ensemble" placement="top">
                        <Btn
                            type="button"
                            variant="ghost"
                            size="xs"
                            color="primary"
                            class="shrink-0"
                            :disabled="equippingId != null"
                            :aria-label="`Équiper ${item.name || 'la panoplie'}`"
                            @click.stop="equipPanoply(item.id)"
                        >
                            <i
                                class="fa-solid"
                                :class="equippingId === Number(item.id) ? 'fa-spinner fa-spin' : 'fa-shirt'"
                                aria-hidden="true"
                            />
                            <span class="ml-1 hidden sm:inline">Équiper</span>
                        </Btn>
                    </Tooltip>
                </template>
            </EntityRelationsManager>
        </section>

        <section
            class="space-y-2 border-t border-base-300/70 pt-4"
            aria-labelledby="npc-kit-items"
        >
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h3 id="npc-kit-items" class="text-sm font-semibold text-base-content/90">
                    Équipement porté
                    <span class="font-normal text-base-content/50">({{ itemCount }})</span>
                </h3>
                <span class="text-[11px] text-base-content/50">1 objet / emplacement · 2 anneaux</span>
            </div>
            <EntityRelationsManager
                :relations="items"
                :available-items="availableItems"
                :entity-id="entityId"
                entity-type="npcs"
                relation-type="items"
                relation-name="Équipement porté"
                :show-title="false"
                :config="{
                    displayFields: ['name', 'description', 'level'],
                    searchFields: ['name', 'description'],
                    routeName: 'entities.npcs.updateItems',
                    itemLabel: 'objet',
                    itemLabelPlural: 'objets',
                    relatedEntityType: 'items',
                    searchApiEntityType: 'items',
                }"
            />
        </section>

        <section
            class="space-y-2 border-t border-base-300/70 pt-4"
            aria-labelledby="npc-kit-consumables"
        >
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h3 id="npc-kit-consumables" class="text-sm font-semibold text-base-content/90">
                    Consommables
                    <span class="font-normal text-base-content/50">({{ consumableCount }})</span>
                </h3>
                <span class="text-[11px] text-base-content/50">Kit de scène</span>
            </div>
            <EntityRelationsManager
                :relations="consumables"
                :available-items="availableConsumables"
                :entity-id="entityId"
                entity-type="npcs"
                relation-type="consumables"
                relation-name="Consommables"
                :show-title="false"
                :config="{
                    displayFields: ['name', 'description', 'level'],
                    searchFields: ['name', 'description'],
                    routeName: 'entities.npcs.updateConsumables',
                    itemLabel: 'consommable',
                    itemLabelPlural: 'consommables',
                    relatedEntityType: 'consumables',
                    searchApiEntityType: 'consumables',
                    pivotFields: ['quantity'],
                }"
            />
        </section>
    </div>
</template>
