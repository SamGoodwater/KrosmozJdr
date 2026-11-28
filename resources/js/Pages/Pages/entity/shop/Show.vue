<script setup>
/**
 * Fiche lecture d’une boutique (vue large).
 *
 * @description
 * Page Inertia utilisée par `entities.shops.show` (Agrandir, Ctrl+clic).
 *
 * @props {Object} shop - Payload ShopResource
 */
import { computed } from "vue";
import { Head, usePage } from "@inertiajs/vue3";
import { usePageTitle } from "@/Composables/layout/usePageTitle";
import { Shop } from "@/Models/Entity/Shop";
import Container from "@/Pages/Atoms/data-display/Container.vue";
import EntityViewFullWrapper from "@/Pages/Molecules/entity/shared/EntityViewFullWrapper.vue";
import ShopViewFull from "@/Pages/Molecules/entity/shop/ShopViewFull.vue";

const page = usePage();
const { setPageTitle } = usePageTitle();

const props = defineProps({
    shop: {
        type: Object,
        required: true,
    },
});

const shop = computed(() => {
    const raw = props.shop || page.props.shop || {};
    return raw instanceof Shop ? raw : new Shop(raw);
});

setPageTitle(`Boutique : ${shop.value.name || "-"}`);
</script>

<template>
    <Head :title="`Boutique : ${shop?.name || '-'}`" />

    <Container class="space-y-6 pb-8">
        <EntityViewFullWrapper :show-back-button="true" back-route="entities.shops.index">
            <ShopViewFull
                :shop="shop"
                :show-actions="true"
            />
        </EntityViewFullWrapper>
    </Container>
</template>
