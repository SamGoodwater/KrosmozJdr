<script setup>
/**
 * LoggedHeaderContainer Molecule (Header Auth - Utilisateur connecté)
 *
 * @description
 * Avatar, pseudo et menu compte pour la barre du haut (tablette et ordinateur).
 * La cloche des notifications est {@link NotificationMenu}.
 *
 * @see Layouts/Header.vue
 */
import Btn from "@/Pages/Atoms/action/Btn.vue";
import Avatar from "@/Pages/Atoms/data-display/Avatar.vue";
import Dropdown from "@/Pages/Atoms/action/Dropdown.vue";
import Icon from "@/Pages/Atoms/data-display/Icon.vue";
import Tooltip from "@/Pages/Atoms/feedback/Tooltip.vue";
import AccountMenuPanel from "@/Pages/Molecules/header/AccountMenuPanel.vue";
import NotificationMenu from "@/Pages/Molecules/header/NotificationMenu.vue";
import { usePage } from "@inertiajs/vue3";
import { computed } from "vue";

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const isAdminModeUnlocked = computed(() => Boolean(page.props.auth?.password_recently_confirmed));
</script>

<template>
    <div class="flex justify-end">
        <NotificationMenu enable-shortcut class="mr-6 flex items-center max-sm:mr-4" />
        <div class="flex flex-col text-right">
            <Dropdown :close-on-content-click="false">
                <template #trigger>
                    <Btn color="neutral" variant="ghost" class="overflow-visible">
                        <div class="flex items-center gap-2">
                            <div class="relative inline-flex">
                                <Avatar
                                    :src="user.avatar"
                                    :label="user.name"
                                    :alt="user.name"
                                    size="md"
                                />
                                <Tooltip
                                    v-if="isAdminModeUnlocked"
                                    content="Mode admin actif : pas de nouvelle demande de mot de passe pendant environ 1 h."
                                    placement="top"
                                >
                                    <span
                                        class="absolute -left-1.5 -bottom-1.5 z-10 inline-flex h-3.5 w-3.5 items-center justify-center text-emerald-800 shadow-sm"
                                        aria-label="Mode admin déverrouillé"
                                    >
                                        <Icon
                                            source="fa-lock-open"
                                            pack="solid"
                                            size="xs"
                                            class="origin-center"
                                            alt="Mode admin déverrouillé"
                                        />
                                    </span>
                                </Tooltip>
                            </div>
                            <span>{{ user.name.charAt(0).toUpperCase() + user.name.slice(1) }}</span>
                        </div>
                    </Btn>
                </template>
                <template #content>
                    <AccountMenuPanel />
                </template>
            </Dropdown>
        </div>
    </div>
</template>
