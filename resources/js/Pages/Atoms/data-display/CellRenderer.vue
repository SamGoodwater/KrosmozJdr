<script setup>
/**
 * CellRenderer Atom
 *
 * @description
 * Rend une cellule de tableau à partir d'un objet `Cell{type,value,params}`.
 * Le backend est responsable des paramètres métier/visuels (ex: badge color, href).
 * 
 * Supporte également les composants personnalisés via `cell.component` et `cell.componentProps`.
 *
 * @example
 * <CellRenderer :cell="row.cells.name" />
 * 
 * @example Composant personnalisé
 * // Dans le descriptor :
 * display: {
 *   cell: {
 *     component: '@/Pages/Atoms/data-display/CustomCell.vue',
 *     props: { format: 'currency', locale: 'fr-FR' }
 *   }
 * }
 */

import { computed, defineAsyncComponent } from "vue";
import Badge from "@/Pages/Atoms/data-display/Badge.vue";
import EntityThumb from "@/Pages/Molecules/entity/shared/EntityThumb.vue";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import ElementDisplay from "@/Pages/Atoms/data-display/ElementDisplay.vue";
import AreaDisplay from "@/Pages/Molecules/entity/spell/AreaDisplay.vue";
import SpellTypeBadge from "@/Pages/Molecules/entity/spell/SpellTypeBadge.vue";
import Route from "@/Pages/Atoms/action/Route.vue";
import Tooltip from "@/Pages/Atoms/feedback/Tooltip.vue";
import CharacteristicInlineGroup from "@/Pages/Molecules/data-display/CharacteristicInlineGroup.vue";
import SpellEffectChips from "@/Pages/Molecules/entity/spell/SpellEffectChips.vue";
import { getTruncateClass } from "@/Utils/entity/text-truncate";
import { warnDev } from "@/Utils/dev-logger";
import { spellImageFilterCss } from "@/Utils/Entity/spellImageFilter";

const props = defineProps({
    cell: {
        type: Object,
        required: true,
    },
    /**
     * Couleur UI par défaut (Design System) utilisée pour les fallbacks (badge/route)
     * quand le backend ne fournit pas de `params.color`.
     */
    uiColor: {
        type: String,
        default: "primary",
    },
    /**
     * Entité complète (pour les composants personnalisés qui en ont besoin)
     */
    entity: {
        type: Object,
        default: null,
    },
    /**
     * Si fourni pour une cellule type=route, le clic appelle ce handler au lieu de naviguer.
     * Utile pour ouvrir un modal au clic sur le nom dans un tableau d'entités.
     */
    onRouteClick: {
        type: Function,
        default: null,
    },
    /**
     * Nombre de lignes max par défaut pour les cellules `chips`.
     * Peut être surchargé par cellule via `cell.params.chipsLayout.maxRows`.
     */
    chipsDefaultMaxRows: {
        type: Number,
        default: null,
    },
});

const type = computed(() => String(props.cell?.type || "text"));
const value = computed(() => props.cell?.value ?? null);
const params = computed(() => props.cell?.params || {});

const effectiveTruncateClass = computed(() => {
    const p = params.value || {};
    if (p.truncateClass) return String(p.truncateClass);
    if (p.truncate && typeof p.truncate === "object") {
        return getTruncateClass({
            context: p.truncate.context,
            scale: p.truncate.scale,
        });
    }
    return "";
});

const text = computed(() => {
    const v = value.value;
    if (v === null || typeof v === "undefined" || v === "") return "—";
    return String(v);
});

/** Filtre CSS d’icône de sort (params.imageFilter ou entité). */
const imageCssFilter = computed(() => {
    const fromParams = params.value?.imageFilter ?? params.value?.image_filter;
    if (fromParams) return spellImageFilterCss({ image_filter: fromParams });
    if (props.entity) return spellImageFilterCss(props.entity);
    return "";
});

/**
 * Détection des booléens affichés en badge (actuellement "Oui/Non") pour les compacter en icône.
 *
 * IMPORTANT: on évite d'inférer à partir de `filterValue` car certaines colonnes "enum"
 * (ex: rareté) peuvent utiliser des codes numériques qui ne sont PAS des booléens.
 *
 * Possibilité d'override serveur: `params.boolean === true` et `params.booleanValue` (true/false/1/0).
 */
