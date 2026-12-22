<script setup>
/**
 * Grilles Full des sorts, capacités et aptitudes d’un monstre.
 *
 * @description
 * Même tuiles carrées que le grimoire PNJ, sans variantes ni toggle :
 * un monstre n’a pas de classe. Survol : vue minimale. Clic : fiche.
 * Dernier slot : Ajouter, si la fiche est éditable.
 * `layout="sheet"` place les sorts au-dessus des capacités, et les aptitudes
 * à droite sur un quart de la largeur. Sans assez de place : sorts, capacités, puis aptitudes.
 *
 * @props {Object|null} [creature]
 * @props {number} entityId
 * @props {boolean} [canEdit]
 * @props {Object} [tableMeta]
 * @props {Object|null} [characteristicRuntime]
 * @props {number|string|null} [levelEffective]
 * @props {'stack'|'sheet'} [layout]
 *
 * @example
 * <CreatureGrimoireRead :creature="monster.creature" :entity-id="80" can-edit />
 * <CreatureGrimoireRead :creature="monster.creature" :entity-id="80" layout="sheet" can-edit />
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
import { kitPickerInitialFilters, npcGrimoireOriginLabel } from "@/Utils/entity/npcGrimoireGrid";
import { filterEntitiesUsableAtLevel } from "@/Utils/Entity/entityUsableAtLevel";
import { collectEquipmentGrants } from "@/Utils/entity/creatureEquipmentGrants";

const props = defineProps({
    creature: { type: Object, default: null },
    entityId: { type: Number, required: true },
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

const notificationStore = useNotificationStore();
const surfaceStore = useEntitySurfaceStore();
const localSpells = ref(listOf(props.creature?.spells));
const localCapabilities = ref(listOf(props.creature?.capabilities));
const localAptitudes = ref(listOf(props.creature?.aptitudes));
const busy = ref(false);
const picker = ref(null);
const addKind = ref("");
const addOpen = ref(false);
const sheetLayout = computed(() => props.layout === "sheet");
const rootClass = computed(() =>
    sheetLayout.value
        ? "creature-grimoire-read grid grid-cols-1 gap-4 xl:grid-cols-[minmax(0,3fr)_minmax(0,1fr)] xl:grid-rows-[auto_auto]"
        : "creature-grimoire-read space-y-4",
);
const spellsClass = computed(() =>
    sheetLayout.value ? "space-y-2 xl:col-start-1 xl:row-start-1" : "space-y-2",
);
const capabilitiesClass = computed(() =>
    sheetLayout.value ? "space-y-2 xl:col-start-1 xl:row-start-2" : "space-y-2",
);
const aptitudesClass = computed(() =>
    sheetLayout.value ? "space-y-2 xl:col-start-2 xl:row-start-1 xl:row-span-2" : "space-y-2",
);

watch(
    () => props.creature,
    (next) => {
        localSpells.value = listOf(next?.spells);
        localCapabilities.value = listOf(next?.capabilities);
        localAptitudes.value = listOf(next?.aptitudes);
    },
);

const itemGrants = computed(() => collectEquipmentGrants(props.creature?.items || []));

const spellSlots = computed(() => {
    const seen = new Set();
    const rows = [];
    for (const spell of filterEntitiesUsableAtLevel(localSpells.value, props.levelEffective)) {
        const id = Number(spell?.id ?? spell?._data?.id ?? 0);
        if (id <= 0 || seen.has(id)) continue;
        seen.add(id);
        rows.push({
            spell_id: id,
            origin: "creature",
            kind: "class",
            spell,
        });
    }
    for (const grant of itemGrants.value) {
        if (grant.type !== "spell" || !grant.entityId || seen.has(grant.entityId)) continue;
        seen.add(grant.entityId);
        rows.push({
            spell_id: grant.entityId,
            origin: "item",
            origin_source: grant.sourceName,
            kind: "item",
            spell: { id: grant.entityId, name: grant.label },
        });
    }
    return rows;
});

const capabilitySlots = computed(() => {
    const seen = new Set();
    const rows = [];
    for (const capability of filterEntitiesUsableAtLevel(localCapabilities.value, props.levelEffective)) {
        const id = Number(capability?.id ?? capability?._data?.id ?? 0);
        if (id <= 0 || seen.has(id)) continue;
        seen.add(id);
        rows.push({
            id,
            origin: "creature",
            kind: "granted",
            capability,
        });
    }
    for (const grant of itemGrants.value) {
        if (grant.type !== "capability" || !grant.entityId || seen.has(grant.entityId)) continue;
        seen.add(grant.entityId);
        rows.push({
            id: grant.entityId,
            origin: "item",
            origin_source: grant.sourceName,
            kind: "item",
            capability: { id: grant.entityId, name: grant.label },
        });
    }
    return rows;
});

const aptitudeSlots = computed(() => {
    const seen = new Set();
    const rows = [];
    for (const aptitude of localAptitudes.value) {
        const id = Number(aptitude?.id ?? aptitude?._data?.id ?? 0);
        if (id <= 0 || seen.has(id)) continue;
        seen.add(id);
        rows.push({
            id,
            origin: "creature",
            kind: "granted",
            aptitude,
        });
    }
    return rows;
});

const addEntityTypes = computed(() => {
    if (addKind.value === "capabilities") return ["capabilities"];
    if (addKind.value === "aptitudes") return ["aptitudes"];
    return ["spells"];
});
const addBlacklist = computed(() => {
    if (addKind.value === "capabilities") {
        return { capabilities: capabilitySlots.value.map((row) => Number(row.id)) };
    }
    if (addKind.value === "aptitudes") {
        return { aptitudes: aptitudeSlots.value.map((row) => Number(row.id)) };
    }
    return { spells: spellSlots.value.map((row) => Number(row.spell_id)) };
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
 * @param {unknown} raw
 * @returns {Array<object>}
 */
