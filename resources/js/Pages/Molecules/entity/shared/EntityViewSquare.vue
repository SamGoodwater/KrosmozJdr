<script setup>
/**
 * EntityViewSquare — Vue carré d’entité (icône, nom optionnel, quantité).
 *
 * @description
 * Vignette carrée sans bordure ni fond par défaut. Le nom passe sous l’icône
 * à partir de la taille `md` ; en `xs` / `sm` il est masqué. La quantité peut
 * s’afficher en pastille ou à côté de la tuile. Survol / clic → vue minimale.
 *
 * @props {Object} entity
 * @props {string} entityProp - Clé passée à la vue minimale (`item`, `consumable`, `resource`)
 * @props {Object|Function} minimalComponent
 * @props {'xs'|'sm'|'md'|'lg'|'xl'} [size]
 * @props {boolean|null} [showName] - `null` = auto selon la taille
 * @props {string|number|null} [quantity]
 * @props {boolean} [quantityBeside] - Quantité à droite de la tuile (ressources)
 *
 * @example
 * <EntityViewSquare :entity="item" entity-prop="item" :minimal-component="ItemViewMinimal" size="md" />
 */
import { computed, markRaw } from "vue";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import Image from "@/Pages/Atoms/data-display/Image.vue";
import OverlayTrigger from "@/Pages/Molecules/overlay/OverlayTrigger.vue";

const SIZE_LAYOUT = Object.freeze({
    xs: {
        wrap: "w-6",
        box: "h-6 w-6",
        icon: "h-5 w-5",
        name: "mt-0.5 max-w-[3.25rem] text-[0.55rem] leading-tight",
        qty: "text-[0.55rem]",
        showName: false,
    },
    sm: {
        wrap: "w-8",
        box: "h-8 w-8",
        icon: "h-7 w-7",
        name: "mt-0.5 max-w-[4rem] text-[0.6rem] leading-tight",
        qty: "text-[0.6rem]",
        showName: false,
    },
    md: {
        wrap: "w-14",
        box: "h-12 w-12",
        icon: "h-11 w-11",
        name: "mt-1 max-w-[3.5rem] text-[0.65rem] leading-tight",
        qty: "text-xs",
        showName: true,
    },
    lg: {
        wrap: "w-[4.5rem]",
        box: "h-16 w-16",
        icon: "h-14 w-14",
        name: "mt-1 max-w-[4.5rem] text-xs leading-tight",
        qty: "text-xs",
        showName: true,
    },
    xl: {
        wrap: "w-24",
        box: "h-20 w-20",
        icon: "h-[4.5rem] w-[4.5rem]",
        name: "mt-1 max-w-[6rem] text-xs leading-tight",
        qty: "text-sm",
        showName: true,
    },
});

const props = defineProps({
    entity: { type: Object, required: true },
    entityProp: { type: String, required: true },
    minimalComponent: { type: [Object, Function], required: true },
    fallbackIcon: { type: String, default: "fa-solid fa-cube" },
    size: {
        type: String,
        default: "md",
        validator: (v) => ["xs", "sm", "md", "lg", "xl"].includes(v),
    },
    showName: { type: Boolean, default: null },
    quantity: { type: [String, Number], default: null },
    quantityBeside: { type: Boolean, default: false },
    equipped: { type: Boolean, default: false },
    tableMeta: { type: Object, default: () => ({}) },
    characteristicRuntime: { type: Object, default: null },
    hoverWidthClass: { type: String, default: "w-80 max-w-[min(92vw,22rem)]" },
    trigger: {
        type: String,
        default: "hover",
        validator: (v) => ["hover", "click"].includes(v),
    },
    /** Désactive l’aperçu Minimal (tuile cliquable d’un sélecteur). */
    overlay: { type: Boolean, default: true },
});

const layout = computed(() => SIZE_LAYOUT[props.size] || SIZE_LAYOUT.md);

const entityName = computed(() => props.entity?.name || props.entity?.title || "");

const imageSrc = computed(() => props.entity?.image || props.entity?._data?.image || null);

