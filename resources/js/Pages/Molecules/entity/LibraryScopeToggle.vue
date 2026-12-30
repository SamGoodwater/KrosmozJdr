<script setup>
/**
 * Bascule catalogue Public / Mon grimoire.
 *
 * @example
 * <LibraryScopeToggle :scope="libraryScope" @update:scope="setScope" />
 */
import Btn from "@/Pages/Atoms/action/Btn.vue";

const props = defineProps({
    scope: { type: String, default: "public" },
    visible: { type: Boolean, default: true },
});

const emit = defineEmits(["update:scope"]);

function choose(next) {
    emit("update:scope", next);
}
</script>

<template>
    <div
        v-if="visible"
        class="join"
        role="group"
        aria-label="Catalogue public ou mon grimoire"
        data-testid="library-scope-toggle"
    >
        <Btn
            size="sm"
            class="join-item"
            :variant="scope === 'public' ? '' : 'ghost'"
            :color="scope === 'public' ? 'primary' : 'neutral'"
            data-testid="library-scope-public"
            @click="choose('public')"
        >
            Public
        </Btn>
        <Btn
            size="sm"
            class="join-item"
            :variant="scope === 'library' ? '' : 'ghost'"
            :color="scope === 'library' ? 'primary' : 'neutral'"
            data-testid="library-scope-library"
            @click="choose('library')"
        >
            Mon grimoire
        </Btn>
    </div>
</template>
