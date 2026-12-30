<script setup>
/**
 * Inventaire DofusBook : paperdoll, grille à onglets à droite dès md, empilés et centrés en dessous.
 *
 * @description
 * Silhouette de classe (femelle par défaut, bascule F/M) ou image monstre,
 * en ombre grise CSS, plus grande que les emplacements qui peuvent la recouvrir.
 * Six emplacements Dofus / trophée ; monture et familier encore en chantier.
 * Onglets Équipement / Consommables / Ressources en grille.
 * La grille reste à la hauteur du paperdoll et défile s’il y a trop d’objets.
 * Double-clic : équiper une pièce, ou consommer un consommable.
 * Clic sur un slot vide : pièces compatibles de l’inventaire. Clic droit :
 * équiper, consommer, voir la fiche, voir la panoplie, modifier la quantité, jeter.
 * Glisser-déposer : inventaire → emplacement pour équiper (les slots compatibles se mettent en avant), paperdoll → grille pour déséquiper.
 * Un équipement de niveau supérieur à la créature a un fond rouge. Consommables et ressources restent utilisables à tout niveau.
 * Les mutations partent en JSON (axios) : la fiche ne se recharge pas.
 * Les totaux listent les caractéristiques, puis les traits, sorts et textes accordés.
 * Ils se placent à droite du paperdoll et de la grille s’il y a la place, sinon en dessous.
 *
 * @example
 * <CreatureKitPaperdoll :creature="creature" entity-kind="npc" :entity-id="12" :breed="breed" can-edit />
 */
import { computed, markRaw, onBeforeUnmount, onMounted, ref, watch } from "vue";
import Tooltip from "@/Pages/Atoms/feedback/Tooltip.vue";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import Image from "@/Pages/Atoms/data-display/Image.vue";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import ConfirmModal from "@/Pages/Molecules/action/ConfirmModal.vue";
import Modal from "@/Pages/Molecules/action/Modal.vue";
import InputCore from "@/Pages/Atoms/data-input/InputCore.vue";
import CharacteristicEffectsGrid from "@/Pages/Molecules/data-display/CharacteristicEffectsGrid.vue";
import EntityRelationPickerModal from "@/Pages/Organismes/entity/EntityRelationPickerModal.vue";
import ItemViewSquare from "@/Pages/Molecules/entity/item/ItemViewSquare.vue";
import ConsumableViewSquare from "@/Pages/Molecules/entity/consumable/ConsumableViewSquare.vue";
import ResourceViewSquare from "@/Pages/Molecules/entity/resource/ResourceViewSquare.vue";
import PanoplyViewSquare from "@/Pages/Molecules/entity/panoply/PanoplyViewSquare.vue";
import EntityViewTextLink from "@/Pages/Molecules/entity/shared/EntityViewTextLink.vue";
import CreatureTraitViewMinimal from "@/Pages/Molecules/entity/creature-trait/CreatureTraitViewMinimal.vue";
import CapabilityViewMinimal from "@/Pages/Molecules/entity/capability/CapabilityViewMinimal.vue";
import SpellViewMinimal from "@/Pages/Molecules/entity/spell/SpellViewMinimal.vue";
import { Item } from "@/Models/Entity/Item";
import { Consumable } from "@/Models/Entity/Consumable";
import { Resource } from "@/Models/Entity/Resource";
import { Panoply } from "@/Models/Entity/Panoply";
import { useNotificationStore } from "@/Composables/store/useNotificationStore";
import { useEntitySurfaceStore } from "@/Composables/store/useEntitySurfaceStore";
import { breedFullUrl, breedHasBothFullImages } from "@/Utils/entity/breedImages";
import {
    PAPERDOLL_SLOTS,
    SLOT_LABELS,
    equippedPlacement,
    isItemEquipped,
    isPlaceholderSlot,
    slotCapacity,
    slotForItem,
    slotUsesIndex,
} from "@/Utils/entity/creatureEquipmentSlots";
import { collectEquipmentGrants, collectPanoplyTextGrants } from "@/Utils/entity/creatureEquipmentGrants";
import { visiblePanoplyBonusTiers } from "@/Utils/entity/panoplyBonus";
import {
    INVENTORY_COLS,
    INVENTORY_FALLBACK_ROWS,
    inventoryFilledCellCount,
    inventoryRowsForHeight,
} from "@/Utils/entity/creatureInventoryGrid";
import { creatureKitErrorMessage, creatureKitRequest } from "@/Utils/entity/creatureKitRequest";
import { notifyTemporaryEffectsChanged } from "@/Utils/entity/creatureTemporaryEffects";
import { CREATURE_KIT_EVENT } from "@/Utils/entity/creatureKitSync";
import { inventoryPickerInitialTypes, kitPickerInitialFilters } from "@/Utils/entity/npcGrimoireGrid";
import { buildCharacteristicEffectCell } from "@/Composables/entity/useCharacteristicEffectFormatter";

const TABS = Object.freeze([
    { id: "equipment", label: "Équipement" },
    { id: "consumables", label: "Consommables" },
    { id: "resources", label: "Ressources" },
]);

const paperdollFitRef = ref(null);
const inventoryMinRows = ref(INVENTORY_FALLBACK_ROWS);
const inventoryMaxHeightPx = ref(0);
const dragPayload = ref(null);
const dropHighlight = ref(null);
let inventoryResizeObserver = null;

const SLOT_AREA_CLASS = Object.freeze({
    hat: "creature-paperdoll-slot--hat",
    cape: "creature-paperdoll-slot--cape",
    amulet: "creature-paperdoll-slot--amulet",
    shield: "creature-paperdoll-slot--shield",
    ring0: "creature-paperdoll-slot--ring0",
    ring1: "creature-paperdoll-slot--ring1",
    weapon: "creature-paperdoll-slot--weapon",
    belt: "creature-paperdoll-slot--belt",
    boots: "creature-paperdoll-slot--boots",
    pet: "creature-paperdoll-slot--pet",
    mount: "creature-paperdoll-slot--mount",
    dofus0: "creature-paperdoll-slot--dofus creature-paperdoll-slot--dofus0",
    dofus1: "creature-paperdoll-slot--dofus creature-paperdoll-slot--dofus1",
    dofus2: "creature-paperdoll-slot--dofus creature-paperdoll-slot--dofus2",
    dofus3: "creature-paperdoll-slot--dofus creature-paperdoll-slot--dofus3",
    dofus4: "creature-paperdoll-slot--dofus creature-paperdoll-slot--dofus4",
    dofus5: "creature-paperdoll-slot--dofus creature-paperdoll-slot--dofus5",
});

const GRANT_LINK_META = Object.freeze({
    trait: {
        entityProp: "creatureTrait",
        hydrateType: "creature-traits",
        fallbackIcon: "fa-solid fa-star",
        minimalComponent: markRaw(CreatureTraitViewMinimal),
    },
    capability: {
        entityProp: "capability",
        hydrateType: "capabilities",
        fallbackIcon: "fa-solid fa-magic",
        minimalComponent: markRaw(CapabilityViewMinimal),
    },
    spell: {
        entityProp: "spell",
        hydrateType: "spells",
        fallbackIcon: "fa-solid fa-wand-magic-sparkles",
        minimalComponent: markRaw(SpellViewMinimal),
    },
});

const props = defineProps({
    creature: { type: Object, default: null },
    panoplies: { type: Array, default: () => [] },
    breed: { type: Object, default: null },
    silhouetteSrc: { type: String, default: "" },
    entityKind: { type: String, required: true },
    entityId: { type: Number, required: true },
    canEdit: { type: Boolean, default: false },
    tableMeta: { type: Object, default: () => ({}) },
    characteristicRuntime: { type: Object, default: null },
    levelEffective: { type: [Number, String], default: null },
    reloadOnly: { type: Array, default: () => [] },
});

const emit = defineEmits(["kit-changed"]);

