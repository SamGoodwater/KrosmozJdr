<script setup>
/**
 * AccountMenuPanel — Contenu du menu « Mon compte » (GlassMenu).
 *
 * Partagé entre le header desktop et le dock mobile.
 * Sur portable, l’en-tête du menu porte les notifications (et les favoris
 * si le dock n’a pas la place). Rien de tout cela en tablette ou ordinateur.
 *
 * @see LoggedHeaderContainer, Layouts/Footer.vue, NotificationMenu
 */
import GlassMenuPanel from '@/Pages/Atoms/navigation/GlassMenuPanel.vue';
import GlassMenuItem from '@/Pages/Atoms/navigation/GlassMenuItem.vue';
import GlassMenuSectionTitle from '@/Pages/Atoms/navigation/GlassMenuSectionTitle.vue';
import GlassMenuDivider from '@/Pages/Atoms/navigation/GlassMenuDivider.vue';
import Btn from '@/Pages/Atoms/action/Btn.vue';
import Icon from '@/Pages/Atoms/data-display/Icon.vue';
import NotificationMenu from '@/Pages/Molecules/header/NotificationMenu.vue';
import { router } from '@inertiajs/vue3';
import { computed } from 'vue';
import { usePermissions } from '@/Composables/permissions/usePermissions';
import { useDevice } from '@/Composables/layout/useDevice';
import { useMobileDockComfort } from '@/Composables/layout/useMobileDockComfort';
import { useFavoritesUiStore } from '@/Composables/store/useFavoritesUiStore';
import { useSiteShortcutsUiStore } from '@/Composables/store/useSiteShortcutsUiStore';

const { canAccess, isSuperAdmin } = usePermissions();
const { isMobile } = useDevice();
const { isComfort } = useMobileDockComfort();
const favoritesUi = useFavoritesUiStore();
const shortcutsUi = useSiteShortcutsUiStore();
const canManagePages = computed(() => canAccess('pagesManager'));

function openFavorites() {
    favoritesUi.open();
}

const logout = () => {
    router.post(route('logout'));
};
</script>

<template>
    <GlassMenuPanel class="min-w-72">
        <div
            v-if="isMobile"
            class="border-glass-b-sm px-2 py-1.5 md:hidden"
        >
            <div v-if="!isComfort" class="flex items-center justify-center gap-3">
                <Btn
                    variant="ghost"
                    color="neutral"
                    circle
                    aria-label="Favoris (Alt+Shift+F)"
                    title="Favoris (Alt+Shift+F)"
                    @click="openFavorites"
                >
                    <Icon source="fa-heart" pack="regular" size="lg" alt="" />
                </Btn>
                <NotificationMenu placement="top" />
            </div>
            <NotificationMenu v-else labeled placement="top" />
        </div>
        <div class="flex flex-col gap-0.5">
            <GlassMenuItem route="user.show" icon="fa-user" icon-alt="" hover3d>
                Mon compte
            </GlassMenuItem>
            <GlassMenuItem route="user-library.index" icon="fa-book" icon-alt="" hover3d>
                Mon grimoire
            </GlassMenuItem>
            <GlassMenuItem href="/feedback" icon="fa-comments" icon-alt="" hover3d>
                Mes retours
            </GlassMenuItem>
            <GlassMenuItem icon="fa-keyboard" icon-alt="" hover3d @click="shortcutsUi.open()">
                Raccourcis
            </GlassMenuItem>
        </div>
        <GlassMenuDivider />
        <template v-if="canAccess('contentManagement')">
            <div class="flex flex-col gap-0.5">
                <GlassMenuSectionTitle>Gestion du contenu</GlassMenuSectionTitle>
                <GlassMenuItem
                    route="admin.content.dashboard.index"
                    icon="fa-book-open"
                    icon-alt="Gestion du contenu"
                    hover3d
                >
                    Gestion du contenu
                </GlassMenuItem>
            </div>
            <GlassMenuDivider />
        </template>
        <template v-if="canAccess('adminPanel') || isSuperAdmin">
            <div class="flex flex-col gap-0.5">
                <GlassMenuSectionTitle>Administration</GlassMenuSectionTitle>
                <GlassMenuItem
                    route="admin.recap.index"
                    icon="fa-screwdriver-wrench"
                    icon-alt="Espace administration"
                    hover3d
                >
                    Espace administration
                </GlassMenuItem>
            </div>
            <GlassMenuDivider />
        </template>
        <template v-if="canManagePages">
            <div class="flex flex-col gap-0.5">
                <GlassMenuSectionTitle v-if="!canAccess('adminPanel')">Gestion</GlassMenuSectionTitle>
                <GlassMenuItem route="pages.index" icon="fa-file-lines" icon-alt="Pages" hover3d>
                    Pages
                </GlassMenuItem>
            </div>
            <GlassMenuDivider v-if="!canAccess('adminPanel')" />
        </template>
        <div class="flex flex-col gap-0.5">
            <GlassMenuItem icon="fa-right-from-bracket" icon-alt="" danger hover3d @click="logout">
                Se déconnecter
            </GlassMenuItem>
        </div>
    </GlassMenuPanel>
</template>
