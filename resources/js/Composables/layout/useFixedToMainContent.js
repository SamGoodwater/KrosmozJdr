import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';

/**
 * Ancre un élément en `position: fixed` sous le padding de `#main-content`
 * (sous la barre site quand elle est ouverte). À utiliser hors de `#main-content`
 * (Teleport `body`) : un ancêtre `overflow-x-clip` transforme sinon le fixed
 * en absolute et l’entête disparaît au scroll / derrière la nav.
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
 * const { headerEl, spacerHeight, fixedStyle } = useFixedToMainContent(computed(() => !modal));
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
        if (width <= 0) {
            return {
                position: 'fixed',
                top: '0px',
                left: '0px',
                width: '100%',
                zIndex: '40',
                visibility: 'hidden',
            };
        }
        return {
            position: 'fixed',
            top: `${top}px`,
            left: `${left}px`,
            width: `${width}px`,
            zIndex: '40',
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
        const padTop = Number.parseFloat(window.getComputedStyle(main).paddingTop) || 0;
        box.value = {
            // Sous la nav site : main est top:0 + pt-18 quand le header est ouvert.
            top: rect.top + padTop,
            left: rect.left,
            width: rect.width,
        };
        nextTick(() => {
            const el = headerEl.value;
            if (el) {
                spacerHeight.value = Math.max(el.offsetHeight, 1);
            }
        });
    }

    let resizeObserver = null;
    let mutationObserver = null;

    onMounted(() => {
        syncFixed();
        // Second passage après paint (refs + layout sidebar).
        requestAnimationFrame(() => syncFixed());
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
            nextTick(() => syncFixed());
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
