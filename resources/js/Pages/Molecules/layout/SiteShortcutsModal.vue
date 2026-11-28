<script setup>
/**
 * Fenêtre listant les raccourcis clavier et souris du site.
 *
 * @example
 * <SiteShortcutsModal />
 */
import { storeToRefs } from "pinia";
import Modal from "@/Pages/Molecules/action/Modal.vue";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import TanStackTableShortcutKeysDisplay from "@/Pages/Molecules/table/TanStackTableShortcutKeysDisplay.vue";
import { SITE_SHORTCUT_GROUPS } from "@/Composables/layout/siteShortcuts";
import { useSiteShortcutsUiStore } from "@/Composables/store/useSiteShortcutsUiStore";

const store = useSiteShortcutsUiStore();
const { isOpen } = storeToRefs(store);
</script>

<template>
    <Modal
        :open="isOpen"
        size="lg"
        variant="glass"
        placement="middle-center"
        close-on-esc
        @close="store.close()"
    >
        <template #header>
            <h3 class="flex items-center gap-2 text-lg font-semibold text-primary-100">
                <Icon source="fa-keyboard" pack="solid" alt="" />
                Raccourcis
            </h3>
        </template>

        <div class="max-h-[min(70vh,36rem)] space-y-6 overflow-y-auto pr-1 text-sm text-base-content/90">
            <p class="text-xs text-base-content/60">
                Sur Mac, Cmd remplace Ctrl lorsque les deux sont indiqués.
            </p>
            <section v-for="group in SITE_SHORTCUT_GROUPS" :key="group.id">
                <h4 class="mb-1 font-medium text-primary-200">{{ group.title }}</h4>
                <p v-if="group.note" class="mb-2 text-xs text-base-content/55">{{ group.note }}</p>
                <table class="table table-sm w-full">
                    <thead>
                        <tr class="border-b border-base-300">
                            <th class="w-[42%] text-left font-normal text-base-content/70">Touches</th>
                            <th class="text-left font-normal">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(row, idx) in group.items" :key="group.id + idx">
                            <td class="align-top">
                                <TanStackTableShortcutKeysDisplay :keys="row.keys" />
                            </td>
                            <td>{{ row.action }}</td>
                        </tr>
                    </tbody>
                </table>
            </section>
        </div>

        <template #actions>
            <Btn color="primary" @click="store.close()">Fermer</Btn>
        </template>
    </Modal>
</template>
