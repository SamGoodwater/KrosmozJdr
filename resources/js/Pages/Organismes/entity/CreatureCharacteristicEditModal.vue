<script setup>
/**
 * Modal Full : bonus, formule ou total forcé d’une caractéristique.
 *
 * @description
 * Un seul champ. Sans forcer, la valeur calculée reste affichée et le champ
 * ajoute un bonus ou un malus. Le bouton d’aide ouvre la fiche de la
 * caractéristique : création, limites, moyenne par niveau et graphique.
 *
 * @example
 * <CreatureCharacteristicEditModal :open="open" kind="npc" :entity-id="38" column="vitality" @saved="refresh" />
 */
import { computed, ref, watch } from "vue";
import Modal from "@/Pages/Molecules/action/Modal.vue";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import CharacteristicFormulaField from "@/Pages/Molecules/data-input/CharacteristicFormulaField.vue";
import CharacteristicGmButton from "@/Pages/Molecules/data-display/CharacteristicGmButton.vue";
import MasteryToken from "@/Pages/Atoms/data-display/MasteryToken.vue";
import LifeDiceCalculatorModal from "@/Pages/Organismes/entity/LifeDiceCalculatorModal.vue";
import { buildCharacteristicKeySuggestionsFromStore } from "@/Composables/characteristic/useCharacteristicKeySuggestions";
import { creatureKitRequest, creatureKitErrorMessage } from "@/Utils/entity/creatureKitRequest";
import { useNotificationStore } from "@/Composables/store/useNotificationStore";

const props = defineProps({
    open: { type: Boolean, default: false },
    kind: { type: String, default: "npc" },
    entityId: { type: [Number, String], default: null },
    column: { type: String, default: "" },
    level: { type: [Number, String], default: 1 },
});

const emit = defineEmits(["close", "saved"]);

const notificationStore = useNotificationStore();
const loading = ref(false);
const saving = ref(false);
const sheet = ref(null);
const force = ref(false);
const value = ref("");
const mastery = ref(0);
const saveMastery = ref(0);
const resistancePercent = ref(0);
const hydrating = ref(false);
const calculatorOpen = ref(false);
const applyingCalculator = ref(false);
let loadSeq = 0;
const suggestions = computed(() => buildCharacteristicKeySuggestionsFromStore());

const title = computed(() => sheet.value?.label || "Caractéristique");
const routeName = computed(() =>
    props.kind === "monster" ? "entities.monsters.characteristic" : "entities.npcs.characteristic",
);
const saveRoute = computed(() =>
    props.kind === "monster"
        ? "entities.monsters.updateCharacteristic"
        : "entities.npcs.updateCharacteristic",
);
const routeParam = computed(() =>
    props.kind === "monster" ? { monster: props.entityId } : { npc: props.entityId },
);
const isLifeColumn = computed(() => props.column === "life");
const lifeTools = computed(() => sheet.value?.life_tools || null);
const lifeDiceRoute = computed(() =>
    props.kind === "monster" ? "entities.monsters.updateLifeDice" : "entities.npcs.updateLifeDice",
);
const modalSize = computed(() => (isLifeColumn.value ? "lg" : "md"));

/**
 * @returns {Promise<void>}
 */
async function load() {
    if (!props.open || !props.entityId || !props.column) return;
    const seq = ++loadSeq;
    loading.value = true;
    hydrating.value = true;
    try {
        const url = `${route(routeName.value, routeParam.value)}?column=${encodeURIComponent(props.column)}`;
        const payload = await creatureKitRequest("get", url);
        if (seq !== loadSeq) return;
        sheet.value = payload;
        force.value = Boolean(payload?.force);
        value.value = force.value ? String(payload?.forced ?? "") : String(payload?.bonus ?? "");
        mastery.value = Number(payload?.mastery ?? 0);
        saveMastery.value = Number(payload?.save_mastery ?? 0);
        resistancePercent.value = Number(payload?.resistance_percent ?? 0);
    } catch (error) {
        if (seq !== loadSeq) return;
        notificationStore.error(creatureKitErrorMessage(error), { duration: 4500 });
        emit("close");
    } finally {
        if (seq === loadSeq) {
            loading.value = false;
            hydrating.value = false;
        }
    }
}

watch(force, (next) => {
    if (hydrating.value || !sheet.value) return;
    value.value = next
        ? String(sheet.value.forced || sheet.value.computed || "")
        : String(sheet.value.bonus ?? "");
});

/**
 * @returns {Promise<void>}
 */
async function resetCareer() {
    if (saving.value || !sheet.value) return;
    saving.value = true;
    try {
        const payload = await creatureKitRequest("patch", route(saveRoute.value, routeParam.value), {
            column: props.column,
            mode: "bonus",
            value: "",
            reset_career: true,
        });
        if (payload?.message) {
            notificationStore.success(String(payload.message), { duration: 2500 });
        }
        emit("saved", payload);
        emit("close");
    } catch (error) {
        notificationStore.error(creatureKitErrorMessage(error), { duration: 4500 });
    } finally {
        saving.value = false;
    }
}

