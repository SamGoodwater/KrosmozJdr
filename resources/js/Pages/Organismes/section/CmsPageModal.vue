<script setup>
/**
 * Affiche une page CMS (sections, plan, fil d’Ariane) dans un modal.
 *
 * @description
 * Charge la page en JSON Inertia ({@link fetchInertiaPage}) sans quitter
 * la fiche en cours. Les liens vers d’autres pages CMS restent dans le modal.
 * Les autres liens s’ouvrent dans un onglet.
 *
 * @props {Boolean} open - Affiche le modal
 * @props {String} pageSlug - Slug initial (ex. `creation-monstres`)
 * @props {String} heading - Titre du chrome
 *
 * @example
 * <CmsPageModal :open="open" page-slug="creation-monstres" @close="open = false" />
 */
import { computed, nextTick, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import Modal from '@/Pages/Molecules/action/Modal.vue';
import Btn from '@/Pages/Atoms/action/Btn.vue';
import PageRenderer from '@/Pages/Organismes/section/PageRenderer.vue';
import { fetchInertiaPage } from '@/Utils/entity/fetchInertiaPage';
import { parseCmsPageHref } from '@/Utils/cms/parseCmsPageHref';
import { buildHrefFromKref, getDecodedKrefFromElement } from '@/Composables/richText/krefDomUtils';

const props = defineProps({
    open: { type: Boolean, default: false },
    pageSlug: { type: String, required: true },
    heading: { type: String, default: 'Aide à la création' },
});

const emit = defineEmits(['close']);

const inertiaPage = usePage();
const contentEl = ref(null);
const loading = ref(false);
const errorMessage = ref('');
const pagePayload = ref(null);
const pagesList = ref([]);
const menuChildIndex = ref([]);
const currentSlug = ref('');
const pendingHash = ref('');
/** @type {import('vue').Ref<Array<{ slug: string, hash: string }>>} */
const trail = ref([]);

/** @type {Map<string, { page: object, pages: object[], menuChildIndex: object[] }>} */
const cache = new Map();

const user = computed(() => inertiaPage.props?.auth?.user || null);

const pageTitle = computed(() => {
    const page = pagePayload.value;
    if (!page || typeof page !== 'object') return '';
    return page.title || page.data?.title || '';
});

const fullPageHref = computed(() => pageHref(currentSlug.value || props.pageSlug));

/**
 * @param {string} slug
 * @returns {string}
 */
function pageHref(slug) {
    try {
        return route('pages.show', slug);
    } catch {
        return `/pages/${encodeURIComponent(slug)}`;
    }
}

/**
 * Resource Inertia parfois enveloppée dans `data`.
 *
 * @param {object|null|undefined} value
 * @returns {object|null}
 */
function unwrapPage(value) {
    if (
        value
        && typeof value === 'object'
        && value.data
        && typeof value.data === 'object'
        && (value.data.slug || value.data.id)
        && !value.slug
    ) {
        return value.data;
    }
    return value ?? null;
}

/**
 * @param {unknown} value
 * @returns {object[]}
 */
function unwrapList(value) {
    if (Array.isArray(value)) return value;
    if (value && typeof value === 'object' && Array.isArray(value.data)) return value.data;
    return [];
}

/**
 * @param {{ page: object, pages: object[], menuChildIndex: object[] }} payload
 */
function applyPayload(payload) {
    pagePayload.value = payload.page;
    pagesList.value = payload.pages;
    menuChildIndex.value = payload.menuChildIndex;
}

/**
 * Défile vers une ancre de section à l’intérieur du modal.
 *
 * @param {string} hash
 */
function scrollToAnchor(hash) {
    const id = String(hash || '').replace(/^#/, '').trim();
    if (!id) return;
    let tries = 0;
    const tick = () => {
        const root = contentEl.value;
        const selector = `#${typeof CSS !== 'undefined' && CSS.escape ? CSS.escape(id) : id}`;
        const el = root?.querySelector(selector);
        if (el && typeof el.scrollIntoView === 'function') {
            el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            return;
        }
        tries += 1;
        if (tries < 10) requestAnimationFrame(tick);
    };
    nextTick(() => requestAnimationFrame(tick));
}

/**
 * @param {string} slug
 * @returns {Promise<void>}
 */
async function loadSlug(slug) {
    if (!slug) return;
    const cached = cache.get(slug);
    if (cached) {
        applyPayload(cached);
        errorMessage.value = '';
        loading.value = false;
        if (pendingHash.value) scrollToAnchor(pendingHash.value);
        return;
    }

    loading.value = true;
    errorMessage.value = '';
    pagePayload.value = null;
    try {
        const data = await fetchInertiaPage(pageHref(slug), inertiaPage.version);
        const payload = {
            page: unwrapPage(data.props?.page),
            pages: unwrapList(data.props?.pages),
            menuChildIndex: unwrapList(data.props?.menuChildIndex),
        };
        cache.set(slug, payload);
        if (currentSlug.value !== slug) return;
        applyPayload(payload);
        if (pendingHash.value) scrollToAnchor(pendingHash.value);
    } catch (error) {
        if (error?.code === 'INERTIA_VERSION_MISMATCH') {
            window.location.assign(pageHref(slug));
            return;
        }
        if (currentSlug.value !== slug) return;
        errorMessage.value = 'Impossible de charger cette page.';
    } finally {
        if (currentSlug.value === slug) loading.value = false;
    }
}

/**
 * @param {string} slug
 * @param {string} [hash]
 * @param {{ remember?: boolean }} [options]
 */
function openSlug(slug, hash = '', { remember = true } = {}) {
    if (!slug) return;
    if (remember && currentSlug.value && currentSlug.value !== slug) {
        trail.value = [...trail.value, { slug: currentSlug.value, hash: pendingHash.value }];
    }
    currentSlug.value = slug;
    pendingHash.value = hash || '';
    loadSlug(slug);
}

/**
 * @param {string} href
 */
function followHref(href) {
    const parsed = parseCmsPageHref(href, window.location.origin);
    if (!parsed) {
        try {
            const url = new URL(href, window.location.origin);
            window.open(url.toString(), '_blank', 'noopener');
        } catch {
            // href illisible
        }
        return;
    }
    if (!parsed.slug || parsed.slug === currentSlug.value) {
        if (parsed.hash) scrollToAnchor(parsed.hash);
        return;
    }
    openSlug(parsed.slug, parsed.hash);
}

function goBack() {
    const prev = trail.value.at(-1);
    if (!prev) return;
    trail.value = trail.value.slice(0, -1);
    currentSlug.value = prev.slug;
    pendingHash.value = prev.hash || '';
    loadSlug(prev.slug);
}

/**
 * Intercepte krefs et liens : les pages CMS restent dans le modal.
 *
 * @param {MouseEvent} event
 */
function onContentClick(event) {
    if (event.button !== 0) return;
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const rawTarget = event.target;
    const target = rawTarget instanceof Element
        ? rawTarget
        : rawTarget instanceof Node
            ? rawTarget.parentElement
            : null;
    if (!target || !contentEl.value?.contains(target)) return;

    const kref = target.closest('span.kref');
    if (kref) {
        const info = getDecodedKrefFromElement(kref);
        const href = info ? buildHrefFromKref(info) : null;
        if (!href) return;
        event.preventDefault();
        event.stopPropagation();
        followHref(href);
        return;
    }

    const anchor = target.closest('a[href]');
    if (!anchor || anchor.getAttribute('target') === '_blank') return;
    const href = anchor.getAttribute('href');
    if (!href || href.startsWith('javascript:')) return;
    const parsed = parseCmsPageHref(href, window.location.origin);
    const hashOnly = Boolean(parsed && !parsed.slug);
    event.preventDefault();
    if (!hashOnly) event.stopPropagation();
    followHref(href);
}

/**
 * @param {{ url?: string }} item
 */
function onRendererNavigatePage(item) {
    const url = String(item?.url || '').trim();
    if (!url) return;
    followHref(url);
}

watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) return;
        trail.value = [];
        pendingHash.value = '';
        currentSlug.value = props.pageSlug;
        loadSlug(props.pageSlug);
    },
);
</script>

