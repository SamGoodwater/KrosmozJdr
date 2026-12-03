<script setup>
/**
 * Bouton d’aide MJ : ouvre CharacteristicGmPanel (barème, calcul, conversion, propriétés).
 * Remplace CharacteristicNormsHelpButton — sépare clairement `group` et `entity`.
 *
 * Utilise la molécule Modal (Teleport body + showModal) pour rester au-dessus du
 * chrome d’édition et hors des ancêtres `overflow-x-clip`.
 */
import { computed, ref, watch } from "vue";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import Modal from "@/Pages/Molecules/action/Modal.vue";
import CharacteristicGmPanel from "@/Pages/Organismes/data-display/CharacteristicGmPanel.vue";
import { normalizeCharacteristicCardGroup } from "@/Composables/characteristic/useCharacteristicCard";

const props = defineProps({
    characteristicKey: {
        type: String,
        required: true,
    },
    /** Groupe API (creature/object/spell/consumable/profile). */
    group: {
        type: String,
        default: "",
    },
    /** Entité pivot (`*`, monster, item…). Ne pas y mettre le groupe. */
    entity: {
        type: String,
        default: "*",
    },
    label: {
        type: String,
        default: "Aide MJ",
    },
    runtimeModel: {
        type: Object,
        default: null,
    },
    highlightValue: {
        type: [Number, String, null],
        default: null,
    },
});

const open = ref(false);

const resolvedGroup = computed(() => normalizeCharacteristicCardGroup(props.group) || "");
const resolvedEntity = computed(() => {
    const e = String(props.entity || "*").trim();
    // Ancien bug : entity=spell/creature/object → traiter comme group.
    if (["creature", "object", "spell", "consumable", "profile"].includes(e)) {
        return "*";
    }
    return e || "*";
});
const resolvedGroupForPanel = computed(() => {
    if (resolvedGroup.value) return resolvedGroup.value;
    const e = String(props.entity || "").trim();
    return normalizeCharacteristicCardGroup(e) || "";
});

watch(
    () => [props.characteristicKey, props.group, props.entity],
    () => {
        // Force un rechargement au prochain open.
        if (!open.value) {
            /* noop — le panel se recharge via ses props */
        }
    },
);

function close() {
    open.value = false;
}
</script>

<template>
    <Btn
        type="button"
        size="xs"
        variant="ghost"
        class="btn-square shrink-0 text-info"
        :title="`${label} — barème, formule et propriétés`"
        :aria-label="`${label} pour ${characteristicKey}`"
        @click.stop="open = true"
    >
        <i class="fa-solid fa-circle-question" aria-hidden="true" />
    </Btn>

    <Modal
        :open="open"
        size="wide"
        variant="glass"
        placement="middle-center"
        close-on-esc
        close-on-outside-click
        @close="close"
    >
        <template #header>
            <h3 class="text-lg font-bold">{{ label }}</h3>
        </template>

        <CharacteristicGmPanel
            v-if="open"
            :characteristic-key="characteristicKey"
            :group="resolvedGroupForPanel"
            :entity="resolvedEntity"
            :runtime-model="runtimeModel"
            :highlight-value="highlightValue"
        />
    </Modal>
</template>
