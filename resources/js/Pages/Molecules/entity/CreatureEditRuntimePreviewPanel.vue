<script setup>
/**
 * Contenu de l’aperçu runtime (édition créature) : caracs + compétences.
 *
 * @description
 * Affiche la vue d’ensemble au niveau choisi. Les compétences restent en
 * densité `icon` : sous Force / Agi / Intel…, noms abrégés + valeur en
 * rangée `flex-wrap`.
 */
import CharacteristicsCard from "@/Pages/Organismes/data-display/CharacteristicsCard.vue";
import { CHARACTERISTIC_CARD_DENSITY } from "@/Utils/Entity/creatureCharacteristicGroups.manifest";

defineProps({
    previewLevel: { type: Number, required: true },
    previewLoading: { type: Boolean, default: false },
    previewCardEntity: { type: Object, required: true },
    previewGroups: { type: Array, default: () => [] },
    previewCompetenceGroups: { type: Array, default: () => [] },
    previewRuntime: { type: Object, default: null },
});

defineEmits(["update:previewLevel"]);
</script>

<template>
    <div class="mb-1.5 flex items-center justify-between gap-2">
        <p class="text-[10px] font-semibold uppercase tracking-wide text-primary-300/90">
            Vue d'ensemble
            <span
                v-if="previewLoading"
                class="font-normal normal-case tracking-normal text-base-content/50"
            >
                · calcul…
            </span>
        </p>
        <label class="flex items-center gap-1 text-[10px] text-base-content/70">
            Niv.
            <input
                :value="previewLevel"
                type="number"
                min="1"
                max="30"
                class="input input-bordered input-xs w-14 font-mono"
                @input="$emit('update:previewLevel', Number($event.target.value))"
            />
        </label>
    </div>
    <CharacteristicsCard
        v-if="previewGroups.length"
        :entity="previewCardEntity"
        :groups="previewGroups"
        :runtime="previewRuntime"
        :density="CHARACTERISTIC_CARD_DENSITY.icon"
        class="border-0 bg-transparent p-0 shadow-none ring-0"
    />
    <div
        v-if="previewCompetenceGroups.length"
        class="creature-edit-runtime-preview__skills mt-1.5 border-t border-base-300/80 pt-1"
    >
        <p class="mb-0.5 text-[10px] font-semibold uppercase tracking-wide text-primary-300/90 leading-none">
            Compétences
        </p>
        <CharacteristicsCard
            :entity="previewCardEntity"
            :groups="previewCompetenceGroups"
            :runtime="previewRuntime"
            :density="CHARACTERISTIC_CARD_DENSITY.icon"
            class="creature-edit-runtime-preview__skills-card border-0 bg-transparent p-0 shadow-none ring-0"
        />
    </div>
</template>

<style scoped>
.creature-edit-runtime-preview__skills-card :deep(.characteristic-group) {
    margin-bottom: 0.15rem;
}
.creature-edit-runtime-preview__skills-card :deep(.characteristic-group:last-child) {
    margin-bottom: 0;
}
.creature-edit-runtime-preview__skills-card :deep(.characteristic-group h4) {
    margin-bottom: 0.1rem;
    font-size: 0.6rem;
    line-height: 1.1;
    letter-spacing: 0.04em;
}
.creature-edit-runtime-preview__skills-card :deep(.characteristic-group__items) {
    flex-wrap: wrap;
    gap: 0.15rem 0.45rem;
}
.creature-edit-runtime-preview__skills-card :deep(.characteristic-property) {
    font-size: 0.7rem;
    line-height: 1.15;
    gap: 0.2rem;
}
</style>
