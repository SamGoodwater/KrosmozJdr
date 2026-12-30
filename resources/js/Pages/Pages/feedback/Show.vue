<script setup>
/**
 * Conversation d’un retour côté utilisateur, présentée comme un chat.
 */
import { Head } from "@inertiajs/vue3";
import PageHeader from "@/Pages/Molecules/layout/PageHeader.vue";
import FeedbackChat from "@/Pages/Organismes/feedback/FeedbackChat.vue";

const props = defineProps({
    thread: { type: Object, required: true },
});
</script>

<template>
    <Head :title="thread.subject_preview || 'Retour utilisateur'" />
    <section class="mx-auto flex w-full max-w-4xl flex-col gap-4 p-4">
        <PageHeader :title="thread.subject_preview || 'Retour utilisateur'" back-href="/feedback" />
        <FeedbackChat
            :thread="thread"
            :post-url="`/feedback/${encodeURIComponent(thread.id)}/messages`"
            viewer-role="user"
        />
    </section>
</template>
