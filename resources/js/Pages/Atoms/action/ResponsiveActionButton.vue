<script setup>
/**
 * ResponsiveActionButton Atom (Glass)
 *
 * @description
 * Bouton d’action responsive :
 * - En lg+ : bouton "classique" (texte à gauche, icône à droite)
 * - En &lt;lg : bouton icône seule ; le label s’étend en overlay uniquement
 *   au survol de ce bouton (pointeur fin), pas d’un ancêtre — accessibilité via aria-label / title.
 *
 * Contraintes:
 * - Un seul style (glass) via l’Atom `Btn`
 * - Pas de classes Tailwind dynamiques (classes explicites)
 *
 * @example
 * <ResponsiveActionButton
 *   label="Ajouter"
 *   icon="fa-solid fa-plus"
 *   color="primary"
 *   size="sm"
 *   @click="add"
 * />
 *
 * @props {String} label - Texte du bouton (fallback si slot default absent)
 * @props {String} icon - Source d’icône (FontAwesome ou chemin), obligatoire
 * @props {String} color - Couleur DaisyUI ('', 'neutral', 'primary', ...)
 * @props {String} size - Taille DaisyUI ('', 'xs', 'sm', 'md', 'lg', 'xl')
 * @props {String} type - Type HTML ('button', 'submit', 'reset', 'radio', 'checkbox')
 * @props {Boolean} disabled - Désactive le bouton
 * @props {String} id, ariaLabel, role, tabindex - hérités de commonProps
 *
 * @slot default - Contenu texte (prioritaire sur `label`)
 * @slot icon - Contenu icône (prioritaire sur `icon`)
 */
import { computed, useSlots } from "vue";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import { colorList, sizeList } from "@/Pages/Atoms/atomMap";
import { typeList } from "@/Pages/Atoms/action/actionMap";
import { getCommonProps } from "@/Utils/atomic-design/uiHelper";

const props = defineProps({
    ...getCommonProps(),
    label: {
        type: String,
        default: "",
    },
    icon: {
        type: String,
        required: true,
    },
    color: {
        type: String,
        default: "",
        validator: (v) => colorList.includes(v),
    },
    size: {
        type: String,
        default: "",
        validator: (v) => sizeList.includes(v),
    },
    type: {
        type: String,
        default: "button",
        validator: (v) => typeList.includes(v),
    },
});

const emit = defineEmits(["click"]);

const slots = useSlots();
const hasLabel = computed(() => !!props.label || !!slots.default);

function onClick(event) {
    if (props.disabled) return;
    emit("click", event);
}
</script>

<template>
    <span
        class="relative inline-flex items-center [@media(hover:hover)_and_(pointer:fine)]:[&:hover>.action-expand]:pointer-events-auto [@media(hover:hover)_and_(pointer:fine)]:[&:hover>.action-expand]:translate-x-0 [@media(hover:hover)_and_(pointer:fine)]:[&:hover>.action-expand]:scale-100 [@media(hover:hover)_and_(pointer:fine)]:[&:hover>.action-expand]:opacity-100 focus-within:[&>.action-expand]:pointer-events-auto focus-within:[&>.action-expand]:translate-x-0 focus-within:[&>.action-expand]:scale-100 focus-within:[&>.action-expand]:opacity-100"
    >
        <!-- Bouton principal :
             - <lg : icône seule
             - lg+ : texte + icône
        -->
        <Btn
            :id="id"
            :aria-label="ariaLabel || label"
            :role="role"
            :tabindex="tabindex"
            :disabled="disabled"
            :type="type"
            :color="color"
            :size="size"
            variant="glass"
            animation="glass"
            class="relative gap-2"
            :title="label || ariaLabel || undefined"
            @click="onClick"
        >
            <!-- Desktop (lg+) : texte à gauche -->
            <span class="hidden lg:inline">
                <slot>{{ label }}</slot>
            </span>

            <!-- Icône (toujours visible) -->
            <span class="inline-flex items-center justify-center">
                <slot name="icon">
                    <Icon :source="icon" :alt="label || ariaLabel || 'Action'" :size="size || 'md'" />
                </slot>
            </span>
            <!-- Fallback accessible sur tactile (&lt;lg) : label non affiché mais présent pour lecteurs d’écran -->
            <span v-if="hasLabel" class="sr-only lg:hidden">
                <slot>{{ label }}</slot>
            </span>
        </Btn>

        <!-- Overlay (&lt;lg, hover fin uniquement) : texte + icône, sans reflow ; désactivé sur tactile -->
        <span
            v-if="hasLabel && !disabled"
            class="action-expand pointer-events-none absolute right-0 top-1/2 z-50 origin-right -translate-y-1/2 translate-x-1 scale-90 opacity-0 transition-[opacity,transform] duration-200 ease-out lg:hidden"
        >
            <Btn
                :id="id ? `${id}--overlay` : ''"
                aria-label=""
                role="presentation"
                :tabindex="-1"
                :disabled="disabled"
                :type="type"
                :color="color"
                :size="size"
                variant="glass"
                animation="glass"
                class="gap-2 whitespace-nowrap"
                @click="onClick"
            >
                <span>
                    <slot>{{ label }}</slot>
                </span>
                <span class="inline-flex items-center justify-center">
                    <slot name="icon">
                        <Icon :source="icon" :alt="label || ariaLabel || 'Action'" :size="size || 'md'" />
                    </slot>
                </span>
            </Btn>
        </span>
    </span>
</template>
