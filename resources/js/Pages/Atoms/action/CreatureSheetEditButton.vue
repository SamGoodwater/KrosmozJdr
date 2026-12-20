<script setup>
/**
 * Petit bouton d’édition d’une caractéristique sur la fiche Full.
 *
 * @description
 * Le crayon reste discret. Au survol, seule son opacité remonte.
 * Sur un écran tactile, il reste pleinement visible.
 *
 * @example
 * <CreatureSheetEditButton label="Modifier la Force" @edit="open" />
 */
import Icon from "@/Pages/Atoms/data-display/Icon.vue";

defineProps({
    label: { type: String, default: "Modifier" },
});

const emit = defineEmits(["edit"]);
</script>

<template>
    <button
        type="button"
        class="creature-sheet-edit inline-flex size-6 shrink-0 items-center justify-center bg-transparent opacity-60 hover:bg-transparent hover:opacity-100 focus-visible:bg-transparent focus-visible:opacity-100"
        :aria-label="label"
        :title="label"
        @click.stop.prevent="emit('edit')"
    >
        <Icon source="fa-solid fa-pen" size="xs" aria-hidden="true" />
    </button>
</template>

<style scoped>
@media (hover: none) {
    .creature-sheet-edit {
        opacity: 1;
    }
}
</style>
