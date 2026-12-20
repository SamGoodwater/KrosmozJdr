<script setup>
/**
 * Page lecture d'une langue.
 *
 * @example
 * <LanguageViewFull :language="language" />
 */
import { computed } from "vue";
import { Head, router, usePage } from "@inertiajs/vue3";
import { usePageTitle } from "@/Composables/layout/usePageTitle";
import { Language } from "@/Models/Entity/Language";
import Container from "@/Pages/Atoms/data-display/Container.vue";
import EntityViewFullWrapper from "@/Pages/Molecules/entity/shared/EntityViewFullWrapper.vue";
import LanguageViewFull from "@/Pages/Molecules/entity/language/LanguageViewFull.vue";

const page = usePage();
const { setPageTitle } = usePageTitle();

const props = defineProps({
    language: { type: Object, required: true },
});

const language = computed(() => {
    const raw = props.language?.data || props.language || page.props.language || {};
    return raw instanceof Language ? raw : new Language(raw);
});

setPageTitle(`Langue : ${language.value.name || "-"}`);

const goEdit = () => {
    if (!language.value.id) return;
    router.visit(route("entities.languages.edit", { language: language.value.id }));
};
</script>

<template>
    <Head :title="`Langue : ${language?.name || '-'}`" />

    <Container class="space-y-6 pb-8">
        <EntityViewFullWrapper
            :show-back-button="true"
            back-route="pages.show"
            :back-route-params="{ page: 'bibliotheque-language' }"
            back-label="Langues"
            :entity="language"
            show-edit
            @edit="goEdit"
        >
            <LanguageViewFull :language="language" :show-actions="true" />
        </EntityViewFullWrapper>
    </Container>
</template>