const notificationStore = useNotificationStore();
const surfaceStore = useEntitySurfaceStore();
const pickerOpen = ref(false);
const pickerInitialTypes = ref([]);
const menu = ref(null);
const slotChoice = ref(null);
const pendingDiscard = ref(null);
const pendingQuantity = ref(null);
const pendingAdd = ref(null);
const busy = ref(false);
const activeTab = ref("equipment");
const silhouetteGender = ref("f");
const slotPicker = ref(null);
const liveCreature = ref(props.creature);
const livePanoplies = ref(props.panoplies);

watch(
    () => props.creature,
    (value) => {
        liveCreature.value = value;
    },
);

watch(
    () => props.panoplies,
    (value) => {
        livePanoplies.value = value;
    },
);

const creatureState = computed(() => liveCreature.value || props.creature);

const creatureLevel = computed(() => {
    const fromProp = Number(props.levelEffective);
    if (Number.isFinite(fromProp) && fromProp > 0) return fromProp;
    const raw = creatureState.value?.level ?? creatureState.value?._data?.level;
    const parsed = Number(raw);
    return Number.isFinite(parsed) && parsed > 0 ? parsed : null;
});

const itemModels = computed(() => {
    const raw = creatureState.value?.items ?? creatureState.value?._data?.items;
    if (!Array.isArray(raw)) return [];
    return raw.map((row) => (row instanceof Item ? row : new Item(row)));
});

const consumableModels = computed(() => {
    const raw = creatureState.value?.consumables ?? creatureState.value?._data?.consumables;
    if (!Array.isArray(raw)) return [];
    return raw.map((row) => (row instanceof Consumable ? row : new Consumable(row)));
});

const resourceModels = computed(() => {
    const raw = creatureState.value?.resources ?? creatureState.value?._data?.resources;
    if (!Array.isArray(raw)) return [];
    return raw.map((row) => (row instanceof Resource ? row : new Resource(row)));
});

const linkedPanoplies = computed(() => {
    const raw = Array.isArray(livePanoplies.value) ? livePanoplies.value : [];
    return raw.map((row) => (row instanceof Panoply ? row : new Panoply(row)));
});

/**
 * Panoplies dont un palier peut s’afficher : sets liés, plus ceux des pièces portées.
 * Les totaux numériques viennent déjà des pièces ; un set non lié ne doit pas
 * faire disparaître un effet texte ou un trait de panoplie.
 */
const grantPanoplies = computed(() => {
    const byId = new Map();
    for (const panoply of linkedPanoplies.value) {
        const id = Number(panoply?.id);
        if (Number.isFinite(id)) byId.set(id, panoply);
    }
    for (const item of itemModels.value) {
        if (!isItemEquipped(item)) continue;
        const pans = item?.panoplies ?? item?._data?.panoplies ?? [];
        if (!Array.isArray(pans)) continue;
        for (const pan of pans) {
            const id = Number(pan?.id);
            if (!Number.isFinite(id) || byId.has(id)) continue;
            byId.set(id, pan instanceof Panoply ? pan : new Panoply(pan));
        }
    }
    return [...byId.values()];
});

const possessedIds = computed(() => itemModels.value.map((item) => Number(item.id)));
const consumableIds = computed(() => consumableModels.value.map((row) => Number(row.id)));
const resourceIds = computed(() => resourceModels.value.map((row) => Number(row.id)));
const panoplyIds = computed(() => linkedPanoplies.value.map((row) => Number(row.id)));

const menuItemPanoplies = computed(() => {
    if (menu.value?.kind !== "item" || !menu.value.entity) return [];
    return panopliesForItem(menu.value.entity);
});

const pendingAddQuantityRows = computed(() => {
    const rows = pendingAdd.value?.rows;
    if (!Array.isArray(rows)) return [];
    return rows.filter(
        (row) => row.pickerEntityType === "consumables" || row.pickerEntityType === "resources",
    );
});

const isNpc = computed(() => props.entityKind !== "monster");

const silhouetteUrl = computed(() => {
    if (props.silhouetteSrc) return props.silhouetteSrc;
    if (isNpc.value) return breedFullUrl(props.breed, silhouetteGender.value);
    return creatureState.value?.image || creatureState.value?._data?.image || "";
});

const showGenderToggle = computed(
    () => isNpc.value && (breedHasBothFullImages(props.breed) || Boolean(breedFullUrl(props.breed, "f") || breedFullUrl(props.breed, "m"))),
);

const totals = computed(() => {
    const aggregated = props.characteristicRuntime?.items?.aggregated;
    if (!aggregated || typeof aggregated !== "object") return [];
    const filtered = {};
    for (const [key, value] of Object.entries(aggregated)) {
        if (Number(value) === 0) continue;
        filtered[key] = Number(value);
    }
    if (Object.keys(filtered).length === 0) return [];
    const cell = buildCharacteristicEffectCell({
        rawValues: [filtered],
        sourceGroups: ["creature", "item", "panoply"],
        size: "sm",
    });
    return cell?.type === "chips" ? cell.params?.items || [] : [];
});

const equipmentGrants = computed(() => {
    const fromItems = collectEquipmentGrants(itemModels.value);
    const fromPanoplies = collectPanoplyTextGrants(grantPanoplies.value, panoplyWornCount);
    return [...fromItems, ...fromPanoplies];
});

const hasEquipmentBonuses = computed(() => totals.value.length > 0 || equipmentGrants.value.length > 0);

const inventoryItemCount = computed(() => {
    if (activeTab.value === "consumables") return consumableModels.value.length;
    if (activeTab.value === "resources") return resourceModels.value.length;
    return itemModels.value.length;
});

const inventoryOccupiedCount = computed(() => inventoryItemCount.value + (props.canEdit ? 1 : 0));

const inventoryEmptyCells = computed(() => {
    const n = inventoryOccupiedCount.value;
    const target = inventoryFilledCellCount(n, INVENTORY_COLS, inventoryMinRows.value);
    return Math.max(0, target - n);
});

/**
 * Ouvre la bibliothèque avec le type de l’onglet déjà coché.
 */
function openInventoryPicker() {
    pickerInitialTypes.value = inventoryPickerInitialTypes(activeTab.value);
    pickerOpen.value = true;
}

const pickerEntityTypes = computed(() =>
    isNpc.value
        ? ["items", "consumables", "resources", "panoplies"]
        : ["items", "consumables", "resources"],
);

const pickerBlacklistByType = computed(() => ({
    items: possessedIds.value,
    consumables: consumableIds.value,
    resources: resourceIds.value,
    panoplies: panoplyIds.value,
}));

/**
 * @param {object} row
 * @returns {string|number}
 */
function pivotQuantity(row) {
    return row?.pivot?.quantity ?? row?._data?.pivot?.quantity ?? 1;
}

/**
 * @param {unknown} value
 * @returns {number}
 */
function clampQuantity(value) {
    const n = Number.parseInt(String(value ?? "1"), 10);
    if (!Number.isFinite(n)) return 1;
    return Math.min(9999, Math.max(1, n));
}

/**
 * Quantité affichée sur la tuile (masquée si 1).
 *
 * @param {object} row
 * @returns {string|number|null}
 */
function squareQuantity(row) {
    const raw = pivotQuantity(row);
    if (props.entityKind === "monster" && typeof raw === "string" && /d/i.test(raw)) {
        return raw;
    }
    const n = Number(raw);
    if (!Number.isFinite(n) || n <= 1) return null;
    return n;
}

/**
 * Panoplies liées à une pièce (payload item, sinon sets déjà associés).
 *
 * @param {object} item
 * @returns {object[]}
 */
function panopliesForItem(item) {
    const fromItem = item?.panoplies ?? item?._data?.panoplies ?? [];
    const list = Array.isArray(fromItem) ? [...fromItem] : [];
    const seen = new Set(list.map((pan) => Number(pan?.id)).filter((id) => Number.isFinite(id)));
    const itemId = Number(item?.id);
    for (const pan of linkedPanoplies.value) {
        const id = Number(pan?.id);
        if (!Number.isFinite(id) || seen.has(id)) continue;
        const pieces = pan?.items ?? pan?._data?.items ?? [];
        if (!Array.isArray(pieces)) continue;
        if (!pieces.some((piece) => Number(piece?.id) === itemId)) continue;
        list.push(pan);
        seen.add(id);
    }
    return list.filter((pan) => Number(pan?.id) > 0);
}

