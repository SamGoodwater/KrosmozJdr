<script setup>
/**
 * Éditeur compact des degrés d’un sort (onglets, propriétés, effets).
 * Enregistrement via flushAll (bulk) — pas de confirm au changement d’onglet.
 */
import { computed, watch } from 'vue';
import { getAreaHumanReadable } from '@/Utils/Entity/Areas';
import { formatPoRange } from '@/Utils/Entity/poRange.js';
import { useSpellDegreesDraft } from '@/Composables/entity/useSpellDegreesDraft.js';
import SpellDegreeEditTabs from '@/Pages/Molecules/entity/spell/SpellDegreeEditTabs.vue';
import SpellCastPropertiesGrid from '@/Pages/Molecules/entity/spell/SpellCastPropertiesGrid.vue';
import SpellEffectEditorRow from '@/Pages/Organismes/entity/SpellEffectEditorRow.vue';
import SpellDegreePropertyField from '@/Pages/Molecules/entity/spell/SpellDegreePropertyField.vue';

const props = defineProps({
    spellId: { type: Number, required: true },
    /** Payload `{ degrees, default_degree_id }` depuis l’API / Inertia. */
    spellDegrees: { type: Object, default: () => ({ degrees: [], default_degree_id: null }) },
    /** Sort de base (repli propriétés). */
    spell: { type: Object, default: null },
    effectFormOptions: { type: Object, default: () => ({}) },
    embeddedInModal: { type: Boolean, default: false },
    /**
     * Profil UI : `spell` (complet), `item` (zone, durée…) ou `passive` (effets seuls).
     * @type {'spell'|'item'|'consumable'|'passive'}
     */
    profile: {
        type: String,
        default: 'spell',
        validator: (v) => ['spell', 'item', 'consumable', 'passive'].includes(v),
    },
    /** Porteur API. */
    ownerType: {
        type: String,
        default: 'spell',
        validator: (v) => ['spell', 'item', 'consumable', 'creature-trait', 'condition'].includes(v),
    },
});

const emit = defineEmits(['changed', 'dirty-change', 'degree-added', 'degree-removed']);

const isPassiveProfile = computed(
    () =>
        props.profile === 'passive'
        || props.ownerType === 'creature-trait'
        || props.ownerType === 'condition',
);

const hidesSpellInheritance = computed(() => isItemProfile.value || isPassiveProfile.value);

const isItemProfile = computed(
    () =>
        !isPassiveProfile.value
        && (
            props.profile === 'item'
            || props.profile === 'consumable'
            || props.ownerType === 'item'
            || props.ownerType === 'consumable'
        ),
);

const draft = useSpellDegreesDraft({
    spellId: () => props.spellId,
    ownerId: () => props.spellId,
    ownerType: () => {
        if (props.ownerType === 'consumable' || props.profile === 'consumable') {
            return 'consumable';
        }
        if (props.ownerType === 'creature-trait' || props.ownerType === 'condition') {
            return props.ownerType;
        }
        return isItemProfile.value ? 'item' : props.ownerType;
    },
    spellDegrees: () => props.spellDegrees,
    spell: () => props.spell,
});

const {
    degrees,
    active,
    activeIndex,
    saving,
    errorMessage,
    dirty,
    dirtyDegreeIds,
    markDirty,
    selectDegree,
    ensureProperties,
    resolvedActive,
    addDegree,
    deleteActiveDegree,
    materializeEffects,
    flushAll,
    reloadDegrees,
} = draft;

watch(dirty, (v) => emit('dirty-change', v));
// Emit structurel (ids) seulement — un deep watch renvoyait le payload au parent qui
// réinjectait :spell-degrees et provoquait « Maximum recursive updates ».
watch(
    () =>
        (draft.degreesPayload.value?.degrees || [])
            .map((d) => Number(d?.id) || 0)
            .filter((id) => id > 0)
            .join(','),
    () => emit('changed', draft.degreesPayload.value),
);

const subEffectOptions = computed(() => props.effectFormOptions?.sub_effects ?? []);

const propertiesReadonly = computed(() => {
    const src = active.value?.properties_source || 'own';
    return src === 'previous' || src === 'spell';
});

const sourceLabel = computed(() => {
    const src = active.value?.properties_source || 'own';
    if (src === 'previous') return 'Hérité du degré précédent';
    if (src === 'spell') return 'Hérité du sort de base';
    return '';
});

const displayProperties = computed(() => {
    if (propertiesReadonly.value) {
        return resolvedActive();
    }
    return ensureProperties(active.value);
});

