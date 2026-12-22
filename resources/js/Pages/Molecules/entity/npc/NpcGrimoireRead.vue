<script setup>
/**
 * Grilles Full des sorts, capacités et aptitudes d’un PNJ.
 *
 * @description
 * Tuiles carrées assez grandes, nom sous l’icône. Classe et spécialisation
 * occupent les premiers slots ; les ajouts suivent, avec une teinte distincte.
 * Survol : vue minimale. Clic : liste des variantes, comme un emplacement du paperdoll.
 * Dernier slot : Ajouter (bibliothèque sorts, capacités ou aptitudes).
 * Un toggle montre tout le grimoire de classe, toutes les capacités ou toutes les aptitudes
 * de progression : les paliers pas encore atteints restent grisés, et on peut choisir d’avance.
 * `layout="sheet"` place les sorts au-dessus des capacités, et les aptitudes
 * à droite sur un quart de la largeur. Sans assez de place : sorts, capacités, puis aptitudes.
 *
 * @props {number} npcId
 * @props {Object} [grimoire]
 * @props {boolean} [canEdit]
 * @props {Object} [tableMeta]
 * @props {Object|null} [characteristicRuntime]
 * @props {number|string|null} [levelEffective]
 * @props {'stack'|'sheet'} [layout]
 *
 * @example
 * <NpcGrimoireRead :npc-id="38" :grimoire="npc.grimoire" can-edit />
 * <NpcGrimoireRead :npc-id="38" :grimoire="npc.grimoire" layout="sheet" can-edit />
 */
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import SpellViewSquare from "@/Pages/Molecules/entity/spell/SpellViewSquare.vue";
import CapabilityViewSquare from "@/Pages/Molecules/entity/capability/CapabilityViewSquare.vue";
import AptitudeViewSquare from "@/Pages/Molecules/entity/aptitude/AptitudeViewSquare.vue";
import EntityRelationPickerModal from "@/Pages/Organismes/entity/EntityRelationPickerModal.vue";
import { Spell } from "@/Models/Entity/Spell";
import { Capability } from "@/Models/Entity/Capability";
import { Aptitude } from "@/Models/Entity/Aptitude";
import { useNotificationStore } from "@/Composables/store/useNotificationStore";
import { useEntitySurfaceStore } from "@/Composables/store/useEntitySurfaceStore";
import { creatureKitErrorMessage, creatureKitRequest } from "@/Utils/entity/creatureKitRequest";
import { kitPickerInitialFilters, npcGrimoireOriginLabel, npcGrimoireSlots } from "@/Utils/entity/npcGrimoireGrid";

const props = defineProps({
    npcId: { type: Number, required: true },
    grimoire: { type: Object, default: () => ({}) },
    canEdit: { type: Boolean, default: false },
    tableMeta: { type: Object, default: () => ({}) },
    characteristicRuntime: { type: Object, default: null },
    levelEffective: { type: [Number, String], default: null },
    layout: {
        type: String,
        default: "stack",
        validator: (value) => ["stack", "sheet"].includes(value),
    },
});

const emit = defineEmits(["grimoire-changed"]);

const notificationStore = useNotificationStore();
const surfaceStore = useEntitySurfaceStore();
const localGrimoire = ref(normalizeGrimoire(props.grimoire));
const busy = ref(false);
const picker = ref(null);
const addKind = ref("");
const addOpen = ref(false);
const showAllClassSpells = ref(false);
const showAllCapabilities = ref(false);
const showAllAptitudes = ref(false);
const showAptitudes = computed(() => aptitudeSlots.value.length > 0 || props.canEdit);
const sheetLayout = computed(() => props.layout === "sheet");
const rootClass = computed(() => {
    if (!sheetLayout.value) return "npc-grimoire-read space-y-4";
    if (!showAptitudes.value) return "npc-grimoire-read grid grid-cols-1 gap-4";
    return "npc-grimoire-read grid grid-cols-1 gap-4 xl:grid-cols-[minmax(0,3fr)_minmax(0,1fr)] xl:grid-rows-[auto_auto]";
});
const spellsClass = computed(() =>
    sheetLayout.value && showAptitudes.value ? "space-y-2 xl:col-start-1 xl:row-start-1" : "space-y-2",
);
const capabilitiesClass = computed(() =>
    sheetLayout.value && showAptitudes.value ? "space-y-2 xl:col-start-1 xl:row-start-2" : "space-y-2",
);
const aptitudesClass = computed(() =>
    sheetLayout.value && showAptitudes.value
        ? "space-y-2 xl:col-start-2 xl:row-start-1 xl:row-span-2"
        : "space-y-2",
);

