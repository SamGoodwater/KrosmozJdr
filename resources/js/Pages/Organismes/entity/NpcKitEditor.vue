<script setup>
/**
 * Inventaire du PNJ : panoplies (ensembles) + paperdoll et grille à onglets.
 *
 * @description
 * Une panoplie est un ensemble d’équipements. On l’associe, puis on peut
 * « Équiper » pour remplir les emplacements portés. La grille à onglets
 * (Équipement, Consommables, Ressources) vit à côté du paperdoll.
 *
 * @example
 * <NpcKitEditor :entity-id="12" :creature="creature" :breed="breed" />
 */
import { computed, ref, watch } from 'vue';
import { useNotificationStore } from '@/Composables/store/useNotificationStore';
import { creatureKitErrorMessage, creatureKitRequest } from '@/Utils/entity/creatureKitRequest';
import EntityRelationsManager from '@/Pages/Organismes/entity/EntityRelationsManager.vue';
import CreatureKitPaperdoll from '@/Pages/Molecules/entity/shared/CreatureKitPaperdoll.vue';
import Btn from '@/Pages/Atoms/action/Btn.vue';
import Tooltip from '@/Pages/Atoms/feedback/Tooltip.vue';
import { warnDev } from '@/Utils/dev-logger';

const props = defineProps({
    entityId: { type: Number, required: true },
    panoplies: { type: Array, default: () => [] },
    items: { type: Array, default: () => [] },
    consumables: { type: Array, default: () => [] },
    resources: { type: Array, default: () => [] },
    availablePanoplies: { type: Array, default: () => [] },
    creature: { type: Object, default: null },
    breed: { type: Object, default: null },
});

const notificationStore = useNotificationStore();
const equippingId = ref(null);
const liveCreature = ref(null);
const livePanoplies = ref(props.panoplies);

watch(
    () => props.creature,
    () => {
        liveCreature.value = null;
    },
);

watch(
    () => props.panoplies,
    (value) => {
        livePanoplies.value = value;
    },
);

const panoplyCount = computed(() =>
    (Array.isArray(livePanoplies.value) ? livePanoplies.value.length : 0),
);

const paperdollCreature = computed(() => {
    if (liveCreature.value) return liveCreature.value;
    const base = props.creature || {};
    return {
        ...base,
        items: base.items ?? props.items,
        consumables: base.consumables ?? props.consumables,
        resources: base.resources ?? props.resources,
    };
});

/**
 * @param {object} payload
 */
function onKitChanged(payload) {
    if (payload?.creature) {
        liveCreature.value = {
            ...(props.creature || {}),
            ...payload.creature,
        };
    }
    if (Array.isArray(payload?.panoplies)) {
        livePanoplies.value = payload.panoplies;
    }
}

/**
 * @param {number|string} panoplyId
 */
async function equipPanoply(panoplyId) {
    const id = Number(panoplyId);
    if (!Number.isFinite(id) || id <= 0 || equippingId.value != null) return;
    equippingId.value = id;
    try {
        const payload = await creatureKitRequest(
            'post',
            route('entities.npcs.equipPanoply', { npc: props.entityId, panoply: id }),
            {},
        );
        onKitChanged(payload);
        notificationStore.success(payload?.message || 'Ensemble équipé.', {
            duration: 2500,
        });
    } catch (error) {
        notificationStore.error(creatureKitErrorMessage(error), {
            duration: 5000,
        });
        warnDev('[NpcKitEditor] equipPanoply', error);
    } finally {
        equippingId.value = null;
    }
}
</script>

<template>
    <div class="npc-kit-editor space-y-5" data-cy="npc-kit-editor">
        <p class="text-sm text-base-content/70">
            Une <strong class="font-semibold text-base-content/85">panoplie</strong> est un ensemble
            d’équipements. L’associer pose et équipe ses pièces. Le paperdoll montre ce qui est
            porté ; l’inventaire à onglets garde tout ce qui est possédé. Déséquiper décoche sans
            retirer. Clic droit : équiper, consommer, voir la fiche ou jeter.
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
                :relations="livePanoplies"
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
                    <Tooltip content="Remplir l’équipement avec les pièces de cet ensemble" placement="top">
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
                    Inventaire
                </h3>
                <span class="text-[11px] text-base-content/50">1 objet / emplacement · 2 anneaux</span>
            </div>
            <CreatureKitPaperdoll
                :creature="paperdollCreature"
                :panoplies="livePanoplies"
                :breed="breed"
                entity-kind="npc"
                :entity-id="entityId"
                can-edit
                @kit-changed="onKitChanged"
            />
        </section>
    </div>
</template>
