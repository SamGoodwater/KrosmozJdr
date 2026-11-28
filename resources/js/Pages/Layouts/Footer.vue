<script setup>
/**
 * Footer Layout (Atomic Design, DaisyUI)
 *
 * @description
 * Pied de page desktop en deux lignes compactes.
 * Mobile (&lt; md) : dock bas. Portable large : Menu, Recherche, Favoris, Compte.
 * Portable étroit : Menu, Recherche, Compte (favoris et notifications dans le menu Compte).
 *
 * @see Footer, Dock, DockItem, SearchInput, AccountMenuPanel
 */
import { onMounted, onUnmounted, ref } from "vue";
import { router } from "@inertiajs/vue3";
import FooterMolecule from "@/Pages/Molecules/navigation/Footer.vue";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import Route from "@/Pages/Atoms/action/Route.vue";
import Tooltip from "@/Pages/Atoms/feedback/Tooltip.vue";
import Dock from "@/Pages/Molecules/navigation/Dock.vue";
import DockItem from "@/Pages/Atoms/navigation/DockItem.vue";
import Dropdown from "@/Pages/Atoms/action/Dropdown.vue";
import GlassMenuPanel from "@/Pages/Atoms/navigation/GlassMenuPanel.vue";
import GlassMenuItem from "@/Pages/Atoms/navigation/GlassMenuItem.vue";
import AccountMenuPanel from "@/Pages/Molecules/header/AccountMenuPanel.vue";
import { useSidebar } from "@/Composables/layout/useSidebar";
import { requestOpenGlobalSearch } from "@/Composables/layout/useGlobalSearchUi";
import { usePermissions } from "@/Composables/permissions/usePermissions";
import Image from "@/Pages/Atoms/data-display/Image.vue";
import CookieConsentTriggerButton from "@/Pages/Molecules/privacy/CookieConsentTriggerButton.vue";
import {
    LAYOUT_DESKTOP_FOOTER_HIDDEN_ON_MOBILE_CLASS,
    LAYOUT_MOBILE_DOCK_VISIBLE_CLASS,
    MEDIA_QUERY_MOBILE_MAX,
} from "@/Composables/layout/viewport-breakpoints";
import { useMobileDockComfort } from "@/Composables/layout/useMobileDockComfort";
import { useFavoritesUiStore } from "@/Composables/store/useFavoritesUiStore";
import { useSiteShortcutsUiStore } from "@/Composables/store/useSiteShortcutsUiStore";

const { toggleSidebar } = useSidebar();
const { isAuthenticated } = usePermissions();
const { isComfort: dockComfort } = useMobileDockComfort();
const favoritesUi = useFavoritesUiStore();
const shortcutsUi = useSiteShortcutsUiStore();

const desktopFooterClass = LAYOUT_DESKTOP_FOOTER_HIDDEN_ON_MOBILE_CLASS;
const mobileDockClass = LAYOUT_MOBILE_DOCK_VISIBLE_CLASS;

const convertStability = {
    alpha: "α",
    beta: "β",
    rc: "rc",
    stable: "",
};

const appName = ref(import.meta.env.VITE_APP_NAME);
const appVersion = ref(import.meta.env.VITE_APP_VERSION);
const appDescription = ref(import.meta.env.VITE_APP_DESCRIPTION);
const appStability = ref(convertStability[import.meta.env.VITE_APP_STABILITY] ?? "");
const githubUrl = import.meta.env.VITE_GITHUB_URL || "https://github.com/SamGoodwater/KrosmozJdr";
const currentYear = new Date().getFullYear();

const footerItems = [
    {
        icon: "fa-envelope",
        pack: "solid",
        href: "mailto:contact@krosmoz-jdr.fr",
        label: "Contact",
        tooltip: "Envoyer un email",
    },
    {
        icon: "fa-discord",
        pack: "brands",
        href: "https://discord.gg/XVu4VWFskj",
        label: "Discord",
        tooltip: "Rejoindre notre serveur Discord",
        target: "_blank",
    },
    {
        icon: "fa-github",
        pack: "brands",
        href: githubUrl,
        label: "GitHub",
        tooltip: "Voir le dépôt GitHub",
        target: "_blank",
    },
];

function onMenuClick() {
    toggleSidebar();
}

function onSearchClick() {
    requestOpenGlobalSearch();
}

function openFavorites() {
    favoritesUi.open();
}

function onMobileNotificationsShortcut(event) {
    if (!isAuthenticated.value) return;
    if (!((event.altKey || event.metaKey) && event.key.toLowerCase() === "n")) return;
    if (typeof window === "undefined" || !window.matchMedia(MEDIA_QUERY_MOBILE_MAX).matches) return;
    event.preventDefault();
    router.visit(route("notifications.index"));
}

onMounted(() => {
    document.addEventListener("keydown", onMobileNotificationsShortcut);
});
onUnmounted(() => {
    document.removeEventListener("keydown", onMobileNotificationsShortcut);
});
</script>

