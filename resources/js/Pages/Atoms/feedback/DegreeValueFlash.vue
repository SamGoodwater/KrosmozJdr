<script setup>
/**
 * Halo bref sur une valeur de sort, puis fondu lent vers l’état normal.
 *
 * Ne s’allume que si le parent a appelé `provideDegreeFlash` et que `name` a changé.
 *
 * @example
 * <DegreeValueFlash name="pa"><ActionPointCost :value="pa" /></DegreeValueFlash>
 */
import { computed, inject } from 'vue';
import { DEGREE_FLASH_KEY } from '@/Composables/spell/degreeValueFlash';

const props = defineProps({
    /** Clé de l’instantané (`pa`, `po`, `area`, `effect:0`…). */
    name: {
        type: String,
        required: true,
    },
    /** true = bloc (colonne de fiche) ; false = puce inline. */
    block: {
        type: Boolean,
        default: false,
    },
});

const ctx = inject(DEGREE_FLASH_KEY, null);

const active = computed(() => Boolean(ctx?.names.value.has(props.name)));
const generation = computed(() => ctx?.generation.value ?? 0);
</script>

<template>
    <div
        class="degree-value-flash relative max-w-full"
        :class="block ? 'block min-w-0' : 'inline-flex align-middle'"
    >
        <span
            v-if="active"
            :key="generation"
            class="degree-value-flash__glow pointer-events-none absolute inset-0 rounded-md"
            aria-hidden="true"
        />
        <div class="relative min-w-0 max-w-full" :class="block ? 'block' : 'inline-flex max-w-full'">
            <slot />
        </div>
    </div>
</template>

<style>
@keyframes degree-value-flash {
    0% {
        background-color: color-mix(in srgb, var(--color-primary) 55%, transparent);
        box-shadow: 0 0 0 1px color-mix(in srgb, var(--color-primary) 40%, transparent);
    }
    14% {
        background-color: color-mix(in srgb, var(--color-primary) 46%, transparent);
    }
    100% {
        background-color: transparent;
        box-shadow: none;
    }
}

.degree-value-flash__glow {
    animation: degree-value-flash 1.6s cubic-bezier(0.05, 0.45, 0.2, 1) both;
}

@media (prefers-reduced-motion: reduce) {
    .degree-value-flash__glow {
        animation: none;
        background-color: color-mix(in srgb, var(--color-primary) 22%, transparent);
    }
}
</style>
