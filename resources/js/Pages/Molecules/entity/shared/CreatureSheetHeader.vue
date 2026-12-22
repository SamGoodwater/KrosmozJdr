<script setup>
/**
 * CreatureSheetHeader — En-tête condensé de la fiche Full PNJ / monstre.
 *
 * @description
 * L’image reste à gauche. Le niveau reste à côté du nom.
 * Sur grand écran, la classe, la spécialisation et le style (ou la race)
 * suivent sur la même ligne. Sur un écran étroit, la classe et la
 * spécialisation sont côte à côte sous le nom, et le style passe sous
 * la spécialisation.
 * Ensuite les infos secondaires, puis la description. Dès `md`, l’historique
 * se place à droite et prend la place restante. Sur mobile, il passe dessous.
 * Il se replie s’il est trop long.
 *
 * @props {boolean} [hasDescription=false] - Affiche la 3e ligne (description).
 * @props {boolean} [hasHistory=false] - Affiche la 4e ligne (historique).
 * @props {string} [historyLabel='Histoire'] - Titre de l’historique.
 *
 * @slot media - Image de la créature.
 * @slot title - Nom.
 * @slot level - Niveau, juste avant le nom.
 * @slot actions - Actions de fiche.
 * @slot career - Classe / spécialisation / style, ou race, à côté du nom.
 * @slot secondary - Infos secondaires (taille, poids, âge, lieu).
 * @slot description - Description, à droite de l’image.
 * @slot history - Historique, à droite dès `md`, dessous sur mobile.
 *
 * @example
 * <CreatureSheetHeader :has-description="true" :has-history="true">
 *   <template #media>…</template>
 *   <template #level>4</template>
 *   <template #title>Ganymède</template>
 *   <template #career>…</template>
 *   <template #secondary>…</template>
 *   <template #description>…</template>
 *   <template #history>…</template>
 * </CreatureSheetHeader>
 */
import { computed, nextTick, onBeforeUnmount, onMounted, ref, useSlots, watch } from "vue";
import {
    CREATURE_HISTORY_COLLAPSED_PX,
    creatureHistoryNeedsCollapse,
} from "@/Utils/entity/creatureSheetHeader";

const props = defineProps({
    hasDescription: { type: Boolean, default: false },
    hasHistory: { type: Boolean, default: false },
    historyLabel: { type: String, default: "Histoire" },
});

const slots = useSlots();
const historyBody = ref(null);
const historyExpanded = ref(false);
const historyOverflows = ref(false);
let historyObserver = null;
let historyMeasuring = false;

const hasCareer = computed(() => Boolean(slots.career));
const hasSecondary = computed(() => Boolean(slots.secondary));

/**
 * Classes de grille selon les lignes réellement présentes.
 * Les chaînes restent écrites en entier (pas de classe Tailwind dynamique).
 *
 * @returns {string}
 */
const areasClass = computed(() => {
    const secondary = hasSecondary.value;
    const description = props.hasDescription;
    if (secondary && description) {
        return "creature-sheet-header__grid--full";
    }
    if (secondary) {
        return "creature-sheet-header__grid--no-desc";
    }
    if (description) {
        return "creature-sheet-header__grid--no-secondary";
    }
    return "creature-sheet-header__grid--identity-only";
});

/**
 * Mesure la hauteur réelle de l’historique pour décider du repli.
 *
 * @returns {void}
 */
function measureHistory() {
    const el = historyBody.value;
    if (!el || !props.hasHistory) {
        historyOverflows.value = false;
        return;
    }
    if (historyMeasuring) return;
    historyMeasuring = true;
    const previous = el.style.maxHeight;
    el.style.maxHeight = "none";
    historyOverflows.value = creatureHistoryNeedsCollapse(el.scrollHeight);
    el.style.maxHeight = previous;
    historyMeasuring = false;
}

/**
 * Observe le contenu de l’historique (texte riche, reflow).
 *
 * @returns {void}
 */
function bindHistoryObserver() {
    if (historyObserver) {
        historyObserver.disconnect();
        historyObserver = null;
    }
    const el = historyBody.value;
    if (!el || typeof ResizeObserver === "undefined") return;
    historyObserver = new ResizeObserver(() => {
        measureHistory();
    });
    historyObserver.observe(el);
}

onMounted(() => {
    nextTick(() => {
        measureHistory();
        bindHistoryObserver();
    });
    window.addEventListener("resize", measureHistory);
});

onBeforeUnmount(() => {
    window.removeEventListener("resize", measureHistory);
    if (historyObserver) historyObserver.disconnect();
});

watch(
    () => props.hasHistory,
    () => {
        historyExpanded.value = false;
        nextTick(() => {
            measureHistory();
            bindHistoryObserver();
        });
    },
);
</script>

