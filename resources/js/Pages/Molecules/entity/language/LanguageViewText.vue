<script setup>
/**
 * LanguageViewText — Vue texte pour une langue (lien d’édition / picker).
 */
import LanguageChip from "@/Pages/Molecules/entity/language/LanguageChip.vue";

defineProps({
    language: { type: Object, required: true },
});
</script>

<template>
    <LanguageChip :language="language" />
</template>
