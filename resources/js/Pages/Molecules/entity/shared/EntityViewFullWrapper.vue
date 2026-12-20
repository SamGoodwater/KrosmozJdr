<script setup>
/**
 * EntityViewFullWrapper — Wrapper pour les vues Full affichées en page
 *
 * @description
 * Enveloppe une fiche Full avec un bouton retour liste optionnel,
 * l’état de l’entité et le bouton Modifier lorsque l’écriture est autorisée.
 *
 * @example
 * <EntityViewFullWrapper
 *   :show-back-button="true"
 *   back-route="entities.npcs.index"
 *   :entity="npc"
 *   show-edit
 *   @edit="goEdit"
 * >
 *   <NpcViewFull :npc="npc" />
 * </EntityViewFullWrapper>
 *
 * @props {Boolean} showBackButton - Affiche le bouton Liste
 * @props {String} backRoute - Nom de route Ziggy vers l’index
 * @props {Object|Array} backRouteParams - Params Ziggy (optionnel)
 * @props {String} backHref - URL directe (optionnel)
 * @props {String} backLabel - Libellé (défaut : « Liste »)
 * @props {Object|null} entity - Entité affichée (état + droits)
 * @props {Boolean} showEdit - Affiche Modifier si l’entité est éditable
 * @emit edit - Clic sur Modifier
 */
import { computed } from "vue";
import EntityListBackButton from "@/Pages/Atoms/action/EntityListBackButton.vue";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import EntityStateBadge from "@/Pages/Atoms/data-display/EntityStateBadge.vue";

const props = defineProps({
    showBackButton: { type: Boolean, default: false },
    backRoute: { type: String, default: "" },
    backRouteParams: { type: [Object, Array], default: () => ({}) },
    backHref: { type: String, default: "" },
    backLabel: { type: String, default: "Liste" },
    entity: { type: Object, default: null },
    showEdit: { type: Boolean, default: false },
});

const emit = defineEmits(["edit"]);

const entityState = computed(() => {
    const entity = props.entity;
    if (!entity) return null;
    return entity.state ?? entity._data?.state ?? entity.creature?.state ?? null;
});

const canUpdate = computed(() =>
    Boolean(props.showEdit && (props.entity?.can?.update ?? props.entity?._data?.can?.update)),
);

const showToolbar = computed(() => Boolean(entityState.value) || canUpdate.value);
</script>

<template>
    <div class="space-y-4" v-bind="$attrs">
        <div
            v-if="(showBackButton && (backRoute || backHref)) || showToolbar"
            class="flex flex-wrap items-center gap-2"
        >
            <EntityListBackButton
                v-if="showBackButton && (backRoute || backHref)"
                :route-name="backRoute"
                :route-params="backRouteParams"
                :href="backHref"
                :label="backLabel"
            />

            <div v-if="showToolbar" class="ml-auto flex items-center gap-2">
                <EntityStateBadge
                    v-if="entityState"
                    :state="entityState"
                    size="sm"
                />
                <Btn
                    v-if="canUpdate"
                    color="primary"
                    data-cy="entity-full-edit"
                    @click="emit('edit')"
                >
                    <i class="fa-solid fa-pen mr-2" aria-hidden="true"></i>
                    Modifier
                </Btn>
            </div>
        </div>

        <slot />
    </div>
</template>
