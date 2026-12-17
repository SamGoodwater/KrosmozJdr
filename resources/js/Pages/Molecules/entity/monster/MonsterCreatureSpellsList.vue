<script setup>
/**
 * Alias historique → {@link CreatureSpellsList} (listes créature partagées monstre/PNJ).
 */
import CreatureSpellsList from '@/Pages/Molecules/entity/shared/CreatureSpellsList.vue';

defineOptions({ inheritAttrs: false });
</script>

<template>
    <CreatureSpellsList v-bind="$attrs">
        <template v-for="(_, name) in $slots" #[name]="slotData">
            <slot :name="name" v-bind="slotData || {}" />
        </template>
    </CreatureSpellsList>
</template>
