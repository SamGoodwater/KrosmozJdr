<script setup>
/**
 * Visibilité Public / Grimoire et partage nominatif.
 *
 * Trois droits par personne : lecture (toujours donnée), écriture, partage.
 * Seule une personne qui a l’écriture peut la donner ou la retirer.
 *
 * @example
 * <EntityLibraryPanel entity-type="spells" :entity-id="12" :is-public="false" />
 */
import { computed, ref, watch } from "vue";
import axios from "axios";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import CheckboxCore from "@/Pages/Atoms/data-input/CheckboxCore.vue";
import InputField from "@/Pages/Molecules/data-input/InputField.vue";
import { isLibraryEntityType, normalizeLibraryEntityType } from "@/Utils/entity/libraryEntityTypes";
import { usePermissions } from "@/Composables/permissions/usePermissions";
import { useNotificationStore } from "@/Composables/store/useNotificationStore";

const props = defineProps({
    entityType: { type: String, required: true },
    entityId: { type: [Number, String], required: true },
    isPublic: { type: Boolean, default: true },
    /** `metadata` : bloc intégré aux métadonnées d’édition. */
    variant: { type: String, default: "sheet" },
});

const emit = defineEmits(["published", "visibility-changed"]);

const { isAdmin } = usePermissions();
const notifications = useNotificationStore();

const shares = ref([]);
const canShare = ref(false);
const canGrantEdit = ref(false);
/** Droits reçus du serveur : évite d’annoncer un refus pendant le chargement. */
const loaded = ref(false);
const query = ref("");
const results = ref([]);
const draft = ref({ can_edit: false, can_share: false });
/** Force le rendu des cases sur l’état du serveur après un refus. */
const renderKey = ref(0);
const busy = ref(false);
const localIsPublic = ref(Boolean(props.isPublic));

const libraryType = computed(() => normalizeLibraryEntityType(props.entityType));
const visible = computed(
    () => isLibraryEntityType(props.entityType)
        && Number(props.entityId) > 0
        && (Boolean(isAdmin.value) || !localIsPublic.value),
);
const routeParams = computed(() => ({
    entityType: libraryType.value,
    id: props.entityId,
}));

/** @param {{ shares?: Array, can_share?: boolean, can_grant_edit?: boolean }|null|undefined} data */
function applyShares(data) {
    shares.value = Array.isArray(data?.shares) ? data.shares : [];
    canShare.value = Boolean(data?.can_share);
    canGrantEdit.value = Boolean(data?.can_grant_edit);
    if (!canGrantEdit.value) {
        draft.value.can_edit = false;
    }
    renderKey.value += 1;
}

async function loadShares() {
    if (!visible.value || localIsPublic.value) {
        applyShares(null);
        return;
    }
    const { data } = await axios.get(
        route("api.entities.shares.index", routeParams.value),
        { headers: { Accept: "application/json" } },
    );
    applyShares(data);
    loaded.value = true;
}

async function searchUsers() {
    const q = String(query.value || "").trim();
    if (q.length < 2) {
        results.value = [];
        return;
    }
    const { data } = await axios.get(route("api.entities.library.users"), {
        params: { q },
        headers: { Accept: "application/json" },
    });
    results.value = Array.isArray(data?.users) ? data.users : [];
}

/**
 * @param {number} userId
 * @param {{ can_edit: boolean, can_share: boolean }} rights
 * @returns {Promise<boolean>}
 */
async function saveShare(userId, rights) {
    busy.value = true;
    try {
        const { data } = await axios.post(
            route("api.entities.share", routeParams.value),
            { user_id: userId, can_edit: rights.can_edit, can_share: rights.can_share },
            { headers: { Accept: "application/json" } },
        );
        applyShares(data);
        return true;
    } catch (error) {
        renderKey.value += 1;
        notifications.error(error?.response?.data?.message || "Partage impossible.");
        return false;
    } finally {
        busy.value = false;
    }
}

async function addUser(user) {
    if (await saveShare(user.id, draft.value)) {
        query.value = "";
        results.value = [];
        draft.value = { can_edit: false, can_share: false };
        notifications.success("Fiche partagée.");
    }
}

/**
 * @param {{ user_id: number, can_edit: boolean, can_share: boolean }} share
 * @param {"can_edit"|"can_share"} right
 * @param {boolean} value
 */
function toggleRight(share, right, value) {
    void saveShare(share.user_id, {
        can_edit: Boolean(share.can_edit),
        can_share: Boolean(share.can_share),
        [right]: Boolean(value),
    });
}

async function revoke(userId) {
    busy.value = true;
    try {
        const { data } = await axios.delete(
            route("api.entities.unshare", {
                ...routeParams.value,
                userId,
            }),
            { headers: { Accept: "application/json" } },
        );
        applyShares(data);
        if (data?.left) {
            notifications.success("Tu n’as plus de partage sur cette fiche.");
        }
    } catch (error) {
        notifications.error(error?.response?.data?.message || "Révocation impossible.");
    } finally {
        busy.value = false;
    }
}

