<script setup>
/**
 * Fiche lecture d’un scénario (vue large).
 *
 * @description
 * Page Inertia utilisée par `entities.scenarios.show` (Agrandir, Ctrl+clic).
 *
 * @props {Object} scenario - Payload ScenarioResource
 */
import { computed } from "vue";
import { Head, router, usePage } from "@inertiajs/vue3";
import { usePageTitle } from "@/Composables/layout/usePageTitle";
import { Scenario } from "@/Models/Entity/Scenario";
import Container from "@/Pages/Atoms/data-display/Container.vue";
import EntityViewFullWrapper from "@/Pages/Molecules/entity/shared/EntityViewFullWrapper.vue";
import ScenarioViewFull from "@/Pages/Molecules/entity/scenario/ScenarioViewFull.vue";

const page = usePage();
const { setPageTitle } = usePageTitle();

const props = defineProps({
    scenario: {
        type: Object,
        required: true,
    },
});

const scenario = computed(() => {
    const raw = props.scenario || page.props.scenario || {};
    return raw instanceof Scenario ? raw : new Scenario(raw);
});

setPageTitle(`Scénario : ${scenario.value.name || "-"}`);

const goEdit = () => {
    if (!scenario.value.id) return;
    router.visit(route("entities.scenarios.edit", { scenario: scenario.value.id }));
};
</script>

<template>
    <Head :title="`Scénario : ${scenario?.name || '-'}`" />

    <Container class="space-y-6 pb-8">
        <EntityViewFullWrapper
            :show-back-button="true"
            back-route="entities.scenarios.index"
            :entity="scenario"
            show-edit
            @edit="goEdit"
        >
            <ScenarioViewFull
                :scenario="scenario"
                :show-actions="true"
            />
        </EntityViewFullWrapper>
    </Container>
</template>
