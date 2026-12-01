<script setup>
/**
 * Liste lecture seule des sorts qui invoquent un monstre (vue texte).
 *
 * @description
 * Lien inverse `spell_invocation` : pas d’édition ici. Chaque sort s’affiche en
 * {@link SpellViewText} (puce + aperçu minimal).
 *
 * @example
 * <MonsterInvokedBySpells :spells="monster.spellInvocations" label="Invocation issue de" />
 */
import { computed } from "vue";
import SpellViewText from "@/Pages/Molecules/entity/spell/SpellViewText.vue";
import { Spell } from "@/Models/Entity/Spell";

const props = defineProps({
    /** Lignes brutes ou modèles Spell (relation `spellInvocations`). */
    spells: { type: Array, default: () => [] },
    /** Libellé court (ex. « Invoqué par », « Invocation issue de »). */
    label: { type: String, default: "Invoqué par" },
    /** Aide sous le titre (optionnel). */
    hint: { type: String, default: "" },
    /** Classes du titre. */
    headingClass: {
        type: String,
        default: "text-xs font-semibold uppercase tracking-wide text-primary-300",
    },
});

const spellModels = computed(() => {
    const raw = Array.isArray(props.spells) ? props.spells : [];
    return raw
        .filter((row) => row && (row.id != null || row instanceof Spell))
        .map((row) => (row instanceof Spell ? row : new Spell(row)));
});
</script>

<template>
    <div
        v-if="spellModels.length"
        class="monster-invoked-by-spells space-y-1.5"
        role="region"
        :aria-label="label"
        data-cy="monster-invoked-by-spells"
    >
        <h3 :class="headingClass">{{ label }}</h3>
        <p v-if="hint" class="text-[11px] text-base-content/60">{{ hint }}</p>
        <ul class="m-0 flex list-none flex-wrap gap-x-3 gap-y-1.5 p-0">
            <li v-for="spell in spellModels" :key="spell.id" class="min-w-0 max-w-full">
                <SpellViewText :spell="spell" />
            </li>
        </ul>
    </div>
</template>
