<script setup>
/**
 * ResourceIngredientsList — Ingrédients (ressources) en vue texte + aperçu au clic.
 *
 * @description
 * Même présentation que les sorts d’un monstre : icône + nom ; clic → `ResourceViewMinimal`.
 * Quantité affichée à côté du nom si &gt; 1.
 * Mode `compact` : plus petit, noms tronqués ; option `collapsible`
 * pour afficher / masquer la liste (vue minimale équipement).
 * Toujours sans contour (`EntityViewTextLink` inline — charte).
 *
 * @example
 * <ResourceIngredientsList :ingredients="item.resources" />
 * <ResourceIngredientsList density="compact" collapsible :ingredients="item.resources" />
 */
import { computed, ref, watch } from "vue";
import EntityViewTextLink from "@/Pages/Molecules/entity/shared/EntityViewTextLink.vue";
import ResourceViewMinimal from "@/Pages/Molecules/entity/resource/ResourceViewMinimal.vue";
import { Resource } from "@/Models/Entity/Resource";

const props = defineProps({
    ingredients: {
        type: Array,
        default: () => [],
    },
    tableMeta: { type: Object, default: () => ({}) },
    /** `default` = taille normale ; `compact` = dense pour vue minimale. */
    density: {
        type: String,
        default: "default",
        validator: (v) => ["default", "compact"].includes(v),
    },
    /** Affiche un libellé texte pour replier / déplier la liste. */
    collapsible: { type: Boolean, default: false },
    /** État initial si `collapsible` (false = masqué au départ). */
    defaultOpen: { type: Boolean, default: false },
});

const isCompact = computed(() => props.density === "compact");
const isOpen = ref(Boolean(props.defaultOpen));

watch(
    () => props.defaultOpen,
    (v) => {
        isOpen.value = Boolean(v);
    },
);

const resourceModels = computed(() => {
    const raw = props.ingredients || [];
    if (!Array.isArray(raw) || raw.length === 0) return [];
    return raw
        .map((row) => (row instanceof Resource ? row : new Resource(row)))
        .filter((row) => row?.id);
});

const quantityOf = (resource) => {
    const q = resource?.pivot?.quantity ?? resource?._data?.pivot?.quantity ?? resource?._data?.quantity ?? 1;
    const n = Number(q);
    return Number.isFinite(n) && n > 0 ? n : 0;
};

const toggleLabel = computed(() => {
    const n = resourceModels.value.length;
    if (isOpen.value) {
        return n > 1 ? "Masquer la recette" : "Masquer la ressource";
    }
    return n > 1 ? `Recette (${n})` : "Recette (1)";
});

function toggleOpen() {
    isOpen.value = !isOpen.value;
}
</script>

<template>
    <div v-if="resourceModels.length > 0" class="resource-ingredients-list min-w-0">
        <button
            v-if="collapsible"
            type="button"
            class="btn btn-ghost btn-xs h-auto min-h-0 px-0 py-0 font-normal text-[0.65rem] leading-tight text-base-content/60 hover:bg-transparent hover:text-base-content/85"
            :aria-expanded="isOpen"
            @click.stop="toggleOpen"
        >
            {{ toggleLabel }}
        </button>

        <ul
            v-show="!collapsible || isOpen"
            class="flex list-none flex-wrap items-center p-0 m-0"
            :class="isCompact ? 'gap-x-2 gap-y-0.5 mt-0.5' : 'gap-x-3 gap-y-1.5'"
        >
            <li
                v-for="resource in resourceModels"
                :key="resource.id"
                class="inline-flex min-w-0 items-center"
                :class="isCompact ? 'max-w-[9.5rem] gap-0.5' : 'max-w-full gap-1'"
            >
                <EntityViewTextLink
                    :entity="resource"
                    entity-prop="resource"
                    :minimal-component="ResourceViewMinimal"
                    fallback-icon="fa-solid fa-gem"
                    ui-color="primary"
                    :show-actions-on-hover="!isCompact"
                    hydrate-type="resources"
                    hover-width-class="w-[min(92vw,22rem)] max-w-[22rem]"
                    :table-meta="tableMeta"
                    appearance="inline"
                    :compact="isCompact"
                    :name-max-width-class="isCompact ? 'max-w-[7.5rem]' : ''"
                />
                <span
                    v-if="quantityOf(resource)"
                    class="shrink-0 text-base-content/55"
                    :class="isCompact ? 'text-[0.6rem]' : 'text-[0.65rem]'"
                >×{{ quantityOf(resource) }}</span>
            </li>
        </ul>
    </div>
</template>
