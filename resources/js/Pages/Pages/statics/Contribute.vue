/**
 * Nous rejoindre / nous contacter — page d’accueil communautaire.
 *
 * Affichée pour le slug CMS `nous-rejoindre` et en repli sur `/contribuer`.
 */
<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Container from '@/Pages/Atoms/data-display/Container.vue';
import Icon from '@/Pages/Atoms/data-display/Icon.vue';
import Image from '@/Pages/Atoms/data-display/Image.vue';
import PageHeader from '@/Pages/Molecules/layout/PageHeader.vue';

const props = defineProps({
    page: {
        type: Object,
        default: null,
    },
    canUpdate: {
        type: Boolean,
        default: false,
    },
});

const inertiaPage = usePage();
const pageTitle = computed(() => props.page?.title || 'Nous rejoindre');

const editHref = computed(() => {
    if (!props.page?.id) {
        return '';
    }
    try {
        return route('pages.edit', props.page.id);
    } catch {
        return `/pages/${props.page.id}/edit`;
    }
});

/** Pastille commune aux canaux (glass sombre du site). */
const iconPlateClass =
    'flex h-24 w-24 shrink-0 items-center justify-center rounded-2xl border border-base-content/10 bg-base-200/55 shadow-lg backdrop-blur-sm md:h-28 md:w-28';
</script>

