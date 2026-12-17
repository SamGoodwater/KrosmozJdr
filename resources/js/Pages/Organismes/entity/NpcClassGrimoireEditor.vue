<script setup>
/**
 * Grimoire de classe du PNJ : une variante choisie par emplacement `breed_spell`.
 *
 * @description
 * Affiche la grille de la classe (groupes niveau/emplacement) et laisse sélectionner
 * une variante (ou aucune) par emplacement. Enregistre via `slots[]` sur
 * `entities.npcs.updateSpells` — jamais `creature_spell`.
 */
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useNotificationStore } from '@/Composables/store/useNotificationStore';
import EditActionDock from '@/Pages/Molecules/action/EditActionDock.vue';
import Btn from '@/Pages/Atoms/action/Btn.vue';
import SpellViewText from '@/Pages/Molecules/entity/spell/SpellViewText.vue';
import { Spell } from '@/Models/Entity/Spell';
import {
    breedVariantGroupTitle,
    splitBreedSpellSlotGroups,
} from '@/Utils/entity/breedSpellSlots';
import { warnDev } from '@/Utils/dev-logger';

const props = defineProps({
    entityId: { type: Number, required: true },
    /** Classe avec `spells` / `spell_slots` (pivots breed_spell). */
    breed: { type: Object, default: null },
    /** Sorts déjà choisis (`npc_spell`, pivot character_level + slot_index). */
    selectedSpells: { type: Array, default: () => [] },
    /** Niveau créature : n’affiche que les emplacements ≤ ce niveau. */
    creatureLevel: { type: [Number, String], default: null },
});

const notificationStore = useNotificationStore();

const rawBreed = computed(() => props.breed?._data ?? props.breed ?? null);

const levelNum = computed(() => {
    const n = Number(props.creatureLevel);
    return Number.isFinite(n) ? n : null;
});

const variantGroups = computed(() => {
    if (!rawBreed.value) return [];
    const groups = splitBreedSpellSlotGroups(rawBreed.value).variantGroups;
    const max = levelNum.value;
    if (max == null) return groups;
    return groups.filter((g) => Number(g.character_level) <= max);
});

/**
 * @param {object} raw
 * @returns {Spell}
 */
function asSpell(raw) {
    return raw instanceof Spell ? raw : new Spell(raw);
}

/**
 * Sélection locale : clé `level|slot` → spell_id (0 = aucun).
 * @type {import('vue').Ref<Record<string, number>>}
 */
const selection = ref({});

function slotKey(level, slot) {
    return `${Number(level)}|${Number(slot)}`;
}

function readSelectionFromProps() {
    /** @type {Record<string, number>} */
    const next = {};
    for (const g of variantGroups.value) {
        next[slotKey(g.character_level, g.slot_index)] = 0;
    }
    for (const raw of props.selectedSpells || []) {
        const pivot = raw?.pivot ?? raw?._data?.pivot ?? {};
        const level = Number(pivot.character_level ?? 0);
        const slot = Number(pivot.slot_index ?? 0);
        const id = Number(raw?.id ?? 0);
        if (level > 0 && slot > 0 && id > 0) {
            next[slotKey(level, slot)] = id;
        }
    }
    selection.value = next;
}

watch(
    () => [props.selectedSpells, variantGroups.value],
    () => readSelectionFromProps(),
    { immediate: true, deep: true },
);

const selectedCount = computed(
    () => Object.values(selection.value).filter((id) => Number(id) > 0).length,
);

const form = useForm({
    slots: [],
});

const isDirty = computed(() => {
    /** @type {Record<string, number>} */
    const baseline = {};
    for (const g of variantGroups.value) {
        baseline[slotKey(g.character_level, g.slot_index)] = 0;
    }
    for (const raw of props.selectedSpells || []) {
        const pivot = raw?.pivot ?? raw?._data?.pivot ?? {};
        const level = Number(pivot.character_level ?? 0);
        const slot = Number(pivot.slot_index ?? 0);
        const id = Number(raw?.id ?? 0);
        if (level > 0 && slot > 0 && id > 0) {
            baseline[slotKey(level, slot)] = id;
        }
    }
    const keys = new Set([...Object.keys(baseline), ...Object.keys(selection.value)]);
    for (const key of keys) {
        if (Number(baseline[key] ?? 0) !== Number(selection.value[key] ?? 0)) {
            return true;
        }
    }
    return false;
});

