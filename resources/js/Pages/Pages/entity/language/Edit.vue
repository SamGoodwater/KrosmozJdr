<script setup>
/**
 * Page d'édition d'une langue (admin et super admin).
 *
 * @example
 * route('entities.languages.edit', { language: 1 })
 */
import { computed } from "vue";
import { Head, useForm, usePage } from "@inertiajs/vue3";
import { usePageTitle } from "@/Composables/layout/usePageTitle";
import { Language } from "@/Models/Entity/Language";
import Container from "@/Pages/Atoms/data-display/Container.vue";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import EntityViewFullWrapper from "@/Pages/Molecules/entity/shared/EntityViewFullWrapper.vue";
import ConfirmModal from "@/Pages/Molecules/action/ConfirmModal.vue";
import { useEntityActionDispatcher } from "@/Composables/entity/useEntityActionDispatcher";

const page = usePage();
const { setPageTitle } = usePageTitle();

const props = defineProps({
    language: { type: Object, required: true },
});

const language = computed(() => {
    const raw = props.language?.data || props.language || page.props.language || {};
    return raw instanceof Language ? raw : new Language(raw);
});

setPageTitle(`Modifier : ${language.value.name || "langue"}`);

const form = useForm({
    name: language.value.name || "",
    description: language.value.description || "",
    color: language.value.color || "#64748b",
});

const { dispatchEntityAction, deleteConfirm, confirmPendingDelete, cancelPendingDelete } = useEntityActionDispatcher("languages", {
    onDeleted: () => {
        window.location.assign(route("pages.show", { page: "bibliotheque-language" }));
    },
});

const save = () => {
    form.patch(route("entities.languages.update", { language: language.value.id }), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head :title="`Modifier : ${language?.name || 'langue'}`" />

    <Container class="space-y-6 pb-8">
        <EntityViewFullWrapper
            :show-back-button="true"
            back-route="entities.languages.show"
            :back-route-params="{ language: language.id }"
            back-label="Fiche"
        >
            <form class="max-w-xl space-y-4" @submit.prevent="save">
                <h1 class="text-2xl font-bold">Modifier la langue</h1>

                <label class="form-control w-full">
                    <span class="label-text">Nom</span>
                    <input v-model="form.name" type="text" class="input input-bordered w-full" required maxlength="255">
                    <span v-if="form.errors.name" class="text-sm text-error">{{ form.errors.name }}</span>
                </label>

                <label class="form-control w-full">
                    <span class="label-text">Description</span>
                    <textarea v-model="form.description" class="textarea textarea-bordered w-full" rows="4" />
                    <span v-if="form.errors.description" class="text-sm text-error">{{ form.errors.description }}</span>
                </label>

                <label class="form-control w-full">
                    <span class="label-text">Couleur</span>
                    <input v-model="form.color" type="color" class="h-10 w-20 cursor-pointer rounded border border-base-300 bg-base-100">
                    <span class="text-sm text-base-content/70">{{ form.color }}</span>
                    <span v-if="form.errors.color" class="text-sm text-error">{{ form.errors.color }}</span>
                </label>

                <div class="flex flex-wrap gap-2">
                    <Btn type="submit" color="primary" :disabled="form.processing">Enregistrer</Btn>
                    <Btn type="button" color="error" variant="outline" @click="dispatchEntityAction('delete', language)">
                        Supprimer
                    </Btn>
                </div>
            </form>
        </EntityViewFullWrapper>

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
    </Container>
</template>
