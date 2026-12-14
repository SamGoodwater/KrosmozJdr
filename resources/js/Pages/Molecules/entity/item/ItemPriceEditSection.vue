<script setup>
/**
 * Bloc prix (édition équipement) : calculé, formule ajouter/multiplier ou total forcé.
 *
 * @props {string} updateUrl
 * @props {string} recalculateUrl
 * @props {number|null} priceCalculated
 * @props {number|null} priceCustom - Legacy : lu comme ajout `[calculated_price] + N`
 * @props {string|null} priceFormula
 * @props {boolean} priceTotalForced
 * @props {string} formulaHint
 * @props {boolean} allowRecalculate
 */
import { computed, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { useNotificationStore } from '@/Composables/store/useNotificationStore';
import EditActionDock from '@/Pages/Molecules/action/EditActionDock.vue';
import Btn from '@/Pages/Atoms/action/Btn.vue';
import CharacteristicFormulaField from '@/Pages/Molecules/data-input/CharacteristicFormulaField.vue';

const props = defineProps({
    updateUrl: { type: String, required: true },
    recalculateUrl: { type: String, required: true },
    priceCalculated: { type: Number, default: null },
    priceCustom: { type: Number, default: null },
    priceFormula: { type: String, default: null },
    priceTotalForced: { type: Boolean, default: false },
    formulaHint: { type: String, default: '' },
    allowRecalculate: { type: Boolean, default: true },
});

const notifications = useNotificationStore();

/**
 * Mode d’ajustement affiché : add | multiply | custom (formule libre).
 * @type {import('vue').Ref<'add'|'multiply'|'custom'>}
 */
const mode = ref('add');
const adjustValue = ref('');

function hydrateFromProps() {
    const forced = Boolean(props.priceTotalForced);
    const formula = props.priceFormula != null ? String(props.priceFormula).trim() : '';
    if (forced && formula) {
        mode.value = 'custom';
        adjustValue.value = formula;
        return;
    }
    if (!formula) {
        if (props.priceCustom != null && Number(props.priceCustom) !== 0) {
            mode.value = 'add';
            adjustValue.value = String(props.priceCustom);
            return;
        }
        mode.value = 'add';
        adjustValue.value = '';
        return;
    }
    const addMatch = formula.match(/^\[calculated_price\]\s*\+\s*(.+)$/i);
    const mulMatch = formula.match(/^\[calculated_price\]\s*\*\s*(.+)$/i);
    if (addMatch) {
        mode.value = 'add';
        adjustValue.value = addMatch[1].trim();
        return;
    }
    if (mulMatch) {
        mode.value = 'multiply';
        adjustValue.value = mulMatch[1].trim();
        return;
    }
    mode.value = 'custom';
    adjustValue.value = formula;
}

hydrateFromProps();

watch(
    () => [props.priceFormula, props.priceCustom, props.priceTotalForced],
    () => hydrateFromProps(),
);

const form = useForm({
    price_formula: props.priceFormula ?? null,
    price_total_forced: Boolean(props.priceTotalForced),
    price_custom: null,
});

const calculatedLabel = computed(() => {
    const v = props.priceCalculated;
    if (v === null || v === undefined) {
        return '—';
    }
    return String(Math.round(Number(v)));
});

const calculated = computed(() =>
    props.priceCalculated != null ? Math.round(Number(props.priceCalculated)) : 0,
);

const builtFormula = computed(() => {
    const raw = String(adjustValue.value ?? '').trim();
    if (form.price_total_forced) {
        return raw;
    }
    if (mode.value === 'add') {
        if (!raw || raw === '0') return '';
        return `[calculated_price] + ${raw}`;
    }
    if (mode.value === 'multiply') {
        if (!raw) return '';
        return `[calculated_price] * ${raw}`;
    }
    return raw;
});

const totalPreview = computed(() => {
    const calc = calculated.value;
    const formula = builtFormula.value;
    if (!formula) {
        return Math.max(0, calc);
    }
    if (form.price_total_forced) {
        const n = Number(formula);
        if (Number.isFinite(n)) return Math.max(0, Math.round(n));
        // aperçu simple si formule pure numérique après remplacement
        const replaced = formula.replace(/\[calculated_price\]/gi, String(calc));
        try {
            // eslint-disable-next-line no-new-func
            const v = Function(`"use strict"; return (${replaced});`)();
            return Number.isFinite(Number(v)) ? Math.max(0, Math.round(Number(v))) : calc;
        } catch {
            return calc;
        }
    }
    if (mode.value === 'add') {
        const n = Number(adjustValue.value);
        return Math.max(0, calc + (Number.isFinite(n) ? Math.round(n) : 0));
    }
    if (mode.value === 'multiply') {
        const n = Number(adjustValue.value);
        return Math.max(0, Math.round(calc * (Number.isFinite(n) ? n : 1)));
    }
    const replaced = formula.replace(/\[calculated_price\]/gi, String(calc));
    try {
        // eslint-disable-next-line no-new-func
        const v = Function(`"use strict"; return (${replaced});`)();
        return Number.isFinite(Number(v)) ? Math.max(0, Math.round(Number(v))) : calc;
    } catch {
        return calc;
    }
});

function submit() {
    form.price_formula = builtFormula.value || null;
    form.price_custom = null;
    form.patch(props.updateUrl, {
        preserveScroll: true,
        onSuccess: () => notifications.success('Prix enregistré.'),
    });
}

function recalculate() {
    router.post(
        props.recalculateUrl,
        {},
        {
            preserveScroll: true,
            onSuccess: () => notifications.success('Prix recalculé.'),
        },
    );
}
</script>

<template>
    <div class="card bg-base-200 shadow-sm border border-base-300">
        <div class="card-body gap-4">
            <h2 class="card-title text-lg">Prix (kamas)</h2>
            <p v-if="formulaHint" class="text-sm text-base-content/70">{{ formulaHint }}</p>

            <div class="grid gap-3 sm:grid-cols-1 md:grid-cols-3">
                <label class="form-control w-full">
                    <span class="label-text font-medium">Prix calculé</span>
                    <input
                        type="text"
                        class="input input-bordered w-full bg-base-300/50"
                        readonly
                        :value="calculatedLabel"
                    />
                </label>

                <div class="form-control w-full gap-2">
                    <span class="label-text font-medium">Ajustement</span>
                    <div class="flex flex-wrap gap-2">
                        <label class="label cursor-pointer gap-2 py-0">
                            <input
                                v-model="mode"
                                type="radio"
                                class="radio radio-sm"
                                value="add"
                                :disabled="form.price_total_forced"
                            />
                            <span class="label-text text-sm">Ajouter</span>
                        </label>
                        <label class="label cursor-pointer gap-2 py-0">
                            <input
                                v-model="mode"
                                type="radio"
                                class="radio radio-sm"
                                value="multiply"
                                :disabled="form.price_total_forced"
                            />
                            <span class="label-text text-sm">Multiplier</span>
                        </label>
                        <label class="label cursor-pointer gap-2 py-0">
                            <input
                                v-model="mode"
                                type="radio"
                                class="radio radio-sm"
                                value="custom"
                            />
                            <span class="label-text text-sm">Formule</span>
                        </label>
                    </div>
                    <CharacteristicFormulaField
                        v-if="mode === 'custom' || form.price_total_forced"
                        v-model="adjustValue"
                        label=""
                        compact
                        placeholder="[calculated_price] * 2"
                        :preview-variables="{ calculated_price: calculated }"
                        :suggestions="[{ id: 'calculated_price', name: 'Prix calculé' }]"
                    />
                    <input
                        v-else
                        v-model="adjustValue"
                        type="text"
                        class="input input-bordered w-full"
                        :placeholder="mode === 'multiply' ? '2' : '500'"
                    />
                    <label class="label cursor-pointer justify-start gap-2 py-1">
                        <input
                            v-model="form.price_total_forced"
                            type="checkbox"
                            class="checkbox checkbox-sm"
                            @change="
                                if (form.price_total_forced) {
                                    mode = 'custom';
                                }
                            "
                        />
                        <span class="label-text text-sm">Fixer le total</span>
                    </label>
                    <span class="label-text-alt text-base-content/60">
                        Formule effective :
                        {{ builtFormula || '[calculated_price]' }}
                    </span>
                </div>

                <label class="form-control w-full">
                    <span class="label-text font-medium">Prix total</span>
                    <input
                        type="text"
                        class="input input-bordered w-full bg-base-300/50"
                        readonly
                        :value="String(totalPreview)"
                    />
                </label>
            </div>

            <div class="card-actions justify-end gap-2">
                <Btn
                    v-if="allowRecalculate"
                    type="button"
                    color="neutral"
                    variant="outline"
                    size="sm"
                    @click="recalculate"
                >
                    Actualiser le prix
                </Btn>
                <EditActionDock
                    :processing="form.processing"
                    :show-secondary="false"
                    :secondary-actions="[]"
                    :fixed-on-desktop="false"
                    @primary="submit"
                />
            </div>
        </div>
    </div>
</template>