/**
 * @param {object} row
 * @returns {string|null}
 */
function pivotDropRate(row) {
    return row?.pivot?.drop_rate ?? row?._data?.pivot?.drop_rate ?? null;
}

/**
 * Pièces portables d’une panoplie.
 *
 * @param {object} panoply
 * @returns {object[]}
 */
function panoplyPortablePieces(panoply) {
    const pieces = panoply?.items ?? panoply?._data?.items ?? [];
    if (!Array.isArray(pieces) || pieces.length === 0) return [];
    const typed = pieces.filter((piece) => slotForItem(piece) != null);
    return typed.length ? typed : pieces;
}

/**
 * Nombre de pièces portables équipées.
 *
 * @param {object} panoply
 * @returns {number}
 */
function panoplyWornCount(panoply) {
    const equippedIds = itemModels.value
        .filter((item) => isItemEquipped(item))
        .map((item) => Number(item.id));
    return panoplyPortablePieces(panoply).filter((piece) => equippedIds.includes(Number(piece.id))).length;
}

/**
 * Un set est complet si toutes ses pièces portables sont équipées.
 *
 * @param {object} panoply
 * @returns {boolean}
 */
function panoplyIsComplete(panoply) {
    const needed = panoplyPortablePieces(panoply);
    if (needed.length === 0) return false;
    return panoplyWornCount(panoply) >= needed.length;
}

/**
 * Au moins un palier de bonus est atteint.
 *
 * @param {object} panoply
 * @returns {boolean}
 */
function panoplyEffectsActive(panoply) {
    const worn = panoplyWornCount(panoply);
    const bonus = panoply?.bonus ?? panoply?._data?.bonus;
    return visiblePanoplyBonusTiers(bonus).some((tier) => tier.pieceCount <= worn);
}

/**
 * @param {{ slot: string, slotIndex: number }} box
 * @returns {object|null}
 */
function itemInSlot(box) {
    if (isPlaceholderSlot(box.slot)) return null;
    return (
        itemModels.value.find((item) => {
            if (!isItemEquipped(item)) return false;
            const place = equippedPlacement(item);
            return place.slot === box.slot && place.slotIndex === box.slotIndex;
        }) ?? null
    );
}

/**
 * Pièces de l’inventaire compatibles avec un emplacement.
 *
 * @param {{ slot: string, slotIndex: number }} box
 * @returns {object[]}
 */
function compatibleItemsForSlot(box) {
    if (!box || isPlaceholderSlot(box.slot)) return [];
    return itemModels.value.filter((item) => {
        if (slotForItem(item) !== box.slot) return false;
        if (!isItemEquipped(item)) return true;
        const place = equippedPlacement(item);
        return !(place.slot === box.slot && place.slotIndex === box.slotIndex);
    });
}

const slotPickerStyle = computed(() => {
    if (!slotPicker.value) return {};
    const pad = 8;
    const width = 220;
    const height = 200;
    const x = Math.min(slotPicker.value.x, window.innerWidth - width - pad);
    const y = Math.min(slotPicker.value.y, window.innerHeight - height - pad);
    return { left: `${Math.max(pad, x)}px`, top: `${Math.max(pad, y)}px` };
});

function routePrefix() {
    return props.entityKind === "monster" ? "entities.monsters" : "entities.npcs";
}

function routeParams(extra = {}) {
    const key = props.entityKind === "monster" ? "monster" : "npc";
    return { [key]: props.entityId, ...extra };
}

/**
 * @param {object} payload
 */
function applyKitPayload(payload) {
    if (payload?.creature && typeof payload.creature === "object") {
        liveCreature.value = {
            ...(creatureState.value || {}),
            ...payload.creature,
            items: Array.isArray(payload.creature.items) ? payload.creature.items : [],
            consumables: Array.isArray(payload.creature.consumables) ? payload.creature.consumables : [],
            resources: Array.isArray(payload.creature.resources) ? payload.creature.resources : [],
        };
    }
    if (Array.isArray(payload?.panoplies)) {
        livePanoplies.value = payload.panoplies;
    }
    emit("kit-changed", payload);
    if (payload?.temporary_effects || payload?.immediate_heal || payload?.immediate_temp || payload?.immediate_shield) {
        notifyTemporaryEffectsChanged(creatureState.value?.id ?? props.creature?.id, payload);
    }
}

/**
 * @param {"post"|"patch"|"delete"} method
 * @param {string} url
 * @param {Record<string, unknown>} [data]
 */
async function runKitMutation(method, url, data) {
    busy.value = true;
    try {
        const payload = await creatureKitRequest(method, url, data);
        applyKitPayload(payload);
        if (payload?.message) {
            notificationStore.success(String(payload.message), {
                duration: 2500,
            });
        }
    } catch (error) {
        notificationStore.error(creatureKitErrorMessage(error), {
            duration: 4500,
        });
    } finally {
        busy.value = false;
    }
}

function closeMenu() {
    menu.value = null;
}

function closeSlotPicker() {
    slotPicker.value = null;
}

/**
 * @param {MouseEvent} event
 * @param {{ slot: string, slotIndex: number, label: string }} box
 */
function openSlotPicker(event, box) {
    event.preventDefault();
    event.stopPropagation();
    closeMenu();
    if (isPlaceholderSlot(box.slot)) return;
    slotPicker.value = {
        box,
        x: event.clientX,
        y: event.clientY,
        items: compatibleItemsForSlot(box),
    };
}

/**
 * @param {object} item
 */
function pickCompatibleItem(item) {
    const box = slotPicker.value?.box;
    closeSlotPicker();
    if (!box || !props.canEdit) return;
    requestEquip(item, slotUsesIndex(box.slot) ? box.slotIndex : null);
}

/**
 * @param {MouseEvent} event
 * @param {{ kind: string, entity: object }} payload
 */
function openMenu(event, payload) {
    event.preventDefault();
    event.stopPropagation();
    closeSlotPicker();
    menu.value = {
        ...payload,
        x: event.clientX,
        y: event.clientY,
    };
}

/**
 * @param {string} slot
 * @returns {object[]}
 */
function occupiedInSlot(slot) {
    return itemModels.value.filter(
        (item) => isItemEquipped(item) && equippedPlacement(item).slot === slot,
    );
}

/**
 * Libellé d’un index d’emplacement (Anneau 1, Dofus 3…).
 *
 * @param {string} slot
 * @param {number} index
 * @returns {string}
 */
function slotIndexLabel(slot, index) {
    return `${SLOT_LABELS[slot] || slot} ${index + 1}`;
}

/**
 * @param {object} item
 * @param {number|null} slotIndex
 */
function requestEquip(item, slotIndex = null) {
    closeMenu();
    if (!props.canEdit || busy.value) return;
    const slot = slotForItem(item);
    if (
        slotUsesIndex(slot)
        && slotIndex == null
        && occupiedInSlot(slot).length >= slotCapacity(slot)
        && !isItemEquipped(item)
    ) {
        slotChoice.value = { item, slot };
        return;
    }
    runKitMutation(
        "patch",
        route(`${routePrefix()}.equipItem`, routeParams({ item: item.id })),
        slotIndex == null ? {} : { slot_index: slotIndex },
    );
}

/**
 * @param {object} item
 */
function requestUnequip(item) {
    closeMenu();
    if (!props.canEdit || busy.value) return;
    runKitMutation(
        "patch",
        route(`${routePrefix()}.unequipItem`, routeParams({ item: item.id })),
        {},
    );
}

/**
 * Double-clic sur une pièce de la grille : équipe si elle n’est pas portée.
 *
 * @param {object} item
 */
function onInventoryItemDblClick(item) {
    if (!props.canEdit || isItemEquipped(item)) return;
    requestEquip(item);
}

/**
 * Consomme une unité et applique les effets sur la créature.
 *
 * @param {object} [consumable]
 */
