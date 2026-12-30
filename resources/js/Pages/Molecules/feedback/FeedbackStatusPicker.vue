<script setup>
/**
 * Sélecteur de statut d’un retour, avec le rond coloré comme icône.
 *
 * @example
 * <FeedbackStatusPicker :status="thread.status" @change="updateStatus" />
 */
import { computed, nextTick, ref } from "vue";
import Dropdown from "@/Pages/Atoms/action/Dropdown.vue";
import { FEEDBACK_STATUS_OPTIONS, feedbackStatusDotClass, feedbackStatusLabel } from "@/Utils/feedback/feedbackStatus";

const props = defineProps({
    status: { type: String, required: true },
    disabled: { type: Boolean, default: false },
});

const emit = defineEmits(["change"]);

const optionButtonsRef = ref([]);
const label = computed(() => feedbackStatusLabel(props.status));
const dotClass = computed(() => feedbackStatusDotClass(props.status));

function setOptionButtonRef(el, index) {
    if (el) optionButtonsRef.value[index] = el;
}

function focusFirstOption() {
    optionButtonsRef.value = [];
    nextTick(() => optionButtonsRef.value[0]?.focus?.());
}

function selectStatus(status) {
    if (status !== props.status) {
        emit("change", status);
    }
}
</script>

<template>
    <Dropdown placement="bottom-end" :close-on-content-click="true" :disabled="disabled">
        <template #trigger>
            <button
                type="button"
                class="btn btn-ghost btn-sm gap-2"
                :disabled="disabled"
                aria-label="Changer le statut du retour"
                @click="focusFirstOption"
            >
                <span class="h-2.5 w-2.5 rounded-full ring-1 ring-base-300" :class="dotClass" aria-hidden="true" />
                <span>{{ label }}</span>
            </button>
        </template>
        <template #content>
            <ul class="menu z-1 w-64 rounded-box border border-base-300 bg-base-100 p-2 shadow-lg" role="menu">
                <li v-for="(option, index) in FEEDBACK_STATUS_OPTIONS" :key="option.value">
                    <button
                        :ref="(el) => setOptionButtonRef(el, index)"
                        type="button"
                        role="menuitemradio"
                        :aria-checked="option.value === status"
                        class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-left outline-none hover:bg-base-200 focus-visible:bg-primary/12 focus-visible:ring-2 focus-visible:ring-primary/45"
                        :class="{ 'font-semibold text-primary': option.value === status }"
                        @click="selectStatus(option.value)"
                    >
                        <span class="h-2.5 w-2.5 rounded-full ring-1 ring-base-300" :class="option.dotClass" aria-hidden="true" />
                        <span>{{ option.label }}</span>
                    </button>
                </li>
            </ul>
        </template>
    </Dropdown>
</template>
