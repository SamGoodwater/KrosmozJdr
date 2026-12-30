<script setup>
/**
 * CreateEntityModal Organism
 *
 * @description
 * Modal de création courte : à la main, JSON (admin), ou IA (admin, types convertibles).
 * Après création, le modal d’édition s’ouvre sur la même page.
 *
 * @example
 * <CreateEntityModal open entity-type="npc" @close="close" @created="onCreated" />
 */
import { computed, nextTick, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import axios from 'axios';
import Modal from '@/Pages/Molecules/action/Modal.vue';
import Btn from '@/Pages/Atoms/action/Btn.vue';
import InputField from '@/Pages/Molecules/data-input/InputField.vue';
import TextareaField from '@/Pages/Molecules/data-input/TextareaField.vue';
import ConfirmPasswordModal from '@/Pages/Molecules/action/ConfirmPasswordModal.vue';
import EntityEditForm from './EntityEditForm.vue';
import { getEntityConfig as getRegistryEntityConfig, normalizeEntityType } from '@/Entities/entity-registry';
import { isAiConvertibleEntityType } from '@/Entities/entity-actions-config';
import { createDefaultEntityFromDescriptors, createFieldsConfigFromDescriptors } from '@/Utils/entity/descriptor-form';
import { getEntityCreateCoreFieldKeys, getEntityCreateLabel } from '@/Utils/entity/entity-create-config';
import { openCreatedEntityEditor } from '@/Utils/entity/openCreatedEntityEditor';
import { useEntitySurfaceStore } from '@/Composables/store/useEntitySurfaceStore';
import { usePermissions } from '@/Composables/permissions/usePermissions';
import { useProtectedAdminAction } from '@/Composables/auth/useProtectedAdminAction';
import { ACTION } from '@/Utils/atomic-design/actionLabels';
import { isLibraryEntityType } from '@/Utils/entity/libraryEntityTypes';

const props = defineProps({
    open: {
        type: Boolean,
        default: false
    },
    entityType: {
        type: String,
        required: true
    },
    fieldsConfig: {
        type: Object,
        default: () => ({})
    },
    defaultEntity: {
        type: Object,
        default: () => ({})
    },
    routeNameBase: {
        type: String,
        default: null
    },
    routeParamKey: {
        type: String,
        default: null
    },
    fieldSections: {
        type: Array,
        default: null,
    },
    hiddenFieldKeys: {
        type: Array,
        default: null,
    },
    showStateToolbar: {
        type: Boolean,
        default: false,
    },
    showAccessLevelsInFooter: {
        type: Boolean,
        default: false,
    },
    createAllowFieldKeys: {
        type: Array,
        default: () => [],
    },
    characteristicsGroup: {
        type: String,
        default: null,
    },
});

const emit = defineEmits(['close', 'created']);

const page = usePage();
const entitySurface = useEntitySurfaceStore();
const { isAdmin } = usePermissions();
const {
    showPasswordModal,
    passwordModalTitle,
    passwordModalMessage,
    passwordModalConfirmLabel,
    requirePassword,
    onPasswordConfirmed,
    onPasswordModalCancel,
} = useProtectedAdminAction();

const pane = ref('manual');
const aiName = ref('');
const aiBrief = ref('');
const aiBusy = ref(false);
const aiError = ref('');
const jsonText = ref('');
const jsonLocalError = ref('');
const jsonDropActive = ref(false);
const jsonFileInput = ref(null);
const jsonExampleLoading = ref(false);
const createIsPublic = ref(true);

const normalizedEntityType = computed(() => normalizeEntityType(props.entityType));
const registryEntityConfig = computed(() => getRegistryEntityConfig(props.entityType));
const showAiTab = computed(() => Boolean(isAdmin.value) && isAiConvertibleEntityType(normalizedEntityType.value));
const showJsonTab = computed(() => Boolean(isAdmin.value));
const showCreateTabs = computed(() => showAiTab.value || showJsonTab.value);
const showLibraryVisibilityChoice = computed(
    () => Boolean(isAdmin.value) && isLibraryEntityType(normalizedEntityType.value),
);
function createExtraSubmitData() {
    if (!isLibraryEntityType(normalizedEntityType.value)) {
        return null;
    }
    if (showLibraryVisibilityChoice.value) {
        return { is_public: Boolean(createIsPublic.value) };
    }
    return { is_public: false };
}

/**
 * @param {Array<{ id: number, name: string }>} rows
 * @returns {Array<{ value: string|number, label: string }>}
 */
function catalogSelectOptions(rows) {
    return (Array.isArray(rows) ? rows : []).map((row) => ({
        value: row.id,
        label: row.name,
    }));
}

/**
 * Les options de classe et de spécialisation viennent du catalogue chargé,
 * même si la page a figé une liste vide.
 *
 * @param {Record<string, object>} fields
 * @returns {Record<string, object>}
 */
function withNpcCatalogOptions(fields) {
    if (normalizeEntityType(props.entityType) !== 'npcs') return fields;
    const next = { ...fields };
    if (next.breed_id) {
        next.breed_id = {
            ...next.breed_id,
            options: catalogSelectOptions(npcCatalog.value.breeds.length ? npcCatalog.value.breeds : page.props?.breeds),
        };
    }
    if (next.specialization_id) {
        next.specialization_id = {
            ...next.specialization_id,
            options: catalogSelectOptions(
                npcCatalog.value.specializations.length
                    ? npcCatalog.value.specializations
                    : page.props?.specializations,
            ),
        };
    }
    return next;
}

async function loadNpcCatalog() {
    if (normalizeEntityType(props.entityType) !== 'npcs') return;
    if (npcCatalog.value.breeds.length && npcCatalog.value.specializations.length) return;
    try {
        const { data } = await axios.get('/entities/npcs/create-options', {
            headers: { Accept: 'application/json' },
        });
        npcCatalog.value = {
            breeds: Array.isArray(data?.breeds) ? data.breeds : [],
            specializations: Array.isArray(data?.specializations) ? data.specializations : [],
        };
    } catch {
        // La page peut déjà fournir les listes.
    }
}

watch(
    () => props.open,
    (open) => {
        if (open) {
            pane.value = 'manual';
            aiName.value = '';
            aiBrief.value = '';
            aiError.value = '';
            aiBusy.value = false;
            jsonText.value = '';
            jsonLocalError.value = '';
            jsonDropActive.value = false;
            loadNpcCatalog();
        }
    },
);

/** Listes chargées à l’ouverture : la page bibliothèque ne les porte pas. */
const npcCatalog = ref({ breeds: [], specializations: [] });

const descriptorContext = computed(() => {
    const capabilities = page.props?.auth?.user?.can || {};
    const breeds = npcCatalog.value.breeds.length ? npcCatalog.value.breeds : (page.props?.breeds || []);
    const specializations = npcCatalog.value.specializations.length
        ? npcCatalog.value.specializations
        : (page.props?.specializations || []);
    return {
        ...page.props,
        breeds,
        specializations,
        capabilities,
        meta: {
            ...page.props,
            breeds,
            specializations,
            capabilities,
        },
    };
});

const descriptorBackedFieldsConfig = computed(() => {
    const getDescriptors = registryEntityConfig.value?.getDescriptors;
    if (typeof getDescriptors !== 'function') return {};
    const descriptors = getDescriptors(descriptorContext.value) || {};
    return createFieldsConfigFromDescriptors(descriptors, descriptorContext.value);
});

const descriptorBackedDefaultEntity = computed(() => {
    const getDescriptors = registryEntityConfig.value?.getDescriptors;
    if (typeof getDescriptors !== 'function') return {};
    const descriptors = getDescriptors(descriptorContext.value) || {};
    return createDefaultEntityFromDescriptors(descriptors);
});

const NAME_FIELD = {
    type: 'text',
    label: 'Nom',
    required: true,
    group: 'Identité',
};

const mergedFieldsConfig = computed(() => {
    const custom = props.fieldsConfig || {};
    const generated = Object.keys(custom).length > 0 ? custom : (descriptorBackedFieldsConfig.value || {});
    const coreKeys = getEntityCreateCoreFieldKeys(props.entityType);
    const picked = {};
    for (const key of coreKeys) {
        if (generated[key]) {
            picked[key] = generated[key];
        }
    }
    if (!picked.name) {
        picked.name = NAME_FIELD;
    }
    return withNpcCatalogOptions(picked);
});

const entityColorVar = computed(() => {
    const map = {
        items: 'item',
        spells: 'spell',
        monsters: 'monster',
        npcs: 'npc',
        breeds: 'breed',
        consumables: 'consumable',
        resources: 'resource',
        capabilities: 'capability',
        specializations: 'specialization',
        panoplies: 'panoply',
        conditions: 'condition',
        'creature-traits': 'creature-trait',
        campaigns: 'campaign',
        scenarios: 'scenario',
        shops: 'shop',
    };
    const token = map[normalizedEntityType.value] || 'primary';
    return `var(--color-${token}-700)`;
});

const modalBodyStyle = computed(() => ({
    backgroundColor: `color-mix(in srgb, ${entityColorVar.value} 5%, var(--color-base-100))`,
    borderColor: `color-mix(in srgb, ${entityColorVar.value} 28%, var(--color-base-300))`,
    boxShadow: `0 18px 40px -30px ${entityColorVar.value}`,
    '--create-entity-accent': entityColorVar.value,
}));

const emptyEntity = computed(() => {
    return {
        id: null,
        ...descriptorBackedDefaultEntity.value,
        ...props.defaultEntity,
    };
});

const entityCreateLabel = computed(() => getEntityCreateLabel(props.entityType));

const storeRouteName = computed(() => {
    if (props.routeNameBase) {
        return `${props.routeNameBase}.store`;
    }
    return `entities.${normalizedEntityType.value}.store`;
});

const iaAction = computed(() => {
    const map = {
        monsters: 'encounter',
        spells: 'spell',
        npcs: 'npc',
        items: 'item',
        consumables: 'consumable',
    };
    return map[normalizedEntityType.value] || '';
});

const handleClose = () => {
    emit('close');
};

/**
 * Ferme la création et ouvre le modal d’édition de la fiche créée.
 *
 * @param {number|string} id
 * @param {string} [name]
 * @param {string} [via]
 */
async function finishCreate(id, name = '', via = 'manual', isPublic = undefined) {
    const entityId = Number(id);
    const payloadIsPublic = typeof isPublic === 'boolean' ? isPublic : createExtraSubmitData()?.is_public;
    emit('created', { id: entityId, via, is_public: payloadIsPublic });
    handleClose();
    await nextTick();
    openCreatedEntityEditor(entitySurface, normalizedEntityType.value, entityId, name);
}

const handleSubmit = (payload) => {
    finishCreate(payload?.id, payload?.name, 'manual', payload?.is_public);
};

const handleCancel = () => {
    handleClose();
};

function stubNameFromBrief() {
    const typed = String(aiName.value || '').trim();
    if (typed !== '') {
        return typed;
    }
    const brief = String(aiBrief.value || '').trim();
    if (brief !== '') {
        return brief.slice(0, 80);
    }
    return 'Brouillon IA';
}

async function runAiCreate() {
    const brief = String(aiBrief.value || '').trim();
    if (brief === '') {
        aiError.value = 'Indique un brief pour l’IA (rôle, niveau, ton…).';
        return;
    }
    aiBusy.value = true;
    aiError.value = '';
    try {
        const created = await axios.post(
            route(storeRouteName.value),
            {
                name: stubNameFromBrief(),
                description: brief,
                state: 'draft',
            },
            { headers: { Accept: 'application/json' } },
        );
        const id = Number(created?.data?.id);
        if (!id) {
            throw new Error('Création refusée : identifiant manquant.');
        }
        await axios.post(
            route('api.entities.ia-convert', {
                entityType: normalizedEntityType.value,
                id,
            }),
            {
                action: iaAction.value,
                brief,
                force: false,
            },
            { headers: { Accept: 'application/json' } },
        );
        await finishCreate(id, stubNameFromBrief(), 'ia');
    } catch (error) {
        if (error?.response?.status === 423) {
            aiBusy.value = false;
            requirePassword(
                'Confirmer la conversion IA',
                'Entre ton mot de passe admin pour lancer la génération.',
                'Continuer',
                () => {
                    runAiCreate();
                },
            );
            return;
        }
        const message = error?.response?.data?.message
            || error?.message
            || 'La création IA a échoué.';
        aiError.value = String(message);
    } finally {
        aiBusy.value = false;
    }
}

function submitAi() {
    requirePassword(
        'Confirmer la conversion IA',
        'Entre ton mot de passe admin pour lancer la génération.',
        'Créer avec l’IA',
        () => {
            runAiCreate();
        },
    );
}

function stubNameFromJsonPayload(payload) {
    const typed = String(aiName.value || '').trim();
    if (typed !== '') {
        return typed;
    }
    const fromPayload = payload?.name ?? payload?.monster?.name ?? payload?.npc?.name;
    if (typeof fromPayload === 'string' && fromPayload.trim() !== '') {
        return fromPayload.trim().slice(0, 80);
    }
    return 'Brouillon JSON';
}

function parseCreateJsonText() {
    const raw = String(jsonText.value || '').trim();
    if (raw === '') {
        jsonLocalError.value = 'Colle ou dépose un JSON non vide.';
        return null;
    }
    try {
        const decoded = JSON.parse(raw);
        if (!decoded || typeof decoded !== 'object' || Array.isArray(decoded)) {
            jsonLocalError.value = 'Le JSON racine doit être un objet.';
            return null;
        }
        jsonLocalError.value = '';
        return decoded;
    } catch (error) {
        jsonLocalError.value = error?.message ? `JSON invalide : ${error.message}` : 'JSON invalide.';
        return null;
    }
}

async function runJsonCreate() {
    const payload = parseCreateJsonText();
    if (!payload) {
        return;
    }
    aiBusy.value = true;
    aiError.value = '';
    try {
        const created = await axios.post(
            route(storeRouteName.value),
            {
                name: stubNameFromJsonPayload(payload),
                description: typeof payload.description === 'string' ? payload.description : '',
                state: 'draft',
            },
            { headers: { Accept: 'application/json' } },
        );
        const id = Number(created?.data?.id);
        if (!id) {
            throw new Error('Création refusée : identifiant manquant.');
        }
        await axios.post(
            route('api.entities.ia-inject', {
                entityType: normalizedEntityType.value,
                id,
            }),
            {
                ...(iaAction.value ? { action: iaAction.value } : {}),
                payload,
                force: false,
            },
            { headers: { Accept: 'application/json' } },
        );
        await finishCreate(id, stubNameFromJsonPayload(payload), 'json');
    } catch (error) {
        if (error?.response?.status === 423) {
            aiBusy.value = false;
            requirePassword(
                'Confirmer l’injection JSON',
                'Entre ton mot de passe admin pour injecter le paquet.',
                'Continuer',
                () => {
                    runJsonCreate();
                },
            );
            return;
        }
        const message = error?.response?.data?.message
            || Object.values(error?.response?.data?.errors || {})?.flat()?.[0]
            || error?.message
            || 'L’injection JSON a échoué.';
        aiError.value = String(message);
    } finally {
        aiBusy.value = false;
    }
}

function submitJsonCreate() {
    if (!parseCreateJsonText()) {
        return;
    }
    requirePassword(
        'Confirmer l’injection JSON',
        'Entre ton mot de passe admin pour créer la fiche puis injecter le JSON.',
        'Créer avec le JSON',
        () => {
            runJsonCreate();
        },
    );
}

async function loadCreateJsonExample() {
    if (jsonExampleLoading.value) return;
    jsonExampleLoading.value = true;
    jsonLocalError.value = '';
    try {
        const { data } = await axios.get(
            route('api.ia.schema', { entityType: normalizedEntityType.value }),
            { headers: { Accept: 'application/json' } },
        );
        if (data?.example && typeof data.example === 'object') {
            jsonText.value = JSON.stringify(data.example, null, 2);
        } else {
            jsonLocalError.value = 'Aucun exemple disponible pour ce type.';
        }
    } catch (error) {
        if (error?.response?.status === 423) {
            requirePassword(
                'Confirmer l’accès',
                'Entre ton mot de passe admin pour charger l’exemple.',
                'Continuer',
                () => {
                    loadCreateJsonExample();
                },
            );
            return;
        }
        jsonLocalError.value = String(
            error?.response?.data?.message || 'Impossible de charger l’exemple.',
        );
    } finally {
        jsonExampleLoading.value = false;
    }
}

function onCreateJsonFileSelected(event) {
    const file = event?.target?.files?.[0];
    if (file) {
        void readCreateJsonFile(file);
    }
    if (event?.target) {
        event.target.value = '';
    }
}

function onCreateJsonDrop(event) {
    jsonDropActive.value = false;
    const file = event?.dataTransfer?.files?.[0];
    if (file) {
        void readCreateJsonFile(file);
    }
}

async function readCreateJsonFile(file) {
    if (!file || typeof file.text !== 'function') {
        jsonLocalError.value = 'Fichier illisible.';
        return;
    }
    try {
        jsonText.value = await file.text();
        parseCreateJsonText();
    } catch {
        jsonLocalError.value = 'Impossible de lire le fichier.';
    }
}
</script>

<template>
    <Modal
        :open="open"
        size="lg"
        placement="middle-center"
        close-on-esc
        @close="handleClose"
    >
        <template #header>
            <h3 class="text-xl font-bold text-primary-100">
                Créer {{ entityCreateLabel }}
            </h3>
        </template>

        <div class="entity-create-theme rounded-(--radius-field) border p-3 space-y-3" :style="modalBodyStyle">
            <div
                v-if="showCreateTabs"
                role="tablist"
                class="tabs tabs-box tabs-sm bg-base-200/60 p-1 w-fit"
                data-testid="entity-create-tabs"
            >
                <button
                    type="button"
                    role="tab"
                    class="tab"
                    :class="{ 'tab-active': pane === 'manual' }"
                    :aria-selected="pane === 'manual' ? 'true' : 'false'"
                    data-testid="entity-create-tab-manual"
                    @click="pane = 'manual'"
                >
                    À la main
                </button>
                <button
                    v-if="showAiTab"
                    type="button"
                    role="tab"
                    class="tab"
                    :class="{ 'tab-active': pane === 'ia' }"
                    :aria-selected="pane === 'ia' ? 'true' : 'false'"
                    data-testid="entity-create-tab-ia"
                    @click="pane = 'ia'"
                >
                    Conversion IA
                </button>
                <button
                    v-if="showJsonTab"
                    type="button"
                    role="tab"
                    class="tab"
                    :class="{ 'tab-active': pane === 'json' }"
                    :aria-selected="pane === 'json' ? 'true' : 'false'"
                    data-testid="entity-create-tab-json"
                    @click="pane = 'json'"
                >
                    JSON
                </button>
            </div>

            <p class="text-sm text-base-content/80">
                Quelques champs pour démarrer. Ensuite la fenêtre
                <span class="font-medium">Modifier</span> s’ouvre pour le reste.
            </p>

            <div
                v-if="showLibraryVisibilityChoice"
                class="flex flex-wrap gap-2"
                data-testid="entity-create-visibility"
            >
                <Btn
                    size="sm"
                    :variant="createIsPublic ? '' : 'ghost'"
                    :color="createIsPublic ? 'primary' : 'neutral'"
                    @click="createIsPublic = true"
                >
                    Public
                </Btn>
                <Btn
                    size="sm"
                    :variant="!createIsPublic ? '' : 'ghost'"
                    :color="!createIsPublic ? 'primary' : 'neutral'"
                    @click="createIsPublic = false"
                >
                    Grimoire
                </Btn>
            </div>

            <div v-if="pane === 'manual'" class="max-h-[70vh] overflow-y-auto pr-2">
                <EntityEditForm
                    :entity="emptyEntity"
                    :entity-type="entityType"
                    :fields-config="mergedFieldsConfig"
                    :route-name-base="routeNameBase"
                    :route-param-key="routeParamKey"
                    :is-updating="false"
                    :hidden-field-keys="hiddenFieldKeys"
                    :show-state-toolbar="showStateToolbar"
                    :show-access-levels-in-footer="showAccessLevelsInFooter"
                    :characteristics-group="characteristicsGroup"
                    :restrict-to-field-keys="Object.keys(mergedFieldsConfig)"
                    embedded-in-modal
                    redirect-after-create
                    :get-extra-submit-data="createExtraSubmitData"
                    :shortcuts-active="open"
                    @submit="handleSubmit"
                    @cancel="handleCancel"
                />
            </div>

            <div v-else-if="pane === 'ia'" class="space-y-3">
                <InputField
                    v-model="aiName"
                    label="Nom (optionnel)"
                    placeholder="Laissé vide : l’IA invente, ou « Brouillon IA »"
                />
                <TextareaField
                    v-model="aiBrief"
                    label="Brief pour l’IA"
                    placeholder="Ex. garde Iop d’Astrub, niveau 8, brutal, pas un boss"
                    :rows="4"
                />
                <p
                    v-if="aiError"
                    class="rounded-box border border-error/40 bg-error/10 px-3 py-2 text-sm text-error"
                    data-testid="entity-create-ai-error"
                >
                    {{ aiError }}
                </p>
                <div class="flex justify-end gap-2">
                    <Btn variant="ghost" :disabled="aiBusy" @click="handleCancel">{{ ACTION.close.label }}</Btn>
                    <Btn
                        color="primary"
                        :disabled="aiBusy"
                        data-testid="entity-create-ai-submit"
                        @click="submitAi"
                    >
                        {{ aiBusy ? 'Génération…' : 'Créer avec l’IA' }}
                    </Btn>
                </div>
            </div>

            <div v-else-if="pane === 'json'" class="space-y-3" data-testid="entity-create-json-pane">
                <InputField
                    v-model="aiName"
                    label="Nom (optionnel)"
                    placeholder="Sinon repris du JSON ou « Brouillon JSON »"
                />
                <div
                    class="rounded-box border border-dashed border-base-300 bg-base-200/40 px-3 py-4 text-center text-sm"
                    :class="{ 'border-primary bg-primary/10': jsonDropActive }"
                    data-testid="entity-create-json-drop"
                    @dragenter.prevent="jsonDropActive = true"
                    @dragover.prevent="jsonDropActive = true"
                    @dragleave.prevent="jsonDropActive = false"
                    @drop.prevent="onCreateJsonDrop"
                >
                    <p class="text-base-content/80">Glisse un fichier .json ici</p>
                    <Btn
                        size="sm"
                        variant="ghost"
                        class="mt-2"
                        @click="jsonFileInput?.click()"
                    >
                        Choisir un fichier
                    </Btn>
                    <input
                        ref="jsonFileInput"
                        type="file"
                        accept=".json,application/json,text/json,text/plain"
                        class="hidden"
                        data-testid="entity-create-json-file"
                        @change="onCreateJsonFileSelected"
                    />
                </div>
                <TextareaField
                    v-model="jsonText"
                    label="Paquet JSON"
                    helper="Même structure que la réponse IA (submit_json)."
                    :rows="8"
                />
                <p
                    v-if="jsonLocalError"
                    class="text-sm text-error"
                    data-testid="entity-create-json-local-error"
                >
                    {{ jsonLocalError }}
                </p>
                <p
                    v-if="aiError"
                    class="rounded-box border border-error/40 bg-error/10 px-3 py-2 text-sm text-error"
                    data-testid="entity-create-json-error"
                >
                    {{ aiError }}
                </p>
                <div class="flex flex-wrap justify-between gap-2">
                    <Btn
                        size="sm"
                        variant="ghost"
                        :disabled="jsonExampleLoading"
                        data-testid="entity-create-json-example"
                        @click="loadCreateJsonExample"
                    >
                        {{ jsonExampleLoading ? 'Exemple…' : 'Charger un exemple' }}
                    </Btn>
                    <div class="flex gap-2">
                        <Btn variant="ghost" :disabled="aiBusy" @click="handleCancel">{{ ACTION.close.label }}</Btn>
                        <Btn
                            color="primary"
                            :disabled="aiBusy"
                            data-testid="entity-create-json-submit"
                            @click="submitJsonCreate"
                        >
                            {{ aiBusy ? 'Injection…' : 'Créer avec le JSON' }}
                        </Btn>
                    </div>
                </div>
            </div>
        </div>
    </Modal>

    <ConfirmPasswordModal
        v-model:open="showPasswordModal"
        :title="passwordModalTitle"
        :message="passwordModalMessage"
        :confirm-label="passwordModalConfirmLabel"
        @confirmed="onPasswordConfirmed"
        @cancel="onPasswordModalCancel"
    />
</template>

<style scoped lang="scss">
.entity-create-theme {
    :deep(.btn.btn-primary) {
        border-color: color-mix(in srgb, var(--create-entity-accent) 45%, var(--color-primary) 55%);
        background-color: color-mix(in srgb, var(--create-entity-accent) 40%, var(--color-primary) 60%);
        box-shadow: 0 10px 20px -16px var(--create-entity-accent);
    }
}
</style>
