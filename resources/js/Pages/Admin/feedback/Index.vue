<script setup>
/**
 * Inbox admin des retours, présentée comme une liste de conversations.
 */
import { Head, Link, router } from "@inertiajs/vue3";
import AdminArea from "@/Pages/Layouts/AdminArea.vue";
import PageHeader from "@/Pages/Molecules/layout/PageHeader.vue";
import FeedbackStatusBadge from "@/Pages/Molecules/feedback/FeedbackStatusBadge.vue";
import { FEEDBACK_STATUS_OPTIONS, feedbackStatusChipClass } from "@/Utils/feedback/feedbackStatus";

defineOptions({ layout: AdminArea });

const props = defineProps({
    threads: { type: Object, required: true },
    filters: { type: Object, default: () => ({ status: "" }) },
});

function filterStatus(status) {
    router.get("/admin/feedback", status ? { status } : {}, { preserveState: true, replace: true });
}
</script>

<template>
    <Head title="Retours utilisateurs" />

    <PageHeader title="Retours utilisateurs" subtitle="Conversations avec les utilisateurs." />

    <section class="mx-auto flex w-full max-w-6xl flex-col gap-4 p-4">
        <div class="flex flex-wrap gap-2" role="group" aria-label="Filtrer par statut">
            <button
                type="button"
                class="rounded-full px-3 py-1 text-xs"
                :class="feedbackStatusChipClass('', !filters.status)"
                @click="filterStatus('')"
            >
                Actifs
            </button>
            <button
                v-for="option in FEEDBACK_STATUS_OPTIONS"
                :key="option.value"
                type="button"
                class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs"
                :class="feedbackStatusChipClass(option.value, filters.status === option.value)"
                @click="filterStatus(option.value)"
            >
                <span class="h-2 w-2 rounded-full ring-1 ring-base-300" :class="option.dotClass" aria-hidden="true" />
                {{ option.label }}
            </button>
        </div>

        <div v-if="threads.data.length === 0" class="rounded-box border border-base-300 bg-base-100/70 p-6 text-center text-base-content/70">
            Aucun retour dans cette vue.
        </div>

        <div v-else class="overflow-hidden rounded-2xl border border-base-content/10 bg-base-100/50">
            <Link
                v-for="thread in threads.data"
                :key="thread.id"
                :href="thread.url"
                class="flex items-start gap-3 border-b border-base-content/10 px-4 py-3 transition last:border-b-0 hover:bg-base-200/50"
            >
                <div class="avatar mt-0.5">
                    <div class="w-10 rounded-full">
                        <img
                            v-if="thread.user?.avatar"
                            :src="thread.user.avatar"
                            :alt="thread.user?.name || 'Utilisateur'"
                        >
                        <div v-else class="flex size-10 items-center justify-center bg-base-300 text-xs">?</div>
                    </div>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-semibold">{{ thread.user?.name || "Utilisateur supprimé" }}</span>
                        <span class="badge badge-soft badge-primary badge-sm">{{ thread.type }}</span>
                        <span v-if="thread.staff_unread_count > 0" class="badge badge-sm badge-warning">
                            {{ thread.staff_unread_count }}
                        </span>
                    </div>
                    <p class="truncate text-sm">{{ thread.subject_preview }}</p>
                    <p class="mt-1 text-xs text-base-content/60">
                        {{ thread.user?.email }}
                        ·
                        {{ thread.last_message_at ? new Date(thread.last_message_at).toLocaleString("fr-FR") : "n/a" }}
                    </p>
                </div>
                <FeedbackStatusBadge :status="thread.status" />
            </Link>
        </div>
    </section>
</template>
