<script setup>
/**
 * Fiche lecture d’un monstre, vue large.
 */
import { computed } from "vue";
import { Head, router, usePage } from "@inertiajs/vue3";
import { usePageTitle } from "@/Composables/layout/usePageTitle";
import { Monster } from "@/Models/Entity/Monster";
import Container from "@/Pages/Atoms/data-display/Container.vue";
import EntityViewFullWrapper from "@/Pages/Molecules/entity/shared/EntityViewFullWrapper.vue";
import MonsterViewFull from "@/Pages/Molecules/entity/monster/MonsterViewFull.vue";

const page = usePage();
const { setPageTitle } = usePageTitle();

const props = defineProps({
    monster: {
        type: Object,
        required: true,
    },
});

const monster = computed(() => {
    const raw = props.monster || page.props.monster || {};
    return raw instanceof Monster ? raw : new Monster(raw);
});

const characteristicRuntime = computed(() => page.props.characteristicRuntime ?? null);

const creatureName = computed(() => monster.value?.creature?.name || monster.value?.creatureName || "Monstre");

setPageTitle(`Monstre : ${creatureName.value}`);

const goEdit = () => {
    const id = monster.value?.id;
    if (!id) return;
    router.visit(route("entities.monsters.edit", { monster: id }));
};
</script>

<template>
    <Head :title="`Monstre : ${creatureName}`" />

    <Container class="space-y-6 pb-8">
        <EntityViewFullWrapper
            :show-back-button="true"
            back-route="entities.monsters.index"
            :entity="monster"
            show-edit
            show-history
            @edit="goEdit"
        >
            <div class="space-y-6">
                <MonsterViewFull
                    :monster="monster"
                    :show-actions="true"
                    :characteristic-runtime="characteristicRuntime"
                />
            </div>
        </EntityViewFullWrapper>
    </Container>
</template>
