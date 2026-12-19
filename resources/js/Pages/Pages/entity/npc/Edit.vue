<script setup>
/**
 * Page d’édition d’un PNJ — coquille mince + corps dans NpcEditFormContent.
 *
 * @description
 * Même pattern que {@link Pages/entity/monster/Edit} : le corps vit dans
 * {@link NpcEditFormContent} pour uniformiser les vues d’édition.
 *
 * @props {Object} npc - Données NpcResource
 */
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import { usePageTitle } from '@/Composables/layout/usePageTitle';
import { useEntityEditEmbed } from '@/Composables/entity/useEntityEditEmbed';
import { Npc } from '@/Models/Entity/Npc';
import NpcEditFormContent from '@/Pages/Organismes/entity/NpcEditFormContent.vue';
import Container from '@/Pages/Atoms/data-display/Container.vue';

const page = usePage();
const { setPageTitle } = usePageTitle();

const props = defineProps({
    npc: {
        type: Object,
        required: true,
    },
    availablePanoplies: {
        type: Array,
        default: () => [],
    },
    availableScenarios: {
        type: Array,
        default: () => [],
    },
    availableCampaigns: {
        type: Array,
        default: () => [],
    },
    availableSpells: {
        type: Array,
        default: () => [],
    },
    availableCapabilities: {
        type: Array,
        default: () => [],
    },
    availableAptitudes: {
        type: Array,
        default: () => [],
    },
    availableItems: {
        type: Array,
        default: () => [],
    },
    availableConsumables: {
        type: Array,
        default: () => [],
    },
    availableLanguages: {
        type: Array,
        default: () => [],
    },
    availableCreatureTraits: {
        type: Array,
        default: () => [],
    },
    availableBreeds: {
        type: Array,
        default: () => [],
    },
    availableSpecializations: {
        type: Array,
        default: () => [],
    },
    careerProgression: {
        type: Object,
        default: null,
    },
    /** True quand la page est chargée dans EntitySurfaceHost (modal). */
    embeddedInModal: {
        type: Boolean,
        default: false,
    },
});

const { isEmbeddedInModal, resolvedRedirectAfterUpdate } = useEntityEditEmbed(props);

const npc = computed(() => {
    const raw = props.npc || page.props.npc || {};
    return raw instanceof Npc ? raw : new Npc(raw);
});

const npcName = computed(
    () => npc.value.creature?.name || npc.value.name || 'Nouveau PNJ',
);

setPageTitle(`Modifier le PNJ : ${npcName.value}`);
</script>

<template>
    <Head :title="`Modifier le PNJ : ${npcName}`" />

    <Container class="space-y-4 pb-32 md:pb-36">
        <NpcEditFormContent
            :npc="npc"
            :available-panoplies="availablePanoplies"
            :available-scenarios="availableScenarios"
            :available-campaigns="availableCampaigns"
            :available-spells="availableSpells"
            :available-capabilities="availableCapabilities"
            :available-aptitudes="availableAptitudes"
            :available-items="availableItems"
            :available-consumables="availableConsumables"
            :available-languages="availableLanguages"
            :available-creature-traits="availableCreatureTraits"
            :available-breeds="availableBreeds"
            :available-specializations="availableSpecializations"
            :career-progression="careerProgression"
            :embedded-in-modal="isEmbeddedInModal"
            :redirect-after-update="resolvedRedirectAfterUpdate"
        />
    </Container>
</template>
