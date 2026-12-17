<script setup>
/**
 * Fiche lecture d'une langue (nom, description, couleur).
 *
 * @example
 * <LanguageViewFull :language="language" />
 */
import { computed } from "vue";
import { router } from "@inertiajs/vue3";
import EntityActions from "@/Pages/Organismes/entity/EntityActions.vue";
import EntityViewHeader from "@/Pages/Molecules/entity/shared/EntityViewHeader.vue";
import ConfirmModal from "@/Pages/Molecules/action/ConfirmModal.vue";
import { useEntityActionDispatcher } from "@/Composables/entity/useEntityActionDispatcher";

const props = defineProps({
    language: { type: Object, required: true },
    showActions: { type: Boolean, default: true },
    inModal: { type: Boolean, default: false },
});

const emit = defineEmits(["view", "edit", "delete", "copy-link"]);

const languageId = computed(() => props.language?.id ?? props.language?._data?.id ?? null);
const hex = computed(() => {
    const color = props.language?.color ?? props.language?._data?.color;
    if (!color || typeof color !== "string") return "#64748b";
    return color.trim().startsWith("#") ? color.trim() : `#${color.trim()}`;
});
const description = computed(() => {
    const value = props.language?.description ?? props.language?._data?.description;
    return value && String(value).trim() ? String(value).trim() : "";
});

const headerMode = computed(() => (props.inModal ? "compact" : "full"));

const actionsContext = computed(() =>
    props.inModal
        ? { inPanel: false, inModal: true, surface: "modal", viewMode: "full", modalMode: "view" }
        : { inPanel: false, inPage: true, surface: "page", viewMode: "full", pageMode: "show" },
);

const { dispatchEntityAction, deleteConfirm, confirmPendingDelete, cancelPendingDelete } = useEntityActionDispatcher("languages", {
    onDeleted: () => {
        router.visit(route("pages.show", { page: "bibliotheque-language" }));
    },
});

const handleAction = async (actionKey) => {
    if (!languageId.value) return;

    if (actionKey === "view") {
        router.visit(route("entities.languages.show", { language: languageId.value }));
        emit("view", props.language);
        return;
    }
    if (actionKey === "edit") {
        router.visit(route("entities.languages.edit", { language: languageId.value }));
        emit("edit", props.language);
        return;
    }
    if (actionKey === "delete") {
        await dispatchEntityAction("delete", props.language);
        emit("delete", props.language);
        return;
    }
    if (actionKey === "copy-link") {
        emit("copy-link", props.language);
    }
};
</script>

<template>
    <article class="space-y-4">
        <EntityViewHeader :mode="headerMode">
            <template #media>
                <div
                    class="size-24 shrink-0 rounded-lg border border-base-300 sm:size-28 md:size-32"
                    :style="{ background: hex }"
                    :title="hex"
                    aria-hidden="true"
                />
            </template>

            <template #title>
                <h1 class="text-2xl font-bold break-words" :style="{ color: hex }">
                    {{ language.name }}
                </h1>
            </template>

            <template #mainInfos>
                <p class="text-sm text-base-content/70">{{ hex }}</p>
            </template>

            <template v-if="description" #subtitle>
                <p class="whitespace-pre-line text-base-content/90">
                    {{ description }}
                </p>
            </template>

            <template #actions>
                <div v-if="showActions">
                    <EntityActions
                        entity-type="languages"
                        :entity="language"
                        format="buttons"
                        display="icon-only"
                        size="sm"
                        color="primary"
                        :context="actionsContext"
                        @action="handleAction"
                    />
                </div>
            </template>
        </EntityViewHeader>
    </article>

    <ConfirmModal
        :open="deleteConfirm.open"
        :title="deleteConfirm.title"
        :message="deleteConfirm.message"
        :details="deleteConfirm.details"
        confirm-label="Mettre en corbeille"
        confirm-color="error"
        confirm-icon="fa-solid fa-trash-can"
        @confirm="confirmPendingDelete"
        @cancel="cancelPendingDelete"
        @close="cancelPendingDelete"
    />
</template>
