<script setup>
/**
 * Page d’édition d’un monstre — coquille + caracs / kit hors formulaire.
 *
 * @description
 * Page mince comme {@link Pages/entity/capability/Edit} : le corps vit dans
 * {@link MonsterEditFormContent} pour uniformiser les vues d’édition.
 *
 * @props {Object} monster - Données MonsterResource
 */
import { computed } from "vue";
import { Head, usePage } from "@inertiajs/vue3";
import { usePageTitle } from "@/Composables/layout/usePageTitle";
import { useEntityEditEmbed } from "@/Composables/entity/useEntityEditEmbed";
import { Monster } from "@/Models/Entity/Monster";
import MonsterEditFormContent from "@/Pages/Organismes/entity/MonsterEditFormContent.vue";
import Container from "@/Pages/Atoms/data-display/Container.vue";

const page = usePage();
const { setPageTitle } = usePageTitle();

const props = defineProps({
    monster: {
        type: Object,
        required: true,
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
    availableMonsterRaces: {
        type: Array,
        default: () => [],
    },
    /** True quand la page est chargée dans EntitySurfaceHost (modal). */
    embeddedInModal: {
        type: Boolean,
        default: false,
    },
});

const { isEmbeddedInModal, resolvedRedirectAfterUpdate } = useEntityEditEmbed(props);

const monster = computed(() => {
    const raw = props.monster || page.props.monster || {};
    return raw instanceof Monster ? raw : new Monster(raw);
});

const monsterName = computed(
    () => monster.value.creature?.name || monster.value._data?.creature?.name || "Monstre",
);

setPageTitle(`Modifier le monstre : ${monsterName.value}`);
</script>

<template>
    <Head :title="`Modifier le monstre : ${monsterName}`" />

    <Container class="space-y-6 pb-32 md:pb-36">
        <MonsterEditFormContent
            :monster="monster"
            :available-scenarios="availableScenarios"
            :available-campaigns="availableCampaigns"
            :available-spells="availableSpells"
            :available-capabilities="availableCapabilities"
            :available-aptitudes="availableAptitudes"
            :available-items="availableItems"
            :available-consumables="availableConsumables"
            :available-languages="availableLanguages"
            :available-creature-traits="availableCreatureTraits"
            :available-monster-races="availableMonsterRaces"
            :embedded-in-modal="isEmbeddedInModal"
            :redirect-after-update="resolvedRedirectAfterUpdate"
        />
    </Container>
</template>