function listOf(raw) {
    return Array.isArray(raw) ? raw : [];
}

function spellModel(row) {
    const raw = row?.spell ?? row;
    return raw instanceof Spell ? raw : new Spell(raw);
}

function capabilityModel(row) {
    const raw = row?.capability ?? row;
    return raw instanceof Capability ? raw : new Capability(raw);
}

function aptitudeModel(row) {
    const raw = row?.aptitude ?? row;
    return raw instanceof Aptitude ? raw : new Aptitude(raw);
}

/**
 * @param {MouseEvent} event
 * @param {"spell"|"capability"|"aptitude"} kind
 * @param {object} row
 */
function openPicker(event, kind, row) {
    event.preventDefault();
    event.stopPropagation();
    picker.value = {
        kind,
        row,
        x: Math.min(event.clientX, window.innerWidth - 240),
        y: Math.min(event.clientY, window.innerHeight - 140),
    };
}

function closePicker() {
    picker.value = null;
}

function openAdd(kind) {
    addKind.value = kind;
    addOpen.value = true;
}

function slotClass(row) {
    if (row?.kind === "item") return "creature-grimoire-slot--item";
    return "creature-grimoire-slot--class";
}

/**
 * @param {Record<string, unknown>} data
 * @param {"spells"|"capabilities"|"aptitudes"} routeName
 */
