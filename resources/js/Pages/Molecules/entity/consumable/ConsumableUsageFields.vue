<script setup>
/**
 * Accès / usage général du consommable (portée, zone, durée d’accès, délai).
 * Indépendant des timings d’une capacité / d’un effet complexe ajoutés en bonus.
 *
 * @example
 * <ConsumableUsageFields v-model="usage" />
 */
import { computed } from 'vue';
import SpellDegreePropertyField from '@/Pages/Molecules/entity/spell/SpellDegreePropertyField.vue';
import AreaShapePicker from '@/Pages/Molecules/entity/spell/AreaShapePicker.vue';
import {
    formatConsumablePoMetersHint,
    formatConsumablePoRange,
    parseConsumablePoRange,
} from '@/Utils/Entity/consumablePoRange.js';

const props = defineProps({
    modelValue: {
        type: Object,
        default: () => ({
            po_min: '0',
            po_max: '0',
            area: 'point',
            duration: '',
            casting_time: '',
        }),
    },
});

const emit = defineEmits(['update:modelValue']);

function patch(partial) {
    emit('update:modelValue', { ...props.modelValue, ...partial });
}

const poDisplay = computed(() =>
    formatConsumablePoRange(props.modelValue?.po_min, props.modelValue?.po_max),
);

const poMetersHint = computed(() =>
    formatConsumablePoMetersHint(props.modelValue?.po_min, props.modelValue?.po_max),
);

function onPoInput(value) {
    const parsed = parseConsumablePoRange(value);
    patch(parsed);
}

const areaModel = computed({
    get: () => props.modelValue?.area || 'point',
    set: (v) => patch({ area: v || 'point' }),
});
</script>

<template>
    <div class="consumable-usage-fields space-y-3 border-t border-base-300 pt-3" data-cy="consumable-usage-fields">
        <p class="text-xs text-base-content/70">
            Conditions d’accès du consommable (où / combien de temps il donne son effet ou l’usage
            d’une capacité). Une capacité ou un effet complexe liés gardent leurs propres timings.
            Par défaut portée 0 (individuel) et zone unique.
        </p>

        <div class="grid gap-3 sm:grid-cols-2">
            <SpellDegreePropertyField
                characteristic-key="po_min"
                label="Portée"
                icon="fa-solid fa-crosshairs"
                helper="Cases : un chiffre N = 0–N (individuel jusqu’à N). Intervalle X-Y sinon. 0 = soi-même."
            >
                <input
                    :value="poDisplay"
                    type="text"
                    class="input input-bordered input-sm w-full"
                    placeholder="0 ou 5 ou 2-6"
                    data-cy="consumable-po-range"
                    @input="onPoInput($event.target.value)"
                />
                <p class="mt-1 text-[0.7rem] text-base-content/60">{{ poMetersHint }}</p>
            </SpellDegreePropertyField>

            <SpellDegreePropertyField
                characteristic-key="duration"
                label="Durée"
                icon="fa-solid fa-hourglass-half"
                helper="Combien de temps le consommable donne accès à son bonus / sa capacité (ex. 2 jours, jusqu’au repos long)."
            >
                <input
                    :value="modelValue.duration ?? ''"
                    type="text"
                    class="input input-bordered input-sm w-full"
                    placeholder="ex. 2 jours, 8 h, jusqu’au repos long"
                    data-cy="consumable-duration"
                    @input="patch({ duration: $event.target.value })"
                />
            </SpellDegreePropertyField>

            <SpellDegreePropertyField
                characteristic-key="casting_time"
                label="Temps d’effet"
                icon="fa-solid fa-clock"
                helper="Délai avant que le consommable s’applique : instantané, PA (réserve Wakfu), minutes…"
            >
                <input
                    :value="modelValue.casting_time ?? ''"
                    type="text"
                    class="input input-bordered input-sm w-full"
                    placeholder="ex. Instantané, 2 PA (Wakfu), 1 minute"
                    data-cy="consumable-casting-time"
                    @input="patch({ casting_time: $event.target.value })"
                />
            </SpellDegreePropertyField>
        </div>

        <SpellDegreePropertyField
            characteristic-key="area"
            label="Zone"
            icon="fa-solid fa-bullseye"
            helper="Zone d’application de l’accès. Par défaut Unique (masquée en lecture)."
        >
            <AreaShapePicker v-model="areaModel" />
        </SpellDegreePropertyField>
    </div>
</template>