<template>
    <Head :title="pageTitle" />

    <Container>
        <PageHeader
            :title="pageTitle"
            subtitle="Communauté, contact et contribution"
            :sticky="false"
        >
            <template v-if="canUpdate && editHref" #actions>
                <Link :href="editHref" class="btn btn-ghost btn-sm">
                    Modifier la fiche CMS
                </Link>
            </template>
        </PageHeader>

        <div class="relative mx-auto max-w-3xl px-2 pb-16 sm:px-4">
            <div
                class="pointer-events-none absolute inset-0 -z-10 bg-[url('/storage/images/logos/logo_project.png')] bg-center bg-no-repeat opacity-[0.07] blur-2xl"
                aria-hidden="true"
            />

            <!-- Accroche -->
            <section class="mb-16 space-y-5 text-center sm:mb-20 sm:text-left">
                <p class="text-lg leading-relaxed text-base-content/90 sm:text-xl">
                    <strong>Krosmoz JDR</strong> est un jeu de rôle sur table inspiré du Krosmoz
                    (Dofus, Wakfu). Ce site rassemble les règles, les bibliothèques et les outils
                    pour jouer — et il se construit avec celles et ceux qui ont envie d’y mettre la
                    main.
                </p>
                <p class="leading-relaxed text-base-content/75">
                    Tu peux simplement discuter, remonter un souci, proposer une idée, ou demander
                    des droits pour éditer le contenu. Voici comment nous joindre.
                </p>
            </section>

            <!-- Discord -->
            <section
                class="mb-16 flex flex-col items-center gap-8 sm:mb-20 md:flex-row md:items-start md:gap-10"
            >
                <div :class="iconPlateClass" aria-hidden="true">
                    <Image
                        src="/storage/images/logos/autres/discord_logo.webp"
                        alt=""
                        size="md"
                        class="h-14 w-14 object-contain md:h-16 md:w-16"
                    />
                </div>
                <div class="min-w-0 flex-1 space-y-4 text-center md:text-left">
                    <h2 class="text-2xl font-semibold text-title">Discord</h2>
                    <p class="leading-relaxed text-base-content/85">
                        Le serveur, c’est le salon du projet : annonces, questions de règles, idées
                        de sessions, et une communauté qui joue dans le même univers.
                    </p>
                    <p class="leading-relaxed text-base-content/85">
                        <strong>Plus de droits sur le site</strong> (éditer des textes, des monstres,
                        des classes, des spécialisations, des sorts ou d’autres fiches)&nbsp;:
                        envoie-moi un <strong>message privé sur Discord</strong>. Indique ton
                        <strong>nom de compte</strong> sur ce site — le même que ton identifiant
                        Krosmoz JDR — pour que je puisse t’ouvrir les permissions adaptées.
                    </p>
                    <a
                        href="https://discord.com/invite/XVu4VWFskj"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="btn btn-primary inline-flex items-center gap-2"
                    >
                        <Icon source="fa-discord" pack="brands" size="sm" alt="" />
                        Rejoindre le Discord
                    </a>
                </div>
            </section>

            <!-- Feedback FAB -->
            <section
                class="mb-16 flex flex-col items-center gap-8 sm:mb-20 md:flex-row md:items-start md:gap-10"
            >
                <div :class="iconPlateClass" aria-hidden="true">
                    <Icon
                        source="fa-comment-dots"
                        pack="solid"
                        size="2xl"
                        alt=""
                        class="text-base-content"
                    />
                </div>
                <div class="min-w-0 flex-1 space-y-4 text-center md:text-left">
                    <h2 class="text-2xl font-semibold text-title">Un problème ou une idée&nbsp;?</h2>
                    <p class="leading-relaxed text-base-content/85">
                        Sur chaque page du site, le bouton en
                        <strong>bas à droite</strong> (la bulle de dialogue) ouvre un petit
                        formulaire. Tu peux y signaler un bogue, une erreur de contenu, ou proposer
                        une amélioration — avec l’URL de la page et, si tu veux, une pièce jointe.
                    </p>
                    <p class="leading-relaxed text-base-content/70">
                        Pas besoin de compte Discord pour ça&nbsp;: c’est le moyen le plus direct de
                        nous écrire depuis le site.
                    </p>
                    <p
                        v-if="inertiaPage.props.auth?.user"
                        class="text-sm text-base-content/60"
                    >
                        Tu peux aussi retrouver tes retours dans
                        <Link href="/feedback" class="link link-primary">Compte → Retours</Link>.
                    </p>
                </div>
            </section>

            <!-- GitHub -->
            <section
                class="mb-16 flex flex-col items-center gap-8 sm:mb-20 md:flex-row md:items-start md:gap-10"
            >
                <div :class="iconPlateClass" aria-hidden="true">
                    <Image
                        src="/storage/images/logos/autres/github_logo.webp"
                        alt=""
                        size="md"
                        class="h-14 w-14 object-contain brightness-0 invert md:h-16 md:w-16"
                    />
                </div>
                <div class="min-w-0 flex-1 space-y-4 text-center md:text-left">
                    <h2 class="text-2xl font-semibold text-title">GitHub</h2>
                    <p class="leading-relaxed text-base-content/85">
                        Le code du site est ouvert (Laravel, Vue). Issues, correctifs et idées de
                        fonctionnalités y sont les bienvenus — pour contribuer au logiciel plutôt
                        qu’au contenu de jeu.
                    </p>
                    <a
                        href="https://github.com/SamGoodwater/KrosmozJdr"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="btn btn-primary inline-flex items-center gap-2"
                    >
                        <Icon source="fa-github" pack="brands" size="sm" alt="" />
                        Voir le dépôt
                    </a>
                </div>
            </section>

            <!-- Email -->
            <section
                class="mb-16 flex flex-col items-center gap-8 sm:mb-12 md:flex-row md:items-start md:gap-10"
            >
                <div :class="iconPlateClass" aria-hidden="true">
                    <Icon
                        source="fa-envelope"
                        pack="solid"
                        size="2xl"
                        alt=""
                        class="text-base-content"
                    />
                </div>
                <div class="min-w-0 flex-1 space-y-4 text-center md:text-left">
                    <h2 class="text-2xl font-semibold text-title">Par e-mail</h2>
                    <p class="leading-relaxed text-base-content/85">
                        Pour un message plus formel, tu peux aussi écrire à
                        <a
                            href="mailto:contact@krosmoz-jdr.fr"
                            class="link link-primary"
                        >contact@krosmoz-jdr.fr</a>.
                    </p>
                </div>
            </section>

            <section class="border-t border-base-content/10 pt-10 text-center sm:text-left">
                <p class="text-lg leading-relaxed text-base-content/80">
                    Merci de faire partie de l’aventure — même un simple message compte.
                </p>
            </section>
        </div>
    </Container>
</template>