function requestConsume(consumable) {
    closeMenu();
    const target = consumable || menu.value?.entity;
    if (!props.canEdit || busy.value || !target?.id) return;
    runKitMutation(
        "post",
        route(`${routePrefix()}.consumeConsumable`, routeParams({ consumable: target.id })),
        {},
    );
}

/**
 * @param {{ kind: string, entity: object }} target
 */
function requestViewSheet(target) {
    closeMenu();
    const type =
        target.kind === "consumable"
            ? "consumables"
            : target.kind === "resource"
                ? "resources"
                : "items";
    surfaceStore.openView({
        entityType: type,
        entityId: target.entity.id,
        entity: target.entity,
        tableMeta: props.tableMeta,
    });
}

/**
 * @param {object} panoply
 */
function requestViewPanoply(panoply) {
    closeMenu();
    if (!panoply?.id) return;
    surfaceStore.openView({
        entityType: "panoplies",
        entityId: panoply.id,
        entity: panoply,
        tableMeta: props.tableMeta,
    });
}

/**
 * @param {{ kind: string, entity: object }} target
 */
function requestEditQuantity(target) {
    closeMenu();
    if (!props.canEdit || !target?.entity) return;
    const raw = pivotQuantity(target.entity);
    pendingQuantity.value = {
        kind: target.kind,
        entity: target.entity,
        value: String(raw ?? 1),
    };
}

/**
 * @param {{ kind: string, entity: object }} target
 */
function requestDiscard(target) {
    closeMenu();
    pendingDiscard.value = target;
}

function consumableSyncPayload(exceptId = null, overrides = {}) {
    const sync = {};
    consumableModels.value.forEach((row) => {
        if (exceptId != null && Number(row.id) === Number(exceptId)) return;
        const qty = Object.prototype.hasOwnProperty.call(overrides, row.id)
            ? clampQuantity(overrides[row.id])
            : clampQuantity(pivotQuantity(row));
        sync[row.id] = { quantity: qty };
    });
    return sync;
}

function resourceSyncPayload(exceptId = null, overrides = {}) {
    const sync = {};
    resourceModels.value.forEach((row) => {
        if (exceptId != null && Number(row.id) === Number(exceptId)) return;
        const rawQty = Object.prototype.hasOwnProperty.call(overrides, row.id)
            ? overrides[row.id]
            : pivotQuantity(row) || "1";
        const payload = {
            quantity:
                props.entityKind === "monster"
                    ? String(rawQty || "1")
                    : clampQuantity(rawQty),
        };
        const drop = pivotDropRate(row);
        if (drop != null && drop !== "") payload.drop_rate = String(drop);
        sync[row.id] = payload;
    });
    return sync;
}

function confirmQuantity() {
    const pending = pendingQuantity.value;
    pendingQuantity.value = null;
    if (!pending || !props.canEdit || busy.value) return;
    const value = pending.value;
    try {
        if (pending.kind === "item") {
            runKitMutation(
                "patch",
                route(`${routePrefix()}.updateItemQuantity`, routeParams({ item: pending.entity.id })),
                { quantity: clampQuantity(value) },
            );
            return;
        }
        if (pending.kind === "consumable") {
            runKitMutation(
                "patch",
                route(`${routePrefix()}.updateConsumables`, routeParams()),
                { consumables: consumableSyncPayload(null, { [pending.entity.id]: value }) },
            );
            return;
        }
        runKitMutation(
            "patch",
            route(`${routePrefix()}.updateResources`, routeParams()),
            { resources: resourceSyncPayload(null, { [pending.entity.id]: value }) },
        );
    } catch (error) {
        notificationStore.error(creatureKitErrorMessage(error), {
            duration: 4500,
        });
    }
}

function confirmDiscard() {
    const target = pendingDiscard.value;
    pendingDiscard.value = null;
    if (!target || !props.canEdit || busy.value) return;
    busy.value = true;
    if (target.kind === "item") {
        runKitMutation(
            "delete",
            route(`${routePrefix()}.removeItem`, routeParams({ item: target.entity.id })),
        );
        return;
    }
    if (target.kind === "consumable") {
        runKitMutation(
            "patch",
            route(`${routePrefix()}.updateConsumables`, routeParams()),
            { consumables: consumableSyncPayload(target.entity.id) },
        );
        return;
    }
    runKitMutation(
        "patch",
        route(`${routePrefix()}.updateResources`, routeParams()),
        { resources: resourceSyncPayload(target.entity.id) },
    );
}

/**
 * @param {Array<{ id: number, pickerEntityType?: string }>} picked
 */
function onPicked(picked) {
    pickerOpen.value = false;
    const rows = Array.isArray(picked) ? picked.filter((row) => row?.id) : [];
    if (!rows.length || busy.value) return;
    const ofType = (type) => rows.filter((row) => (row.pickerEntityType || "items") === type);
    const consumables = ofType("consumables");
    const resources = ofType("resources");
    if (consumables.length || resources.length) {
        const quantities = {};
        [...consumables, ...resources].forEach((row) => {
            quantities[`${row.pickerEntityType}:${row.id}`] = "1";
        });
        pendingAdd.value = { rows, quantities };
        return;
    }
    applyPickedLot(rows, {});
}

function cancelPendingAdd() {
    pendingAdd.value = null;
}

function confirmPendingAdd() {
    const pending = pendingAdd.value;
    pendingAdd.value = null;
    if (!pending) return;
    applyPickedLot(pending.rows, pending.quantities || {});
}

/**
 * @param {Array<{ id: number, pickerEntityType?: string, name?: string }>} rows
 * @param {Record<string, string|number>} quantities
 */
async function applyPickedLot(rows, quantities) {
    if (!rows.length || busy.value) return;
    const ofType = (type) => rows.filter((row) => (row.pickerEntityType || "items") === type);
    const items = ofType("items");
    const consumables = ofType("consumables");
    const resources = ofType("resources");
    const panoplies = isNpc.value ? ofType("panoplies") : [];
    const qtyOf = (row) => quantities[`${row.pickerEntityType}:${row.id}`] ?? 1;
    busy.value = true;
    try {
        if (items.length) {
            applyKitPayload(
                await creatureKitRequest(
                    "post",
                    route(`${routePrefix()}.possessItem`, routeParams()),
                    { item_ids: items.map((row) => Number(row.id)), equip: true },
                ),
            );
        }
        if (consumables.length) {
            const sync = consumableSyncPayload();
            consumables.forEach((row) => {
                sync[row.id] = { quantity: clampQuantity(qtyOf(row)) };
            });
            applyKitPayload(
                await creatureKitRequest(
                    "patch",
                    route(`${routePrefix()}.updateConsumables`, routeParams()),
                    { consumables: sync },
                ),
            );
        }
        if (resources.length) {
            const sync = resourceSyncPayload();
            resources.forEach((row) => {
                const raw = qtyOf(row);
                sync[row.id] = {
                    quantity: props.entityKind === "monster" ? String(raw || "1") : clampQuantity(raw),
                };
            });
            applyKitPayload(
                await creatureKitRequest(
                    "patch",
                    route(`${routePrefix()}.updateResources`, routeParams()),
                    { resources: sync },
                ),
            );
        }
        for (const panoply of panoplies) {
            applyKitPayload(
                await creatureKitRequest(
                    "post",
                    route("entities.npcs.equipPanoply", {
                        npc: props.entityId,
                        panoply: Number(panoply.id),
                    }),
                ),
            );
        }
        notificationStore.success("Inventaire mis à jour.", {
            duration: 2500,
        });
    } catch (error) {
        notificationStore.error(creatureKitErrorMessage(error), {
            duration: 4500,
        });
    } finally {
        busy.value = false;
    }
}

function onWindowClick() {
    closeMenu();
    closeSlotPicker();
}

/**
 * @param {KeyboardEvent} event
 */
function onWindowKeydown(event) {
    if (event.key === "Escape") onWindowClick();
}

function measureInventoryRows() {
    const paperdoll = paperdollFitRef.value;
    if (!paperdoll) return;
    const rootFontPx = parseFloat(getComputedStyle(document.documentElement).fontSize) || 16;
    const paperdollH = paperdoll.getBoundingClientRect().height;
    inventoryMaxHeightPx.value = paperdollH;
    inventoryMinRows.value = inventoryRowsForHeight(paperdollH, rootFontPx);
}

