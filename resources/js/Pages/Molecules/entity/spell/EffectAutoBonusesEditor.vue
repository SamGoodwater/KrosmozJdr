<script setup>
/**
 * Cases à cocher : bonus auto Frapper / Soigner (`params.auto_bonuses`).
 *
 * @example
 * <EffectAutoBonusesEditor kind="frapper" v-model="row.params.auto_bonuses" :base-formula="vf" />
 */
import { computed, ref, watch } from "vue";
import {
    AUTO_BONUS_DAMAGE_KEYS,
    AUTO_BONUS_DAMAGE_LABELS,
    AUTO_BONUS_HEAL_KEYS,
    AUTO_BONUS_HEAL_LABELS,
    AUTO_BONUS_MODIFIER_KEYS,
    AUTO_BONUS_MODIFIER_LABELS,
    composeFullFormula,
    defaultAutoBonuses,
    isAutoBonusesAllOn,
    normalizeAutoBonuses,
    setAutoBonusesAll,
} from "@/Utils/Entity/spellAutoBonuses";
import { expandShortAbilityTokens } from "@/Utils/Entity/spellFormulaDisplay";

const props = defineProps({
    /** `frapper` | `soigner` */
    kind: {
        type: String,
        required: true,
        validator: (v) => v === "frapper" || v === "soigner",
    },
    modelValue: { type: Object, default: null },
    /** Formule de base (valeur) pour l’aperçu. */
    baseFormula: { type: String, default: "" },
});

const emit = defineEmits(["update:modelValue", "dirty"]);

const detailsOpen = ref(false);

const flags = computed(() => {
    const normalized = normalizeAutoBonuses(props.modelValue, props.kind);
    return normalized || defaultAutoBonuses(props.kind);
});

watch(
    () => [props.modelValue, props.kind],
    () => {
        // Filet si le parent n’a pas encore seedé ; pas de dirty (ouverture lecture seule).
        if (props.modelValue == null) {
            emit("update:modelValue", defaultAutoBonuses(props.kind));
        }
    },
    { immediate: true },
);

const allOn = computed(() => isAutoBonusesAllOn(flags.value, props.kind));

const allIndeterminate = computed(() => {
    if (allOn.value) return false;
    const f = flags.value;
    let any = Boolean(f.consumable);
    for (const key of AUTO_BONUS_MODIFIER_KEYS) {
        if (f.modifiers[key]) any = true;
    }
    if (props.kind === "frapper") {
        for (const key of AUTO_BONUS_DAMAGE_KEYS) {
            if (f.damages[key]) any = true;
        }
    } else {
        for (const key of AUTO_BONUS_HEAL_KEYS) {
            if (f.heals[key]) any = true;
        }
    }
    return any && !allOn.value;
});

/**
 * @param {object} next
 */
function commit(next) {
    const normalized = normalizeAutoBonuses(next, props.kind) || defaultAutoBonuses(props.kind);
    emit("update:modelValue", normalized);
    emit("dirty");
}

/**
 * @param {Event} event
 */
function onToggleAll(event) {
    const on = Boolean(event.target?.checked);
    commit(setAutoBonusesAll(flags.value, props.kind, on));
}

/**
 * @param {'modifiers'|'damages'|'heals'} group
 * @param {string} key
 * @param {Event} event
 */
function onToggleGroupItem(group, key, event) {
    const on = Boolean(event.target?.checked);
    const next = {
        ...flags.value,
        modifiers: { ...flags.value.modifiers },
        damages: { ...flags.value.damages },
        heals: { ...flags.value.heals },
    };
    next[group] = { ...next[group], [key]: on };
    next.all = isAutoBonusesAllOn(next, props.kind);
    commit(next);
}

/**
 * @param {Event} event
 */
function onToggleConsumable(event) {
    const on = Boolean(event.target?.checked);
    const next = {
        ...flags.value,
        modifiers: { ...flags.value.modifiers },
        damages: { ...flags.value.damages },
        heals: { ...flags.value.heals },
        consumable: on,
    };
    next.all = isAutoBonusesAllOn(next, props.kind);
    commit(next);
}

const fullPreview = computed(() =>
    expandShortAbilityTokens(
        composeFullFormula(props.baseFormula, flags.value, props.kind),
    ),
);

const secondaryTitle = computed(() =>
    props.kind === "frapper" ? "Dommages" : "Bonus de soin",
);
</script>

