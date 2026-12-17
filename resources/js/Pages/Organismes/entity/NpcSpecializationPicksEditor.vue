<script setup>
/**
 * Choix de spécialisation du PNJ : style (niv. ≥ 3) + capacités / aptitudes retenues.
 *
 * @description
 * Les options viennent de la fiche liée (`capabilities` / `aptitudes` avec pivot `level`).
 * On ne propose que ce qui est accessible au niveau du PNJ. Enregistre via PATCH NPC.
 */
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useNotificationStore } from '@/Composables/store/useNotificationStore';
import EditActionDock from '@/Pages/Molecules/action/EditActionDock.vue';
import Btn from '@/Pages/Atoms/action/Btn.vue';
import SpecializationStyleChip from '@/Pages/Molecules/entity/specialization/SpecializationStyleChip.vue';
import CapabilityViewText from '@/Pages/Molecules/entity/capability/CapabilityViewText.vue';
import AptitudeViewText from '@/Pages/Molecules/entity/aptitude/AptitudeViewText.vue';
import { Capability } from '@/Models/Entity/Capability';
import { Aptitude } from '@/Models/Entity/Aptitude';
import {
    listSpecializationStyles,
    specializationSlugFromName,
} from '@/Utils/entity/specializationStyles';
import { warnDev } from '@/Utils/dev-logger';

const props = defineProps({
    entityId: { type: Number, required: true },
    specialization: { type: Object, default: null },
    /** Niveau créature (filtre pivot level). */
    creatureLevel: { type: [Number, String], default: null },
    style: { type: String, default: null },
    picks: { type: Object, default: null },
});

const notificationStore = useNotificationStore();

const rawSpe = computed(() => props.specialization?._data ?? props.specialization ?? null);

const speSlug = computed(() => specializationSlugFromName(rawSpe.value?.name));

const styleOptions = computed(() => listSpecializationStyles(speSlug.value));

const levelNum = computed(() => {
    const n = Number(props.creatureLevel);
    return Number.isFinite(n) ? n : null;
});

const styleUnlocked = computed(() => levelNum.value == null || levelNum.value >= 3);

/**
 * @param {unknown} list
 * @returns {Array<object>}
 */
function filterByLevel(list) {
    const rows = Array.isArray(list) ? list : [];
    const max = levelNum.value;
    if (max == null) return rows;
    return rows.filter((row) => {
        const pivotLevel = Number(row?.pivot?.level ?? row?._data?.pivot?.level ?? 1);
        return !Number.isFinite(pivotLevel) || pivotLevel <= max;
    });
}

const availableCapabilities = computed(() =>
    filterByLevel(rawSpe.value?.capabilities ?? []),
);

const availableAptitudes = computed(() =>
    filterByLevel(rawSpe.value?.aptitudes ?? []),
);

const selectedStyle = ref('');
/** @type {import('vue').Ref<number[]>} */
const selectedCapabilityIds = ref([]);
/** @type {import('vue').Ref<number[]>} */
const selectedAptitudeIds = ref([]);

function readFromProps() {
    selectedStyle.value = String(props.style || '').trim();
    const picks = props.picks && typeof props.picks === 'object' ? props.picks : {};
    selectedCapabilityIds.value = (Array.isArray(picks.capability_ids) ? picks.capability_ids : [])
        .map((id) => Number(id))
        .filter((id) => Number.isFinite(id) && id > 0);
    selectedAptitudeIds.value = (Array.isArray(picks.aptitude_ids) ? picks.aptitude_ids : [])
        .map((id) => Number(id))
        .filter((id) => Number.isFinite(id) && id > 0);
}

watch(
    () => [props.style, props.picks, props.specialization?.id],
    () => readFromProps(),
    { immediate: true, deep: true },
);

/**
 * Bascule un id dans une ref de liste (le template Vue unwrap les refs :
 * ne pas repasser le tableau déballé à une helper qui attend `.value`).
 *
 * @param {import('vue').Ref<number[]>} listRef
 * @param {unknown} id
 */
function toggleId(listRef, id) {
    const n = Number(id);
    if (!Number.isFinite(n) || n <= 0) return;
    const set = new Set(listRef.value);
    if (set.has(n)) set.delete(n);
    else set.add(n);
    listRef.value = [...set];
}

function toggleCapability(id) {
    toggleId(selectedCapabilityIds, id);
}

function toggleAptitude(id) {
    toggleId(selectedAptitudeIds, id);
}

/**
 * @param {object} raw
 * @returns {Capability}
 */
function asCapability(raw) {
    return raw instanceof Capability ? raw : new Capability(raw);
}

/**
 * @param {object} raw
 * @returns {Aptitude}
 */
function asAptitude(raw) {
    return raw instanceof Aptitude ? raw : new Aptitude(raw);
}

const form = useForm({
    specialization_style: null,
    specialization_picks: null,
});

const isDirty = computed(() => {
    const baselineStyle = String(props.style || '').trim();
    const picks = props.picks && typeof props.picks === 'object' ? props.picks : {};
    const baselineCaps = (Array.isArray(picks.capability_ids) ? picks.capability_ids : [])
        .map((id) => Number(id))
        .filter((id) => Number.isFinite(id) && id > 0)
        .sort((a, b) => a - b);
    const baselineApts = (Array.isArray(picks.aptitude_ids) ? picks.aptitude_ids : [])
        .map((id) => Number(id))
        .filter((id) => Number.isFinite(id) && id > 0)
        .sort((a, b) => a - b);
    const nextCaps = [...selectedCapabilityIds.value].sort((a, b) => a - b);
    const nextApts = [...selectedAptitudeIds.value].sort((a, b) => a - b);
    if (selectedStyle.value !== baselineStyle) return true;
    if (JSON.stringify(nextCaps) !== JSON.stringify(baselineCaps)) return true;
    if (JSON.stringify(nextApts) !== JSON.stringify(baselineApts)) return true;
    return false;
});