async function setVisibility(makePublic) {
    if (Boolean(makePublic) === localIsPublic.value) {
        return;
    }
    busy.value = true;
    try {
        const { data } = await axios.patch(
            route("api.entities.library-visibility", routeParams.value),
            { is_public: Boolean(makePublic) },
            { headers: { Accept: "application/json" } },
        );
        localIsPublic.value = Boolean(data?.is_public);
        notifications.success(
            localIsPublic.value
                ? "Fiche publiée dans le catalogue public."
                : "Fiche déplacée dans le grimoire.",
        );
        emit("visibility-changed", localIsPublic.value);
        if (localIsPublic.value) {
            emit("published");
        }
        await loadShares();
    } catch (error) {
        const msg = error?.response?.data?.errors?.is_public?.[0]
            || error?.response?.data?.message
            || "Changement de visibilité impossible.";
        notifications.error(msg);
    } finally {
        busy.value = false;
    }
}

watch(
    () => [props.entityType, props.entityId, props.isPublic],
    () => {
        localIsPublic.value = Boolean(props.isPublic);
        void loadShares();
    },
    { immediate: true },
);

watch(query, () => {
    void searchUsers();
});
</script>

<template>
    <div
        v-if="visible"
        class="space-y-3"
        :class="variant === 'metadata' ? 'mt-3' : 'mt-4 rounded-box border border-base-300 p-3'"
        data-testid="entity-library-panel"
    >
        <h3 class="text-sm font-semibold text-primary-100">
            {{ variant === "metadata" ? "Grimoire et partage" : "Partage du grimoire" }}
        </h3>

        <div v-if="isAdmin" class="space-y-2">
            <p class="text-xs text-base-content/70">Visibilité de la fiche</p>
            <div class="flex flex-wrap gap-2">
                <Btn
                    size="xs"
                    :color="localIsPublic ? 'primary' : ''"
                    :variant="localIsPublic ? 'glass' : 'ghost'"
                    :aria-pressed="localIsPublic"
                    :disabled="busy"
                    data-testid="library-visibility-public"
                    @click="setVisibility(true)"
                >
                    Public
                </Btn>
                <Btn
                    size="xs"
                    :color="localIsPublic ? '' : 'primary'"
                    :variant="localIsPublic ? 'ghost' : 'glass'"
                    :aria-pressed="!localIsPublic"
                    :disabled="busy"
                    data-testid="library-visibility-private"
                    @click="setVisibility(false)"
                >
                    Grimoire
                </Btn>
            </div>
        </div>
        <p v-else class="text-xs text-base-content/70">
            {{ localIsPublic ? "Fiche du catalogue public." : "Fiche du grimoire." }}
        </p>

        <template v-if="!localIsPublic">
            <p v-if="loaded && !canShare" class="text-xs text-base-content/70">
                Le partage est réservé à la personne propriétaire et à celles qui ont le droit de partage.
            </p>
            <ul v-if="shares.length" :key="renderKey" class="space-y-2 text-sm">
                <li
                    v-for="share in shares"
                    :key="share.user_id"
                    class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1"
                    :data-testid="`library-share-${share.user_id}`"
                >
                    <span>{{ share.name }}</span>
                    <div class="flex flex-wrap items-center gap-3 text-xs">
                        <label class="flex items-center gap-1">
                            <CheckboxCore :model-value="true" size="xs" disabled />
                            Lecture
                        </label>
                        <label class="flex items-center gap-1">
                            <CheckboxCore
                                :model-value="Boolean(share.can_edit)"
                                size="xs"
                                :disabled="busy || !canGrantEdit || share.is_self"
                                data-testid="library-share-edit"
                                @update:model-value="toggleRight(share, 'can_edit', $event)"
                            />
                            Écriture
                        </label>
                        <label class="flex items-center gap-1">
                            <CheckboxCore
                                :model-value="Boolean(share.can_share)"
                                size="xs"
                                :disabled="busy || !canShare || share.is_self"
                                data-testid="library-share-share"
                                @update:model-value="toggleRight(share, 'can_share', $event)"
                            />
                            Partage
                        </label>
                        <Btn
                            v-if="share.is_self || (canShare && (canGrantEdit || !share.can_edit))"
                            size="xs"
                            variant="ghost"
                            :disabled="busy"
                            @click="revoke(share.user_id)"
                        >
                            {{ share.is_self ? "Me retirer" : "Retirer" }}
                        </Btn>
                    </div>
                </li>
            </ul>
            <div v-if="canShare" class="space-y-2">
                <InputField
                    v-model="query"
                    label="Partager avec"
                    placeholder="Pseudo (2 caractères min.)"
                    data-testid="library-share-search"
                />
                <div class="flex flex-wrap items-center gap-3 text-xs">
                    <label class="flex items-center gap-1">
                        <CheckboxCore :model-value="true" size="xs" disabled />
                        Lecture
                    </label>
                    <label class="flex items-center gap-1">
                        <CheckboxCore
                            v-model="draft.can_edit"
                            size="xs"
                            :disabled="!canGrantEdit"
                            data-testid="library-draft-edit"
                        />
                        Écriture
                    </label>
                    <label class="flex items-center gap-1">
                        <CheckboxCore v-model="draft.can_share" size="xs" data-testid="library-draft-share" />
                        Partage
                    </label>
                </div>
                <ul class="space-y-1">
                    <li v-for="user in results" :key="user.id">
                        <Btn size="xs" variant="ghost" :disabled="busy" @click="addUser(user)">{{ user.name }}</Btn>
                    </li>
                </ul>
            </div>
        </template>
    </div>
</template>
