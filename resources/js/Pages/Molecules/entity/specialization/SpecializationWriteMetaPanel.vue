<script setup>
/**
 * Métadonnées « Rédaction » d’une spécialisation : pleine largeur, repliées par défaut.
 *
 * @description
 * Affiche niveaux et horodatage dans {@link EntityFullMetadataBlock}.
 * Visible seulement si le lecteur peut modifier la fiche. À placer en fin de page.
 *
 * @props {Object} specialization - Instance ou payload `Specialization` (méthode `toCell`).
 *
 * @example
 * <SpecializationWriteMetaPanel :specialization="specialization" />
 */
import { computed } from "vue";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import CellRenderer from "@/Pages/Atoms/data-display/CellRenderer.vue";
import EntityFullMetadataBlock from "@/Pages/Molecules/entity/shared/EntityFullMetadataBlock.vue";
import { usePermissions } from "@/Composables/permissions/usePermissions";
import { getSpecializationFieldDescriptors } from "@/Entities/specialization/specialization-descriptors";

const props = defineProps({
    specialization: {
        type: Object,
        required: true,
    },
});

const permissions = usePermissions();

const ctx = computed(() => {
    const capabilities = {
        viewAny: permissions.can("specialization", "viewAny"),
        createAny: permissions.can("specialization", "createAny"),
        updateAny: permissions.can("specialization", "updateAny"),
        deleteAny: permissions.can("specialization", "deleteAny"),
        manageAny: permissions.can("specialization", "manageAny"),
    };
    return { capabilities, meta: { capabilities } };
});

const descriptors = computed(() => getSpecializationFieldDescriptors(ctx.value));

const canViewWriteMeta = computed(() =>
    Boolean(
        props.specialization?.can?.update
        || permissions.can("specialization", "updateAny")
        || permissions.can("specialization", "manageAny"),
    ),
);

const writeMetaFieldKeys = computed(() =>
    ["read_level", "write_level", "created_by", "created_at", "updated_at"].filter((key) =>
        Boolean(descriptors.value?.[key]),
    ),
);

const getFieldLabel = (fieldKey) => descriptors.value?.[fieldKey]?.label || fieldKey;

const getFieldIcon = (fieldKey) => descriptors.value?.[fieldKey]?.icon || "fa-solid fa-info-circle";

const getCellCompact = (fieldKey) =>
    props.specialization.toCell(fieldKey, {
        size: "xs",
        context: "extended",
    });
</script>

<template>
    <EntityFullMetadataBlock
        :show="canViewWriteMeta && writeMetaFieldKeys.length > 0"
    >
        <div class="flex w-full min-w-0 flex-wrap gap-x-3 gap-y-2">
            <div
                v-for="fieldKey in writeMetaFieldKeys"
                :key="fieldKey"
                class="inline-flex max-w-full items-center gap-1.5 rounded-lg bg-base-100/50 px-2 py-1 text-xs text-base-content/90"
            >
                <Icon
                    :source="getFieldIcon(fieldKey)"
                    :alt="getFieldLabel(fieldKey)"
                    size="xs"
                    class="shrink-0 text-base-content/50"
                />
                <span class="shrink-0 text-[10px] font-medium uppercase tracking-wide text-base-content/50">
                    {{ getFieldLabel(fieldKey) }}
                </span>
                <span class="min-w-0 text-xs wrap-break-word">
                    <CellRenderer :cell="getCellCompact(fieldKey)" ui-color="neutral" />
                </span>
            </div>
        </div>
    </EntityFullMetadataBlock>
</template>
