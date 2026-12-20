<script setup>
/**
 * Fiche lecture d’une campagne (vue large).
 *
 * @description
 * Page Inertia utilisée par `entities.campaigns.show` (Agrandir, Ctrl+clic).
 *
 * @props {Object} campaign - Payload CampaignResource
 */
import { computed } from "vue";
import { Head, router, usePage } from "@inertiajs/vue3";
import { usePageTitle } from "@/Composables/layout/usePageTitle";
import { Campaign } from "@/Models/Entity/Campaign";
import Container from "@/Pages/Atoms/data-display/Container.vue";
import EntityViewFullWrapper from "@/Pages/Molecules/entity/shared/EntityViewFullWrapper.vue";
import CampaignViewFull from "@/Pages/Molecules/entity/campaign/CampaignViewFull.vue";

const page = usePage();
const { setPageTitle } = usePageTitle();

const props = defineProps({
    campaign: {
        type: Object,
        required: true,
    },
});

const campaign = computed(() => {
    const raw = props.campaign || page.props.campaign || {};
    return raw instanceof Campaign ? raw : new Campaign(raw);
});

setPageTitle(`Campagne : ${campaign.value.name || "-"}`);

const goEdit = () => {
    if (!campaign.value.id) return;
    router.visit(route("entities.campaigns.edit", { campaign: campaign.value.id }));
};
</script>

<template>
    <Head :title="`Campagne : ${campaign?.name || '-'}`" />

    <Container class="space-y-6 pb-8">
        <EntityViewFullWrapper
            :show-back-button="true"
            back-route="entities.campaigns.index"
            :entity="campaign"
            show-edit
            @edit="goEdit"
        >
            <CampaignViewFull
                :campaign="campaign"
                :show-actions="true"
            />
        </EntityViewFullWrapper>
    </Container>
</template>