<template>
    <div
        class="space-y-2 rounded-md border border-base-300/70 bg-base-100/40 p-2"
        data-cy="effect-auto-bonuses"
    >
        <label class="flex items-start gap-2 text-xs text-base-content/85">
            <input
                type="checkbox"
                class="checkbox checkbox-xs checkbox-primary mt-0.5"
                data-cy="effect-auto-bonuses-all"
                :checked="allOn"
                :indeterminate.prop="allIndeterminate"
                @change="onToggleAll"
            />
            <span>
                <span class="font-medium text-base-content">Tous les bonus auto</span>
                <span class="block text-base-content/65">
                    Ajoute modificateurs, {{ kind === 'frapper' ? 'dommages' : 'soins' }} et
                    consommable sans les taper. Tu peux encore en ajouter à la main dans la formule.
                </span>
            </span>
        </label>

        <details
            class="rounded border border-base-300/50 bg-base-200/30 px-2 py-1"
            :open="detailsOpen || !allOn"
            @toggle="detailsOpen = $event.target.open"
        >
            <summary class="cursor-pointer text-xs font-medium text-base-content/80">
                Personnaliser les bonus
            </summary>
            <div class="mt-2 space-y-3 pb-1">
                <fieldset class="space-y-1">
                    <legend class="text-[0.65rem] font-semibold uppercase tracking-wide text-base-content/60">
                        Modificateurs
                    </legend>
                    <div class="flex flex-wrap gap-x-3 gap-y-1">
                        <label
                            v-for="key in AUTO_BONUS_MODIFIER_KEYS"
                            :key="`mod-${key}`"
                            class="flex items-center gap-1 text-xs"
                        >
                            <input
                                type="checkbox"
                                class="checkbox checkbox-xs"
                                :data-cy="`effect-auto-bonus-mod-${key}`"
                                :checked="flags.modifiers[key]"
                                @change="onToggleGroupItem('modifiers', key, $event)"
                            />
                            {{ AUTO_BONUS_MODIFIER_LABELS[key] }}
                        </label>
                    </div>
                </fieldset>

                <fieldset v-if="kind === 'frapper'" class="space-y-1">
                    <legend class="text-[0.65rem] font-semibold uppercase tracking-wide text-base-content/60">
                        {{ secondaryTitle }}
                    </legend>
                    <div class="flex flex-wrap gap-x-3 gap-y-1">
                        <label
                            v-for="key in AUTO_BONUS_DAMAGE_KEYS"
                            :key="`dmg-${key}`"
                            class="flex items-center gap-1 text-xs"
                        >
                            <input
                                type="checkbox"
                                class="checkbox checkbox-xs"
                                :data-cy="`effect-auto-bonus-dmg-${key}`"
                                :checked="flags.damages[key]"
                                @change="onToggleGroupItem('damages', key, $event)"
                            />
                            {{ AUTO_BONUS_DAMAGE_LABELS[key] }}
                        </label>
                    </div>
                </fieldset>

                <fieldset v-else class="space-y-1">
                    <legend class="text-[0.65rem] font-semibold uppercase tracking-wide text-base-content/60">
                        {{ secondaryTitle }}
                    </legend>
                    <div class="flex flex-wrap gap-x-3 gap-y-1">
                        <label
                            v-for="key in AUTO_BONUS_HEAL_KEYS"
                            :key="`heal-${key}`"
                            class="flex items-center gap-1 text-xs"
                        >
                            <input
                                type="checkbox"
                                class="checkbox checkbox-xs"
                                :data-cy="`effect-auto-bonus-heal-${key}`"
                                :checked="flags.heals[key]"
                                @change="onToggleGroupItem('heals', key, $event)"
                            />
                            {{ AUTO_BONUS_HEAL_LABELS[key] }}
                        </label>
                    </div>
                </fieldset>

                <label class="flex items-center gap-1.5 text-xs">
                    <input
                        type="checkbox"
                        class="checkbox checkbox-xs"
                        data-cy="effect-auto-bonus-consumable"
                        :checked="flags.consumable"
                        @change="onToggleConsumable"
                    />
                    Bonus de consommable
                </label>
            </div>
        </details>

        <p
            v-if="fullPreview"
            class="break-words font-mono text-[0.7rem] leading-snug text-base-content/70"
            data-cy="effect-auto-bonuses-preview"
        >
            <span class="font-sans font-medium text-base-content/80">Formule complète :</span>
            {{ fullPreview }}
        </p>
    </div>
</template>