const inventoryGridStyle = computed(() => {
    if (!(inventoryMaxHeightPx.value > 0)) return {};
    return { maxHeight: `${inventoryMaxHeightPx.value}px` };
});

/**
 * @returns {object|null}
 */
function draggedItem() {
    const id = dragPayload.value?.itemId;
    if (id == null) return null;
    return itemModels.value.find((item) => Number(item.id) === Number(id)) ?? null;
}

function clearDrag() {
    dragPayload.value = null;
    dropHighlight.value = null;
}

/**
 * @param {DragEvent} event
 * @param {object} item
 * @param {'paperdoll'|'inventory'} source
 */
function onItemDragStart(event, item, source) {
    if (!props.canEdit || !item) {
        event.preventDefault();
        return;
    }
    closeMenu();
    closeSlotPicker();
    dragPayload.value = { itemId: Number(item.id), source };
    event.dataTransfer.effectAllowed = "move";
    event.dataTransfer.setData("text/plain", String(item.id));
}

/**
 * @param {{ slot: string, slotIndex: number }} box
 * @returns {boolean}
 */
function canDropOnSlot(box) {
    const item = draggedItem();
    if (!props.canEdit || !item || !box || isPlaceholderSlot(box.slot)) return false;
    return slotForItem(item) === box.slot;
}

/**
 * Pendant un glisser depuis l’inventaire, tous les emplacements compatibles sont mis en avant.
 *
 * @param {{ slot: string, slotIndex: number }} box
 * @returns {boolean}
 */
function isCompatibleDropTarget(box) {
    return dragPayload.value?.source === "inventory" && canDropOnSlot(box);
}

/**
 * Équipement dont le niveau dépasse celui de la créature.
 *
 * @param {object|null} item
 * @returns {boolean}
 */
function itemExceedsCreatureLevel(item) {
    if (!item || creatureLevel.value == null) return false;
    const itemLevel = Number(item.level ?? item._data?.level);
    return Number.isFinite(itemLevel) && itemLevel > creatureLevel.value;
}

/**
 * @param {DragEvent} event
 * @param {{ key: string, slot: string, slotIndex: number }} box
 */
function onSlotDragOver(event, box) {
    if (!canDropOnSlot(box)) return;
    event.preventDefault();
    event.dataTransfer.dropEffect = "move";
    dropHighlight.value = box.key;
}

/**
 * @param {DragEvent} event
 * @param {{ slot: string, slotIndex: number }} box
 */
function onSlotDrop(event, box) {
    event.preventDefault();
    const item = draggedItem();
    const allowed = canDropOnSlot(box);
    clearDrag();
    if (!allowed || !item) return;
    const place = equippedPlacement(item);
    if (isItemEquipped(item) && place.slot === box.slot && place.slotIndex === box.slotIndex) {
        return;
    }
    requestEquip(item, slotUsesIndex(box.slot) ? box.slotIndex : null);
}

function canDropOnInventory() {
    const item = draggedItem();
    if (!props.canEdit || !item) return false;
    return dragPayload.value?.source === "paperdoll" || isItemEquipped(item);
}

/**
 * @param {DragEvent} event
 */
function onInventoryDragOver(event) {
    if (!canDropOnInventory()) return;
    event.preventDefault();
    event.dataTransfer.dropEffect = "move";
    dropHighlight.value = "inventory";
}

/**
 * @param {DragEvent} event
 */
function onInventoryDrop(event) {
    event.preventDefault();
    const item = draggedItem();
    const allowed = canDropOnInventory();
    clearDrag();
    if (!allowed || !item || !isItemEquipped(item)) return;
    requestUnequip(item);
}

/**
 * @param {CustomEvent} event
 */
function onKitSync(event) {
    const detail = event?.detail || {};
    const creatureId = Number(creatureState.value?.id ?? props.creature?.id);
    if (!Number.isFinite(creatureId) || Number(detail.creatureId) !== creatureId) return;
    applyKitPayload(detail);
}

onMounted(() => {
    window.addEventListener("click", onWindowClick);
    window.addEventListener("keydown", onWindowKeydown);
    window.addEventListener(CREATURE_KIT_EVENT, onKitSync);
    inventoryResizeObserver = new ResizeObserver(() => measureInventoryRows());
    if (paperdollFitRef.value) inventoryResizeObserver.observe(paperdollFitRef.value);
    measureInventoryRows();
});
onBeforeUnmount(() => {
    window.removeEventListener("click", onWindowClick);
    window.removeEventListener("keydown", onWindowKeydown);
    window.removeEventListener(CREATURE_KIT_EVENT, onKitSync);
    inventoryResizeObserver?.disconnect();
    inventoryResizeObserver = null;
});
</script>