watch(
    () => props.grimoire,
    (next) => {
        localGrimoire.value = normalizeGrimoire(next);
    },
);

const spellSlots = computed(() =>
    npcGrimoireSlots(
        localGrimoire.value.class_spells,
        localGrimoire.value.extra_spells,
        props.levelEffective,
        showAllClassSpells.value,
    ),
);
const capabilitySlots = computed(() =>
    npcGrimoireSlots(
        localGrimoire.value.capabilities,
        localGrimoire.value.extra_capabilities,
        props.levelEffective,
        showAllCapabilities.value,
    ),
);
const aptitudeSlots = computed(() =>
    npcGrimoireSlots(
        localGrimoire.value.aptitudes,
        localGrimoire.value.extra_aptitudes,
        props.levelEffective,
        showAllAptitudes.value,
    ),
);

const addEntityTypes = computed(() => {
    if (addKind.value === "capabilities") return ["capabilities"];
    if (addKind.value === "aptitudes") return ["aptitudes"];
    return ["spells"];
});
const addBlacklist = computed(() => {
    if (addKind.value === "capabilities") {
        return {
            capabilities: [
                ...localGrimoire.value.capabilities.map((row) => Number(row.id)).filter((id) => id > 0),
                ...localGrimoire.value.extra_capabilities.map((row) => Number(row.id)),
            ],
        };
    }
    if (addKind.value === "aptitudes") {
        return {
            aptitudes: [
                ...localGrimoire.value.aptitudes.map((row) => Number(row.id)).filter((id) => id > 0),
                ...localGrimoire.value.extra_aptitudes.map((row) => Number(row.id)),
            ],
        };
    }
    return {
        spells: [
            ...localGrimoire.value.class_spells.map((row) => Number(row.spell_id)),
            ...localGrimoire.value.extra_spells.map((row) => Number(row.spell_id)),
        ],
    };
});
const addItemLabel = computed(() => {
    if (addKind.value === "capabilities") return "capacité";
    if (addKind.value === "aptitudes") return "aptitude";
    return "sort";
});
const addItemLabelPlural = computed(() => {
    if (addKind.value === "capabilities") return "capacités";
    if (addKind.value === "aptitudes") return "aptitudes";
    return "sorts";
});

/**
 * @param {object|null|undefined} raw
 */
function normalizeGrimoire(raw) {
    const source = raw && typeof raw === "object" ? raw : {};
    return {
        class_spells: Array.isArray(source.class_spells) ? source.class_spells : [],
        extra_spells: Array.isArray(source.extra_spells) ? source.extra_spells : [],
        capabilities: Array.isArray(source.capabilities) ? source.capabilities : [],
        extra_capabilities: Array.isArray(source.extra_capabilities) ? source.extra_capabilities : [],
        aptitudes: Array.isArray(source.aptitudes) ? source.aptitudes : [],
        extra_aptitudes: Array.isArray(source.extra_aptitudes) ? source.extra_aptitudes : [],
    };
}

function spellModel(row) {
    const raw = row?.spell ?? row;
    return raw instanceof Spell ? raw : new Spell(raw);
}

function capabilityModel(row) {
    const raw = row?.capability ?? row;
    if (row?.pending) {
        return new Capability({ id: 0, name: "À choisir", ...(raw && typeof raw === "object" ? raw : {}) });
    }
    return raw instanceof Capability ? raw : new Capability(raw);
}

function aptitudeModel(row) {
    const raw = row?.aptitude ?? row;
    if (row?.pending) {
        return new Aptitude({ id: 0, name: "À choisir", ...(raw && typeof raw === "object" ? raw : {}) });
    }
    return raw instanceof Aptitude ? raw : new Aptitude(raw);
}

/**
 * @param {object} row
 * @returns {string}
 */
function originCaption(row) {
    const origin = npcGrimoireOriginLabel(row);
    if (!row?.inactive) return origin;
    const level = Number(row.acquired_level ?? row.character_level ?? 0);
    return Number.isFinite(level) && level > 0 ? `${origin} · niv. ${level}` : origin;
}

/**
 * @param {MouseEvent} event
 * @param {"spell"|"capability"|"aptitude"} kind
 * @param {object} row
 */
