<script setup>
/**
 * Alias historique → {@link CreatureItemsList} (listes créature partagées monstre/PNJ).
 */
import CreatureItemsList from '@/Pages/Molecules/entity/shared/CreatureItemsList.vue';

defineOptions({ inheritAttrs: false });
</script>

<template>
    <CreatureItemsList v-bind="$attrs">
        <template v-for="(_, name) in $slots" #[name]="slotData">
            <slot :name="name" v-bind="slotData || {}" />
        </template>
    </CreatureItemsList>
</template>