<template>
    <div class="creature-kit-paperdoll" data-cy="creature-kit-paperdoll">
        <div class="creature-kit-layout">
        <div class="grid justify-items-center gap-2 md:grid-cols-[minmax(20.75rem,22rem)_auto] md:justify-center md:justify-items-stretch md:gap-3">
            <div class="flex w-full max-w-[22rem] flex-col items-center gap-1.5 md:max-w-none md:items-stretch">
                <div v-if="showGenderToggle" class="flex w-full max-w-[20.75rem] items-center justify-end gap-2">
                    <div
                        class="join"
                        role="group"
                        aria-label="Silhouette"
                    >
                        <button
                            type="button"
                            class="btn btn-xs join-item"
                            :class="silhouetteGender === 'f' ? 'btn-primary' : 'btn-ghost'"
                            :aria-pressed="silhouetteGender === 'f'"
                            @click="silhouetteGender = 'f'"
                        >
                            F
                        </button>
                        <button
                            type="button"
                            class="btn btn-xs join-item"
                            :class="silhouetteGender === 'm' ? 'btn-primary' : 'btn-ghost'"
                            :aria-pressed="silhouetteGender === 'm'"
                            @click="silhouetteGender = 'm'"
                        >
                            M
                        </button>
                    </div>
                </div>

                <div ref="paperdollFitRef" class="creature-paperdoll-fit">
                    <div class="creature-paperdoll-board" role="list" aria-label="Emplacements portés">
                        <div class="creature-paperdoll-body" aria-hidden="true">
                        <Image
                            v-if="silhouetteUrl"
                            :src="silhouetteUrl"
                            :alt="isNpc ? 'Silhouette de classe' : 'Silhouette du monstre'"
                            fit="contain"
                                class="creature-paperdoll-silhouette h-full w-full"
                            />
                        </div>
                        <div
                            v-for="box in PAPERDOLL_SLOTS"
                            :key="box.key"
                            class="creature-paperdoll-slot"
                            :class="SLOT_AREA_CLASS[box.area]"
                            role="listitem"
                            :aria-label="box.label"
                        >
                        <Tooltip
                            v-if="isPlaceholderSlot(box.slot)"
                            class="h-full w-full"
                            content="En cours de développement"
                            placement="top"
                        >
                            <div class="creature-kit-cell creature-paperdoll-empty">
                                <Icon :source="box.emptyIcon" :alt="box.label" size="sm" class="h-6 w-6 opacity-40" />
                            </div>
                        </Tooltip>
                        <div
                            v-else-if="itemInSlot(box)"
                            class="creature-kit-cell flex h-full w-full items-center justify-center"
                            :class="{
                                'creature-kit-cell--grab': canEdit,
                                'creature-kit-cell--drop': dropHighlight === box.key,
                                'creature-kit-cell--compatible': isCompatibleDropTarget(box),
                                'creature-kit-cell--overlevel': itemExceedsCreatureLevel(itemInSlot(box)),
                            }"
                            :title="itemExceedsCreatureLevel(itemInSlot(box)) ? 'Niveau trop élevé' : undefined"
                            :draggable="canEdit"
                            @dragstart="onItemDragStart($event, itemInSlot(box), 'paperdoll')"
                            @dragend="clearDrag"
                            @dragover="onSlotDragOver($event, box)"
                            @drop="onSlotDrop($event, box)"
                            @contextmenu="openMenu($event, { kind: 'item', entity: itemInSlot(box) })"
                        >
                            <ItemViewSquare
                                :item="itemInSlot(box)"
                                size="md"
                                :show-name="false"
                                :quantity="squareQuantity(itemInSlot(box))"
                                :equipped="true"
                                :table-meta="tableMeta"
                                :characteristic-runtime="characteristicRuntime"
                            />
                        </div>
                        <button
                            v-else
                            type="button"
                            class="creature-kit-cell creature-paperdoll-empty"
                            :class="{
                                'creature-kit-cell--drop': dropHighlight === box.key,
                                'creature-kit-cell--compatible': isCompatibleDropTarget(box),
                            }"
                            :title="box.label"
                            :aria-label="`${box.label} : choisir une pièce`"
                            @click="openSlotPicker($event, box)"
                            @dragover="onSlotDragOver($event, box)"
                            @drop="onSlotDrop($event, box)"
                        >
                            <Icon :source="box.emptyIcon" :alt="box.label" size="sm" class="h-6 w-6 opacity-35" />
                        </button>
                        </div>
                    </div>
                </div>

                <TransitionGroup
                    v-if="linkedPanoplies.length"
                    name="kit-tile"
                    tag="div"
                    class="creature-inventory-grid creature-inventory-grid--panoplies"
                    role="list"
                    aria-label="Panoplies équipées"
                >
                    <div
                        v-for="panoply in linkedPanoplies"
                        :key="panoply.id"
                        class="creature-kit-cell creature-inventory-cell"
                        role="listitem"
                    >
                        <PanoplyViewSquare
                            :panoply="panoply"
                            size="sm"
                            :complete="panoplyIsComplete(panoply)"
                            :effects-active="panoplyEffectsActive(panoply)"
                            :table-meta="tableMeta"
                        />
                    </div>
                </TransitionGroup>
            </div>

            <div class="flex w-full min-w-0 max-w-full flex-col items-center gap-1.5 md:items-start">
                <div class="flex w-full items-center justify-center gap-2 md:justify-between">
                    <div class="tabs tabs-boxed tabs-xs" role="tablist" aria-label="Inventaire">
                        <button
                            v-for="tab in TABS"
                            :key="tab.id"
                            type="button"
                            role="tab"
                            class="tab"
                            :class="activeTab === tab.id ? 'tab-active' : ''"
                            :aria-selected="activeTab === tab.id"
                            @click="activeTab = tab.id"
                        >
                            {{ tab.label }}
                        </button>
                    </div>
                </div>

                <TransitionGroup
                    name="kit-tile"
                    tag="div"
                    class="creature-inventory-grid creature-inventory-grid--scroll"
                    :class="{ 'creature-inventory-grid--drop': dropHighlight === 'inventory' }"
                    :style="inventoryGridStyle"
                    role="list"
                    :aria-label="activeTab === 'consumables' ? 'Consommables' : activeTab === 'resources' ? 'Ressources' : 'Équipement'"
                    @dragover="onInventoryDragOver"
                    @drop="onInventoryDrop"
                >
                    <template v-if="activeTab === 'equipment'">
                        <div
                            v-for="item in itemModels"
                            :key="`item-${item.id}`"
                            class="creature-kit-cell creature-inventory-cell"
                            :class="{
                                'creature-kit-cell--grab': canEdit,
                                'creature-kit-cell--overlevel': itemExceedsCreatureLevel(item),
                            }"
                            :title="itemExceedsCreatureLevel(item) ? 'Niveau trop élevé' : undefined"
                            role="listitem"
                            :draggable="canEdit"
                            @dragstart="onItemDragStart($event, item, 'inventory')"
                            @dragend="clearDrag"
                            @dblclick.stop="onInventoryItemDblClick(item)"
                            @contextmenu="openMenu($event, { kind: 'item', entity: item })"
                        >
                            <ItemViewSquare
                                :item="item"
                                size="sm"
                                :show-name="false"
                                :quantity="squareQuantity(item)"
                                :equipped="isItemEquipped(item)"
                                :table-meta="tableMeta"
                                :characteristic-runtime="characteristicRuntime"
                            />
                        </div>
                    </template>
                    <template v-else-if="activeTab === 'consumables'">
                        <div
                            v-for="consumable in consumableModels"
                            :key="`consumable-${consumable.id}`"
                            class="creature-kit-cell creature-inventory-cell"
                            role="listitem"
                            @dblclick.stop="requestConsume(consumable)"
                            @contextmenu="openMenu($event, { kind: 'consumable', entity: consumable })"
                        >
                            <ConsumableViewSquare
                                :consumable="consumable"
                                size="sm"
                                :show-name="false"
                                :quantity="pivotQuantity(consumable)"
                                :table-meta="tableMeta"
                                :characteristic-runtime="characteristicRuntime"
                            />
                        </div>
                    </template>
                    <template v-else>
                        <div
                            v-for="resource in resourceModels"
                            :key="`resource-${resource.id}`"
                            class="creature-kit-cell creature-inventory-cell"
                            role="listitem"
                            @contextmenu="openMenu($event, { kind: 'resource', entity: resource })"
                        >
                            <ResourceViewSquare
                                :resource="resource"
                                size="sm"
                                :show-name="false"
                                :quantity="pivotQuantity(resource)"
                                :quantity-beside="false"
                                :table-meta="tableMeta"
                                :characteristic-runtime="characteristicRuntime"
                            />
                        </div>
                    </template>
                    <button
                        v-if="canEdit"
                        key="inventory-add"
                        type="button"
                        class="creature-kit-cell creature-inventory-cell creature-inventory-add"
                        :aria-label="activeTab === 'consumables' ? 'Ajouter un consommable' : activeTab === 'resources' ? 'Ajouter une ressource' : 'Ajouter un équipement'"
                        @click="openInventoryPicker"
                    >
                        <i class="fa-solid fa-plus" aria-hidden="true" />
                    </button>
                    <div
                        v-for="emptyIndex in inventoryEmptyCells"
                        :key="`empty-${activeTab}-${emptyIndex}`"
                        class="creature-kit-cell creature-inventory-cell"
                        aria-hidden="true"
                    />
                </TransitionGroup>
            </div>
        </div>

        <div v-if="hasEquipmentBonuses" class="creature-kit-totals">
            <p class="mb-1 text-[10px] font-semibold uppercase tracking-wide text-base-content/50">
                Totaux d’équipement
            </p>
            <CharacteristicEffectsGrid
                v-if="totals.length"
                :items="totals"
                label-mode="full"
                density="compact"
            />
            <ul v-if="equipmentGrants.length" class="mt-1.5 space-y-1">
                <li
                    v-for="grant in equipmentGrants"
                    :key="grant.key"
                    class="flex min-w-0 flex-col gap-0.5 text-xs"
                >
                    <div class="flex min-w-0 flex-wrap items-center gap-x-1.5">
                        <span class="shrink-0 text-[10px] uppercase tracking-wide text-base-content/50">
                            {{ grant.typeLabel }}
                        </span>
                        <EntityViewTextLink
                            v-if="GRANT_LINK_META[grant.type]"
                            :entity="{ id: grant.entityId, name: grant.label }"
                            :entity-prop="GRANT_LINK_META[grant.type].entityProp"
                            :minimal-component="GRANT_LINK_META[grant.type].minimalComponent"
                            :fallback-icon="GRANT_LINK_META[grant.type].fallbackIcon"
                            :hydrate-type="GRANT_LINK_META[grant.type].hydrateType"
                            appearance="inline"
                            compact
                            trigger="click"
                            neutral-chrome
                            :show-actions-on-hover="true"
                            hover-width-class="w-[min(92vw,22rem)] max-w-[22rem]"
                            name-max-width-class="max-w-[12rem]"
                        />
                        <span v-else class="min-w-0 text-base-content/90">{{ grant.label }}</span>
                        <span class="truncate text-base-content/45">{{ grant.sourceName }}</span>
                    </div>
                    <p v-if="grant.condition" class="text-[11px] font-medium text-warning">{{ grant.condition }}</p>
                    <p v-if="grant.comment" class="text-[11px] italic text-base-content/55">{{ grant.comment }}</p>
                </li>
            </ul>
        </div>
        </div>

        <Teleport to="body">
            <ul
                v-if="menu"
                class="menu menu-sm fixed z-[80] w-52 rounded-box border border-base-300 bg-base-100 p-1 shadow-lg"
                :style="{ left: `${menu.x}px`, top: `${menu.y}px` }"
                role="menu"
                @click.stop
            >
                <li v-if="canEdit && menu.kind === 'item' && !isItemEquipped(menu.entity)">
                    <button type="button" @click="requestEquip(menu.entity)">Équiper</button>
                </li>
                <li v-if="canEdit && menu.kind === 'item' && isItemEquipped(menu.entity)">
                    <button type="button" @click="requestUnequip(menu.entity)">Déséquiper</button>
                </li>
                <li v-if="canEdit && menu.kind === 'consumable'">
                    <button type="button" @click="requestConsume(menu.entity)">Consommer</button>
                </li>
                <li>
                    <button type="button" @click="requestViewSheet(menu)">Voir la fiche</button>
                </li>
                <li v-for="panoply in menuItemPanoplies" :key="`menu-pano-${panoply.id}`">
                    <button type="button" @click="requestViewPanoply(panoply)">
                        Voir la panoplie{{ menuItemPanoplies.length > 1 ? ` (${panoply.name})` : "" }}
                    </button>
                </li>
                <li v-if="canEdit">
                    <button type="button" @click="requestEditQuantity(menu)">
                        Modifier la quantité
                    </button>
                </li>
                <li v-if="canEdit">
                    <button type="button" class="text-error" @click="requestDiscard(menu)">
                        Jeter
                    </button>
                </li>
            </ul>
            <Transition name="kit-picker">
            <div
                v-if="slotPicker"
                class="fixed z-[80] min-w-[5.5rem] max-w-[14rem] rounded-box border border-base-300 bg-base-100 p-2 shadow-lg"
                :style="slotPickerStyle"
                role="dialog"
                :aria-label="`Pièces pour ${slotPicker.box.label}`"
                @click.stop
            >
                <p class="mb-1.5 text-[10px] font-semibold uppercase tracking-wide text-base-content/60">
                    {{ slotPicker.box.label }}
                </p>
                <div class="creature-inventory-grid creature-inventory-grid--picker">
                    <button
                        v-for="item in slotPicker.items"
                        :key="item.id"
                        type="button"
                        class="creature-kit-cell creature-inventory-cell"
                        :disabled="!canEdit || busy"
                        :title="item.name"
                        @click="pickCompatibleItem(item)"
                    >
                        <ItemViewSquare
                            :item="item"
                            size="sm"
                            :show-name="false"
                            :equipped="isItemEquipped(item)"
                            :table-meta="tableMeta"
                            :characteristic-runtime="characteristicRuntime"
                        />
                    </button>
                    <div
                        v-if="slotPicker.items.length === 0"
                        class="creature-kit-cell creature-inventory-cell text-[0.6rem] font-medium text-base-content/55"
                    >
                        aucun
                    </div>
                </div>
            </div>
            </Transition>
        </Teleport>

        <div
            v-if="slotChoice"
            class="rounded-box border border-base-300 bg-base-100 p-3 text-sm"
        >
            <p class="mb-2">
                Tous les emplacements {{ SLOT_LABELS[slotChoice.slot] || slotChoice.slot }} sont pris.
                Lequel remplacer ?
            </p>
            <div class="flex flex-wrap gap-2">
                <Btn
                    v-for="index in slotCapacity(slotChoice.slot)"
                    :key="`slot-choice-${index}`"
                    type="button"
                    size="xs"
                    @click="requestEquip(slotChoice.item, index - 1); slotChoice = null"
                >
                    {{ slotIndexLabel(slotChoice.slot, index - 1) }}
                </Btn>
                <Btn type="button" size="xs" variant="ghost" @click="slotChoice = null">Annuler</Btn>
            </div>
        </div>

        <ConfirmModal
            :open="pendingDiscard != null"
            title="Jeter"
            message="Cet objet sera retiré de l’inventaire."
            confirm-label="Jeter"
            @close="pendingDiscard = null"
            @cancel="pendingDiscard = null"
            @confirm="confirmDiscard"
        />

        <Modal
            :open="pendingQuantity != null"
            size="md"
            placement="middle-center"
            close-on-esc
            @close="pendingQuantity = null"
        >
            <template #header>
                <h3 class="pr-8 text-lg font-semibold">Modifier la quantité</h3>
            </template>
            <div v-if="pendingQuantity" class="space-y-3">
                <div class="flex items-center gap-2">
                    <div class="h-8 w-8 shrink-0">
                        <ConsumableViewSquare
                            v-if="pendingQuantity.kind === 'consumable'"
                            :consumable="pendingQuantity.entity"
                            size="sm"
                            :show-name="false"
                        />
                        <ResourceViewSquare
                            v-else-if="pendingQuantity.kind === 'resource'"
                            :resource="pendingQuantity.entity"
                            size="sm"
                            :show-name="false"
                        />
                        <ItemViewSquare
                            v-else
                            :item="pendingQuantity.entity"
                            size="sm"
                            :show-name="false"
                        />
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium">
                            {{ pendingQuantity.entity?.name || `#${pendingQuantity.entity?.id}` }}
                        </p>
                        <p class="text-[10px] uppercase tracking-wide text-base-content/50">
                            {{ pendingQuantity.kind === "resource" ? "Ressource" : pendingQuantity.kind === "consumable" ? "Consommable" : "Équipement" }}
                        </p>
                    </div>
                    <div class="w-24 shrink-0">
                        <InputCore
                            v-model="pendingQuantity.value"
                            :type="entityKind === 'monster' && pendingQuantity.kind === 'resource' ? 'text' : 'number'"
                            size="sm"
                            min="1"
                            max="9999"
                            :aria-label="`Quantité de ${pendingQuantity.entity?.name || pendingQuantity.entity?.id}`"
                        />
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <Btn type="button" variant="ghost" @click="pendingQuantity = null">Annuler</Btn>
                    <Btn type="button" color="primary" @click="confirmQuantity">Enregistrer</Btn>
                </div>
            </div>
        </Modal>

        <Modal
            :open="pendingAdd != null"
            size="md"
            placement="middle-center"
            close-on-esc
            @close="cancelPendingAdd"
        >
            <template #header>
                <h3 class="pr-8 text-lg font-semibold">Quantités à ajouter</h3>
            </template>
            <div v-if="pendingAdd" class="space-y-3">
                <div
                    v-for="row in pendingAddQuantityRows"
                    :key="`${row.pickerEntityType}:${row.id}`"
                    class="flex items-center gap-2"
                >
                    <div class="h-8 w-8 shrink-0">
                        <ResourceViewSquare
                            v-if="row.pickerEntityType === 'resources'"
                            :resource="row"
                            size="sm"
                            :show-name="false"
                        />
                        <ConsumableViewSquare
                            v-else
                            :consumable="row"
                            size="sm"
                            :show-name="false"
                        />
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium">{{ row.name || `#${row.id}` }}</p>
                        <p class="text-[10px] uppercase tracking-wide text-base-content/50">
                            {{ row.pickerEntityType === "resources" ? "Ressource" : "Consommable" }}
                        </p>
                    </div>
                    <div class="w-24 shrink-0">
                        <InputCore
                            v-model="pendingAdd.quantities[`${row.pickerEntityType}:${row.id}`]"
                            :type="entityKind === 'monster' && row.pickerEntityType === 'resources' ? 'text' : 'number'"
                            size="sm"
                            min="1"
                            max="9999"
                            :aria-label="`Quantité de ${row.name || row.id}`"
                        />
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <Btn type="button" variant="ghost" @click="cancelPendingAdd">Annuler</Btn>
                    <Btn type="button" color="primary" @click="confirmPendingAdd">Ajouter</Btn>
                </div>
            </div>
        </Modal>

        <EntityRelationPickerModal
            :open="pickerOpen"
            :entity-types="pickerEntityTypes"
            :initial-active-types="pickerInitialTypes"
            :initial-filters="kitPickerInitialFilters()"
            item-label="élément"
            item-label-plural="éléments"
            :blacklist-by-type="pickerBlacklistByType"
            @close="pickerOpen = false"
            @confirm="onPicked"
        />
    </div>