function openPicker(event, kind, row) {
    event.preventDefault();
    event.stopPropagation();
    const variants = Array.isArray(row?.variants) ? row.variants : [];
    picker.value = {
        kind,
        row,
        variants,
        x: Math.min(event.clientX, window.innerWidth - 240),
        y: Math.min(event.clientY, window.innerHeight - 180),
    };
}

function closePicker() {
    picker.value = null;
}

function openAdd(kind) {
    addKind.value = kind;
    addOpen.value = true;
}

/**
 * @param {object} payload
 */
function applyPayload(payload) {
    if (payload?.grimoire) {
        localGrimoire.value = normalizeGrimoire(payload.grimoire);
    }
    emit("grimoire-changed", payload);
}

/**
 * @param {Record<string, unknown>} data
 */
async function mutate(data) {
    if (!props.canEdit || busy.value) return;
    busy.value = true;
    try {
        const payload = await creatureKitRequest(
            "patch",
            route("entities.npcs.updateGrimoire", { npc: props.npcId }),
            data,
        );
        applyPayload(payload);
        if (payload?.message) {
            notificationStore.success(String(payload.message), { duration: 2500 });
        }
        closePicker();
    } catch (error) {
        notificationStore.error(creatureKitErrorMessage(error), { duration: 4500 });
    } finally {
        busy.value = false;
    }
}

/**
 * @param {{ id: number }} variant
 */
function pickVariant(variant) {
    const current = picker.value;
    if (!current || !props.canEdit) return;
    if (current.kind === "spell") {
        if (current.row.kind === "extra" || current.row.kind === "item") return;
        if (Number(variant.id) === Number(current.row.spell_id) && current.row.stored !== false) {
            closePicker();
            return;
        }
        mutate({
            action: "class_variant",
            spell_id: variant.id,
            character_level: current.row.character_level,
            slot_index: current.row.slot_index,
        });
        return;
    }
    if (current.row.origin !== "specialization") return;
    if (current.kind === "aptitude") {
        if (current.row.pending) {
            mutate({
                action: "aptitude_pick",
                aptitude_to_id: variant.id,
                acquired_level: current.row.acquired_level,
            });
            return;
        }
        if (Number(variant.id) === Number(current.row.id)) {
            closePicker();
            return;
        }
        mutate({
            action: "aptitude_choice",
            aptitude_from_id: current.row.id,
            aptitude_to_id: variant.id,
            acquired_level: current.row.acquired_level,
        });
        return;
    }
    if (current.row.pending) {
        mutate({
            action: "capability_pick",
            to_id: variant.id,
            acquired_level: current.row.acquired_level,
        });
        return;
    }
    if (Number(variant.id) === Number(current.row.id)) {
        closePicker();
        return;
    }
    mutate({
        action: "capability_choice",
        from_id: current.row.id,
        to_id: variant.id,
        acquired_level: current.row.acquired_level,
    });
}

function viewCurrentSheet() {
    const current = picker.value;
    if (!current) return;
    const entityType = current.kind === "spell"
        ? "spells"
        : current.kind === "aptitude"
            ? "aptitudes"
            : "capabilities";
    const entityId = current.kind === "spell" ? current.row.spell_id : current.row.id;
    const entity = current.row.origin === "item"
        ? null
        : current.kind === "spell"
            ? spellModel(current.row)
            : current.kind === "aptitude"
                ? aptitudeModel(current.row)
                : capabilityModel(current.row);
    surfaceStore.openView({
        entityType,
        entityId,
        entity: entity || null,
        tableMeta: props.tableMeta,
    });
    closePicker();
}

function slotClass(row) {
    const tone = row?.kind === "item"
        ? "npc-grimoire-slot--item"
        : row?.kind === "extra"
            ? "npc-grimoire-slot--extra"
            : "npc-grimoire-slot--class";
    return row?.inactive ? `${tone} npc-grimoire-slot--inactive` : tone;
}

function removeCurrent() {
    const current = picker.value;
    if (!current || current.row.kind !== "extra") return;
    if (current.kind === "spell") {
        mutate({ action: "remove_spell", spell_id: current.row.spell_id });
        return;
    }
    if (current.kind === "aptitude") {
        mutate({ action: "remove_aptitude", aptitude_id: current.row.id });
        return;
    }
    mutate({ action: "remove_capability", capability_id: current.row.id });
}

