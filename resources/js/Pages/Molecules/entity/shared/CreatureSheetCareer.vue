<script setup>
/**
 * CreatureSheetCareer — Identité de voie en ligne sur la fiche Full.
 *
 * @description
 * Pour un PNJ : classe, spécialisation, puis style.
 * Sur grand écran, ils restent en ligne à côté du nom.
 * Sur un écran étroit, la classe et la spécialisation sont côte à côte,
 * et le style se place sous la spécialisation.
 * Pour un monstre : race seule.
 *
 * @props {string} [kind='npc'] - `npc` ou `monster`.
 * @props {string} [breedName=''] - Nom de la classe.
 * @props {string} [breedIcon=''] - Visuel de la classe.
 * @props {string} [specializationName=''] - Nom de la spécialisation.
 * @props {string} [specializationIcon=''] - Visuel de la spécialisation.
 * @props {string} [styleKey=''] - Clé du style.
 * @props {string} [specializationSlug=''] - Slug de spécialisation pour le style.
 * @props {string} [raceName=''] - Race du monstre.
 * @props {string} [raceIcon=''] - Icône de race.
 *
 * @example
 * <CreatureSheetCareer
 *   kind="npc"
 *   breed-name="Xélor"
 *   breed-icon="/storage/images/breeds/xelor/logo_f.png"
 *   specialization-name="Érudit"
 *   style-key="arcaniste"
 * />
 */
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import SpecializationStyleChip from "@/Pages/Molecules/entity/specialization/SpecializationStyleChip.vue";

defineProps({
    kind: {
        type: String,
        default: "npc",
        validator: (v) => ["npc", "monster"].includes(v),
    },
    breedName: { type: String, default: "" },
    breedIcon: { type: String, default: "" },
    specializationName: { type: String, default: "" },
    specializationIcon: { type: String, default: "" },
    styleKey: { type: String, default: "" },
    specializationSlug: { type: String, default: "" },
    raceName: { type: String, default: "" },
    raceIcon: { type: String, default: "fa-solid fa-dragon" },
});
</script>

<template>
    <div
        class="creature-sheet-career flex min-w-0 flex-row flex-wrap items-start gap-x-2.5 gap-y-1 sm:items-center"
        data-cy="creature-sheet-career"
    >
        <template v-if="kind === 'monster'">
            <div v-if="raceName" class="flex min-w-0 items-center gap-1.5">
                <Icon
                    :source="raceIcon"
                    :alt="raceName"
                    size="md"
                    class="shrink-0 text-primary-200"
                />
                <span class="min-w-0 truncate text-sm font-semibold text-primary-50">{{ raceName }}</span>
            </div>
        </template>

        <template v-else>
            <div v-if="breedName" class="flex min-w-0 items-center gap-1.5">
                <Icon
                    :source="breedIcon || 'fa-solid fa-hat-wizard'"
                    :alt="breedName"
                    size="md"
                    class="shrink-0"
                />
                <span class="min-w-0 truncate text-sm font-semibold text-primary-50">{{ breedName }}</span>
            </div>

            <div
                v-if="specializationName || styleKey"
                class="flex min-w-0 flex-col items-start gap-0.5 sm:flex-row sm:items-center sm:gap-x-2.5"
            >
                <div v-if="specializationName" class="flex min-w-0 items-center gap-1.5">
                    <Icon
                        :source="specializationIcon || 'fa-solid fa-graduation-cap'"
                        :alt="specializationName"
                        size="md"
                        class="shrink-0"
                    />
                    <span class="min-w-0 truncate text-sm font-semibold text-primary-100">
                        {{ specializationName }}
                    </span>
                </div>

                <SpecializationStyleChip
                    v-if="styleKey"
                    :style-key="styleKey"
                    :specialization-slug="specializationSlug"
                    appearance="marker"
                    size="xs"
                />
            </div>
        </template>
    </div>
</template>
