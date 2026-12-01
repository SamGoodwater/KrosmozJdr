<script setup>
defineOptions({ inheritAttrs: false });

/**
 * CheckboxCore Atom (DaisyUI, Atomic Design)
 *
 * @description
 * Atom de base pour les champs checkbox, stylé DaisyUI, sans gestion de label ni de layout.
 * - Props : v-model, disabled, readonly, required, etc.
 * - Accessibilité : id, ariaLabel, role, tabindex, aria-invalid, etc.
 * - Utilise getInputStyle pour les classes DaisyUI/Tailwind
 * - Slot par défaut : checkbox natif
 * - Gestion des attributs spécifiques aux checkboxes : indeterminate, checked
 * - Support des utilitaires custom (shadow, backdrop, opacity, rounded)
 * - Support de la prop `style` (objet) et `variant` (string)
 * - CheckboxCore ne supporte pas les labels inline (pas de labelFloating, labelInStart, labelInEnd)
 *
 * @see https://daisyui.com/components/checkbox/
 * @version DaisyUI v5.x
 *
 * @example
 * <CheckboxCore v-model="checked" />
 * <CheckboxCore v-model="checked" color="primary" size="lg" />
 * <CheckboxCore v-model="checked" variant="glass" rounded="lg" />
 * 
 * // Avec objet style
 * <CheckboxCore 
 *   v-model="checked" 
 *   :inputStyle="{ variant: 'glass', color: 'primary', size: 'md', animation: 'pulse' }" 
 * />
 *
 * @props {Boolean|Array} modelValue - v-model (boolean pour single, array pour multiple)
 * @props {String} value - Valeur du checkbox (pour les groupes)
 * @props {Boolean} disabled, readonly, required
 * @props {String} color, size, variant
 * @props {String|Object} inputStyle - Style d'input (string ou objet avec variant, size, color, animation)
 * @props {String|Boolean} animation - Animation Tailwind ou booléen
 * @props {String} id, ariaLabel, role, tabindex
 * @props {Boolean|String} aria-invalid - État de validation pour l'accessibilité
 * @props {String} shadow, backdrop, opacity, rounded - utilitaires custom
 * @slot default - checkbox natif (optionnel)
 */

// ------------------------------------------
// 📦 Import des outils
// ------------------------------------------
import { computed, ref, watch, useAttrs } from 'vue'
import { getInputStyle } from '@/Composables/form/useInputStyle'
import useInputProps from '@/Composables/form/useInputProps'
import { getInputPropsDefinition } from '@/Utils/atomic-design/inputHelper'
import { mergeClasses } from '@/Utils/atomic-design/uiHelper'

// ------------------------------------------
// 🔧 Définition des props + emits
// ------------------------------------------
const props = defineProps(getInputPropsDefinition('checkbox', 'core'))
const emit = defineEmits(['update:modelValue', 'update:model-value'])
const $attrs = useAttrs()

// ------------------------------------------
// ⚙️ Attributs HTML + événements natifs filtrés
// ------------------------------------------
const { inputAttrs, listeners } = useInputProps(props, $attrs, emit, 'checkbox', 'core')

/**
 * Important: CheckboxCore gère lui-même l'événement `input` pour émettre un booléen
 * via `e.target.checked`.
 *
 * Le système unifié `useInputField` attache aussi un listener `input` générique
 * (basé sur `e.target.value`) pour les inputs texte, ce qui provoque une double
 * émission (ex: "on") et casse la validation backend `boolean`.
 *
 * On filtre donc `input` (et `change` au besoin) des listeners reçus.
 */
const safeListeners = computed(() => {
    const l = (listeners && typeof listeners === 'object' && 'value' in listeners)
        ? (listeners.value || {})
        : (listeners || {});

    // eslint-disable-next-line no-unused-vars
    const { input, change, ...rest } = l;
    return rest;
});