/**
 * @param {Array<{ id: number, pickerEntityType?: string }>} rows
 */
function onAdded(rows) {
    addOpen.value = false;
    const ids = (Array.isArray(rows) ? rows : [])
        .map((row) => Number(row?.id))
        .filter((id) => Number.isFinite(id) && id > 0);
    if (!ids.length) return;
    if (addKind.value === "capabilities") {
        mutate(ids.length === 1
            ? { action: "add_capability", capability_id: ids[0] }
            : { action: "add_capability", capability_ids: ids });
        return;
    }
    if (addKind.value === "aptitudes") {
        mutate(ids.length === 1
            ? { action: "add_aptitude", aptitude_id: ids[0] }
            : { action: "add_aptitude", aptitude_ids: ids });
        return;
    }
    mutate(ids.length === 1
        ? { action: "add_spell", spell_id: ids[0] }
        : { action: "add_spell", spell_ids: ids });
}

function onWindowClick() {
    closePicker();
}

function onWindowKeydown(event) {
    if (event.key === "Escape") closePicker();
}

onMounted(() => {
    window.addEventListener("click", onWindowClick);
    window.addEventListener("keydown", onWindowKeydown);
});
onBeforeUnmount(() => {
    window.removeEventListener("click", onWindowClick);
    window.removeEventListener("keydown", onWindowKeydown);
});
</script>

