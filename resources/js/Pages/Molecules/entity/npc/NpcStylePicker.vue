<script setup>
/**
 * Choix du style de spécialisation d’un PNJ.
 *
 * @description
 * Pastilles à côté de la classe et de la spécialisation. Le slug écrit
 * `career.levels[3].style` ; « Sans style » laisse la fiche incomplète.
 *
 * @example
 * <NpcStylePicker :styles="styles" :model-value="style" specialization-slug="erudit" @update:model-value="setStyle" />
 */
import SpecializationStyleChip from "@/Pages/Molecules/entity/specialization/SpecializationStyleChip.vue";

const props = defineProps({
    styles: { type: Array, default: () => [] },
    modelValue: { type: String, default: "" },
    specializationSlug: { type: String, default: "artiste" },
    disabled: { type: Boolean, default: false },
    compact: { type: Boolean, default: false },
});

const emit = defineEmits(["update:modelValue"]);

/**
 * @param {string} slug
 */
function pick(slug) {
    if (props.disabled) return;
    emit("update:modelValue", slug);
}
</script>

<template>
    <div
        v-if="styles.length"
        class="space-y-1.5"
        data-cy="npc-style-picker"
    >
        <p class="text-xs font-semibold uppercase tracking-wide text-primary-300">Style</p>
        <p v-if="!compact" class="text-xs text-base-content/60">
            Le style cadre les capacités, aptitudes, maîtrises et le reste des menus de spécialisation.
        </p>
        <div class="flex flex-wrap gap-2" role="group" aria-label="Style de spécialisation">
            <button
                type="button"
                class="btn btn-xs"
                :class="!modelValue ? 'btn-primary' : 'btn-ghost'"
                :aria-pressed="!modelValue"
                :disabled="disabled"
                data-cy="npc-style-none"
                @click="pick('')"
            >
                Sans style
            </button>
            <button
                v-for="style in styles"
                :key="style.slug"
                type="button"
                class="btn btn-xs px-1"
                :class="modelValue === style.slug ? 'btn-primary' : 'btn-ghost'"
                :aria-pressed="modelValue === style.slug"
                :disabled="disabled"
                :data-cy="`npc-style-${style.slug}`"
                @click="pick(style.slug)"
            >
                <SpecializationStyleChip
                    :style-key="style.slug"
                    :label="style.name"
                    :specialization-slug="specializationSlug"
                    size="xs"
                    appearance="badge"
                />
            </button>
        </div>
    </div>
</template>