const propertySources = computed(() => {
    const resolved = resolvedActive();
    const out = {};
    for (const key of Object.keys(resolved)) {
        if (key.endsWith('_source')) {
            out[key.replace(/_source$/, '')] = resolved[key];
        }
    }
    return out;
});

function propertySummary(deg) {
    if (!deg || isPassiveProfile.value) return '';
    const p = draft.resolvedFor(deg);
    const parts = [];
    if (p.pa != null && p.pa !== '') {
        parts.push(isItemProfile.value ? `${p.pa} PA (Wakfu)` : `${p.pa} PA`);
    }
    if (!isItemProfile.value) {
        const poMin = p.po_min ?? '';
        const poMax = p.po_max ?? '';
        if (poMin !== '' || poMax !== '') {
            parts.push(`PO ${formatPoRange(poMin, poMax)}`);
        }
        if (p.sight_line) parts.push('LdV');
    }
    if (p.area) parts.push(getAreaHumanReadable(p.area) || p.area);
    if (p.duration) parts.push(`Durée ${p.duration}`);
    if (p.casting_time) parts.push(`Délai ${p.casting_time}`);
    return parts.join(' · ') || 'Propriétés non renseignées';
}

function ensureItemDefaults(deg) {
    if (!deg || !isItemProfile.value) return;
    const propsLocal = ensureProperties(deg);
    // Mutation conditionnelle uniquement : éviter un deep-watch → emit('changed') en boucle.
    if (propsLocal.pa_from_wakfu_reserve === true) return;
    propsLocal.pa_from_wakfu_reserve = true;
}

function onPropertiesSource(value) {
    if (!active.value) return;
    active.value.properties_source = value;
    markDirty();
}

function onPropertiesUpdate(next) {
    if (!active.value || propertiesReadonly.value) return;
    active.value.properties = { ...next };
    markDirty();
}

function addEffectRow() {
    const deg = active.value;
    if (!deg || deg.inherits_effects) return;
    const first = subEffectOptions.value[0];
    if (!first) {
        errorMessage.value = 'Référentiel d’effets indisponible.';
        return;
    }
    if (!Array.isArray(deg.rows)) deg.rows = [];
    deg.rows.push({
        sub_effect_id: first.id,
        order: deg.rows.length,
        scope: 'general',
        crit_only: false,
        logic_operator: deg.rows.length ? 'AND' : '',
        duration_formula: '',
        logic_condition: '',
        params: {
            characteristic: '',
            value_formula: '',
            value_formula_crit: '',
            life_steal_formula: '',
            creature_id: '',
            monster_id: '',
            condition_id: '',
            condition_dofusdb_id: '',
            condition_name: '',
            dispellable: false,
            cells_formula: '',
            movement_kind: 'movement',
            teleport: false,
            applies_to: 'targets',
            conditions: [],
            value_rules: [],
            value_up_to: false,
            trigger_turn: 0,
        },
        sub_effect: first,
    });
    markDirty();
}

function removeEffectRow(index) {
    const deg = active.value;
    if (!deg?.rows) return;
    deg.rows.splice(index, 1);
    markDirty();
}

function duplicateEffectRow(index) {
    const deg = active.value;
    if (!deg?.rows?.[index]) return;
    const clone = JSON.parse(JSON.stringify(deg.rows[index]));
    deg.rows.splice(index + 1, 0, clone);
    markDirty();
}

async function handleDelete() {
    if (!active.value?.id) return;
    if (!confirm('Supprimer ce degré ?')) return;
    const removedId = active.value.id;
    await deleteActiveDegree();
    emit('degree-removed', removedId);
}

async function handleAdd() {
    const result = await addDegree();
    const createdId =
        result?.degreeId ??
        degrees.value[degrees.value.length - 1]?.id ??
        null;
    if (createdId != null) {
        emit('degree-added', createdId);
    }
    if (active.value) {
        ensureItemDefaults(active.value);
        markDirty(active.value.id);
    }
}

watch(
    active,
    (deg) => {
        if (deg) ensureItemDefaults(deg);
    },
    { immediate: true },
);

defineExpose({
    flushSave: () => flushAll(),
    flushAll,
    isDirty: dirty,
    errorMessage,
    reloadDegrees,
    addDegree: handleAdd,
    deleteDegreeById: draft.deleteDegreeById,
    hasDegrees: computed(() => degrees.value.length > 0),
    degrees,
});
</script>

