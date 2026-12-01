<script setup>
/**
 * MonsterCreatureKitList — Capacités, consommables ou butin d’une créature (vue texte + aperçu minimal).
 *
 * @description
 * Même présentation que `MonsterCreatureSpellsList` : icône / vignette + nom ; clic → vue Minimal.
 * - `capabilities` : capacités de la créature ;
 * - `consumables` : consommables portés (quantité) ;
 * - `resources` : butin, quantité ndX (`×1d3`) + chance de drop (`25 %` · `1 sur d4`).
 * N’affiche rien si la relation est vide.
 *
 * @props {Object|null} creature - Créature (souvent `monster.creature`)
 * @props {'capabilities'|'consumables'|'resources'} kind - Relation affichée
 * @props {Object} [tableMeta]
 * @props {Object|null} [characteristicRuntime]
 * @props {number|string|null} [levelEffective] - Filtre les capacités hors portée (sorts via SpellsList)
 * @props {string} [title] - Libellé de section (défaut selon `kind`)
 * @props {string} [sectionClass]
 *
 * @example
 * <MonsterCreatureKitList :creature="creature" kind="resources" />
 */
import { computed } from "vue";
import EntityViewTextLink from "@/Pages/Molecules/entity/shared/EntityViewTextLink.vue";
import Tooltip from "@/Pages/Atoms/feedback/Tooltip.vue";
import CapabilityViewMinimal from "@/Pages/Molecules/entity/capability/CapabilityViewMinimal.vue";
import ConsumableViewMinimal from "@/Pages/Molecules/entity/consumable/ConsumableViewMinimal.vue";
import ResourceViewMinimal from "@/Pages/Molecules/entity/resource/ResourceViewMinimal.vue";
import { Capability } from "@/Models/Entity/Capability";
import { Consumable } from "@/Models/Entity/Consumable";
import { Resource } from "@/Models/Entity/Resource";
import { formatCreatureDropQuantity, formatCreatureDropRate } from "@/Utils/Entity/creatureDropRate";
import { filterEntitiesUsableAtLevel } from "@/Utils/Entity/entityUsableAtLevel";

const KIND_CONFIG = Object.freeze({
    capabilities: {
        title: "Capacités",
        Model: Capability,
        entityProp: "capability",
        minimal: CapabilityViewMinimal,
        icon: "fa-solid fa-star",
        hydrateType: "capabilities",
    },
    consumables: {
        title: "Consommables",
        Model: Consumable,
        entityProp: "consumable",
        minimal: ConsumableViewMinimal,
        icon: "fa-solid fa-flask",
        hydrateType: "consumables",
    },
    resources: {
        title: "Butin",
        Model: Resource,
        entityProp: "resource",
        minimal: ResourceViewMinimal,
        icon: "fa-solid fa-gem",
        hydrateType: "resources",
    },
});

const props = defineProps({
    creature: { type: Object, default: null },
    kind: {
        type: String,
        required: true,
        validator: (v) => ["capabilities", "consumables", "resources"].includes(v),
    },
    tableMeta: { type: Object, default: () => ({}) },
    characteristicRuntime: { type: Object, default: null },
    levelEffective: { type: [Number, String], default: null },
    title: { type: String, default: "" },
    sectionClass: { type: String, default: "" },
});

const config = computed(() => KIND_CONFIG[props.kind]);

const rows = computed(() => {
    const raw = props.creature?.[props.kind];
    if (!Array.isArray(raw) || raw.length === 0) return [];
    const filtered =
        props.kind === "capabilities"
            ? filterEntitiesUsableAtLevel(raw, props.levelEffective)
            : raw;
    const { Model } = config.value;
    return filtered.map((row) => {
        const pivot = row?.pivot ?? row?._data?.pivot ?? null;
        return {
            model: row instanceof Model ? row : new Model(row),
            quantity: props.kind === "capabilities" ? "" : formatCreatureDropQuantity(pivot?.quantity),
            rate: props.kind === "resources" ? formatCreatureDropRate(pivot?.drop_rate) : null,
        };
    });
});
</script>

<template>
    <div v-if="rows.length" class="monster-creature-kit-list" :class="sectionClass" :data-kind="kind">
        <p class="mb-1 text-[0.625rem] font-semibold uppercase tracking-wide text-base-content/60">
            {{ title || config.title }}
        </p>
        <ul class="m-0 flex list-none flex-wrap gap-x-3 gap-y-1.5 p-0">
            <li
                v-for="row in rows"
                :key="row.model.id"
                class="inline-flex min-w-0 max-w-full items-center gap-1"
            >
                <EntityViewTextLink
                    :entity="row.model"
                    :entity-prop="config.entityProp"
                    :minimal-component="config.minimal"
                    :fallback-icon="config.icon"
                    ui-color="primary"
                    :show-actions-on-hover="kind === 'capabilities'"
                    :hydrate-type="config.hydrateType"
                    hover-width-class="w-[min(92vw,30rem)] max-w-[30rem]"
                    :table-meta="tableMeta"
                    :characteristic-runtime="characteristicRuntime"
                />
                <span v-if="row.quantity" class="shrink-0 text-[0.65rem] text-base-content/60">
                    {{ row.quantity }}
                </span>
                <Tooltip
                    v-if="row.rate"
                    :content="row.rate.percent !== null ? `Chance de drop : ${row.rate.label}` : 'Chance de drop'"
                    placement="top"
                >
                    <span
                        class="badge badge-xs shrink-0 border-warning/40 bg-warning/15 font-medium text-base-content"
                    >
                        {{ row.rate.percent !== null ? `${row.rate.label} · ${row.rate.dice}` : row.rate.label }}
                    </span>
                </Tooltip>
            </li>
        </ul>
    </div>
</template>
