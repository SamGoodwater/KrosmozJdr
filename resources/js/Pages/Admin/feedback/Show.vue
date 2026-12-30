<script setup>
/**
 * Conversation d’un retour côté staff, présentée comme un chat.
 */
import { computed } from "vue";
import { Head } from "@inertiajs/vue3";
import AdminArea from "@/Pages/Layouts/AdminArea.vue";
import PageHeader from "@/Pages/Molecules/layout/PageHeader.vue";
import FeedbackChat from "@/Pages/Organismes/feedback/FeedbackChat.vue";

defineOptions({ layout: AdminArea });

const props = defineProps({
    thread: { type: Object, required: true },
});

const pageTitle = computed(() => props.thread.subject_preview || "Retour utilisateur");
</script>

<template>
    <Head :title="pageTitle" />

    <PageHeader :title="pageTitle" back-route="admin.feedback.index" back-href="/admin/feedback">
        <template #subtitle>
            {{ thread.user?.name || "Utilisateur supprimé" }} · {{ thread.user?.email }}
        </template>
    </PageHeader>

    <section class="mx-auto flex w-full max-w-5xl flex-col gap-4 p-4">
        <FeedbackChat
            :thread="thread"
            :post-url="`/admin/feedback/${encodeURIComponent(thread.id)}/reply`"
            :status-url="`/admin/feedback/${encodeURIComponent(thread.id)}/status`"
            viewer-role="staff"
        />
    </section>
</template>
