import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';

/**
 * Ancre un élément en `position: fixed` sur la zone visible de `#main-content`
 * (scrollport layout). Contourne les ancêtres overflow / @container qui cassent sticky.
 *
 * @param {import('vue').Ref<boolean>|import('vue').ComputedRef<boolean>} enabled
 * @returns {{
 *   headerEl: import('vue').Ref<HTMLElement|null>,
 *   spacerHeight: import('vue').Ref<number>,
 *   fixedStyle: import('vue').ComputedRef<Record<string, string>>,
 *   syncFixed: () => void,
 * }}
 *
 * @example
 * const { headerEl, spacerHeight, fixedStyle, syncFixed } = useFixedToMainContent(computed(() => !modal));
 */
export function useFixedToMainContent(enabled) {
    const headerEl = ref(null);
    const spacerHeight = ref(0);
    const box = ref({ top: 0, left: 0, width: 0 });

    const isEnabled = computed(() => Boolean(enabled?.value ?? enabled));

    const fixedStyle = computed(() => {
        if (!isEnabled.value) {
            return {};
        }
        const { top, left, width } = box.value;
        return {
            position: 'fixed',
            top: `${top}px`,
            left: `${left}px`,
            width: `${width}px`,
            zIndex: '45',
        };
    });

    function syncFixed() {
        if (!isEnabled.value) {
            spacerHeight.value = 0;
            return;
        }
        const main = document.getElementById('main-content');
        if (!main) {
            return;
        }
        const rect = main.getBoundingClientRect();
        box.value = {
            top: rect.top,
            left: rect.left,
            width: rect.width,
        };
        nextTick(() => {
            const el = headerEl.value;
            if (el) {
                spacerHeight.value = el.offsetHeight;
            }
        });
    }

    let resizeObserver = null;
    let mutationObserver = null;

    onMounted(() => {
        syncFixed();
        window.addEventListener('resize', syncFixed);
        const main = document.getElementById('main-content');
        if (main && typeof ResizeObserver !== 'undefined') {
            resizeObserver = new ResizeObserver(syncFixed);
            resizeObserver.observe(main);
        }
        if (main && typeof MutationObserver !== 'undefined') {
            mutationObserver = new MutationObserver(syncFixed);
            mutationObserver.observe(main, {
                attributes: true,
                attributeFilter: ['class', 'style'],
            });
        }
    });

    onUnmounted(() => {
        window.removeEventListener('resize', syncFixed);
        resizeObserver?.disconnect();
        mutationObserver?.disconnect();
    });

    watch(isEnabled, (on) => {
        if (on) {
            syncFixed();
        } else {
            spacerHeight.value = 0;
        }
    });

    return {
        headerEl,
        spacerHeight,
        fixedStyle,
        syncFixed,
    };
}
