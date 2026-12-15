<script setup>
/**
 * Montant kamas avec icône officielle (évite le suffixe « k » ambigu).
 *
 * @example
 * <KamasAmount :value="1200" />
 */
import { computed } from 'vue';

const props = defineProps({
    value: { type: [Number, String, null], default: null },
    /** Affiche « — » si null / non numérique. */
    emptyLabel: { type: String, default: '—' },
    size: {
        type: String,
        default: 'sm',
        validator: (v) => ['xs', 'sm', 'md'].includes(v),
    },
    class: { type: String, default: '' },
});

const numeric = computed(() => {
    if (props.value === null || props.value === undefined || props.value === '') {
        return null;
    }
    const n = Number(props.value);
    return Number.isFinite(n) ? Math.max(0, Math.round(n)) : null;
});

const label = computed(() => {
    if (numeric.value === null) return props.emptyLabel;
    return numeric.value.toLocaleString('fr-FR');
});

const ariaLabel = computed(() => {
    if (numeric.value === null) return 'Prix inconnu';
    return `${label.value} kamas`;
});

const iconClass = computed(() => {
    if (props.size === 'xs') return 'h-3.5 w-3.5';
    if (props.size === 'md') return 'h-5 w-5';
    return 'h-4 w-4';
});

const textClass = computed(() => {
    if (props.size === 'xs') return 'text-xs';
    if (props.size === 'md') return 'text-base font-semibold';
    return 'text-sm';
});
</script>

<template>
    <span
        class="inline-flex items-center gap-1 tabular-nums text-base-content"
        :class="[textClass, props.class]"
        :aria-label="ariaLabel"
    >
        <span>{{ label }}</span>
        <img
            v-if="numeric !== null"
            src="/storage/images/icons/characteristics/kamas.webp"
            alt=""
            aria-hidden="true"
            class="inline-block shrink-0 object-contain"
            :class="iconClass"
        />
    </span>
</template>