<template>
    <header
        class="creature-sheet-header flex w-full min-w-0 flex-col gap-3 md:flex-row md:items-start"
        data-cy="creature-sheet-header"
    >
        <div
            class="creature-sheet-header__grid grid w-full min-w-0 grid-cols-[auto_minmax(0,1fr)] items-stretch gap-x-3 gap-y-1.5 md:w-fit md:max-w-full md:shrink-0"
            :class="areasClass"
        >
            <div class="creature-sheet-header__media aspect-square h-24 w-24 shrink-0 self-start sm:h-full sm:w-auto sm:min-h-[7.5rem] sm:self-stretch">
                <slot name="media" />
            </div>

            <div class="creature-sheet-header__identity grid min-w-0 grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-x-2 gap-y-1 sm:flex sm:flex-wrap sm:items-center">
                <div v-if="slots.level" class="shrink-0">
                    <slot name="level" />
                </div>
                <div class="min-w-0">
                    <slot name="title" />
                </div>
                <div v-if="hasCareer" class="col-span-3 min-w-0 sm:col-auto">
                    <slot name="career" />
                </div>
                <div v-if="slots.actions" class="col-start-3 row-start-1 ml-auto flex shrink-0 justify-end sm:col-auto sm:row-auto">
                    <slot name="actions" />
                </div>
            </div>

            <div
                v-if="hasSecondary"
                class="creature-sheet-header__details flex min-w-0 flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-primary-200"
            >
                <slot name="secondary" />
            </div>

            <div
                v-if="hasDescription"
                class="creature-sheet-header__description min-w-0 text-sm leading-snug text-primary-200"
            >
                <slot name="description" />
            </div>
        </div>

        <section v-if="hasHistory" class="min-w-0 md:flex-1" :aria-label="historyLabel">
            <h3 class="mb-1 text-xs font-semibold uppercase tracking-wide text-primary-300">
                {{ historyLabel }}
            </h3>
            <div
                ref="historyBody"
                class="relative text-sm leading-snug text-primary-100"
                :class="historyOverflows && !historyExpanded ? 'creature-sheet-header__history-clip' : ''"
                :style="historyOverflows && !historyExpanded ? { maxHeight: `${CREATURE_HISTORY_COLLAPSED_PX}px` } : undefined"
            >
                <slot name="history" />
            </div>
            <button
                v-if="historyOverflows"
                type="button"
                class="mt-1 text-xs font-semibold text-primary-300 hover:underline"
                :aria-expanded="historyExpanded ? 'true' : 'false'"
                data-cy="creature-history-toggle"
                @click="historyExpanded = !historyExpanded"
            >
                {{ historyExpanded ? "Réduire" : "Voir plus" }}
            </button>
        </section>
    </header>
</template>

<style scoped>
.creature-sheet-header__media {
    grid-area: media;
}

.creature-sheet-header__identity {
    grid-area: identity;
}

.creature-sheet-header__details {
    grid-area: details;
}

.creature-sheet-header__description {
    grid-area: description;
}

.creature-sheet-header__media :deep(> *) {
    height: 100%;
    width: 100%;
}

.creature-sheet-header__media :deep(.group),
.creature-sheet-header__media :deep(button),
.creature-sheet-header__media :deep(.group > button > *),
.creature-sheet-header__media :deep(img) {
    display: block;
    height: 100%;
    width: 100%;
}

.creature-sheet-header__media :deep(img) {
    object-fit: cover;
}

.creature-sheet-header__history-clip {
    overflow: hidden;
}

.creature-sheet-header__history-clip::after {
    content: "";
    position: absolute;
    right: 0;
    bottom: 0;
    left: 0;
    height: 1.5rem;
    background: linear-gradient(to bottom, transparent, var(--color-base-100, #1d232a));
    pointer-events: none;
}

/* Image à gauche. Identité à droite. Détails et description sous l’identité. */
.creature-sheet-header__grid--full {
    grid-template-areas:
        "media identity"
        "details details"
        "description description";
}

.creature-sheet-header__grid--no-desc {
    grid-template-areas:
        "media identity"
        "details details";
}

.creature-sheet-header__grid--no-secondary {
    grid-template-areas:
        "media identity"
        "description description";
}

.creature-sheet-header__grid--identity-only {
    grid-template-areas: "media identity";
}

@media (min-width: 640px) {
    .creature-sheet-header__grid--full {
        grid-template-areas:
            "media identity"
            "media details"
            "media description";
    }

    .creature-sheet-header__grid--no-desc {
        grid-template-areas:
            "media identity"
            "media details";
    }

    .creature-sheet-header__grid--no-secondary {
        grid-template-areas:
            "media identity"
            "media description";
    }

    .creature-sheet-header__grid--identity-only {
        grid-template-areas: "media identity";
    }
}
</style>