async function mutate(data, routeName) {
    if (!props.canEdit || busy.value) return;
    busy.value = true;
    try {
        const payload = await creatureKitRequest(
            "patch",
            route(routeName, { monster: props.entityId }),
            data,
        );
        if (Array.isArray(payload?.spells)) localSpells.value = payload.spells;
        if (Array.isArray(payload?.capabilities)) localCapabilities.value = payload.capabilities;
        if (Array.isArray(payload?.aptitudes)) localAptitudes.value = payload.aptitudes;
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

function removeCurrent() {
    const current = picker.value;
    if (!current || current.row.kind === "item") return;
    if (current.kind === "spell") {
        mutate({ action: "remove_spell", spell_id: current.row.spell_id }, "entities.monsters.updateSpells");
        return;
    }
    if (current.kind === "aptitude") {
        mutate({ action: "remove_aptitude", aptitude_id: current.row.id }, "entities.monsters.updateAptitudes");
        return;
    }
    mutate({ action: "remove_capability", capability_id: current.row.id }, "entities.monsters.updateCapabilities");
}

/**
 * @param {Array<{ id: number }>} rows
 */
function onAdded(rows) {
    addOpen.value = false;
    const ids = (Array.isArray(rows) ? rows : [])
        .map((row) => Number(row?.id))
        .filter((id) => Number.isFinite(id) && id > 0);
    if (!ids.length) return;
    if (addKind.value === "capabilities") {
        mutate(
            ids.length === 1
                ? { action: "add_capability", capability_id: ids[0] }
                : { action: "add_capability", capability_ids: ids },
            "entities.monsters.updateCapabilities",
        );
        return;
    }
    if (addKind.value === "aptitudes") {
        mutate(
            ids.length === 1
                ? { action: "add_aptitude", aptitude_id: ids[0] }
                : { action: "add_aptitude", aptitude_ids: ids },
            "entities.monsters.updateAptitudes",
        );
        return;
    }
    mutate(
        ids.length === 1
            ? { action: "add_spell", spell_id: ids[0] }
            : { action: "add_spell", spell_ids: ids },
        "entities.monsters.updateSpells",
    );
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
            <h3 class="text-xs font-semibold uppercase tracking-wide text-primary-300">Sorts</h3>
            <TransitionGroup name="creature-grimoire-tile" tag="div" class="creature-grimoire-grid" role="list" aria-label="Sorts du monstre">
                <button
                    v-for="row in spellSlots"
                    :key="`spell-${row.spell_id}`"
                    type="button"
                    class="creature-grimoire-slot"
                    :class="slotClass(row)"
                    role="listitem"
                    :disabled="busy"
                    :aria-label="`${spellModel(row).name} — ${npcGrimoireOriginLabel(row)}`"
                    @click="openPicker($event, 'spell', row)"
                >
                    <SpellViewSquare
                        :spell="spellModel(row)"
                        size="lg"
                        :overlay="!picker"
                        :table-meta="tableMeta"
                        :characteristic-runtime="characteristicRuntime"
                    />
                    <span class="creature-grimoire-origin">{{ npcGrimoireOriginLabel(row) }}</span>
                </button>
                <button
                    v-if="canEdit"
                    key="spell-add"
                    type="button"
                    class="creature-grimoire-slot creature-grimoire-slot--add"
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
            <h3 class="text-xs font-semibold uppercase tracking-wide text-primary-300">Capacités</h3>
            <TransitionGroup name="creature-grimoire-tile" tag="div" class="creature-grimoire-grid" role="list" aria-label="Capacités du monstre">
                <button
                    v-for="row in capabilitySlots"
                    :key="`cap-${row.id}`"
                    type="button"
                    class="creature-grimoire-slot"
                    :class="slotClass(row)"
                    role="listitem"
                    :disabled="busy"
                    :aria-label="`${capabilityModel(row).name} — ${npcGrimoireOriginLabel(row)}`"
                    @click="openPicker($event, 'capability', row)"
                >
                    <CapabilityViewSquare
                        :capability="capabilityModel(row)"
                        size="lg"
                        :overlay="!picker"
                        :table-meta="tableMeta"
                        :characteristic-runtime="characteristicRuntime"
                    />
                    <span class="creature-grimoire-origin">{{ npcGrimoireOriginLabel(row) }}</span>
                </button>
                <button
                    v-if="canEdit"
                    key="capability-add"
                    type="button"
                    class="creature-grimoire-slot creature-grimoire-slot--add"
                    aria-label="Ajouter une capacité"
                    :disabled="busy"
                    @click.stop="openAdd('capabilities')"
                >
                    <i class="fa-solid fa-plus text-lg" aria-hidden="true" />
                    <span class="mt-1 text-xs">Ajouter</span>
                </button>
            </TransitionGroup>
        </div>

        <div :class="aptitudesClass">
            <h3 class="text-xs font-semibold uppercase tracking-wide text-primary-300">Aptitudes</h3>
            <TransitionGroup name="creature-grimoire-tile" tag="div" class="creature-grimoire-grid" role="list" aria-label="Aptitudes du monstre">
                <button
                    v-for="row in aptitudeSlots"
                    :key="`apt-${row.id}`"
                    type="button"
                    class="creature-grimoire-slot"
                    :class="slotClass(row)"
                    role="listitem"
                    :disabled="busy"
                    :aria-label="`${aptitudeModel(row).name} — ${npcGrimoireOriginLabel(row)}`"
                    @click="openPicker($event, 'aptitude', row)"
                >
                    <AptitudeViewSquare
                        :aptitude="aptitudeModel(row)"
                        size="lg"
                        :overlay="!picker"
                        :table-meta="tableMeta"
                    />
                    <span class="creature-grimoire-origin">{{ npcGrimoireOriginLabel(row) }}</span>
                </button>
                <button
                    v-if="canEdit"
                    key="aptitude-add"
                    type="button"
                    class="creature-grimoire-slot creature-grimoire-slot--add"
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
            <Transition name="creature-grimoire-picker">
                <div
                    v-if="picker"
                    class="fixed z-[80] min-w-[12rem] max-w-[22rem] rounded-box border border-base-300 bg-base-100 p-2 shadow-lg"
                    :style="{ left: `${picker.x}px`, top: `${picker.y}px` }"
                    role="dialog"
                    aria-label="Fiche"
                    @click.stop
                >
                    <div class="flex flex-wrap gap-1">
                        <button type="button" class="btn btn-ghost btn-xs" @click="viewCurrentSheet">
                            Voir la fiche
                        </button>
                        <button
                            v-if="canEdit && picker.row.kind !== 'item'"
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
.creature-grimoire-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
}
.creature-grimoire-slot {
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
    transition: transform 0.16s ease, box-shadow 0.16s ease;
}
.creature-grimoire-slot:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 10px color-mix(in oklab, var(--color-base-content) 12%, transparent);
}
.creature-grimoire-slot--class {
    background: color-mix(in oklab, var(--color-primary) 12%, var(--color-base-100));
}
.creature-grimoire-slot--item {
    background: color-mix(in oklab, var(--color-accent) 18%, var(--color-base-100));
}
.creature-grimoire-origin {
    margin-top: 0.15rem;
    max-width: 5.4rem;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-size: 0.58rem;
    line-height: 1.15;
    color: color-mix(in oklab, var(--color-base-content) 62%, transparent);
}
.creature-grimoire-slot--add {
    color: color-mix(in oklab, var(--color-base-content) 70%, transparent);
    border-style: dashed;
}
.creature-grimoire-slot :deep(.entity-view-square > span:last-child) {
    max-width: 5.25rem;
    white-space: normal;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.creature-grimoire-tile-enter-active,
.creature-grimoire-tile-leave-active,
.creature-grimoire-tile-move {
    transition: opacity 0.18s ease, transform 0.18s ease;
}
.creature-grimoire-tile-enter-from,
.creature-grimoire-tile-leave-to {
    opacity: 0;
    transform: scale(0.86);
}
.creature-grimoire-picker-enter-active,
.creature-grimoire-picker-leave-active {
    transition: opacity 0.14s ease, transform 0.14s ease;
}
.creature-grimoire-picker-enter-from,
.creature-grimoire-picker-leave-to {
    opacity: 0;
    transform: translateY(4px) scale(0.98);
}
@media (prefers-reduced-motion: reduce) {
    .creature-grimoire-slot,
    .creature-grimoire-tile-enter-active,
    .creature-grimoire-tile-leave-active,
    .creature-grimoire-tile-move,
    .creature-grimoire-picker-enter-active,
    .creature-grimoire-picker-leave-active {
        transition: none;
        animation: none;
    }
    .creature-grimoire-slot:hover {
        transform: none;
    }
}
</style>