/**
 * @returns {Promise<void>}
 */
async function save() {
    if (saving.value || !sheet.value) return;
    saving.value = true;
    try {
        const payload = await creatureKitRequest("patch", route(saveRoute.value, routeParam.value), {
            column: props.column,
            mode: force.value ? "forced" : "bonus",
            value: value.value,
            mastery: sheet.value.mastery_column ? mastery.value : undefined,
            save_mastery: sheet.value.save_mastery_column ? saveMastery.value : undefined,
            resistance_percent: sheet.value.resistance_percent_column ? resistancePercent.value : undefined,
        });
        if (payload?.message) {
            notificationStore.success(String(payload.message), { duration: 2500 });
        }
        emit("saved", payload);
        emit("close");
    } catch (error) {
        notificationStore.error(creatureKitErrorMessage(error), { duration: 4500 });
    } finally {
        saving.value = false;
    }
}

/**
 * @param {{ lifeDiceTotal: number|string|null, clearExplicitLife: boolean, lifeFormula: string|null, lifeDice: string|null }} payload
 * @returns {Promise<void>}
 */
async function onCalculatorApply(payload) {
    if (applyingCalculator.value) return;
    applyingCalculator.value = true;
    try {
        const body = {
            clear_explicit_life: Boolean(payload.clearExplicitLife),
        };
        if (payload.lifeDiceTotal !== null && payload.lifeDiceTotal !== undefined && payload.lifeDiceTotal !== "") {
            body.life_dice_total = Number(payload.lifeDiceTotal);
        }
        if (payload.lifeDice) body.life_dice = payload.lifeDice;
        if (payload.lifeFormula) body.life_formula = payload.lifeFormula;
        const result = await creatureKitRequest("patch", route(lifeDiceRoute.value, routeParam.value), body);
        if (result?.message) {
            notificationStore.success(String(result.message), { duration: 2500 });
        }
        emit("saved", result);
        emit("close");
    } catch (error) {
        notificationStore.error(creatureKitErrorMessage(error), { duration: 4500 });
    } finally {
        applyingCalculator.value = false;
        calculatorOpen.value = false;
    }
}

watch(
    () => [props.open, props.column, props.entityId],
    () => {
        if (props.open) load();
        else calculatorOpen.value = false;
    },
);
</script>

