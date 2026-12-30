<script setup>
/**
 * Bloc métadonnées des fiches Full : pleine largeur, replié par défaut.
 *
 * @description
 * Enveloppe le contenu technique d’une fiche (identifiants, droits, horodatage)
 * et, pour les 8 types du grimoire, le partage Public / Grimoire.
 * Le `<details>` reste fermé tant que l’utilisateur ne l’ouvre pas.
 *
 * @props {Boolean} show - Afficher le bloc hors partage (défaut: true)
 * @props {String} title - Titre du résumé (défaut: Métadonnées)
 * @props {String} entityType - Type d’entité (optionnel, pour le partage)
 * @props {Object} entity - Fiche (optionnel, pour le partage)
 *
 * @example
 * <EntityFullMetadataBlock :show="technicalFields.length > 0" entity-type="spells" :entity="spell">
 *   … champs techniques …
 * </EntityFullMetadataBlock>
 */
import { computed } from "vue";
import { router } from "@inertiajs/vue3";
import EntityLibraryPanel from "@/Pages/Organismes/entity/EntityLibraryPanel.vue";
import { usePermissions } from "@/Composables/permissions/usePermissions";
import {
    entityIsPublic,
    isLibraryEntityType,
} from "@/Utils/entity/libraryEntityTypes";

const props = defineProps({
    show: {
        type: Boolean,
        default: true,
    },
    title: {
        type: String,
        default: "Métadonnées",
    },
    entityType: {
        type: String,
        default: "",
    },
    entity: {
        type: Object,
        default: null,
    },
});

const { isAdmin } = usePermissions();

const entityId = computed(() => props.entity?.id ?? props.entity?._data?.id ?? null);
const isPublic = computed(() => entityIsPublic(props.entity));

/**
 * Partage visible pour un admin, ou dès qu’une fiche n’est plus publique.
 */
const showLibrary = computed(
    () =>
        isLibraryEntityType(props.entityType)
        && Number(entityId.value) > 0
        && (Boolean(isAdmin.value) || !isPublic.value),
);

const visible = computed(() => Boolean(props.show) || showLibrary.value);

/**
 * Recharge la fiche après un passage Public ↔ Grimoire.
 */
function onLibraryVisibilityChanged() {
    router.reload();
}
</script>

<template>
    <details
        v-if="visible"
        class="group w-full min-w-0 border-t border-base-300 pt-3"
    >
        <summary
            class="flex cursor-pointer list-none items-center justify-between gap-2 [&::-webkit-details-marker]:hidden"
        >
            <span class="text-xs font-semibold uppercase tracking-wide text-primary-300">
                {{ title }}
            </span>
            <span class="btn btn-ghost btn-xs h-auto min-h-0 shrink-0 px-2 py-1 text-xs group-open:hidden">
                Afficher
            </span>
            <span class="hidden shrink-0 pt-1 text-xs text-base-content/50 group-open:inline">
                Replier
            </span>
        </summary>
        <div class="mt-3 w-full min-w-0 space-y-3">
            <slot />
            <EntityLibraryPanel
                v-if="showLibrary"
                variant="metadata"
                :entity-type="entityType"
                :entity-id="entityId"
                :is-public="isPublic"
                @visibility-changed="onLibraryVisibilityChanged"
            />
        </div>
    </details>
</template>