<template>
    <Modal
        :open="open"
        size="wide"
        variant="glass"
        placement="middle-center"
        close-on-esc
        :draggable="false"
        @close="emit('close')"
    >
        <template #header>
            <div class="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1 pr-8">
                <Btn
                    v-if="trail.length"
                    type="button"
                    color="neutral"
                    variant="ghost"
                    size="xs"
                    data-cy="cms-page-modal-back"
                    @click="goBack"
                >
                    Retour
                </Btn>
                <div class="min-w-0">
                    <h3 class="truncate text-lg font-bold text-base-content">
                        {{ heading }}
                    </h3>
                    <p
                        v-if="pageTitle && pageTitle !== heading"
                        class="truncate text-xs text-base-content/70"
                    >
                        {{ pageTitle }}
                    </p>
                </div>
                <a
                    :href="fullPageHref"
                    target="_blank"
                    rel="noopener"
                    class="link link-primary text-xs"
                    data-cy="cms-page-modal-open-tab"
                >
                    Ouvrir la page
                </a>
            </div>
        </template>

        <div
            ref="contentEl"
            class="cms-page-modal__body min-h-48"
            data-cy="cms-page-modal-body"
            @click.capture="onContentClick"
        >
            <p v-if="loading" class="py-8 text-center text-sm text-base-content/70">
                Chargement de la page…
            </p>
            <div v-else-if="errorMessage" class="space-y-3 py-8 text-center">
                <p class="text-sm text-error">{{ errorMessage }}</p>
                <Btn type="button" color="primary" size="sm" @click="loadSlug(currentSlug)">
                    Réessayer
                </Btn>
            </div>
            <PageRenderer
                v-else-if="pagePayload"
                :page="pagePayload"
                :user="user"
                :pages="pagesList"
                :menu-child-index="menuChildIndex"
                page-link-mode="stay"
                @navigate-page="onRendererNavigatePage"
            />
        </div>
    </Modal>
</template>