</template>

<style scoped>
.creature-kit-paperdoll {
    container-type: inline-size;
}

.creature-kit-layout {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.75rem;
}

.creature-kit-totals {
    width: 100%;
    border-top: 1px solid color-mix(in oklab, var(--color-base-300) 70%, transparent);
    padding-top: 0.5rem;
}

@container (min-width: 56rem) {
    .creature-kit-layout {
        flex-direction: row;
        justify-content: center;
        align-items: flex-start;
    }

    .creature-kit-totals {
        width: 16rem;
        flex: 0 0 16rem;
        border-top: 0;
        border-left: 1px solid color-mix(in oklab, var(--color-base-300) 70%, transparent);
        padding-top: 0;
        padding-left: 0.75rem;
    }
}

.creature-paperdoll-fit {
    container-type: inline-size;
    display: flex;
    width: min(20.75rem, 100%);
    justify-content: center;
}

.creature-paperdoll-board {
    position: relative;
    width: 20.75rem;
    height: 25.6rem;
    margin-inline: auto;
}

@container (max-width: 20.74rem) {
    .creature-paperdoll-fit {
        height: calc(25.6rem * 100cqw / 20.75rem);
    }

    .creature-paperdoll-board {
        transform: scale(calc(100cqw / 20.75rem));
        transform-origin: top center;
    }
}