// ------------------------------------------
// 🎨 Style dynamique basé sur variant, color, etc.
// ------------------------------------------
const atomClasses = computed(() =>
  mergeClasses(
        getInputStyle('checkbox', {
            variant: props.variant,
            color: props.color,
            size: props.size,
            animation: props.animation,
      ...(typeof props.inputStyle === 'object' && props.inputStyle !== null ? props.inputStyle : {}),
      ...(typeof props.inputStyle === 'string' ? { variant: props.inputStyle } : {})
    }, false)
  )
)

// ------------------------------------------
// 🎯 Gestion du v-model pour checkbox
// ------------------------------------------
const isChecked = computed({
    get() {
        if (Array.isArray(props.modelValue)) {
            // Mode multiple : vérifier si la valeur est dans l'array
            return props.modelValue.includes(props.value);
        } else {
            // Mode single : valeur booléenne
            return !!props.modelValue;
        }
    },
    set(value) {
        if (Array.isArray(props.modelValue)) {
            // Mode multiple : ajouter/retirer de l'array
            const newValue = [...props.modelValue];
            if (value) {
                if (!newValue.includes(props.value)) {
                    newValue.push(props.value);
                }
            } else {
                const index = newValue.indexOf(props.value);
                if (index > -1) {
                    newValue.splice(index, 1);
                }
            }
            emit('update:modelValue', newValue);
            emit('update:model-value', newValue);
        } else {
            // Mode single : émettre la valeur booléenne
            emit('update:modelValue', value);
            emit('update:model-value', value);
        }
    }
});

// ------------------------------------------
// 🔄 Gestion de l'état indeterminate
// ------------------------------------------
const computedIndeterminate = computed(() => {
    if (Array.isArray(props.modelValue)) {
        // Pour les arrays, indeterminate si certains éléments sont sélectionnés mais pas tous
        const allValues = props.options || [];
        const selectedCount = props.modelValue.length;
        return selectedCount > 0 && selectedCount < allValues.length;
    }
    return false;
});

/**
 * Indeterminate effectif:
 * - support du mode "array" (calculé)
 * - support d'un override explicite via la prop `indeterminate` (utile pour des checkboxes contrôlées)
 */
const effectiveIndeterminate = computed(() => {
    return Boolean(props.indeterminate) || Boolean(computedIndeterminate.value);
});

const checkboxRef = ref(null);

// Mise à jour de l'état indeterminate sur le DOM
watch(effectiveIndeterminate, (value) => {
    if (checkboxRef.value) {
        checkboxRef.value.indeterminate = value;
    }
}, { immediate: true });

// ------------------------------------------
// 🎯 Gestion des événements
// ------------------------------------------
function onInput(e) {
    isChecked.value = e.target.checked;
}

function onKeydown(e) {
    if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        isChecked.value = !isChecked.value;
    }
}
</script>

<template>
    <!-- 🧱 Checkbox simple sans label (CheckboxCore ne supporte pas les labels inline/floating) -->
    <input
        ref="checkboxRef"
        type="checkbox"
        v-bind="inputAttrs"
        v-on="safeListeners"
        :class="atomClasses"
        :checked="isChecked"
        :indeterminate="effectiveIndeterminate"
        @input="onInput"
        @keydown="onKeydown"
    />
</template>

<style scoped lang="scss">
// CheckboxCore : DaisyUI 5 gère fond (`--input-color`) + tick (`currentColor`).
// On n’impose plus de `background-color` sur les variants glass/outline/etc. :
// ça écrasait le fond `:checked` et rendait le tick illisible en thème sombre.

input[type="checkbox"].checkbox {
    outline: none;
    cursor: pointer;
    transition: transform 0.2s ease-in-out, background-color 0.2s ease-in-out, box-shadow 0.2s ease-in-out;

    &:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }

    // Filet de sécurité : si un utilitaire Tailwind a forcé un fond transparent,
    // rétablir le fond sémantique DaisyUI une fois coché.
    &:checked,
    &[aria-checked="true"] {
        background-color: var(--input-color, var(--color-primary));
        border-color: var(--input-color, var(--color-primary));
    }

    &:indeterminate,
    &[aria-checked="mixed"] {
        background-color: var(--input-color, var(--color-primary));
        border-color: var(--input-color, var(--color-primary));
    }
}
</style>
