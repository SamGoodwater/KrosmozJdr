<script setup>
/**
 * Fiches privées sans propriétaire : corbeille ou attribution, au choix d’un admin.
 */
import { Head, router } from "@inertiajs/vue3";
import axios from "axios";
import { computed, ref, watch } from "vue";
import AdminArea from "@/Pages/Layouts/AdminArea.vue";
import Btn from "@/Pages/Atoms/action/Btn.vue";
import CheckboxCore from "@/Pages/Atoms/data-input/CheckboxCore.vue";
import ConfirmModal from "@/Pages/Molecules/action/ConfirmModal.vue";
import InputField from "@/Pages/Molecules/data-input/InputField.vue";
import PageHeader from "@/Pages/Molecules/layout/PageHeader.vue";
import { libraryEntityTypeLabel } from "@/Utils/entity/libraryEntityTypes";

defineOptions({ layout: AdminArea });

const props = defineProps({
    sheets: { type: Array, default: () => [] },
});

const selected = ref([]);
const confirmOpen = ref(false);
const busy = ref(false);
const assigning = ref(null);
const query = ref("");
const users = ref([]);

/** @param {{ entity_type: string, id: number }} row */
const keyOf = (row) => `${row.entity_type}:${row.id}`;

const selectedRows = computed(() => props.sheets.filter((row) => selected.value.includes(keyOf(row))));
const allSelected = computed(() => props.sheets.length > 0 && selectedRows.value.length === props.sheets.length);
const confirmDetails = computed(() => {
    const rows = selectedRows.value;
    const lines = rows.slice(0, 8).map((row) => `${libraryEntityTypeLabel(row.entity_type)} : ${row.name}`);
    if (rows.length > 8) {
        lines.push(`et ${rows.length - 8} autre(s)`);
    }
    const used = rows.filter((row) => row.shares_count > 0 || row.links_count > 0).length;
    if (used > 0) {
        lines.push(`${used} fiche(s) encore partagée(s) ou reliée(s) à une campagne ou un scénario.`);
    }
    return lines;
});

function toggle(row, checked) {
    const key = keyOf(row);
    selected.value = checked
        ? [...new Set([...selected.value, key])]
        : selected.value.filter((item) => item !== key);
}

function toggleAll(checked) {
    selected.value = checked ? props.sheets.map(keyOf) : [];
}

function trashSelected() {
    busy.value = true;
    router.delete(route("admin.orphan-sheets.destroy"), {
        data: { items: selectedRows.value.map(({ entity_type, id }) => ({ entity_type, id })) },
        preserveScroll: true,
        onSuccess: () => {
            selected.value = [];
        },
        onFinish: () => {
            busy.value = false;
            confirmOpen.value = false;
        },
    });
}

function openAssign(row) {
    assigning.value = assigning.value === keyOf(row) ? null : keyOf(row);
    query.value = "";
    users.value = [];
}

function assignTo(row, user) {
    busy.value = true;
    router.patch(
        route("admin.orphan-sheets.assign"),
        { entity_type: row.entity_type, id: row.id, user_id: user.id },
        {
            preserveScroll: true,
            onSuccess: () => {
                assigning.value = null;
            },
            onFinish: () => {
                busy.value = false;
            },
        },
    );
}

watch(query, async (value) => {
    const q = String(value || "").trim();
    if (q.length < 2) {
        users.value = [];
        return;
    }
    const { data } = await axios.get(route("api.entities.library.users"), {
        params: { q },
        headers: { Accept: "application/json" },
    });
    users.value = Array.isArray(data?.users) ? data.users : [];
});
</script>

<template>
    <Head title="Fiches sans propriétaire" />

    <PageHeader
        title="Fiches sans propriétaire"
        subtitle="Fiches privées dont le compte propriétaire a été supprimé. Rien n’est supprimé automatiquement."
    />

    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <span class="badge badge-neutral">{{ sheets.length }} fiche(s)</span>
            <Btn
                size="sm"
                color="error"
                :disabled="busy || selectedRows.length === 0"
                data-testid="orphan-trash"
                @click="confirmOpen = true"
            >
                Mettre à la corbeille ({{ selectedRows.length }})
            </Btn>
        </div>

        <div class="overflow-x-auto rounded-box border border-base-content/10 bg-base-100/70">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th class="w-8">
                            <CheckboxCore
                                :model-value="allSelected"
                                size="xs"
                                aria-label="Tout sélectionner"
                                :disabled="sheets.length === 0"
                                @update:model-value="toggleAll"
                            />
                        </th>
                        <th>Type</th>
                        <th>Nom</th>
                        <th>Modifiée le</th>
                        <th>Partages</th>
                        <th>Campagnes et scénarios</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in sheets" :key="keyOf(row)">
                        <td>
                            <CheckboxCore
                                :model-value="selected.includes(keyOf(row))"
                                size="xs"
                                :aria-label="`Sélectionner ${row.name}`"
                                @update:model-value="toggle(row, $event)"
                            />
                        </td>
                        <td>{{ libraryEntityTypeLabel(row.entity_type) }}</td>
                        <td>
                            <a class="link link-hover" :href="route(`entities.${row.entity_type}.show`, row.id)">
                                {{ row.name }}
                            </a>
                        </td>
                        <td class="whitespace-nowrap">{{ row.updated_at || "—" }}</td>
                        <td>{{ row.shares_count }}</td>
                        <td>{{ row.links_count }}</td>
                        <td class="text-right">
                            <Btn size="xs" variant="ghost" :disabled="busy" @click="openAssign(row)">Attribuer</Btn>
                            <div v-if="assigning === keyOf(row)" class="mt-2 space-y-2 text-left">
                                <InputField
                                    v-model="query"
                                    label="Nouveau propriétaire"
                                    placeholder="Pseudo (2 caractères min.)"
                                />
                                <ul class="space-y-1">
                                    <li v-for="user in users" :key="user.id">
                                        <Btn size="xs" variant="ghost" :disabled="busy" @click="assignTo(row, user)">
                                            {{ user.name }}
                                        </Btn>
                                    </li>
                                </ul>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="sheets.length === 0">
                        <td colspan="7" class="py-6 text-center text-sm text-base-content/60">
                            Aucune fiche privée sans propriétaire.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <ConfirmModal
        :open="confirmOpen"
        title="Mettre à la corbeille"
        :message="`Mettre ${selectedRows.length} fiche(s) à la corbeille ? Elles restent restaurables depuis le Journal.`"
        :details="confirmDetails"
        confirm-label="Mettre à la corbeille"
        @confirm="trashSelected"
        @cancel="confirmOpen = false"
        @close="confirmOpen = false"
    />
</template>