const nameVisible = computed(() => {
    if (props.quantityBeside) return false;
    if (props.showName === true || props.showName === false) return props.showName;
    return layout.value.showName;
});

const quantityLabel = computed(() => {
    if (props.quantity == null || props.quantity === "") return "";
    return String(props.quantity);
});

const overlayContent = computed(() => ({
    component: markRaw(props.minimalComponent),
    props: {
        [props.entityProp]: props.entity,
        showActions: true,
        displayMode: "extended",
        ...(Object.keys(props.tableMeta || {}).length > 0 ? { tableMeta: props.tableMeta } : {}),
        ...(props.characteristicRuntime != null
            ? { characteristicRuntime: props.characteristicRuntime }
            : {}),
    },
}));
</script>

<template>
    <OverlayTrigger
        v-if="overlay"
        :content="overlayContent"
        :trigger="trigger"
        placement="bottom-start"
        max-width="auto"
        :interactive="true"
        :close-on-outside="true"
        :close-on-escape="true"
        :chromeless="true"
        :panel-class="hoverWidthClass"
        :focus-trap="false"
    >
        <div
            class="entity-view-square inline-flex min-w-0 flex-col items-center"
            :class="quantityBeside ? 'flex-row items-center gap-1' : ''"
            :title="entityName"
        >
            <span
                class="relative inline-flex shrink-0 items-center justify-center"
                :class="layout.box"
            >
                <Image
                    v-if="imageSrc"
                    :src="imageSrc"
                    :alt="entityName || 'Image'"
                    fit="contain"
                    :class="layout.icon"
                />
                <Icon
                    v-else
                    :source="fallbackIcon"
                    :alt="entityName"
                    size="sm"
                    class="opacity-80"
                    :class="layout.icon"
                />
                <span
                    v-if="quantityLabel && !quantityBeside"
                    class="absolute -bottom-0.5 -right-0.5 rounded-sm bg-base-300/90 px-0.5 font-semibold leading-none text-base-content"
                    :class="layout.qty"
                >{{ quantityLabel }}</span>
                <span
                    v-if="equipped"
                    class="absolute left-0 top-0 h-1.5 w-1.5 rounded-full bg-success"
                    aria-hidden="true"
                />
            </span>
            <span
                v-if="quantityBeside && quantityLabel"
                class="font-semibold tabular-nums text-base-content/80"
                :class="layout.qty"
            >{{ quantityLabel }}</span>
            <span
                v-if="nameVisible"
                class="block truncate text-center text-base-content/80"
                :class="layout.name"
            >{{ entityName }}</span>
        </div>
    </OverlayTrigger>
    <div
        v-else
        class="entity-view-square inline-flex min-w-0 flex-col items-center"
        :class="quantityBeside ? 'flex-row items-center gap-1' : ''"
        :title="entityName"
    >
        <span
            class="relative inline-flex shrink-0 items-center justify-center"
            :class="layout.box"
        >
            <Image
                v-if="imageSrc"
                :src="imageSrc"
                :alt="entityName || 'Image'"
                fit="contain"
                :class="layout.icon"
            />
            <Icon
                v-else
                :source="fallbackIcon"
                :alt="entityName"
                size="sm"
                class="opacity-80"
                :class="layout.icon"
            />
            <span
                v-if="quantityLabel && !quantityBeside"
                class="absolute -bottom-0.5 -right-0.5 rounded-sm bg-base-300/90 px-0.5 font-semibold leading-none text-base-content"
                :class="layout.qty"
            >{{ quantityLabel }}</span>
            <span
                v-if="equipped"
                class="absolute left-0 top-0 h-1.5 w-1.5 rounded-full bg-success"
                aria-hidden="true"
            />
        </span>
        <span
            v-if="quantityBeside && quantityLabel"
            class="font-semibold tabular-nums text-base-content/80"
            :class="layout.qty"
        >{{ quantityLabel }}</span>
        <span
            v-if="nameVisible"
            class="block truncate text-center text-base-content/80"
            :class="layout.name"
        >{{ entityName }}</span>
    </div>
</template>