.creature-paperdoll-body {
    position: absolute;
    left: 0.35rem;
    right: 0.35rem;
    top: 0.45rem;
    bottom: 3.25rem;
    z-index: 1;
    display: flex;
    align-items: flex-end;
    justify-content: center;
    pointer-events: none;
}

.creature-paperdoll-silhouette {
    filter: grayscale(1) contrast(1.35) brightness(0.48) sepia(0.18);
    opacity: 0.92;
}

.creature-paperdoll-slot {
    position: absolute;
    z-index: 2;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 3.5rem;
    height: 3.5rem;
}

.creature-paperdoll-slot > * {
    height: 100%;
    width: 100%;
}

.creature-paperdoll-slot :deep(.inline-flex),
.creature-paperdoll-slot :deep(.creature-kit-cell) {
    height: 100%;
    width: 100%;
}

.creature-paperdoll-slot--hat { top: 0.1rem; left: 50%; transform: translateX(-50%); }
.creature-paperdoll-slot--cape { top: 3.55rem; left: 0; }
.creature-paperdoll-slot--amulet { top: 3.55rem; right: 0; }
.creature-paperdoll-slot--shield { top: 7.2rem; left: 0; }
.creature-paperdoll-slot--ring0 { top: 7.2rem; right: 0; }
.creature-paperdoll-slot--weapon { top: 10.85rem; left: 0; }
.creature-paperdoll-slot--ring1 { top: 10.85rem; right: 0; }
.creature-paperdoll-slot--boots { top: 14.5rem; left: 0; }
.creature-paperdoll-slot--belt { top: 14.5rem; right: 0; }
.creature-paperdoll-slot--pet { top: 18.15rem; left: 0; }
.creature-paperdoll-slot--mount { top: 18.15rem; right: 0; }
.creature-paperdoll-slot--dofus {
    bottom: 0;
    width: 2.95rem;
    height: 2.95rem;
}
.creature-paperdoll-slot--dofus0 { left: 0.85rem; }
.creature-paperdoll-slot--dofus1 { left: 4.05rem; }
.creature-paperdoll-slot--dofus2 { left: 7.25rem; }
.creature-paperdoll-slot--dofus3 { left: 10.45rem; }
.creature-paperdoll-slot--dofus4 { left: 13.65rem; }
.creature-paperdoll-slot--dofus5 { left: 16.85rem; }

.creature-kit-cell {
    border: 1px solid color-mix(in oklab, var(--color-base-content) 22%, transparent);
    border-radius: 0.2rem;
    background: color-mix(in oklab, var(--color-base-200) 55%, transparent);
    transition: transform 0.16s ease, box-shadow 0.16s ease, outline-color 0.16s ease, background-color 0.16s ease;
}

.creature-kit-cell:hover {
    transform: translateY(-1px) scale(1.04);
    box-shadow: 0 3px 8px color-mix(in oklab, var(--color-base-content) 14%, transparent);
}

.creature-inventory-grid {
    display: grid;
    grid-template-columns: repeat(8, 2.25rem);
    gap: 0.2rem;
    justify-content: start;
    width: max-content;
    max-width: 100%;
    margin-inline: auto;
}

.creature-inventory-grid--scroll {
    overflow-x: hidden;
    overflow-y: auto;
    align-content: start;
}

@media (min-width: 768px) {
    .creature-inventory-grid {
        margin-inline: 0;
    }
}

@container (max-width: 20.5rem) {
    .creature-inventory-grid:not(.creature-inventory-grid--panoplies):not(.creature-inventory-grid--picker) {
        width: 100%;
        grid-template-columns: repeat(8, minmax(0, 1fr));
        gap: 0.12rem;
        justify-content: stretch;
    }
}

.creature-inventory-grid--panoplies,
.creature-inventory-grid--picker {
    grid-template-columns: repeat(auto-fill, 2.25rem);
    width: 100%;
}

.creature-inventory-grid--drop {
    outline: 1px solid color-mix(in oklab, var(--color-primary) 70%, transparent);
    outline-offset: 2px;
    border-radius: 0.25rem;
}

.creature-inventory-cell {
    display: flex;
    height: 2.25rem;
    width: 2.25rem;
    align-items: center;
    justify-content: center;
}

.creature-inventory-add {
    border-style: dashed;
    color: color-mix(in oklab, var(--color-base-content) 65%, transparent);
}

.creature-paperdoll-empty {
    display: flex;
    height: 100%;
    width: 100%;
    align-items: center;
    justify-content: center;
    padding: 0;
    cursor: pointer;
}

.creature-kit-cell--grab {
    cursor: grab;
}

.creature-kit-cell--grab:active {
    cursor: grabbing;
}

.creature-kit-cell--drop {
    outline: 2px solid color-mix(in oklab, var(--color-primary) 80%, transparent);
    outline-offset: 1px;
}

.creature-kit-cell--compatible {
    outline: 2px solid var(--color-success);
    outline-offset: 1px;
    background: color-mix(in oklab, var(--color-success) 42%, var(--color-base-200));
    box-shadow: 0 0 0 3px color-mix(in oklab, var(--color-success) 45%, transparent);
}

.creature-kit-cell--overlevel {
    background: color-mix(in oklab, var(--color-error) 52%, var(--color-base-200));
    border-color: color-mix(in oklab, var(--color-error) 70%, transparent);
}

.creature-kit-cell :deep(img) {
    -webkit-user-drag: none;
}

.kit-tile-enter-active,
.kit-tile-leave-active,
.kit-tile-move {
    transition: opacity 0.18s ease, transform 0.18s ease;
}
.kit-tile-enter-from,
.kit-tile-leave-to {
    opacity: 0;
    transform: scale(0.82);
}
.kit-picker-enter-active,
.kit-picker-leave-active {
    transition: opacity 0.14s ease, transform 0.14s ease;
}
.kit-picker-enter-from,
.kit-picker-leave-to {
    opacity: 0;
    transform: translateY(4px) scale(0.98);
}
@media (prefers-reduced-motion: reduce) {
    .creature-kit-cell,
    .kit-tile-enter-active,
    .kit-tile-leave-active,
    .kit-tile-move,
    .kit-picker-enter-active,
    .kit-picker-leave-active {
        transition: none;
    }
    .creature-kit-cell:hover {
        transform: none;
    }
}
</style>
