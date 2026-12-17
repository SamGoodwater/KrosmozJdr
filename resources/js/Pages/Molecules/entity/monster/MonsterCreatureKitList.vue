<script setup>
/**
 * Alias historique → {@link CreatureKitList} (listes créature partagées monstre/PNJ).
 */
import CreatureKitList from '@/Pages/Molecules/entity/shared/CreatureKitList.vue';

defineOptions({ inheritAttrs: false });
</script>

<template>
    <CreatureKitList v-bind="$attrs">
        <template v-for="(_, name) in $slots" #[name]="slotData">
            <slot :name="name" v-bind="slotData || {}" />
        </template>
    </CreatureKitList>
</template>
