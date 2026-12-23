<script setup>
/**
 * Fiche lecture d’un monstre, vue large.
 * Modifier reste sur cette page : les champs d’identité deviennent des saisies.
 */
import { computed, ref } from "vue";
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

/**
 * @param {string} url
 * @returns {boolean}
 */
function wantsSheetEdit(url) {
    try {
        return new URL(url, "http://local").searchParams.get("modifier") === "1";
    } catch {
        return false;
    }
}

const sheetEditing = ref(wantsSheetEdit(page.url));

/**
 * Retire `?modifier=1` pour qu’un rechargement ne rouvre pas la saisie.
 */
function clearModifierQuery() {
    if (typeof window === "undefined") {
        return;
    }
    const url = new URL(window.location.href);
    if (!url.searchParams.has("modifier")) {
        return;
    }
    url.searchParams.delete("modifier");
    window.history.replaceState(window.history.state, "", `${url.pathname}${url.search}${url.hash}`);
}

const goEdit = () => {
    sheetEditing.value = true;
};

const onSheetSaved = () => {
    sheetEditing.value = false;
    clearModifierQuery();
    router.reload({ only: ["monster", "characteristicRuntime"] });
};

const onSheetCancel = () => {
    sheetEditing.value = false;
    clearModifierQuery();
};

const onSheetDeleted = () => {
    router.visit(route("entities.monsters.index"));
};
</script>

<template>
    <Head :title="`Monstre : ${creatureName}`" />

    <Container class="space-y-6 pb-8">
        <EntityViewFullWrapper
            :show-back-button="true"
            back-route="entities.monsters.index"
            :entity="monster"
            :show-edit="!sheetEditing"
            show-history
            @edit="goEdit"
        >
            <div class="space-y-6">
                <MonsterViewFull
                    :monster="monster"
                    :show-actions="true"
                    :characteristic-runtime="characteristicRuntime"
                    :sheet-editing="sheetEditing"
                    @sheet-edit="goEdit"
                    @sheet-saved="onSheetSaved"
                    @sheet-cancel="onSheetCancel"
                    @sheet-deleted="onSheetDeleted"
                />
            </div>
        </EntityViewFullWrapper>
    </Container>
</template>
