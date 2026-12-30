<script setup>
/**
 * Conversation de retours façon chat, partagée entre l’utilisateur et l’admin.
 *
 * @example
 * <FeedbackChat :thread="thread" post-url="/feedback/1/messages" viewer-role="user" />
 */
import { computed, nextTick, onMounted, ref, watch } from "vue";
import { router } from "@inertiajs/vue3";
import FeedbackChatBubble from "@/Pages/Molecules/feedback/FeedbackChatBubble.vue";
import FeedbackChatComposer from "@/Pages/Molecules/feedback/FeedbackChatComposer.vue";
import FeedbackStatusBadge from "@/Pages/Molecules/feedback/FeedbackStatusBadge.vue";
import FeedbackStatusPicker from "@/Pages/Molecules/feedback/FeedbackStatusPicker.vue";

const props = defineProps({
    thread: { type: Object, required: true },
    postUrl: { type: String, required: true },
    viewerRole: {
        type: String,
        default: "user",
        validator: (value) => ["user", "staff"].includes(value),
    },
    statusUrl: { type: String, default: "" },
});

const threadRef = ref(null);

const isStaff = computed(() => props.viewerRole === "staff");
const notifyEmail = computed(() => (
    isStaff.value ? Boolean(props.thread.staff_notify_email) : Boolean(props.thread.user_notify_email)
));
const showIdentity = computed(() => (
    props.thread.last_show_identity === null || props.thread.last_show_identity === undefined
        ? null
        : Boolean(props.thread.last_show_identity)
));
const lockedHint = computed(() => {
    if (props.thread.status === "archived") {
        return "Cette conversation est archivée.";
    }
    if (!isStaff.value && props.thread.status === "closed") {
        return "Cette conversation est fermée.";
    }
    return "Cette conversation n’accepte plus de message.";
});

function isOwnMessage(message) {
    if (isStaff.value) {
        return message.author_role === "staff";
    }
    return message.author_role === "user";
}

function scrollToBottom() {
    nextTick(() => {
        if (threadRef.value) {
            threadRef.value.scrollTop = threadRef.value.scrollHeight;
        }
    });
}

function updateStatus(status) {
    if (!props.statusUrl) return;
    router.patch(props.statusUrl, { status }, { preserveScroll: true });
}

onMounted(scrollToBottom);
watch(() => props.thread.messages?.length, scrollToBottom);
</script>

<template>
    <section class="flex min-h-[70vh] flex-col overflow-hidden rounded-2xl border border-base-content/10 bg-base-100/40">
        <header class="flex flex-wrap items-start justify-between gap-3 border-b border-base-content/10 px-4 py-3">
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold">{{ thread.subject_preview }}</p>
                <p v-if="isStaff" class="text-xs text-base-content/60">
                    {{ thread.user?.name || "Utilisateur supprimé" }}
                    <span v-if="thread.user?.email"> · {{ thread.user.email }}</span>
                </p>
                <a
                    v-if="thread.source_url"
                    :href="thread.source_url"
                    class="text-xs text-base-content/55 hover:underline"
                >
                    Page signalée
                </a>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="badge badge-soft badge-primary">{{ thread.type }}</span>
                <FeedbackStatusPicker
                    v-if="thread.can_update_status"
                    :status="thread.status"
                    @change="updateStatus"
                />
                <FeedbackStatusBadge v-else :status="thread.status" :for-user="!isStaff" />
            </div>
        </header>

        <div ref="threadRef" class="flex min-h-0 flex-1 flex-col gap-2 overflow-y-auto px-3 py-4">
            <FeedbackChatBubble
                v-for="message in thread.messages"
                :key="message.id"
                :message="message"
                :own="isOwnMessage(message)"
            />
        </div>

        <div class="border-t border-base-content/10 p-3">
            <FeedbackChatComposer
                :post-url="postUrl"
                :notify-email="notifyEmail"
                :show-identity="showIdentity"
                :disabled="!thread.can_reply"
                :locked-hint="lockedHint"
                :attachment-accept="thread.attachment_accept"
                :max-kb="thread.attachment_max_kb"
            />
        </div>
    </section>
</template>
