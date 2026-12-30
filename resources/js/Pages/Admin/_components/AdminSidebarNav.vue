<script setup>
/**
 * Navigation horizontale de l’espace administration : construit la liste des entrées
 * selon les permissions, puis délègue l’UI à `HorizontalOverflowNav`.
 */
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import HorizontalOverflowNav from '@/Pages/Organismes/layout/HorizontalOverflowNav.vue';
import { usePermissions } from '@/Composables/permissions/usePermissions';

const page = usePage();
const { canAccess, isSuperAdmin } = usePermissions();

const path = computed(() => {
    const u = page.url.split('?')[0];
    return u.endsWith('/') && u.length > 1 ? u.slice(0, -1) : u;
});

/**
 * @param {{ path: string }} item
 * @returns {boolean}
 */
function isItemActive(item) {
    const p = path.value;
    if (item.path === '/admin/recap') {
        return p === '/admin/recap' || p === '/admin/recap/';
    }
    return p === item.path || p.startsWith(`${item.path}/`);
}

const adminNavItems = computed(() => {
    const items = [];

    items.push({
        title: 'Récapitulatif',
        href: 'admin.recap.index',
        path: '/admin/recap',
        icon: 'fa-chart-pie',
        show: true,
    });
    items.push({
        title: 'Journal',
        href: 'admin.activity-log.index',
        url: '/admin/activity-log',
        path: '/admin/activity-log',
        icon: 'fa-clock-rotate-left',
        show: canAccess('adminPanel'),
    });
    items.push({
        title: 'Fiches sans propriétaire',
        href: 'admin.orphan-sheets.index',
        url: '/admin/orphan-sheets',
        path: '/admin/orphan-sheets',
        icon: 'fa-user-slash',
        show: canAccess('adminPanel'),
    });
    items.push({
        title: 'Retours',
        href: 'admin.feedback.index',
        url: '/admin/feedback',
        path: '/admin/feedback',
        icon: 'fa-comments',
        show: canAccess('adminPanel'),
    });
    items.push({
        title: 'Astuces de chargement',
        href: 'admin.loading-tips.index',
        path: '/admin/loading-tips',
        icon: 'fa-lightbulb',
        show: canAccess('adminPanel'),
    });

    if (isSuperAdmin.value) {
        items.push(
            {
                title: 'Planning cron',
                href: 'admin.project-schedule.index',
                path: '/admin/project-schedule',
                icon: 'fa-clock',
                show: true,
            },
            {
                title: 'Reviews dev',
                href: 'admin.project-review.index',
                path: '/admin/project-review',
                icon: 'fa-file-lines',
                show: true,
            },
            {
                title: 'Sauvegarde',
                href: 'admin.backup.index',
                path: '/admin/backup',
                icon: 'fa-floppy-disk',
                show: true,
            },
            {
                title: 'Nettoyage caches',
                href: 'admin.project-clear.index',
                path: '/admin/project-clear',
                icon: 'fa-recycle',
                show: true,
            },
            {
                title: 'Fichiers orphelins',
                href: 'admin.orphan-files.index',
                path: '/admin/orphan-files',
                icon: 'fa-broom',
                show: true,
            },
            {
                title: 'Mise à jour stack',
                href: 'admin.project-update.index',
                path: '/admin/project-update',
                icon: 'fa-arrows-rotate',
                show: true,
            }
        );
    }

    if (canAccess('adminPanel')) {
        items.push(
            {
                title: 'Utilisateurs',
                href: 'user.index',
                path: '/user/list',
                icon: 'fa-users',
                show: true,
            },
            {
                title: 'Affichage entités',
                href: 'admin.entity-display-visibility.index',
                path: '/admin/entity-display-visibility',
                icon: 'fa-eye',
                show: true,
            },
        );
    }

    return items.filter((i) => i.show);
});
</script>

<template>
    <HorizontalOverflowNav
        :items="adminNavItems"
        :is-item-active="isItemActive"
        aria-label="Navigation administration"
        mobile-menu-aria-label="Menu administration"
        mobile-trigger-label="Menu"
        overflow-menu-aria-label="Autres liens d’administration"
    />
</template>
