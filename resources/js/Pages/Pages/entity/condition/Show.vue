<script setup>
/**
 * Fiche lecture d'un état (Condition).
 *
 * @description
 * Page Inertia utilisée par `entities.conditions.show` pour l'ouverture en page complète.
 *
 * @example
 * <ConditionViewFull :condition="condition" />
 */
import { computed } from "vue";
import { Head, router, usePage } from "@inertiajs/vue3";
import { usePageTitle } from "@/Composables/layout/usePageTitle";
import { Condition } from "@/Models/Entity/Condition";
import Container from "@/Pages/Atoms/data-display/Container.vue";
import EntityViewFullWrapper from "@/Pages/Molecules/entity/shared/EntityViewFullWrapper.vue";
import ConditionViewFull from "@/Pages/Molecules/entity/condition/ConditionViewFull.vue";

const page = usePage();
const { setPageTitle } = usePageTitle();

const props = defineProps({
    condition: {
        type: Object,
        required: true,
    },
});

const condition = computed(() => {
    const raw = props.condition || page.props.condition || {};
    return raw instanceof Condition ? raw : new Condition(raw);
});

setPageTitle(`État : ${condition.value.name || "-"}`);

const goEdit = () => {
    if (!condition.value.id) return;
    router.visit(route("entities.conditions.edit", { condition: condition.value.id }));
};
</script>

<template>
    <Head :title="`État : ${condition?.name || '-'}`" />

    <Container class="space-y-6 pb-8">
        <EntityViewFullWrapper
            :show-back-button="true"
            back-route="entities.conditions.index"
            :entity="condition"
            show-edit
            @edit="goEdit"
        >
            <ConditionViewFull
                :condition="condition"
                :show-actions="true"
            />
        </EntityViewFullWrapper>
    </Container>
</template>
