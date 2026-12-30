<script setup>
/**
 * Pastille de statut d’un retour : rond coloré + libellé.
 *
 * @example
 * <FeedbackStatusBadge status="open" />
 */
import { computed } from "vue";
import { feedbackStatusDotClass, feedbackStatusLabel } from "@/Utils/feedback/feedbackStatus";

const props = defineProps({
    status: { type: String, default: "open" },
    forUser: { type: Boolean, default: false },
});

const label = computed(() => feedbackStatusLabel(props.status, props.forUser));
const dotClass = computed(() => feedbackStatusDotClass(props.status));
</script>

<template>
    <span class="inline-flex items-center gap-1.5 text-xs text-base-content/80">
        <span class="h-2.5 w-2.5 rounded-full ring-1 ring-base-300" :class="dotClass" aria-hidden="true" />
        <span>{{ label }}</span>
    </span>
</template>