<template>
    <FooterMolecule
        :class="[
            'relative box-glass-t-xs w-full border-t border-base-content/10 bg-base-300/30 px-4 py-1.5',
            desktopFooterClass,
        ]"
        textColor="text-base-content"
        v-bind="$attrs"
    >
        <div class="pointer-events-none absolute inset-x-0 top-1.5 z-0 flex justify-center">
            <div class="pointer-events-auto">
                <Image
                    source="logos/logo.webp"
                    :alt="`Logo de ${appName}`"
                    width="24px"
                    height="24px"
                    fit="contain"
                    rounded="full"
                    class="opacity-90"
                />
            </div>
        </div>
        <div class="flex w-full flex-col gap-0.5 pr-16">
            <div class="relative z-10 flex min-h-6 items-center justify-between gap-3">
                <p class="min-w-0 truncate text-sm font-medium text-base-content">
                    {{ appName }}
                    <span class="font-normal text-base-content/70">
                        v{{ appVersion }}{{ appStability ? ` ${appStability}` : "" }}
                    </span>
                </p>
                <nav
                    class="flex shrink-0 items-center justify-end gap-x-3"
                    aria-label="Liens du pied de page"
                >
                    <Tooltip
                        v-for="item in footerItems"
                        :key="item.label"
                        :content="item.tooltip"
                        placement="top"
                    >
                        <Route
                            :href="item.href"
                            :target="item.target"
                            :rel="item.target === '_blank' ? 'noopener noreferrer' : undefined"
                            hover
                            class="inline-flex items-center gap-1.5 text-sm text-base-content/80 hover:text-base-content"
                        >
                            <Icon :source="item.icon" :pack="item.pack" :alt="item.tooltip" size="sm" class="h-3.5 w-3.5" />
                            <span class="hidden md:inline">{{ item.label }}</span>
                        </Route>
                    </Tooltip>
                </nav>
            </div>
            <div class="relative z-10 flex items-center justify-between gap-3">
                <p class="min-w-0 truncate text-xs text-base-content/70" :title="appDescription">
                    © {{ currentYear }} · {{ appDescription }}
                </p>
                <div class="shrink-0">
                    <CookieConsentTriggerButton />
                </div>
            </div>
        </div>
    </FooterMolecule>
    <!-- Mobile (&lt; md) : cookies dans le flux (au-dessus du dock) -->
    <div class="flex w-full justify-end px-3 py-2 md:hidden">
        <CookieConsentTriggerButton />
    </div>
    <!-- Mobile Footer (Dock) -->
    <div :class="mobileDockClass" data-kz-nav-mobile-dock>
        <Dock
            size="md"
            class="px-1 py-2 flex justify-between box-glass-md pb-[max(0.5rem,env(safe-area-inset-bottom,0px))]"
            aria-label="Navigation mobile"
        >
            <DockItem
                icon="fa-bars"
                pack="solid"
                label="Menu"
                data-kz-nav-toggle-sidebar
                aria-label="Ouvrir ou fermer le menu"
                @click="onMenuClick"
            />
            <DockItem
                icon="fa-magnifying-glass"
                pack="solid"
                label="Recherche"
                aria-label="Ouvrir la recherche"
                @click="onSearchClick"
            />
            <DockItem
                v-if="isAuthenticated && dockComfort"
                icon="fa-heart"
                pack="regular"
                label="Favoris"
                aria-label="Mes favoris (Alt+Shift+F)"
                @click="openFavorites"
            />
            <li
                v-if="isAuthenticated"
                class="dock-item min-w-0 max-w-[8rem] flex-1"
            >
                <Dropdown
                    placement="top"
                    block
                    aria-label="Menu du compte"
                >
                    <template #trigger="triggerA11y">
                        <DockItem
                            bare
                            v-bind="triggerA11y"
                            icon="fa-user"
                            pack="solid"
                            label="Compte"
                            aria-label="Menu du compte"
                            class="w-full"
                        />
                    </template>
                    <template #content>
                        <AccountMenuPanel />
                    </template>
                </Dropdown>
            </li>
            <li
                v-else
                class="dock-item min-w-0 max-w-[8rem] flex-1"
            >
                <Dropdown
                    placement="top"
                    block
                    aria-label="Connexion ou inscription"
                >
                    <template #trigger="triggerA11y">
                        <DockItem
                            bare
                            v-bind="triggerA11y"
                            icon="fa-user"
                            pack="solid"
                            label="Compte"
                            aria-label="Connexion ou inscription"
                            class="w-full"
                        />
                    </template>
                    <template #content>
                        <GlassMenuPanel class="min-w-56">
                            <div class="flex flex-col gap-0.5 p-1">
                                <GlassMenuItem route="login" icon="fa-right-to-bracket" icon-alt="" hover3d>
                                    Se connecter
                                </GlassMenuItem>
                                <GlassMenuItem route="register" icon="fa-user-plus" icon-alt="" hover3d>
                                    S'inscrire
                                </GlassMenuItem>
                                <GlassMenuItem icon="fa-keyboard" icon-alt="" hover3d @click="shortcutsUi.open()">
                                    Raccourcis
                                </GlassMenuItem>
                            </div>
                        </GlassMenuPanel>
                    </template>
                </Dropdown>
            </li>
        </Dock>
    </div>
</template>

<style scoped>
</style>