const boolBadgeValue = computed(() => {
    if (type.value !== "badge") return null;

    // Override explicite si le backend le fournit
    if (params.value?.boolean === true) {
        const v = params.value?.booleanValue;
        const s = String(v ?? "").toLowerCase();
        if (s === "1" || s === "true") return true;
        if (s === "0" || s === "false") return false;
    }

    // Heuristique locale stricte: uniquement "Oui/Non"
    const t = text.value.toLowerCase();
    if (t === "oui") return true;
    if (t === "non") return false;
    return null;
});

const isBooleanBadge = computed(() => boolBadgeValue.value !== null);

// Support des composants personnalisés
const asyncComponents = import.meta.glob("@/Pages/**/*.vue");

const customComponent = computed(() => {
    const component = params.value?.component || props.cell?.component;
    if (!component) return null;
    
    // Si c'est déjà un composant Vue, l'utiliser directement
    if (typeof component === 'object' && (component.__name || component.render || component.setup || component.template)) {
        return component;
    }
    
    // Sinon, c'est un chemin string, créer un composant asynchrone
    if (typeof component === 'string') {
        const loader = asyncComponents[component];
        if (!loader) {
            warnDev("[CellRenderer] composant de cellule inconnu:", component);
            return null;
        }
        return defineAsyncComponent(loader);
    }
    
    return null;
});

const customComponentProps = computed(() => {
    const componentProps = params.value?.componentProps || props.cell?.componentProps || {};
    
    // Si c'est une fonction, l'appeler avec la valeur et l'entité
    if (typeof componentProps === 'function') {
        return componentProps(value.value, props.entity, params.value);
    }
    
    // Sinon, c'est un objet statique
    const propsObj = { ...componentProps };
    
    // Ajouter la valeur si passValue est true (par défaut)
    if (params.value?.passValue !== false && componentProps.passValue !== false) {
        propsObj.value = value.value;
    }
    
    // Ajouter l'entité si passEntity est true
    if (params.value?.passEntity || componentProps.passEntity) {
        propsObj.entity = props.entity;
    }
    
    return propsObj;
});

const hasCustomComponent = computed(() => customComponent.value !== null);

const chipsMaxRows = computed(() => {
    const raw =
        params.value?.chipsLayout?.maxRows ??
        params.value?.maxRows ??
        props.chipsDefaultMaxRows;
    const n = Number(raw);
    return Number.isFinite(n) && n > 0 ? Math.floor(n) : null;
});

const chipsUseColumnFlow = computed(() => Boolean(chipsMaxRows.value));
</script>

