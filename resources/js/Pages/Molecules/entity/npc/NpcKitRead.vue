<script setup>
/**
 * Lecture du kit PNJ : inventaire (paperdoll + grille à onglets).
 * En Full, le paperdoll montre les pièces portées et l’inventaire possédé.
 */
import { computed } from 'vue';
import CreatureItemsList from '@/Pages/Molecules/entity/shared/CreatureItemsList.vue';
import CreatureKitList from '@/Pages/Molecules/entity/shared/CreatureKitList.vue';
import CreatureKitPaperdoll from '@/Pages/Molecules/entity/shared/CreatureKitPaperdoll.vue';
import PanoplyViewText from '@/Pages/Molecules/entity/panoply/PanoplyViewText.vue';
import { Panoply } from '@/Models/Entity/Panoply';

const props = defineProps({
    creature: { type: Object, default: null },
    panoplies: { type: Array, default: () => [] },
    tableMeta: { type: Object, default: () => ({}) },
    characteristicRuntime: { type: Object, default: null },
    /** Affiche les titres de sous-sections (Full) ; Minimal peut les masquer. */
    showSubheadings: { type: Boolean, default: true },
    sectionClass: { type: String, default: '' },
    paperdoll: { type: Boolean, default: false },
    canEdit: { type: Boolean, default: false },
    entityId: { type: Number, default: 0 },
    breed: { type: Object, default: null },
    levelEffective: { type: [Number, String], default: null },
});

const emit = defineEmits(["kit-changed"]);

const linkedPanoplies = computed(() => {
    const raw = Array.isArray(props.panoplies) ? props.panoplies : [];
    return raw.map((row) => (row instanceof Panoply ? row : new Panoply(row)));
});

const hasPanoplies = computed(() => linkedPanoplies.value.length > 0);

const hasItems = computed(() => {
    const raw = props.creature?.items ?? props.creature?._data?.items;
    return Array.isArray(raw) && raw.length > 0;
});

const hasConsumables = computed(() => {
    const raw = props.creature?.consumables ?? props.creature?._data?.consumables;
    return Array.isArray(raw) && raw.length > 0;
});

const hasResources = computed(() => {
    const raw = props.creature?.resources ?? props.creature?._data?.resources;
    return Array.isArray(raw) && raw.length > 0;
});

const hasAny = computed(
    () =>
        props.paperdoll
        || hasPanoplies.value
        || hasItems.value
        || hasConsumables.value
        || hasResources.value,
);
</script>

<template>
    <div
        v-if="hasAny"
        class="npc-kit-read space-y-3"
        :class="sectionClass"
        role="region"
        aria-label="Inventaire"
    >
        <CreatureKitPaperdoll
            v-if="paperdoll && creature && entityId"
            :creature="creature"
            :panoplies="panoplies"
            :breed="breed"
            entity-kind="npc"
            :entity-id="entityId"
            :can-edit="canEdit"
            :table-meta="tableMeta"
            :characteristic-runtime="characteristicRuntime"
            :level-effective="levelEffective"
            @kit-changed="emit('kit-changed', $event)"
        />

        <template v-else>
            <div v-if="hasPanoplies" class="space-y-1.5">
                <p
                    v-if="showSubheadings"
                    class="text-[10px] font-semibold uppercase tracking-wide text-primary-300/90"
                >
                    Panoplies
                </p>
                <ul class="m-0 flex list-none flex-wrap gap-1.5 p-0">
                    <li v-for="panoply in linkedPanoplies" :key="panoply.id">
                        <PanoplyViewText :panoply="panoply" />
                    </li>
                </ul>
            </div>

            <CreatureItemsList
                v-if="creature && hasItems"
                :creature="creature"
                :table-meta="tableMeta"
                :characteristic-runtime="characteristicRuntime"
                equipped-only
                :section-class="
                    hasPanoplies
                        ? 'border-t border-base-300/80 pt-2'
                        : ''
                "
            />
        </template>

        <CreatureKitList
            v-if="!paperdoll && creature && hasConsumables"
            :creature="creature"
            kind="consumables"
            :table-meta="tableMeta"
            :characteristic-runtime="characteristicRuntime"
            :section-class="
                paperdoll || hasPanoplies || hasItems
                    ? 'border-t border-base-300/80 pt-2'
                    : ''
            "
        />
    </div>
</template>