function buildSlotsPayload() {
    /** @type {Array<{ spell_id: number, character_level: number, slot_index: number }>} */
    const slots = [];
    for (const [key, spellId] of Object.entries(selection.value)) {
        const id = Number(spellId);
        if (!Number.isFinite(id) || id <= 0) continue;
        const [levelRaw, slotRaw] = key.split('|');
        const character_level = Number(levelRaw);
        const slot_index = Number(slotRaw);
        if (!Number.isFinite(character_level) || !Number.isFinite(slot_index)) continue;
        slots.push({ spell_id: id, character_level, slot_index });
    }
    return slots;
}

function save() {
    form.slots = buildSlotsPayload();
    form.patch(route('entities.npcs.updateSpells', props.entityId), {
        preserveScroll: true,
        onSuccess: () => {
            notificationStore.success('Grimoire du PNJ mis à jour.', {
                duration: 2500,
                placement: 'top-center',
            });
        },
        onError: (errors) => {
            notificationStore.error(
                errors?.spells || 'Erreur lors de la mise à jour du grimoire.',
                { duration: 5000, placement: 'top-center' },
            );
            warnDev('[NpcClassGrimoireEditor] erreurs', errors);
        },
    });
}

function reset() {
    readSelectionFromProps();
    form.clearErrors();
}
</script>

<template>
    <div class="npc-class-grimoire-editor space-y-3" data-cy="npc-class-grimoire-editor">
        <div v-if="!breed" class="rounded-box border border-warning/40 bg-warning/10 px-3 py-2 text-sm">
            Choisissez une classe pour composer le grimoire (variantes `breed_spell`).
        </div>

        <div
            v-else-if="!variantGroups.length"
            class="rounded-box border border-base-300 bg-base-200/40 px-3 py-2 text-sm text-base-content/70"
        >
            Cette classe n’a pas encore de grille de sorts.
        </div>

        <template v-else>
            <p class="text-xs text-base-content/60">
                Une variante par emplacement de classe ({{ selectedCount }} sélectionnée{{
                    selectedCount === 1 ? '' : 's'
                }}).
            </p>

            <ul class="m-0 list-none space-y-3 p-0">
                <li
                    v-for="group in variantGroups"
                    :key="slotKey(group.character_level, group.slot_index)"
                    class="rounded-box border border-base-300/70 bg-base-100/50 p-3"
                >
                    <p class="mb-2 text-[0.7rem] font-semibold uppercase tracking-wide text-base-content/55">
                        {{ breedVariantGroupTitle(group) }}
                    </p>
                    <div class="space-y-2">
                        <label class="flex cursor-pointer items-center gap-2 text-sm text-base-content/70">
                            <input
                                v-model.number="selection[slotKey(group.character_level, group.slot_index)]"
                                type="radio"
                                class="radio radio-sm"
                                :name="`npc-grimoire-${slotKey(group.character_level, group.slot_index)}`"
                                :value="0"
                            />
                            <span class="italic">— Aucun —</span>
                        </label>
                        <label
                            v-for="spell in group.spells || []"
                            :key="spell.id"
                            class="flex cursor-pointer items-start gap-2"
                        >
                            <input
                                v-model.number="selection[slotKey(group.character_level, group.slot_index)]"
                                type="radio"
                                class="radio radio-sm mt-1"
                                :name="`npc-grimoire-${slotKey(group.character_level, group.slot_index)}`"
                                :value="Number(spell.id)"
                            />
                            <span class="min-w-0 flex-1">
                                <SpellViewText :spell="asSpell(spell)" />
                            </span>
                        </label>
                    </div>
                </li>
            </ul>

            <div class="flex flex-wrap items-center gap-2">
                <EditActionDock
                    primary-label="Enregistrer le grimoire"
                    :processing="form.processing"
                    :disabled="!isDirty"
                    :show-secondary="false"
                    :secondary-actions="[]"
                    :fixed-on-desktop="false"
                    @primary="save"
                />
                <Btn
                    v-if="isDirty"
                    type="button"
                    variant="ghost"
                    size="sm"
                    :disabled="form.processing"
                    @click="reset"
                >
                    Annuler
                </Btn>
            </div>
        </template>
    </div>
</template>
