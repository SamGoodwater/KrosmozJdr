<script setup>
/**
 * EntityViewFullWrapper — Wrapper pour les vues Full affichées en page
 *
 * @description
 * Enveloppe une fiche Full avec un bouton retour liste optionnel,
 * l’état de l’entité, Historique et Journal sur PNJ / monstre, et Modifier
 * lorsque l’écriture est autorisée.
 *
 * @example
 * <EntityViewFullWrapper
 *   :show-back-button="true"
 *   back-route="entities.npcs.index"
 *   :entity="npc"
 *   show-edit
 *   show-history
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
 * @props {String} entityType - Type d’entité (npcs, monsters, spells…). Déduit de l’URL s’il manque.
 * @props {Boolean} showEdit - Affiche Modifier si l’entité est éditable
 * @props {Boolean} showHistory - Affiche Historique (fiches PNJ / monstre)
 * @emit edit - Clic sur Modifier
 */
import { computed, ref } from "vue";
import { usePage } from "@inertiajs/vue3";
import EntityListBackButton from "@/Pages/Atoms/action/EntityListBackButton.vue";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import EntityStateBadge from "@/Pages/Atoms/data-display/EntityStateBadge.vue";
import EntityStateAction from "@/Pages/Molecules/entity/EntityStateAction.vue";
import CreatureActionHistoryModal from "@/Pages/Molecules/entity/shared/CreatureActionHistoryModal.vue";
import { usePermissions } from "@/Composables/permissions/usePermissions";
import { usePlayLogStore } from "@/Composables/store/usePlayLogStore";
import { normalizeEntityType } from "@/Entities/entity-registry";

const props = defineProps({
    showBackButton: { type: Boolean, default: false },
    backRoute: { type: String, default: "" },
    backRouteParams: { type: [Object, Array], default: () => ({}) },
    backHref: { type: String, default: "" },
    backLabel: { type: String, default: "Liste" },
    entity: { type: Object, default: null },
    entityType: { type: String, default: "" },
    showEdit: { type: Boolean, default: false },
    showHistory: { type: Boolean, default: false },
});

const emit = defineEmits(["edit"]);

const page = usePage();
const historyOpen = ref(false);
const { isAuthenticated } = usePermissions();
const playLog = usePlayLogStore();

const entityState = computed(() => {
    const entity = props.entity;
    if (!entity) return null;
    return entity.state ?? entity._data?.state ?? entity.creature?.state ?? null;
});

const canUpdate = computed(() =>
    Boolean(props.showEdit && (props.entity?.can?.update ?? props.entity?._data?.can?.update)),
);

const resolvedEntityType = computed(() => {
    if (props.entityType) {
        return normalizeEntityType(props.entityType);
    }
    const match = String(page.url || "").match(/\/entities\/([^/?#]+)/);
    return match ? normalizeEntityType(match[1]) : "";
});

const canUpdateState = computed(() =>
    Boolean(props.entity?.can?.update ?? props.entity?._data?.can?.update),
);

const stateAction = computed(() => ({
    canUpdateState: canUpdateState.value,
    stateValue: entityState.value,
    showStateLabel: true,
}));

const creatureId = computed(() => {
    const entity = props.entity;
    if (!entity) return null;
    return entity.creature?.id
        ?? entity.creatureId
        ?? entity._data?.creature?.id
        ?? entity.creature_id
        ?? null;
});

const showToolbar = computed(() =>
    Boolean(entityState.value) || canUpdate.value || props.showHistory || (isAuthenticated.value && props.showHistory),
);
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
            <Btn
                v-if="isAuthenticated && showHistory"
                variant="ghost"
                data-cy="entity-full-play-log"
                @click="playLog.openPanel()"
            >
                <i class="fa-solid fa-dice-d20 mr-2" aria-hidden="true"></i>
                Journal
            </Btn>

            <div v-if="showToolbar" class="ml-auto flex items-center gap-2">
                <EntityStateAction
                    v-if="entityState && resolvedEntityType"
                    :entity-type="resolvedEntityType"
                    :entity="entity"
                    :action="stateAction"
                    display="icon-text"
                    size="sm"
                />
                <EntityStateBadge
                    v-else-if="entityState"
                    :state="entityState"
                    size="sm"
                />
                <Btn
                    v-if="showHistory && creatureId"
                    variant="ghost"
                    data-cy="entity-full-history"
                    @click="historyOpen = true"
                >
                    <i class="fa-solid fa-clock-rotate-left mr-2" aria-hidden="true"></i>
                    Historique
                </Btn>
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

        <CreatureActionHistoryModal
            v-if="showHistory"
            :open="historyOpen"
            :creature-id="creatureId"
            @close="historyOpen = false"
        />
    </div>
</template>
