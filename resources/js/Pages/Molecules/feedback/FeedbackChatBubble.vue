<script setup>
/**
 * Bulle d’un message de retour : identité optionnelle, texte, pièce jointe.
 *
 * @example
 * <FeedbackChatBubble :message="message" :own="true" />
 */
import { computed } from "vue";
import { resolveFeedbackAttachmentKind } from "@/Utils/feedback/feedbackAttachment";

const props = defineProps({
    message: { type: Object, required: true },
    own: { type: Boolean, default: false },
});

const kind = computed(() => resolveFeedbackAttachmentKind(props.message.attachment_kind, props.message.attachment_name));
const timeLabel = computed(() => {
    if (!props.message.created_at) return "";
    return new Date(props.message.created_at).toLocaleString("fr-FR");
});
const initial = computed(() => (props.message.author_name || "?").slice(0, 1).toUpperCase());
</script>

<template>
    <div class="chat" :class="own ? 'chat-end' : 'chat-start'">
        <div class="chat-image avatar">
            <div class="w-9 rounded-full">
                <img
                    v-if="message.show_identity && message.author_avatar"
                    :src="message.author_avatar"
                    :alt="message.author_name"
                >
                <div
                    v-else
                    class="flex size-9 items-center justify-center bg-base-300 text-xs"
                >
                    {{ message.show_identity ? initial : "?" }}
                </div>
            </div>
        </div>
        <div class="chat-header text-xs opacity-70">
            {{ message.author_name }}
            <time class="ml-1">{{ timeLabel }}</time>
        </div>
        <div
            class="chat-bubble text-sm"
            :class="own ? 'chat-bubble-primary' : 'bg-base-200 text-base-content'"
        >
            <p class="whitespace-pre-wrap">{{ message.body }}</p>

            <div v-if="message.attachment_url" class="mt-3 space-y-2">
                <div
                    v-if="message.attachment_warning === 'executable'"
                    class="rounded-box border-2 border-error bg-error/20 p-3 text-error-content"
                    role="alert"
                >
                    <p class="text-sm font-bold uppercase tracking-wide">Attention — fichier exécutable ou script</p>
                    <p class="mt-1 text-xs">
                        Ce fichier peut s’exécuter sur Windows, macOS ou Linux. Ne l’ouvre que si tu fais confiance à la source, et seulement dans un environnement isolé.
                    </p>
                </div>
                <div
                    v-else-if="message.attachment_warning === 'archive'"
                    class="rounded-box border border-warning/50 bg-warning/15 p-3"
                    role="status"
                >
                    <p class="text-sm font-semibold">Archive jointe</p>
                    <p class="mt-1 text-xs">
                        Le contenu n’est pas analysé automatiquement. Vérifie chaque fichier avant de l’ouvrir.
                    </p>
                </div>

                <img
                    v-if="kind === 'image'"
                    :src="message.attachment_url"
                    :alt="message.attachment_name || 'Image jointe'"
                    class="max-h-72 max-w-full rounded-lg"
                >
                <video
                    v-else-if="kind === 'video'"
                    :src="message.attachment_url"
                    class="max-h-72 max-w-full rounded-lg"
                    controls
                    preload="metadata"
                />
                <iframe
                    v-else-if="kind === 'pdf'"
                    :src="message.attachment_url"
                    :title="message.attachment_name || 'PDF joint'"
                    class="h-72 w-full rounded-lg bg-base-100"
                />
                <a
                    :href="message.attachment_url"
                    class="inline-flex items-center gap-2 text-xs underline"
                    :download="kind === 'image' || kind === 'video' || kind === 'pdf' ? undefined : (message.attachment_name || true)"
                >
                    {{ kind === 'image' || kind === 'video' || kind === 'pdf' ? 'Ouvrir' : 'Télécharger' }}
                    {{ message.attachment_name || 'la pièce jointe' }}
                </a>
            </div>
        </div>
    </div>
</template>
