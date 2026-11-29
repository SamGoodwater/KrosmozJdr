<script setup>
/**
 * Onglets / pastilles de niveau génériques (« Niv 1 », « Niv 5 », …).
 *
 * Partagé par sorts et capacités. Les libellés sont injectés via `tabLabel` / `levelNumber`.
 *
 * @example
 * <EntityDegreeTabs v-model="idx" :degrees="degrees" :tab-label="capabilityDegreeTabLabel" />
 */
import { computed } from "vue";
import Badge from "@/Pages/Atoms/data-display/Badge.vue";

const props = defineProps({
    degrees: {
        type: Array,
        default: () => [],
    },
    modelValue: {
        type: Number,
        default: 0,
    },
    size: {
        type: String,
        default: "sm",
        validator: (v) => ["xs", "sm"].includes(v),
    },
    /**
     * `tabs` | `buttons` | `stack`
     */
    appearance: {
        type: String,
        default: "tabs",
        validator: (v) => ["tabs", "buttons", "stack"].includes(v),
    },
    collapseInactive: {
        type: Boolean,
        default: false,
    },
    /**
     * @type {(deg: object, idx: number) => string}
     */
    tabLabel: {
        type: Function,
        required: true,
    },
    /**
     * @type {(deg: object, idx: number) => number|string}
     */
    levelNumber: {
        type: Function,
        required: true,
    },
    dataCy: {
        type: String,
        default: "entity-degree-tabs",
    },
});

const emit = defineEmits(["update:modelValue", "change"]);

const list = computed(() => (Array.isArray(props.degrees) ? props.degrees : []));
const singleDegree = computed(() => list.value.length === 1);
const useBadgePills = computed(
    () => props.appearance === "buttons" || props.appearance === "stack",
);

const stackCollapse = computed(
    () => props.appearance === "stack" && props.collapseInactive && !singleDegree.value,
);

const stackItems = computed(() => {
    const items = list.value.map((deg, idx) => ({ deg, idx }));
    if (!stackCollapse.value) return items;
    return items.filter(({ idx }) => isActive(idx));
});

const badgeSize = computed(() => (props.size === "xs" ? "xs" : "sm"));

function levelAutoLabel(deg, idx) {
    return String(props.levelNumber(deg, idx));
}

function isActive(idx) {
    return singleDegree.value || props.modelValue === idx;
}

function badgeVariant(idx) {
    return isActive(idx) ? "" : "outline";
}

function tabClasses(idx) {
    return [
        "tab",
        props.size === "xs" ? "tab-xs" : "tab-sm",
        { "tab-active": isActive(idx) },
    ];
}

function stackButtonWrapClasses(idx) {
    if (stackCollapse.value && !isActive(idx)) {
        return ["hidden"];
    }
    return ["inline-flex", "w-full", "justify-center", "p-0", "shrink-0"];
}

function select(idx) {
    if (singleDegree.value) return;
    emit("update:modelValue", idx);
    emit("change", list.value[idx] || null, idx);
}
</script>

<template>
    <div
        v-if="list.length > 0"
        :role="singleDegree ? undefined : 'tablist'"
        class="flex gap-1"
        :class="
            appearance === 'stack'
                ? [
                      'group/entity-degree-tabs w-full flex-col',
                      stackCollapse ? 'gap-0.5' : 'gap-1',
                  ]
                : appearance === 'tabs'
                  ? 'flex-wrap tabs tabs-boxed bg-base-200/60 p-1'
                  : 'flex-wrap items-center'
        "
        :data-cy="dataCy"
        :data-single="singleDegree ? 'true' : 'false'"
    >
        <template v-if="useBadgePills && appearance === 'stack'">
            <component
                :is="singleDegree ? 'div' : 'button'"
                v-for="{ deg, idx } in stackItems"
                :key="deg.id ?? `base-${idx}`"
                v-bind="
                    singleDegree
                        ? { 'data-cy': `${dataCy}-level-badge` }
                        : {
                              type: 'button',
                              role: 'tab',
                              'aria-selected': isActive(idx),
                          }
                "
                :class="stackButtonWrapClasses(idx)"
                @click="select(idx)"
            >
                <Badge
                    color="auto"
                    :auto-label="levelAutoLabel(deg, idx)"
                    auto-scheme="level"
                    :variant="badgeVariant(idx)"
                    :size="badgeSize"
                    strong
                    class="pointer-events-none w-full justify-center"
                >
                    {{ tabLabel(deg, idx) }}
                </Badge>
            </component>
        </template>
        <template v-else-if="useBadgePills">
            <component
                :is="singleDegree ? 'div' : 'button'"
                v-for="(deg, idx) in list"
                :key="deg.id ?? `base-${idx}`"
                v-bind="
                    singleDegree
                        ? { 'data-cy': `${dataCy}-level-badge` }
                        : {
                              type: 'button',
                              role: 'tab',
                              'aria-selected': isActive(idx),
                          }
                "
                class="inline-flex shrink-0"
                @click="select(idx)"
            >
                <Badge
                    color="auto"
                    :auto-label="levelAutoLabel(deg, idx)"
                    auto-scheme="level"
                    :variant="badgeVariant(idx)"
                    :size="badgeSize"
                    strong
                    class="pointer-events-none"
                >
                    {{ tabLabel(deg, idx) }}
                </Badge>
            </component>
        </template>

        <template v-else-if="singleDegree">
            <Badge
                color="auto"
                :auto-label="levelAutoLabel(list[0], 0)"
                auto-scheme="level"
                :size="badgeSize"
                strong
                :data-cy="`${dataCy}-level-badge`"
            >
                {{ tabLabel(list[0], 0) }}
            </Badge>
        </template>
        <template v-else>
            <button
                v-for="(deg, idx) in list"
                :key="deg.id ?? `base-${idx}`"
                type="button"
                role="tab"
                :class="tabClasses(idx)"
                :aria-selected="isActive(idx)"
                @click="select(idx)"
            >
                {{ tabLabel(deg, idx) }}
            </button>
        </template>
    </div>
</template>
