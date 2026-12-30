<script setup>
/**
 * Liste des conversations de retours de l’utilisateur connecté.
 */
import { Head, Link } from "@inertiajs/vue3";
import PageHeader from "@/Pages/Molecules/layout/PageHeader.vue";
import FeedbackStatusBadge from "@/Pages/Molecules/feedback/FeedbackStatusBadge.vue";

defineProps({
    threads: { type: Object, required: true },
});
</script>

<template>
    <Head title="Mes retours" />
    <section class="mx-auto flex w-full max-w-5xl flex-col gap-4 p-4">
        <PageHeader
            title="Mes retours"
            subtitle="Conversations avec l’équipe, comme un chat."
        />

        <div v-if="threads.data.length === 0" class="rounded-box border border-base-300 bg-base-100/70 p-6 text-center text-base-content/70">
            Aucun retour pour le moment.
        </div>

        <div v-else class="overflow-hidden rounded-2xl border border-base-content/10 bg-base-100/50">
            <Link
                v-for="thread in threads.data"
                :key="thread.id"
                :href="thread.url"
                class="flex items-start gap-3 border-b border-base-content/10 px-4 py-3 transition last:border-b-0 hover:bg-base-200/50"
            >
                <div class="mt-1">
                    <FeedbackStatusBadge :status="thread.status" for-user />
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="badge badge-soft badge-primary badge-sm">{{ thread.type }}</span>
                        <span class="truncate font-semibold">{{ thread.subject_preview }}</span>
                        <span v-if="thread.user_unread_count > 0" class="badge badge-sm badge-warning">
                            {{ thread.user_unread_count }}
                        </span>
                    </div>
                    <p class="mt-1 text-xs text-base-content/60">
                        {{ thread.last_message_at ? new Date(thread.last_message_at).toLocaleString("fr-FR") : "n/a" }}
                    </p>
                </div>
            </Link>
        </div>
    </section>
</template>
