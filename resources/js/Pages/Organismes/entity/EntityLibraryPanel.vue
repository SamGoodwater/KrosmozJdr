<script setup>
/**
 * Visibilité Public / Grimoire et partage nominatif.
 *
 * @example
 * <EntityLibraryPanel entity-type="spells" :entity-id="12" :is-public="false" />
 */
import { computed, ref, watch } from "vue";
import axios from "axios";
import Btn from "@/Pages/Atoms/action/Btn.vue";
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
const query = ref("");
const results = ref([]);
const permission = ref("read");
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

async function loadShares() {
    if (!visible.value || localIsPublic.value) {
        shares.value = [];
        canShare.value = false;
        return;
    }
    const { data } = await axios.get(
        route("api.entities.shares.index", routeParams.value),
        { headers: { Accept: "application/json" } },
    );
    shares.value = Array.isArray(data?.shares) ? data.shares : [];
    canShare.value = Boolean(data?.can_share);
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

async function shareWith(user, nextPermission = permission.value) {
    busy.value = true;
    try {
        const { data } = await axios.post(
            route("api.entities.share", routeParams.value),
            { user_id: user.id ?? user.user_id, permission: nextPermission },
            { headers: { Accept: "application/json" } },
        );
        shares.value = Array.isArray(data?.shares) ? data.shares : [];
        query.value = "";
        results.value = [];
        notifications.success("Fiche partagée.");
    } catch (error) {
        notifications.error(error?.response?.data?.message || "Partage impossible.");
    } finally {
        busy.value = false;
    }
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
        shares.value = Array.isArray(data?.shares) ? data.shares : [];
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
                    :variant="localIsPublic ? '' : 'ghost'"
                    :disabled="busy"
                    data-testid="library-visibility-public"
                    @click="setVisibility(true)"
                >
                    Public
                </Btn>
                <Btn
                    size="xs"
                    :variant="localIsPublic ? 'ghost' : ''"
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
            <p v-if="!canShare" class="text-xs text-base-content/70">
                Tu peux consulter cette fiche. Le partage est réservé au créateur et aux éditeurs.
            </p>
            <ul v-if="shares.length" class="space-y-1 text-sm">
                <li v-for="share in shares" :key="share.user_id" class="flex flex-wrap items-center justify-between gap-2">
                    <span>{{ share.name }} — {{ share.permission === "edit" ? "édition" : "lecture" }}</span>
                    <div v-if="canShare" class="flex flex-wrap gap-1">
                        <Btn
                            size="xs"
                            :variant="share.permission === 'read' ? '' : 'ghost'"
                            :disabled="busy"
                            @click="shareWith(share, 'read')"
                        >
                            Lecture
                        </Btn>
                        <Btn
                            size="xs"
                            :variant="share.permission === 'edit' ? '' : 'ghost'"
                            :disabled="busy"
                            @click="shareWith(share, 'edit')"
                        >
                            Édition
                        </Btn>
                        <Btn size="xs" variant="ghost" :disabled="busy" @click="revoke(share.user_id)">
                            Retirer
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
                <div class="flex gap-2">
                    <Btn size="xs" :variant="permission === 'read' ? '' : 'ghost'" @click="permission = 'read'">Lecture</Btn>
                    <Btn size="xs" :variant="permission === 'edit' ? '' : 'ghost'" @click="permission = 'edit'">Édition</Btn>
                </div>
                <ul class="space-y-1">
                    <li v-for="user in results" :key="user.id">
                        <Btn size="xs" variant="ghost" :disabled="busy" @click="shareWith(user)">{{ user.name }}</Btn>
                    </li>
                </ul>
            </div>
        </template>
    </div>
</template>