<template>
    <Modal :open="open" :size="modalSize" variant="glass" placement="middle-center" close-on-esc @close="emit('close')">
        <template #header>
            <div class="flex items-center gap-2">
                <h3 class="text-base font-bold">{{ title }}</h3>
                <CharacteristicGmButton
                    v-if="sheet?.key"
                    :characteristic-key="sheet.key"
                    group="creature"
                    :entity="kind === 'monster' ? 'monster' : 'npc'"
                    :label="title"
                    :highlight-value="sheet.computed"
                />
            </div>
        </template>

        <div v-if="loading" class="py-6 text-center text-sm text-base-content/70">Chargement…</div>
        <div v-else-if="sheet" class="space-y-3">
            <p class="text-sm text-base-content/80">
                Valeur calculée :
                <span class="font-semibold tabular-nums">{{ sheet.computed ?? "—" }}</span>
            </p>
            <div v-if="isLifeColumn && lifeTools" class="rounded-box border border-base-300 p-2 text-xs space-y-1">
                <p>
                    Dé de vie :
                    <strong>{{ lifeTools.life_dice || "—" }}</strong>
                    · Mod. Vitalité :
                    <strong>{{ lifeTools.vitality_modifier ?? 0 }}</strong>
                    · Équipement :
                    <strong>{{ lifeTools.equipment_life ?? 0 }}</strong>
                </p>
                <p v-if="lifeTools.life_dice_total != null">
                    Part des dés : <strong>{{ lifeTools.life_dice_total }}</strong>
                </p>
                <Btn size="xs" color="secondary" type="button" @click="calculatorOpen = true">
                    Calculateur de PV
                </Btn>
            </div>
            <p v-if="sheet.formula_display" class="text-xs text-base-content/70">
                Formule : <span class="font-mono">{{ sheet.formula_display }}</span>
            </p>
            <ul v-if="sheet.formula_parts?.length" class="space-y-0.5 text-xs text-base-content/70">
                <li
                    v-for="part in sheet.formula_parts"
                    :key="part.label + part.value"
                    :class="part.future ? 'opacity-50' : ''"
                >
                    {{ part.label }} : {{ part.value }}
                    <span v-if="part.future"> · pas encore atteint</span>
                </li>
            </ul>
            <div v-if="sheet.origins?.length" class="rounded-box border border-base-300 p-2 text-xs">
                <p class="font-medium">Origine de la maîtrise</p>
                <p
                    v-for="line in sheet.origins"
                    :key="line.text"
                    :class="line.future ? 'opacity-50' : ''"
                >
                    {{ line.text }}
                    <span v-if="line.future"> · pas encore atteint</span>
                </p>
            </div>
            <div v-if="sheet.career?.lines?.length || sheet.career?.resettable" class="rounded-box border border-base-300 p-2 text-xs">
                <p class="font-medium">Choix de carrière</p>
                <p
                    v-for="line in (sheet.career.lines || [])"
                    :key="line.text || line"
                    :class="line.future ? 'opacity-50' : ''"
                >
                    {{ line.text || line }}
                    <span v-if="line.future"> · pas encore atteint</span>
                </p>
                <Btn v-if="sheet.career.resettable" size="xs" variant="ghost" class="mt-1" @click="resetCareer">
                    Réinitialiser ce choix
                </Btn>
                <p class="mt-1 text-base-content/60">Le choix se replace ensuite dans le modal de carrière. Un score remis à 8 peut laisser des points à redistribuer.</p>
            </div>

            <p class="text-xs text-base-content/60">
                <span v-if="sheet.limits?.min != null">Min {{ sheet.limits.min }}</span>
                <span v-if="sheet.limits?.default != null"> · Défaut {{ sheet.limits.default }}</span>
                <span v-if="sheet.limits?.max != null"> · Max {{ sheet.limits.max }}</span>
                <span> · Niveau {{ level }}</span>
            </p>

            <label class="flex items-start gap-2 text-xs text-base-content/80">
                <input v-model="force" type="checkbox" class="checkbox checkbox-xs checkbox-warning mt-0.5" />
                <span>
                    <span class="font-medium text-base-content">Forcer le total</span>
                    <span class="block text-base-content/65">
                        Remplace la formule et l’équipement. Sinon, le champ ajoute un bonus ou un malus.
                    </span>
                </span>
            </label>

            <CharacteristicFormulaField
                v-model="value"
                :label="force ? 'Total forcé' : 'Bonus ou malus'"
                hint="Nombre, formule ou table. Les clés de caractéristiques s’insèrent entre crochets."
                hint-as-tooltip
                compact
                allow-tables
                :suggestions="suggestions"
                :preview-variables="{ level: Number(level) || 1 }"
            />

            <div v-if="sheet.mastery_column" class="join" role="radiogroup" aria-label="Maîtrise">
                <button
                    v-for="option in [
                        { tier: 0, label: 'Rien' },
                        { tier: 1, label: 'Maîtrise' },
                        { tier: 2, label: 'Expertise' },
                    ]"
                    :key="option.tier"
                    type="button"
                    class="btn btn-xs join-item gap-1"
                    :class="mastery === option.tier ? 'btn-primary' : 'btn-ghost'"
                    @click="mastery = option.tier"
                >
                    <MasteryToken v-if="option.tier === 1" kind="mastery" />
                    <MasteryToken v-else-if="option.tier === 2" kind="expertise" />
                    {{ option.label }}
                </button>
            </div>

            <div v-if="sheet.save_mastery_column" class="join" role="radiogroup" aria-label="Sauvegarde">
                <button
                    type="button"
                    class="btn btn-xs join-item"
                    :class="saveMastery === 0 ? 'btn-primary' : 'btn-ghost'"
                    @click="saveMastery = 0"
                >
                    Sans maîtrise
                </button>
                <button
                    type="button"
                    class="btn btn-xs join-item gap-1"
                    :class="saveMastery === 1 ? 'btn-primary' : 'btn-ghost'"
                    @click="saveMastery = 1"
                >
                    <MasteryToken kind="mastery" />
                    Maîtrise
                </button>
            </div>

            <div v-if="sheet.resistance_percent_column" class="flex flex-wrap gap-1" role="radiogroup" aria-label="Palier de résistance">
                <button
                    v-for="option in [
                        { value: 0, label: 'Aucun' },
                        { value: 50, label: '+50 % R' },
                        { value: -50, label: '−50 % F' },
                        { value: 100, label: '+100 % I' },
                        { value: -100, label: '−100 % V' },
                    ]"
                    :key="option.value"
                    type="button"
                    class="btn btn-xs"
                    :class="resistancePercent === option.value ? 'btn-primary' : 'btn-ghost'"
                    @click="resistancePercent = option.value"
                >
                    {{ option.label }}
                </button>
            </div>
        </div>

        <template #actions>
            <Btn variant="ghost" @click="emit('close')">Annuler</Btn>
            <Btn variant="primary" :disabled="saving || loading || !sheet" @click="save">Enregistrer</Btn>
        </template>
    </Modal>
    <LifeDiceCalculatorModal
        :open="calculatorOpen"
        :source-type="lifeTools?.source_type || (kind === 'monster' ? 'formula' : 'class')"
        :class-life-dice="lifeTools?.life_dice || '1d8'"
        :life-formula="lifeTools?.life_formula || ''"
        :level="lifeTools?.level || level"
        :vitality-modifier="lifeTools?.vitality_modifier ?? 0"
        :equipment-bonus="lifeTools?.equipment_life ?? 0"
        :current-life-dice-total="lifeTools?.life_dice_total"
        :explicit-life-filled="Boolean(lifeTools?.explicit_life_filled)"
        @close="calculatorOpen = false"
        @apply="onCalculatorApply"
    />
</template>
