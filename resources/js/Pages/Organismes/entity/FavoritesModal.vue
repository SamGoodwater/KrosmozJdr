<script setup>
/**
 * FavoritesModal — Modal global des favoris (ouvert depuis le header).
 * Alt+Shift+F ouvre ou ferme la fenêtre, y compris sur portable.
 */
import { onMounted, onUnmounted } from "vue";
import { storeToRefs } from "pinia";
import Modal from "@/Pages/Molecules/action/Modal.vue";
import FavoritesPanel from "@/Pages/Organismes/entity/FavoritesPanel.vue";
import { useFavoritesUiStore } from "@/Composables/store/useFavoritesUiStore";
import { matchesFavoritesShortcut } from "@/Composables/layout/favoritesShortcut";

const store = useFavoritesUiStore();
const { isOpen } = storeToRefs(store);

function onFavoritesShortcut(event) {
    if (!matchesFavoritesShortcut(event)) {
        return;
    }
    event.preventDefault();
    store.toggle();
}

onMounted(() => {
    window.addEventListener("keydown", onFavoritesShortcut);
});

onUnmounted(() => {
    window.removeEventListener("keydown", onFavoritesShortcut);
});
</script>

<template>
    <Modal
        :open="isOpen"
        size="lg"
        variant="glass"
        color="primary"
        placement="middle-center"
        :close-on-esc="true"
        :close-on-outside-click="true"
        :draggable="true"
        data-cy="favorites-modal"
        @close="store.close()"
    >
        <FavoritesPanel surface="modal" @close="store.close()" />
    </Modal>
</template>
