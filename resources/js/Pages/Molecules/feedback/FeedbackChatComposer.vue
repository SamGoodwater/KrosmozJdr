<script setup>
/**
 * Saisie d’un message de retour : texte, fichier, identité, mail.
 *
 * @example
 * <FeedbackChatComposer :post-url="url" :notify-email="true" />
 */
import { computed, ref, watch } from "vue";
import { useForm, usePage } from "@inertiajs/vue3";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import {
    FEEDBACK_ATTACHMENT_ACCEPT,
    inspectFeedbackAttachment,
} from "@/Utils/feedback/feedbackAttachment";
import { readFeedbackPreferences, writeFeedbackPreferences } from "@/Utils/feedback/feedbackPreferences";

const props = defineProps({
    postUrl: { type: String, required: true },
    notifyEmail: { type: Boolean, default: false },
    showIdentity: { default: null },
    disabled: { type: Boolean, default: false },
    lockedHint: { type: String, default: "" },
    attachmentAccept: { type: String, default: FEEDBACK_ATTACHMENT_ACCEPT },
    maxKb: { type: Number, default: 10240 },
});

const page = usePage();
const fileInputRef = ref(null);
const localError = ref("");
const pendingWarning = ref(null);

const storedPreferences = readFeedbackPreferences();

const form = useForm({
    message: "",
    attachment: null,
    show_identity: props.showIdentity ?? storedPreferences.showIdentity,
    notify_email: props.showIdentity === null
        ? (props.notifyEmail || storedPreferences.notifyEmail)
        : props.notifyEmail,
});

watch(
    () => [props.showIdentity, props.notifyEmail],
    ([showIdentity, notifyEmail]) => {
        const stored = readFeedbackPreferences();
        form.show_identity = showIdentity ?? stored.showIdentity;
        form.notify_email = showIdentity === null
            ? (Boolean(notifyEmail) || stored.notifyEmail)
            : Boolean(notifyEmail);
    },
);

const authUser = computed(() => page.props.auth?.user ?? null);
const maxMo = computed(() => Math.ceil((props.maxKb || 10240) / 1024));

function onFileChange(event) {
    localError.value = "";
    pendingWarning.value = null;
    const file = event?.target?.files?.[0] ?? null;
    const inspection = inspectFeedbackAttachment(file);
    if (!inspection.ok) {
        localError.value = inspection.error;
        form.attachment = null;
        if (fileInputRef.value) fileInputRef.value.value = "";
        return;
    }
    if (file && file.size > props.maxKb * 1024) {
        localError.value = `La pièce jointe ne peut pas dépasser ${maxMo.value} Mo.`;
        form.attachment = null;
        if (fileInputRef.value) fileInputRef.value.value = "";
        return;
    }
    form.attachment = file;
    pendingWarning.value = inspection.warning;
}

function clearAttachment() {
    form.attachment = null;
    pendingWarning.value = null;
    localError.value = "";
    if (fileInputRef.value) fileInputRef.value.value = "";
}

function submit() {
    if (props.disabled || !form.message.trim()) return;
    form.post(props.postUrl, {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            writeFeedbackPreferences({
                showIdentity: form.show_identity,
                notifyEmail: form.notify_email,
            });
            form.reset("message", "attachment");
            clearAttachment();
        },
    });
}
</script>

<template>
    <div v-if="disabled" class="rounded-box border border-base-300 bg-base-100/70 p-4 text-sm text-base-content/70">
        {{ lockedHint || "Cette conversation n’accepte plus de message." }}
    </div>
    <form v-else class="rounded-box border border-base-300 bg-base-100/80 p-3" @submit.prevent="submit">
        <label class="sr-only" for="feedback-chat-message">Message</label>
        <textarea
            id="feedback-chat-message"
            v-model="form.message"
            class="textarea textarea-bordered min-h-20 w-full bg-base-100/80"
            maxlength="2000"
            required
            placeholder="Écris ton message…"
        />
        <div class="mt-2 flex flex-wrap items-center gap-3">
            <label class="label cursor-pointer justify-start gap-2 py-0">
                <input v-model="form.show_identity" type="checkbox" class="checkbox checkbox-primary checkbox-sm">
                <span class="label-text text-xs">Afficher mon pseudo et mon image</span>
            </label>
            <label class="label cursor-pointer justify-start gap-2 py-0">
                <input v-model="form.notify_email" type="checkbox" class="checkbox checkbox-primary checkbox-sm">
                <span class="label-text text-xs">Recevoir un mail s’il y a un nouveau message</span>
            </label>
        </div>
        <div class="mt-2 flex flex-col gap-2 sm:flex-row sm:items-center">
            <input
                ref="fileInputRef"
                type="file"
                class="file-input file-input-bordered file-input-sm w-full"
                :accept="attachmentAccept"
                @change="onFileChange"
            >
            <Btn type="submit" color="primary" :disabled="form.processing || !form.message.trim()">
                Envoyer
            </Btn>
        </div>
        <p v-if="form.attachment" class="mt-2 flex items-center justify-between gap-2 text-xs text-base-content/70">
            <span>{{ form.attachment.name }}</span>
            <button type="button" class="link link-hover text-error" @click="clearAttachment">Retirer</button>
        </p>
        <p class="mt-1 text-[0.7rem] text-base-content/55">
            Images, vidéos, PDF, documents, archives zip. Scripts web, Python, PHP et JavaScript refusés. Max {{ maxMo }} Mo.
        </p>
        <div
            v-if="pendingWarning === 'executable'"
            class="mt-2 rounded-box border-2 border-error bg-error/20 p-3"
            role="alert"
        >
            <p class="text-sm font-bold uppercase">Attention — fichier exécutable ou script</p>
            <p class="mt-1 text-xs">
                Tu t’apprêtes à envoyer un fichier qui peut s’exécuter sur Windows, macOS ou Linux. L’équipe devra le traiter avec prudence.
            </p>
        </div>
        <div
            v-else-if="pendingWarning === 'archive'"
            class="mt-2 rounded-box border border-warning/50 bg-warning/15 p-3 text-xs"
            role="status"
        >
            Archive acceptée. La personne qui analyse le retour devra vérifier le contenu.
        </div>
        <p v-if="localError || form.errors.attachment || form.errors.message" class="mt-2 text-xs text-error">
            {{ localError || form.errors.attachment || form.errors.message }}
        </p>
        <p v-if="authUser && form.show_identity" class="mt-1 text-[0.7rem] text-base-content/55">
            Ton pseudo et ton image seront visibles sur ce message.
        </p>
    </form>
</template>