<template>
    <!-- Composant personnalisé -->
    <component
        v-if="hasCustomComponent"
        :is="customComponent"
        v-bind="customComponentProps"
    />

    <!-- Types de sort (badges icône + teinte ; PNG breed_orientations via spellTypeVisual) -->
    <span
        v-else-if="type === 'spell_types'"
        class="inline-flex flex-wrap items-center gap-1"
        data-no-row-select
    >
        <SpellTypeBadge
            v-for="(it, idx) in params.items || []"
            :key="String(it.id ?? idx)"
            :name="it.name"
            :color="it.color"
            :icon-hint="it.icon ?? null"
        />
    </span>

    <!-- Types standards -->
    <span v-else-if="type === 'badge'">
        <span v-if="isBooleanBadge" class="inline-flex items-center justify-center">
                <Icon
                    :source="boolBadgeValue ? 'fa-solid fa-check' : 'fa-solid fa-xmark'"
                    :alt="boolBadgeValue ? 'Oui' : 'Non'"
                    size="sm"
                    :class="boolBadgeValue ? 'text-success-800' : 'text-error-800'"
                />
                <span class="sr-only">{{ boolBadgeValue ? "Oui" : "Non" }}</span>
        </span>

        <Tooltip
            v-else-if="params.tooltip || effectiveTruncateClass"
            class="inline-block align-middle"
            :content="String(params.tooltip || text)"
            placement="top"
        >
            <Badge
                :color="params.color || uiColor"
                :auto-label="params.autoLabel || ''"
                :auto-scheme="params.autoScheme || undefined"
                :auto-tone="params.autoTone || undefined"
                :glassy="Boolean(params.glassy)"
                :variant="params.variant || undefined"
                :strong="Boolean(params.strong)"
                :text-color="params.textColor || ''"
                size="sm"
                :class="effectiveTruncateClass"
            >
                {{ text }}
            </Badge>
        </Tooltip>

        <Badge
            v-else
            :color="params.color || uiColor"
            :auto-label="params.autoLabel || ''"
            :auto-scheme="params.autoScheme || undefined"
            :auto-tone="params.autoTone || undefined"
            :glassy="Boolean(params.glassy)"
            :variant="params.variant || undefined"
            :strong="Boolean(params.strong)"
            :text-color="params.textColor || ''"
            size="sm"
        >
            {{ text }}
        </Badge>
    </span>

    <span v-else-if="type === 'icon'" class="inline-flex items-center justify-center">
        <Icon
            v-if="value"
            :source="String(value)"
            :alt="params.alt || 'Icône'"
            size="sm"
        />
        <span v-else class="text-base-content/40">—</span>
    </span>

    <span v-else-if="type === 'image'" class="inline-flex items-center justify-center">
        <EntityThumb
            size="table"
            :src="value ? String(value) : ''"
            :label="params.alt || params.searchValue || 'Entité'"
            :alt="params.alt || 'Image'"
            :css-filter="imageCssFilter"
        />
    </span>

    <span v-else-if="type === 'route'">
        <!-- Clic personnalisé : span cliquable au lieu de lien (ex: ouvrir modal) -->
        <Tooltip
            v-if="onRouteClick && params.href"
            class="inline-block align-middle cursor-pointer"
            :content="String(params.tooltip || text)"
            placement="top"
        >
            <span
                :class="['link link-' + (uiColor || 'primary') + ' link-hover', effectiveTruncateClass]"
                @click.prevent="onRouteClick($event)"
            >
                {{ text }}
            </span>
        </Tooltip>

        <span
            v-else-if="onRouteClick"
            :class="['link link-' + (uiColor || 'primary') + ' link-hover cursor-pointer', effectiveTruncateClass]"
            @click.prevent="onRouteClick($event)"
        >
            {{ text }}
        </span>

        <Tooltip
            v-else-if="params.href && (params.tooltip || effectiveTruncateClass)"
            class="inline-block align-middle"
            :content="String(params.tooltip || text)"
            placement="top"
        >
            <Route
                :href="String(params.href)"
                :target="params.target || undefined"
                :color="uiColor"
                hover
            >
                <span :class="effectiveTruncateClass">{{ text }}</span>
            </Route>
        </Tooltip>

        <Route
            v-else-if="params.href"
            :href="String(params.href)"
            :target="params.target || undefined"
            :color="uiColor"
            hover
        >
            <span v-if="effectiveTruncateClass" :class="effectiveTruncateClass">{{ text }}</span>
            <template v-else>{{ text }}</template>
        </Route>

        <Tooltip
            v-else-if="params.tooltip || effectiveTruncateClass"
            class="inline-block align-middle"
            :content="String(params.tooltip || text)"
            placement="top"
        >
            <span :class="effectiveTruncateClass">{{ text }}</span>
        </Tooltip>

        <span v-else>{{ text }}</span>
    </span>

    <!-- element : badge élément avec dégradé et icône -->
    <ElementDisplay
        v-else-if="type === 'element'"
        :element="params.element ?? value ?? 0"
        size="sm"
    />

    <!-- area : zone d'effet (icône + court + tooltip schéma) -->
    <AreaDisplay
        v-else-if="type === 'area'"
        :area="params.area != null ? String(params.area) : String(value ?? '')"
    />

    <!-- spell_effects : effets du sort avec onglets par palier (niveau créature / degré) -->
    <SpellEffectChips
        v-else-if="type === 'spell_effects'"
        :items="params.items || []"
        :label-mode="params.chipsLayout?.labelMode || 'full'"
        :layout="params.chipsLayout?.layout === 'minimal' ? 'minimal' : 'default'"
        :creature-level="params.creatureLevel ?? null"
    />

    <!-- chips : colonnes résumées (icône + valeur avec tooltip par item) -->
    <CharacteristicInlineGroup
        v-else-if="type === 'chips'"
        :items="params.items || []"
        :max-rows="chipsUseColumnFlow ? chipsMaxRows : null"
        :label-mode="params.chipsLayout?.labelMode || 'full'"
    />

    <!-- text (+ vignette optionnelle via params.thumb) -->
    <span v-else class="inline-flex max-w-full min-w-0 items-center gap-1.5">
        <EntityThumb
            v-if="params.thumb"
            size="table"
            :src="String(params.thumb)"
            :label="String(params.thumbAlt || text)"
            :alt="String(params.thumbAlt || text)"
            class="shrink-0"
        />
        <Tooltip
            v-if="params.tooltip || effectiveTruncateClass"
            class="inline-block min-w-0 align-middle"
            :content="String(params.tooltip || text)"
            placement="top"
        >
            <span :class="effectiveTruncateClass">{{ text }}</span>
        </Tooltip>
        <span v-else class="min-w-0 truncate">{{ text }}</span>
    </span>
</template>


