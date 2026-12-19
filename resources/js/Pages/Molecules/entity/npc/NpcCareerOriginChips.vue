<script setup>
/**
 * Pastilles de langues ou de traits avec l’origine de carrière au survol.
 *
 * @example
 * <NpcCareerOriginChips :items="languages" :origins="sheet.presented.languages" kind="Langue" />
 */
import Tooltip from "@/Pages/Atoms/feedback/Tooltip.vue";
import { NPC_CAREER_ORIGINS } from "@/Utils/entity/npcCareer";

const props = defineProps({
    items: { type: Array, default: () => [] },
    origins: { type: Array, default: () => [] },
    kind: { type: String, default: "Gain" },
});

/**
 * @param {object} item
 * @returns {string}
 */
function tip(item) {
    const origin = (props.origins || []).find((row) => Number(row.id) === Number(item.id));
    if (!origin) return props.kind;
    const label = NPC_CAREER_ORIGINS[origin.origin] || "Carrière";
    return `${props.kind} · ${label} · niveau ${origin.acquired_level}`;
}

/**
 * @param {object} item
 * @returns {string}
 */
function nameOf(item) {
    return item?.name || item?._data?.name || `#${item?.id ?? "?"}`;
}
</script>

<template>
    <div v-if="items.length" class="flex flex-wrap gap-1.5">
        <Tooltip v-for="item in items" :key="item.id" :content="tip(item)" placement="top">
            <span class="badge badge-sm badge-ghost">{{ nameOf(item) }}</span>
        </Tooltip>
    </div>
</template>