<template>
    <div :class="rootClass">
        <div :class="spellsClass">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-xs font-semibold uppercase tracking-wide text-primary-300">Sorts</h3>
                <label class="npc-grimoire-toggle">
                    <input
                        v-model="showAllClassSpells"
                        type="checkbox"
                        class="toggle toggle-xs toggle-primary"
                    >
                    Tous les sorts de classe
                </label>
            </div>
            <TransitionGroup name="npc-grimoire-tile" tag="div" class="npc-grimoire-grid" role="list" aria-label="Sorts du PNJ">
                <button
                    v-for="row in spellSlots"
                    :key="`spell-${row.spell_id}-${row.character_level || 0}-${row.slot_index || 0}`"
                    type="button"
                    class="npc-grimoire-slot"
                    :class="slotClass(row)"
                    role="listitem"
                    :disabled="busy"
                    :aria-label="`${spellModel(row).name} — ${originCaption(row)}`"
                    @click="openPicker($event, 'spell', row)"
                >
                    <SpellViewSquare
                        :spell="spellModel(row)"
                        size="lg"
                        :overlay="!picker"
                        :table-meta="tableMeta"
                        :characteristic-runtime="characteristicRuntime"
                    />
                    <span class="npc-grimoire-origin">{{ originCaption(row) }}</span>
                </button>
                <button
                    v-if="canEdit"
                    key="spell-add"
                    type="button"
                    class="npc-grimoire-slot npc-grimoire-slot--add"
                    aria-label="Ajouter un sort"
                    :disabled="busy"
                    @click.stop="openAdd('spells')"
                >
                    <i class="fa-solid fa-plus text-lg" aria-hidden="true" />
                    <span class="mt-1 text-xs">Ajouter</span>
                </button>
            </TransitionGroup>
        </div>

        <div :class="capabilitiesClass">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-xs font-semibold uppercase tracking-wide text-primary-300">Capacités</h3>
                <label class="npc-grimoire-toggle">
                    <input
                        v-model="showAllCapabilities"
                        type="checkbox"
                        class="toggle toggle-xs toggle-primary"
                    >
                    Toutes les capacités
                </label>
            </div>
            <TransitionGroup name="npc-grimoire-tile" tag="div" class="npc-grimoire-grid" role="list" aria-label="Capacités du PNJ">
                <button
                    v-for="row in capabilitySlots"
                    :key="row.pending ? `cap-pending-${row.acquired_level}-${row.pending_index}` : `cap-${row.id}`"
                    type="button"
                    class="npc-grimoire-slot"
                    :class="slotClass(row)"
                    role="listitem"
                    :disabled="busy"
                    :aria-label="`${capabilityModel(row).name} — ${originCaption(row)}`"
                    @click="openPicker($event, 'capability', row)"
                >
                    <CapabilityViewSquare
                        :capability="capabilityModel(row)"
                        size="lg"
                        :overlay="!picker && !row.pending"
                        :table-meta="tableMeta"
                        :characteristic-runtime="characteristicRuntime"
                    />
                    <span class="npc-grimoire-origin">{{ originCaption(row) }}</span>
                </button>
                <button
                    v-if="canEdit"
                    key="capability-add"
                    type="button"
                    class="npc-grimoire-slot npc-grimoire-slot--add"
                    aria-label="Ajouter une capacité"
                    :disabled="busy"
                    @click.stop="openAdd('capabilities')"
                >
                    <i class="fa-solid fa-plus text-lg" aria-hidden="true" />
                    <span class="mt-1 text-xs">Ajouter</span>
                </button>
            </TransitionGroup>
        </div>

        <div v-if="showAptitudes" :class="aptitudesClass">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-xs font-semibold uppercase tracking-wide text-primary-300">Aptitudes</h3>
                <label class="npc-grimoire-toggle">
                    <input
                        v-model="showAllAptitudes"
                        type="checkbox"
                        class="toggle toggle-xs toggle-primary"
                    >
                    Toutes les aptitudes
                </label>
            </div>
            <TransitionGroup name="npc-grimoire-tile" tag="div" class="npc-grimoire-grid" role="list" aria-label="Aptitudes du PNJ">
                <button
                    v-for="row in aptitudeSlots"
                    :key="row.pending ? `apt-pending-${row.acquired_level}-${row.pending_index}` : `apt-${row.id}`"
                    type="button"
                    class="npc-grimoire-slot"
                    :class="slotClass(row)"
                    role="listitem"
                    :disabled="busy"
                    :aria-label="`${aptitudeModel(row).name} — ${originCaption(row)}`"
                    @click="openPicker($event, 'aptitude', row)"
                >
                    <AptitudeViewSquare
                        :aptitude="aptitudeModel(row)"
                        size="lg"
                        :overlay="!picker && !row.pending"
                        :table-meta="tableMeta"
                    />
                    <span class="npc-grimoire-origin">{{ originCaption(row) }}</span>
                </button>
                <button
                    v-if="canEdit"
                    key="aptitude-add"
                    type="button"
                    class="npc-grimoire-slot npc-grimoire-slot--add"
                    aria-label="Ajouter une aptitude"
                    :disabled="busy"
                    @click.stop="openAdd('aptitudes')"
                >
                    <i class="fa-solid fa-plus text-lg" aria-hidden="true" />
                    <span class="mt-1 text-xs">Ajouter</span>
                </button>
            </TransitionGroup>
        </div>

        <Teleport to="body">
            <Transition name="npc-grimoire-picker">
            <div
                v-if="picker"
                class="fixed z-[80] min-w-[12rem] max-w-[22rem] rounded-box border border-base-300 bg-base-100 p-2 shadow-lg"
                :style="{ left: `${picker.x}px`, top: `${picker.y}px` }"
                role="dialog"
                :aria-label="picker.kind === 'spell' ? 'Variantes de sort' : picker.kind === 'aptitude' ? 'Variantes d’aptitude' : 'Variantes de capacité'"
                @click.stop
            >
                <p class="mb-1.5 text-[10px] font-semibold uppercase tracking-wide text-base-content/60">
                    {{ picker.variants.length > 1 ? "Variantes" : "Fiche" }}
                </p>
                <div v-if="picker.variants.length" class="npc-grimoire-grid npc-grimoire-grid--picker">
                    <button
                        v-for="variant in picker.variants"
                        :key="variant.id"
                        type="button"
                        class="npc-grimoire-slot"
                        :class="
                            Number(variant.id) === Number(picker.kind === 'spell' ? picker.row.spell_id : picker.row.id)
                                ? 'npc-grimoire-slot--current'
                                : 'npc-grimoire-slot--class'
                        "
                        :disabled="!canEdit || busy || picker.row.kind === 'extra' || picker.row.kind === 'item'"
                        :title="variant.name"
                        @click="pickVariant(variant)"
                    >
                        <SpellViewSquare
                            v-if="picker.kind === 'spell'"
                            :spell="variant"
                            size="md"
                            :overlay="false"
                        />
                        <AptitudeViewSquare
                            v-else-if="picker.kind === 'aptitude'"
                            :aptitude="variant"
                            size="md"
                            :overlay="false"
                        />
                        <CapabilityViewSquare
                            v-else
                            :capability="variant"
                            size="md"
                            :overlay="false"
                        />
                    </button>
                </div>
                <p v-else class="mb-2 text-xs text-base-content/70">
                    Pas d’autre variante pour cet emplacement.
                </p>
                <div class="mt-2 flex flex-wrap gap-1">
                    <button
                        v-if="!picker.row.pending"
                        type="button"
                        class="btn btn-ghost btn-xs"
                        @click="viewCurrentSheet"
                    >
                        Voir la fiche
                    </button>
                    <button
                        v-if="canEdit && picker.row.kind === 'extra'"
                        type="button"
                        class="btn btn-ghost btn-xs text-error"
                        :disabled="busy"
                        @click="removeCurrent"
                    >
                        Retirer
                    </button>
                </div>
            </div>
            </Transition>
        </Teleport>

        <EntityRelationPickerModal
            :open="addOpen"
            :entity-types="addEntityTypes"
            :item-label="addItemLabel"
            :item-label-plural="addItemLabelPlural"
            :blacklist-by-type="addBlacklist"
            :initial-filters="kitPickerInitialFilters()"
            @close="addOpen = false"
            @confirm="onAdded"
        />
    </div>
