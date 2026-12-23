<script setup>
/**
 * Fiche lecture d’un PNJ, vue large.
 * Modifier reste sur cette page : les champs d’identité deviennent des saisies.
 */
import { computed, ref } from "vue";
import { Head, router, usePage } from "@inertiajs/vue3";
import { usePageTitle } from "@/Composables/layout/usePageTitle";
import { Npc } from "@/Models/Entity/Npc";
import Container from "@/Pages/Atoms/data-display/Container.vue";
import EntityViewFullWrapper from "@/Pages/Molecules/entity/shared/EntityViewFullWrapper.vue";
import NpcViewFull from "@/Pages/Molecules/entity/npc/NpcViewFull.vue";

const page = usePage();
const { setPageTitle } = usePageTitle();

const props = defineProps({
    npc: {
        type: Object,
        required: true,
    },
});

const npc = computed(() => {
    const raw = props.npc || page.props.npc || {};
    return raw instanceof Npc ? raw : new Npc(raw);
});

const characteristicRuntime = computed(() => page.props.characteristicRuntime ?? null);

const creatureName = computed(() => npc.value?.creature?.name || npc.value?.name || "PNJ");

setPageTitle(`PNJ : ${creatureName.value}`);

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
    router.reload({ only: ["npc", "characteristicRuntime"] });
};

const onSheetCancel = () => {
    sheetEditing.value = false;
    clearModifierQuery();
};

const onSheetDeleted = () => {
    router.visit(route("entities.npcs.index"));
};
</script>

<template>
    <Head :title="`PNJ : ${creatureName}`" />

    <Container class="space-y-6 pb-8">
        <EntityViewFullWrapper
            :show-back-button="true"
            back-route="entities.npcs.index"
            :entity="npc"
            :show-edit="!sheetEditing"
            show-history
            @edit="goEdit"
        >
            <div class="space-y-6">
                <NpcViewFull
                    :npc="npc"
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
