<script setup>
/**
 * PlayLogAssignModal — attribuer une créature à un joueur du scénario.
 *
 * @example
 * <PlayLogAssignModal :open="open" :members="members" @close="open = false" @assign="onAssign" />
 */
import Modal from "@/Pages/Molecules/action/Modal.vue";
import Btn from "@/Pages/Atoms/action/Btn.vue";

defineProps({
    open: { type: Boolean, default: false },
    members: { type: Array, default: () => [] },
    creatureName: { type: String, default: "" },
});

const emit = defineEmits(["close", "assign"]);
</script>

<template>
    <Modal :open="open" size="sm" close-on-esc @close="emit('close')">
        <template #header>
            <h3 class="text-lg font-bold">Attribuer {{ creatureName }}</h3>
        </template>
        <ul class="menu w-full">
            <li v-for="member in members" :key="member.id">
                <button type="button" @click="emit('assign', member.id)">
                    {{ member.name }}
                </button>
            </li>
        </ul>
        <template #actions>
            <Btn variant="ghost" @click="emit('close')">Fermer</Btn>
        </template>
    </Modal>
</template>