</template>

<style scoped>
.npc-grimoire-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
}
.npc-grimoire-slot {
    display: inline-flex;
    min-width: 5.5rem;
    min-height: 6.85rem;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    border-radius: 0.4rem;
    border: 1px solid color-mix(in oklab, var(--color-base-300) 80%, transparent);
    padding: 0.35rem 0.25rem 0.3rem;
    background: color-mix(in oklab, var(--color-base-200) 70%, transparent);
    transition: transform 0.16s ease, box-shadow 0.16s ease, outline-color 0.16s ease;
}
.npc-grimoire-slot:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 10px color-mix(in oklab, var(--color-base-content) 12%, transparent);
}
.npc-grimoire-slot--class {
    background: color-mix(in oklab, var(--color-primary) 12%, var(--color-base-100));
}
.npc-grimoire-slot--extra {
    background: color-mix(in oklab, var(--color-secondary) 22%, var(--color-base-100));
}
.npc-grimoire-slot--item {
    background: color-mix(in oklab, var(--color-accent) 18%, var(--color-base-100));
}
.npc-grimoire-origin {
    margin-top: 0.15rem;
    max-width: 5.4rem;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-size: 0.58rem;
    line-height: 1.15;
    color: color-mix(in oklab, var(--color-base-content) 62%, transparent);
}
.npc-grimoire-slot--current {
    background: color-mix(in oklab, var(--color-primary) 22%, var(--color-base-100));
    outline: 1px solid color-mix(in oklab, var(--color-primary) 55%, transparent);
}
.npc-grimoire-slot--add {
    color: color-mix(in oklab, var(--color-base-content) 70%, transparent);
    border-style: dashed;
}
.npc-grimoire-slot--inactive {
    opacity: 0.48;
    filter: grayscale(0.85);
}
.npc-grimoire-toggle {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    font-size: 0.7rem;
    color: color-mix(in oklab, var(--color-base-content) 72%, transparent);
    cursor: pointer;
}
.npc-grimoire-slot :deep(.entity-view-square > span:last-child) {
    max-width: 5.25rem;
    white-space: normal;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.npc-grimoire-grid--picker .npc-grimoire-slot {
    min-width: 4.5rem;
    min-height: 5.25rem;
}
.npc-grimoire-tile-enter-active,
.npc-grimoire-tile-leave-active,
.npc-grimoire-tile-move {
    transition: opacity 0.18s ease, transform 0.18s ease;
}
.npc-grimoire-tile-enter-from,
.npc-grimoire-tile-leave-to {
    opacity: 0;
    transform: scale(0.86);
}
.npc-grimoire-picker-enter-active,
.npc-grimoire-picker-leave-active {
    transition: opacity 0.14s ease, transform 0.14s ease;
}
.npc-grimoire-picker-enter-from,
.npc-grimoire-picker-leave-to {
    opacity: 0;
    transform: translateY(4px) scale(0.98);
}
@media (prefers-reduced-motion: reduce) {
    .npc-grimoire-slot,
    .npc-grimoire-tile-enter-active,
    .npc-grimoire-tile-leave-active,
    .npc-grimoire-tile-move,
    .npc-grimoire-picker-enter-active,
    .npc-grimoire-picker-leave-active {
        transition: none;
        animation: none;
    }
    .npc-grimoire-slot:hover {
        transform: none;
    }
}
</style>
