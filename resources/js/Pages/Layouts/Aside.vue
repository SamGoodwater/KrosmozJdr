<script setup>
/**
* Aside Layout (Atomic Design, DaisyUI)
*
* @description
* Layout Aside du projet KrosmozJDR, refactorisé pour n'utiliser que des atoms et molecules du design system.
* - Utilise :
* - Atom Route pour les liens
* - Atom Image pour le logo
* - Molecule Menu + atom MenuItem pour la navigation principale
* - Molecule Dock + atom DockItem pour le footer
* - Atom Icon pour toutes les icônes
* - Molecules ToggleSidebar et SearchInput
 * - Contenu injecté dans `AppSidebarShell` (le `<aside>` et l’overlay sont dans le shell)
 * - Accessibilité et props transmises via les helpers du design system
 *
 * @see Menu, MenuItem, Dock, DockItem, Route, Image, Icon, ToggleSidebar, SearchInput
 */
import Route from "@/Pages/Atoms/action/Route.vue";
import Image from "@/Pages/Atoms/data-display/Image.vue";
import Dock from "@/Pages/Molecules/navigation/Dock.vue";
import DockItem from "@/Pages/Atoms/navigation/DockItem.vue";
import Tooltip from "@/Pages/Atoms/feedback/Tooltip.vue";
import GlassMenuPanel from "@/Pages/Atoms/navigation/GlassMenuPanel.vue";
import DynamicMenu from "@/Pages/Organismes/section/DynamicMenu.vue";
import ToolsFooterDropdown from "@/Pages/Organismes/layout/ToolsFooterDropdown.vue";
import { computed, ref } from "vue";
import { usePage } from "@inertiajs/vue3";

const appSlogan = ref(import.meta.env.VITE_APP_SLOGAN);
const appName = ref(import.meta.env.VITE_APP_NAME);
const logoError = ref(false);

const page = usePage();
const isLogged = computed(() => Boolean(page.props?.auth?.isLogged || page.props?.auth?.user));

const footerItems = computed(() => {
    const items = [
        {
            href: route("pages.show", "nous-rejoindre"),
            route: "",
            label: "Nous rejoindre",
            icon: "fa-handshake-angle",
            pack: "solid",
            tooltip: "Discord, GitHub et droits d’édition",
        },
        {
            id: "tools",
            route: "",
            label: "Outils",
            icon: "fa-dice",
            pack: "solid",
            tooltip: "Outils KrosmozJDR (lanceur de dés, etc.)",
        },
    ];
    if (isLogged.value) {
        items.push({
            route: "user-library.index",
            href: "",
            label: "Mon grimoire",
            icon: "fa-book",
            pack: "solid",
            tooltip: "Tes fiches privées et partages",
        });
    }
    return items;
});

</script>

<template>
    <div
        class="flex h-full min-h-full w-full flex-col flex-nowrap justify-between"
        role="presentation"
    >
        <div class="flex flex-col justify-start flex-nowrap items-center flex-1 min-h-0 overflow-hidden">
            <Tooltip :content="appSlogan" placement="right">
                <Route route="home" target="_self" class="hover:scale-105 focus:scale-95 my-3 shrink-0">
                    <template v-if="!logoError">
                        <Image source="logos/logo.webp" :alt="`Logo de ${appName}`" size="md" class="mx-auto"
                            @error="logoError = true" />
                    </template>
                    <template v-else>
                        <div class="flex items-center justify-center h-16">
                            <span class="text-subtitle/80 text-sm">{{ appName }}</span>
                        </div>
                    </template>
                </Route>
            </Tooltip>  
            <div class="flex-1 min-h-0 w-full overflow-y-auto scrollbar-hide">
                <GlassMenuPanel class="aside-menu-panel" compact>
                    <DynamicMenu />
                </GlassMenuPanel>
            </div>
        </div>
        <div id="footer">
            <Dock size="md" class="px-1 py-2 relative box-glass-t-xs">
                <template v-for="item in footerItems" :key="item.label">
                    <ToolsFooterDropdown
                        v-if="item.id === 'tools'"
                        :icon="item.icon"
                        :pack="item.pack"
                        :label="item.label"
                        :tooltip="item.tooltip"
                    />
                    <li
                        v-else
                        class="dock-item"
                    >
                        <Tooltip
                            :content="item.tooltip"
                            placement="right"
                        >
                            <DockItem
                                bare
                                :route="item.route"
                                :href="item.href || ''"
                                :icon="item.icon"
                                :pack="item.pack"
                                :label="item.label"
                            />
                        </Tooltip>
                    </li>
                </template>
            </Dock>
        </div>
    </div>
</template>

<style scoped>
/* aside { */
/* background-image: linear-gradient(
        195deg,
        #1e40af 0%,
        #1e3a8a 3%,
        #172554 10%,
        #1e293b 25%,
        #1e293b 40%,
        #0f172a 62%,
        #020617 81%,
        #020617 100%
    ); */
/* } */
    .drawer-side {
        /* Pour éviter le scroll horizontal sur mobile */
        overflow-y: auto;
        overflow-x: hidden;
    }
    
    /* Menu plus dense : marges et paddings réduits */
    .aside-menu-panel {
        margin: 0.5rem 0.25rem;
    }
</style>