function save() {
    form.specialization_style = selectedStyle.value || null;
    form.specialization_picks = {
        capability_ids: [...selectedCapabilityIds.value],
        aptitude_ids: [...selectedAptitudeIds.value],
    };
    form.patch(route('entities.npcs.update', props.entityId), {
        preserveScroll: true,
        onSuccess: () => {
            notificationStore.success('Choix de spécialisation enregistrés.', {
                duration: 2500,
                placement: 'top-center',
            });
        },
        onError: (errors) => {
            notificationStore.error(
                errors?.specialization_picks
                    || errors?.specialization_style
                    || 'Erreur lors de l’enregistrement des choix de spécialisation.',
                { duration: 5000, placement: 'top-center' },
            );
            warnDev('[NpcSpecializationPicksEditor] erreurs', errors);
        },
    });
}

function reset() {
    readFromProps();
    form.clearErrors();
}
</script>

<template>
    <div class="npc-spe-picks-editor space-y-4" data-cy="npc-spe-picks-editor">
        <div
            v-if="!specialization"
            class="rounded-box border border-warning/40 bg-warning/10 px-3 py-2 text-sm"
        >
            Choisissez une spécialisation pour proposer un style et des options.
        </div>

        <template v-else>
            <section v-if="styleOptions.length" class="space-y-2">
                <p class="text-[0.7rem] font-semibold uppercase tracking-wide text-base-content/55">
                    Style
                    <span v-if="!styleUnlocked" class="font-normal normal-case tracking-normal text-base-content/50">
                        (disponible à partir du niveau 3)
                    </span>
                </p>
                <div class="flex flex-wrap gap-2">
                    <label class="flex cursor-pointer items-center gap-2 text-sm text-base-content/70">
                        <input
                            v-model="selectedStyle"
                            type="radio"
                            class="radio radio-sm"
                            name="npc-spe-style"
                            value=""
                            :disabled="!styleUnlocked && Boolean(style)"
                        />
                        <span class="italic">— Aucun —</span>
                    </label>
                    <label
                        v-for="token in styleOptions"
                        :key="token.key"
                        class="flex cursor-pointer items-center gap-2 rounded-box border border-base-300/60 bg-base-100/40 px-2 py-1"
                        :class="{ 'opacity-50': !styleUnlocked }"
                    >
                        <input
                            v-model="selectedStyle"
                            type="radio"
                            class="radio radio-sm"
                            name="npc-spe-style"
                            :value="token.key"
                            :disabled="!styleUnlocked"
                        />
                        <SpecializationStyleChip
                            :style-key="token.key"
                            :specialization-slug="speSlug"
                            appearance="badge"
                            size="xs"
                        />
                    </label>
                </div>
            </section>

            <section v-if="availableCapabilities.length" class="space-y-2">
                <p class="text-[0.7rem] font-semibold uppercase tracking-wide text-base-content/55">
                    Capacités retenues
                    <span class="font-normal normal-case tracking-normal text-base-content/50">
                        ({{ selectedCapabilityIds.length }} / {{ availableCapabilities.length }})
                    </span>
                </p>
                <ul class="m-0 list-none space-y-1.5 p-0">
                    <li
                        v-for="cap in availableCapabilities"
                        :key="cap.id"
                    >
                        <label class="flex cursor-pointer items-start gap-2">
                            <input
                                type="checkbox"
                                class="checkbox checkbox-sm mt-1"
                                :checked="selectedCapabilityIds.includes(Number(cap.id))"
                                @change="toggleCapability(cap.id)"
                            />
                            <span class="min-w-0 flex-1">
                                <CapabilityViewText :capability="asCapability(cap)" />
                            </span>
                        </label>
                    </li>
                </ul>
            </section>

            <section v-if="availableAptitudes.length" class="space-y-2">
                <p class="text-[0.7rem] font-semibold uppercase tracking-wide text-base-content/55">
                    Aptitudes retenues
                    <span class="font-normal normal-case tracking-normal text-base-content/50">
                        ({{ selectedAptitudeIds.length }} / {{ availableAptitudes.length }})
                    </span>
                </p>
                <ul class="m-0 list-none space-y-1.5 p-0">
                    <li
                        v-for="apt in availableAptitudes"
                        :key="apt.id"
                    >
                        <label class="flex cursor-pointer items-start gap-2">
                            <input
                                type="checkbox"
                                class="checkbox checkbox-sm mt-1"
                                :checked="selectedAptitudeIds.includes(Number(apt.id))"
                                @change="toggleAptitude(apt.id)"
                            />
                            <span class="min-w-0 flex-1">
                                <AptitudeViewText :aptitude="asAptitude(apt)" />
                            </span>
                        </label>
                    </li>
                </ul>
            </section>

            <p
                v-if="!styleOptions.length && !availableCapabilities.length && !availableAptitudes.length"
                class="text-sm text-base-content/60"
            >
                Cette spécialisation n’expose pas encore d’options sélectionnables.
            </p>

            <div class="flex flex-wrap items-center gap-2">
                <EditActionDock
                    primary-label="Enregistrer les choix"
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