<template>
    <div class="space-y-3" data-cy="spell-degrees-editor" :data-profile="profile">
        <p class="text-sm text-base-content/70 max-w-2xl">
            <template v-if="isPassiveProfile">
                Un onglet = un degré (niveau requis). Les effets « Ajout » et « Retrait » modifient
                les caractéristiques de la créature qui porte ce trait ou cet état.
                « + Degré » copie le précédent.
            </template>
            <template v-else-if="isItemProfile">
                Un onglet = un degré (niveau requis). Zone, durée, délai, PA (réserve de Wakfu) et
                sous-effets — timings de l’effet complexe, distincts de l’accès général du
                consommable / équipement. « + Degré » copie le précédent.
            </template>
            <template v-else>
                Un onglet = un degré (niveau). Propriétés de lancement + sous-effets par degré.
                « + Degré » copie le précédent (champs et sous-effets).
            </template>
        </p>

        <p v-if="errorMessage" class="text-sm text-error">{{ errorMessage }}</p>

        <div v-if="!degrees.length" class="rounded-box border border-dashed border-base-300 p-4 text-sm">
            <template v-if="isPassiveProfile">
                Aucun degré d’effet. Ajoutez un premier degré pour incruster des effets.
            </template>
            <template v-else-if="isItemProfile">
                Aucun degré d’effet. Ajoutez un premier degré pour définir zone, durée et sous-effets.
            </template>
            <template v-else>
                Aucun degré. Les propriétés du sort s’appliquent telles quelles. Ajoutez un premier degré
                pour définir la progression.
            </template>
            <div class="mt-2">
                <button
                    type="button"
                    class="btn btn-sm btn-primary"
                    :disabled="saving"
                    data-cy="spell-degree-add"
                    @click="handleAdd"
                >
                    + Degré
                </button>
            </div>
        </div>

        <template v-else>
            <SpellDegreeEditTabs
                :degrees="degrees"
                :active-index="activeIndex"
                :dirty-ids="dirtyDegreeIds"
                :properties-source="active?.properties_source || 'own'"
                :saving="saving"
                :show-previous-source="!hidesSpellInheritance && activeIndex > 0"
                :show-property-sources="!isPassiveProfile"
                @select="selectDegree"
                @add="handleAdd"
                @update:properties-source="onPropertiesSource"
            />

            <div v-if="active" class="rounded-box border border-base-300 bg-base-100 p-3 space-y-3">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="w-28">
                        <label class="label text-xs py-0">Niveau requis</label>
                        <input
                            v-model.number="active.required_level"
                            type="number"
                            min="0"
                            class="input input-bordered input-sm w-full"
                            @input="markDirty"
                        />
                    </div>
                    <div class="flex-1 min-w-[12rem] text-sm text-base-content/80">
                        {{ propertySummary(active) }}
                    </div>
                    <button
                        type="button"
                        class="btn btn-ghost btn-sm text-error"
                        :disabled="saving"
                        @click="handleDelete"
                    >
                        Supprimer
                    </button>
                </div>

                <template v-if="isItemProfile">
                    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        <SpellDegreePropertyField
                            characteristic-key="area"
                            label="Zone"
                            icon="fa-solid fa-bullseye"
                        >
                            <input
                                v-model="ensureProperties(active).area"
                                type="text"
                                class="input input-bordered input-sm w-full"
                                placeholder="ex. cercle:2"
                                @input="markDirty"
                            />
                        </SpellDegreePropertyField>
                        <SpellDegreePropertyField
                            characteristic-key="duration"
                            label="Durée"
                            icon="fa-solid fa-hourglass-half"
                        >
                            <input
                                v-model="ensureProperties(active).duration"
                                type="text"
                                class="input input-bordered input-sm w-full"
                                placeholder="ex. 2"
                                @input="markDirty"
                            />
                        </SpellDegreePropertyField>
                        <SpellDegreePropertyField
                            characteristic-key="casting_time"
                            label="Délai avant effet"
                            icon="fa-solid fa-clock"
                        >
                            <input
                                v-model="ensureProperties(active).casting_time"
                                type="text"
                                class="input input-bordered input-sm w-full"
                                placeholder="ex. 0"
                                @input="markDirty"
                            />
                        </SpellDegreePropertyField>
                        <SpellDegreePropertyField
                            characteristic-key="pa"
                            label="PA (réserve Wakfu)"
                            icon="fa-solid fa-bolt"
                        >
                            <input
                                v-model="ensureProperties(active).pa"
                                type="text"
                                class="input input-bordered input-sm w-full"
                                placeholder="ex. 2"
                                @input="
                                    ensureProperties(active).pa_from_wakfu_reserve = true;
                                    markDirty();
                                "
                            />
                        </SpellDegreePropertyField>
                        <SpellDegreePropertyField
                            characteristic-key="exclude_allies"
                            label="Exclure ami·e·s"
                            icon="fa-solid fa-user-group"
                        >
                            <label class="flex cursor-pointer items-center gap-2 text-xs">
                                <input
                                    v-model="ensureProperties(active).exclude_allies"
                                    type="checkbox"
                                    class="checkbox checkbox-sm"
                                    @change="markDirty"
                                />
                                <span>Actif</span>
                            </label>
                        </SpellDegreePropertyField>
                        <SpellDegreePropertyField
                            characteristic-key="exclude_enemies"
                            label="Exclure ennemi·e·s"
                            icon="fa-solid fa-skull-crossbones"
                        >
                            <label class="flex cursor-pointer items-center gap-2 text-xs">
                                <input
                                    v-model="ensureProperties(active).exclude_enemies"
                                    type="checkbox"
                                    class="checkbox checkbox-sm"
                                    @change="markDirty"
                                />
                                <span>Actif</span>
                            </label>
                        </SpellDegreePropertyField>
                    </div>
                </template>

                <template v-else-if="!isPassiveProfile">
                    <SpellCastPropertiesGrid
                        :model-value="displayProperties"
                        :readonly="propertiesReadonly"
                        :source-label="sourceLabel"
                        :property-sources="propertySources"
                        @update:model-value="onPropertiesUpdate"
                        @dirty="markDirty"
                    />

                    <div class="grid gap-2 sm:grid-cols-2 border-t border-base-300 pt-3">
                        <SpellDegreePropertyField
                            v-for="toggle in [
                                ['cast_in_line', 'Lancer en ligne'],
                                ['cast_in_diagonal', 'Lancer en diagonale'],
                            ]"
                            :key="toggle[0]"
                            :characteristic-key="toggle[0]"
                            :label="toggle[1]"
                            icon="fa-solid fa-toggle-on"
                        >
                            <label class="flex cursor-pointer items-center gap-2 text-xs">
                                <input
                                    v-model="ensureProperties(active)[toggle[0]]"
                                    type="checkbox"
                                    class="checkbox checkbox-sm"
                                    :disabled="propertiesReadonly"
                                    @change="markDirty"
                                />
                                <span>Actif</span>
                            </label>
                        </SpellDegreePropertyField>
                    </div>
                </template>

                <div class="border-t border-base-300 pt-3 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-primary-300">
                            Sous-effets
                        </h4>
                        <div class="flex flex-wrap gap-2">
                            <label
                                v-if="!hidesSpellInheritance && activeIndex > 0"
                                class="flex items-center gap-2 text-xs cursor-pointer"
                            >
                                <input
                                    v-model="active.inherits_effects"
                                    type="checkbox"
                                    class="checkbox checkbox-sm"
                                    @change="markDirty"
                                />
                                Reprendre les sous-effets du degré précédent
                            </label>
                            <button
                                v-if="!hidesSpellInheritance && active.inherits_effects"
                                type="button"
                                class="btn btn-outline btn-xs"
                                :disabled="saving"
                                @click="materializeEffects"
                            >
                                Personnaliser les sous-effets
                            </button>
                            <button
                                v-else
                                type="button"
                                class="btn btn-primary btn-xs"
                                @click="addEffectRow"
                            >
                                + Sous-effet
                            </button>
                        </div>
                    </div>

                    <p
                        v-if="!hidesSpellInheritance && active.inherits_effects"
                        class="text-xs text-base-content/70"
                    >
                        Ce degré réutilise les sous-effets du niveau précédent. Personnalisez pour
                        les modifier.
                    </p>

                    <div
                        v-else-if="!(active.rows || []).length"
                        class="text-xs text-base-content/70 py-2"
                    >
                        Aucun sous-effet. Ajoutez une action (frapper, soigner…).
                    </div>

                    <div v-else class="space-y-2">
                        <SpellEffectEditorRow
                            v-for="(row, index) in active.rows"
                            :key="'fx-' + active.id + '-' + index"
                            :row="row"
                            :index="index"
                            :options="effectFormOptions"
                            @dirty="markDirty"
                            @duplicate="duplicateEffectRow(index)"
                            @remove="removeEffectRow(index)"
                        />
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>
