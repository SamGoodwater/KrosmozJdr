<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\SectionType;
use App\Models\Page;
use App\Models\Section;
use App\Models\User;
use App\Services\PageService;
use App\Support\Cms\KrefShortcodeReplacer;
use App\Support\Cms\SectionContentSync;
use App\Support\Seeder\SeedMode;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Seed les pages CMS publiques : Contribution (Nous rejoindre), L'Essentiel, Bibliothèques.
 * L’atelier MJ Création (guides par type d’entité) est géré par {@see CreationPagesSeeder}.
 */
class PageSeeder extends Seeder
{
    private const ESSENTIAL_GROUP = "L'Essentiel";

    public function run(): void
    {
        $creatorId = $this->resolveDefaultCreatorId();

        // Page parente : Contribution (informations + Nous rejoindre).
        $contributionPage = $this->createOrRestorePage([
            'title' => 'Contribution',
            'slug' => 'contribution',
            'in_menu' => true,
            'state' => Page::STATE_PLAYABLE,
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_ADMIN,
            'menu_order' => 900,
            'menu_group' => 'Informations',
            'parent_id' => null,
            'icon' => null,
            'created_by' => $creatorId,
        ]);

        $this->ensureTextSection(
            $contributionPage,
            'contribution-intro',
            'Contribution au projet',
            '<h2>Contribution au projet</h2>'
            .'<p>Cette section regroupe les ressources pour participer à <strong>Krosmoz JDR</strong> : rejoindre la communauté et demander plus de droits d’édition.</p>'
            .'<p>Commence par <strong>Nous rejoindre</strong> pour Discord, GitHub, et un message privé Discord si tu veux éditer textes, monstres, classes, spécialisations, etc.</p>',
            1,
            $creatorId
        );

        $nousRejoindrePage = $this->createOrRestorePage([
            'title' => 'Nous rejoindre',
            'slug' => 'nous-rejoindre',
            'in_menu' => true,
            'state' => Page::STATE_PLAYABLE,
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_ADMIN,
            'menu_order' => 0,
            'menu_group' => null,
            'parent_id' => $contributionPage->id,
            'icon' => null,
            'created_by' => $creatorId,
        ]);

        $this->ensureTextSection(
            $nousRejoindrePage,
            'nous-rejoindre-intro',
            'Introduction',
            $this->nousRejoindreIntroHtml(),
            0,
            $creatorId
        );

        $this->seedEssentialPages($creatorId);
        $this->seedLibrariesPages($creatorId);
        $this->seedJobsPage($creatorId);
        $this->seedResourcesPage($creatorId);
        $this->seedMjResourcesPage($creatorId);

        PageService::clearMenuCache();
    }

    private function nousRejoindreIntroHtml(): string
    {
        return <<<'HTML'
<h2>Nous rejoindre</h2>
<p><strong>Krosmoz JDR</strong> est un jeu de rôle sur table inspiré du Krosmoz (Dofus, Wakfu). Ce site rassemble les règles, outils et chartes ; le développement du contenu et du code est collaboratif.</p>

<h3>Discord</h3>
<p>Rejoins le serveur pour échanger, suivre les annonces et participer au projet.</p>
<p><strong>Plus de droits sur le site :</strong> si tu veux éditer des textes, des monstres, des classes, des spécialisations, des sorts ou d’autres fiches, <strong>envoie-moi un message privé sur Discord</strong>. Indique ton <strong>nom de compte</strong> sur ce site (le même que ton identifiant Krosmoz JDR) pour que je puisse t’ouvrir les permissions adaptées.</p>
<p><a href="https://discord.com/invite/XVu4VWFskj" target="_blank" rel="noopener noreferrer">Rejoindre le Discord</a></p>

<h3>GitHub</h3>
<p>Le code source (Laravel, Vue), les issues et les propositions de correctifs ou de fonctionnalités.</p>
<p><a href="https://github.com/SamGoodwater/KrosmozJdr" target="_blank" rel="noopener noreferrer">Ouvrir le dépôt GitHub</a></p>

<h3>Plateforme collaborative</h3>
<p>Fichiers et discussions autour du projet (inscription requise).</p>
<p><a href="https://project.krosmoz-jdr.fr" target="_blank" rel="noopener noreferrer">Projet Krosmoz JDR (Nextcloud)</a></p>
HTML;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createOrRestorePage(array $attributes): Page
    {
        $slug = (string) $attributes['slug'];
        $page = Page::withTrashed()->where('slug', $slug)->first();

        if ($page) {
            if (! SeedMode::overwrite()) {
                if ($this->command) {
                    $this->command->info("ℹ️ Page {$slug} déjà présente, conservation");
                }

                return $page;
            }
            if ($page->trashed()) {
                $page->restore();
            }
            $page->fill($attributes);
            $page->save();
            if ($this->command) {
                $this->command->info("♻️ Page {$slug} restaurée/mise à jour");
            }

            return $page;
        }

        $page = Page::create($attributes);
        if ($this->command) {
            $this->command->info("✅ Page {$slug} créée");
        }

        return $page;
    }

    private function ensureTextSection(
        Page $page,
        string $slug,
        string $title,
        string $contentHtml,
        int $order,
        ?int $creatorId,
        bool $enableRichReferences = false
    ): Section {
        $settings = ['align' => 'left', 'size' => 'md'];
        if ($enableRichReferences) {
            $settings['enableRichReferences'] = true;
        }

        return $this->ensureSection($page, $slug, [
            'title' => $title,
            'order' => $order,
            'template' => SectionType::TEXT->value,
            'type' => SectionType::TEXT->value,
            'settings' => $settings,
            'data' => ['content' => $contentHtml],
            'params' => ['content' => $contentHtml],
            'state' => Section::STATE_PLAYABLE,
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_ADMIN,
            'created_by' => $creatorId,
        ]);
    }

    private function ensureCharacteristicReferenceTableSection(
        Page $page,
        string $slug,
        string $title,
        string $group,
        string $entity,
        int $order,
        ?int $creatorId
    ): Section {
        $settings = [
            'group' => $group,
            'entity' => $entity,
            'search' => '',
            'sort_by' => 'name',
            'sort_dir' => 'asc',
            'status_filter' => 'all',
            'show_prices' => true,
            'show_only_with_equipment' => false,
        ];

        return $this->ensureSection($page, $slug, [
            'title' => $title,
            'order' => $order,
            'template' => SectionType::CHARACTERISTIC_REFERENCE_TABLE->value,
            'type' => SectionType::CHARACTERISTIC_REFERENCE_TABLE->value,
            'settings' => $settings,
            'data' => [],
            'params' => $settings,
            'state' => Section::STATE_PLAYABLE,
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_ADMIN,
            'created_by' => $creatorId,
        ]);
    }

    /**
     * Pages « L'Essentiel » : résumés joueur·euse et aide MJ (database/seeders/data/essential-pages.php).
     *
     * @return array<string, array{
     *   title: string,
     *   slug: string,
     *   icon: string|null,
     *   menu_order: int,
     *   intro_title: string,
     *   intro_html: string,
     *   sections: list<array{slug: string, title: string, html: string}>,
     *   include_reference_table?: bool
     * }>
     */
    private function essentialPagesConfig(): array
    {
        $path = database_path('seeders/data/essential-pages.php');
        if (! is_file($path)) {
            return [];
        }

        $pages = require $path;

        return is_array($pages) ? $pages : [];
    }

    private function seedEssentialPages(?int $creatorId): void
    {
        $krefReplacer = KrefShortcodeReplacer::forEssentialPages();

        foreach ($this->essentialPagesConfig() as $pageConfig) {
            $page = $this->createOrRestorePage([
                'title' => $pageConfig['title'],
                'slug' => $pageConfig['slug'],
                'in_menu' => true,
                'state' => Page::STATE_PLAYABLE,
                'read_level' => User::ROLE_GUEST,
                'write_level' => User::ROLE_ADMIN,
                'menu_order' => $pageConfig['menu_order'],
                'menu_group' => self::ESSENTIAL_GROUP,
                'parent_id' => null,
                'icon' => $pageConfig['icon'],
                'created_by' => $creatorId,
            ]);

            $order = 0;
            $this->ensureTextSection(
                $page,
                $pageConfig['slug'].'-intro',
                $pageConfig['intro_title'],
                $krefReplacer->replace($pageConfig['intro_html']),
                $order++,
                $creatorId,
                true
            );

            if (isset($pageConfig['download_catalog']) && is_array($pageConfig['download_catalog'])) {
                $download = $pageConfig['download_catalog'];
                $this->ensureDownloadCatalogSection(
                    $page,
                    $pageConfig['slug'].'-'.(string) ($download['slug'] ?? 'telechargements'),
                    (string) ($download['title'] ?? 'Téléchargements'),
                    is_array($download['settings'] ?? null) ? $download['settings'] : ['groups' => ['essentiel']],
                    $order++,
                    $creatorId
                );
            }

            foreach ($pageConfig['sections'] as $section) {
                $this->ensureTextSection(
                    $page,
                    $pageConfig['slug'].'-'.$section['slug'],
                    $section['title'],
                    $krefReplacer->replace($section['html']),
                    $order++,
                    $creatorId,
                    true
                );
            }

            if (($pageConfig['include_reference_table'] ?? false) === true) {
                $this->ensureCharacteristicReferenceTableSection(
                    $page,
                    $pageConfig['slug'].'-reference-table',
                    'Tableau de référence',
                    'all',
                    '*',
                    $order++,
                    $creatorId
                );
            }

            $this->removeOrphanEssentialSections($page, $pageConfig);
        }
    }

    /**
     * Supprime les sections Essentiel obsolètes (slug hors config courante).
     *
     * @param array{
     *   slug: string,
     *   download_catalog?: array{slug?: string, title?: string, settings?: array<string, mixed>},
     *   sections: list<array{slug: string, title: string, html: string}>,
     *   include_reference_table?: bool
     * } $pageConfig
     */
    private function removeOrphanEssentialSections(Page $page, array $pageConfig): void
    {
        if (! SeedMode::overwrite()) {
            return;
        }

        $expectedSlugs = [$pageConfig['slug'].'-intro'];
        if (isset($pageConfig['download_catalog']) && is_array($pageConfig['download_catalog'])) {
            $downloadSlug = (string) ($pageConfig['download_catalog']['slug'] ?? 'telechargements');
            $expectedSlugs[] = $pageConfig['slug'].'-'.$downloadSlug;
        }
        foreach ($pageConfig['sections'] as $section) {
            $expectedSlugs[] = $pageConfig['slug'].'-'.$section['slug'];
        }
        if (($pageConfig['include_reference_table'] ?? false) === true) {
            $expectedSlugs[] = $pageConfig['slug'].'-reference-table';
        }

        Section::query()
            ->where('page_id', $page->id)
            ->whereNotIn('slug', $expectedSlugs)
            ->each(fn (Section $section) => $section->delete());
    }

    private function seedLibrariesPages(?int $creatorId): void
    {
        $libraries = config('nav_menu.bibliotheques', []);
        if (! is_array($libraries) || $libraries === []) {
            return;
        }

        foreach ($libraries as $item) {
            if (! is_array($item)) {
                continue;
            }

            $title = (string) ($item['label'] ?? '');
            $routeName = (string) ($item['route'] ?? '');
            $entityKey = (string) ($item['entity_key'] ?? '');
            if ($title === '' || $routeName === '') {
                continue;
            }

            $slug = 'bibliotheque-'.Str::slug($entityKey !== '' ? $entityKey : $title);
            $menuOrder = (int) ($item['order'] ?? 0);
            $menuItemCssClasses = is_string($item['menu_item_css_classes'] ?? null)
                ? $item['menu_item_css_classes']
                : ($entityKey !== '' ? 'color-'.$entityKey.'-500 box-shadow-glass' : null);

            $pageAttrs = [
                'title' => $title,
                'slug' => $slug,
                'in_menu' => true,
                'state' => Page::STATE_PLAYABLE,
                'read_level' => User::ROLE_GUEST,
                'write_level' => User::ROLE_ADMIN,
                'menu_order' => $menuOrder,
                'menu_group' => 'Bibliothèques',
                'parent_id' => null,
                'entity_key' => $entityKey !== '' ? $entityKey : null,
                'menu_item_css_classes' => $menuItemCssClasses,
                'icon' => null,
                'created_by' => $creatorId,
            ];
            if (in_array($entityKey, ['breed', 'specialization'], true)) {
                $existing = Page::withTrashed()->where('slug', $slug)->first();
                $existingSettings = is_array($existing?->settings) ? $existing->settings : [];
                $pageAttrs['settings'] = array_merge($existingSettings, ['menu_collapsible' => true]);
            }

            $page = $this->createOrRestorePage($pageAttrs);
            // Réordonner / rattacher même sans SEED_OVERWRITE (nouvelle entrée config, etc.).
            $page->fill([
                'title' => $title,
                'in_menu' => true,
                'menu_order' => $menuOrder,
                'menu_group' => 'Bibliothèques',
                'entity_key' => $entityKey !== '' ? $entityKey : null,
                'menu_item_css_classes' => $menuItemCssClasses,
            ]);
            if ($page->isDirty()) {
                $page->save();
            }

            $introHtml = $this->libraryIntroHtml($title, $entityKey);
            $intro = $this->ensureTextSection(
                $page,
                $slug.'-intro',
                'Introduction',
                $introHtml,
                0,
                $creatorId,
                true
            );
            $this->replaceBoilerplateLibraryIntro($intro, $introHtml, $entityKey);

            $this->ensureEntityTableSection(
                $page,
                $slug.'-tableau',
                'Tableau',
                $this->libraryEntityTableType($entityKey),
                1,
                $creatorId
            );
        }
    }

    /**
     * Introduction de catalogue. Les spécialisations ont un vrai mode d'emploi ;
     * les autres bibliothèques gardent le texte d'accès au tableau.
     */
    private function libraryIntroHtml(string $title, string $entityKey): string
    {
        if ($entityKey === 'specialization') {
            $html = '<h2>Spécialisations</h2>'
                .'<p>Une spécialisation est un métier à côté de la classe. Elle ne remplace pas les sorts : elle donne un fil rouge, des compétences et des capacités, surtout hors combat.</p>'
                .'<p>La progression compte <strong>7 paliers</strong> (niveaux 1, 3, 6, 9, 12, 15 et 20). Chaque palier apporte une capacité garantie, des options et une compétence. Certaines fiches ajoutent des <strong>archétypes</strong> au niveau 1 — l’Artiste en est le modèle, l’Érudit n’en a pas.</p>'
                .'<p>Règles complètes : [[kref:page:regles-2-4-choisir-sa-specialisation|2.4.2 Choisir sa spécialisation]].</p>';

            return KrefShortcodeReplacer::forEssentialPages()->replace($html);
        }

        return '<h2>'.$title.'</h2><p>Cette page regroupe l\'accès au tableau principal de l\'entité <strong>'.$title.'</strong>.</p>';
    }

    /**
     * Remplace l’intro générique même si elle a été seedée avant les empreintes de contenu.
     */
    private function replaceBoilerplateLibraryIntro(Section $section, string $html, string $entityKey): void
    {
        if ($entityKey !== 'specialization') {
            return;
        }

        $current = SectionContentSync::currentContent($section);
        if (! str_contains($current, 'Cette page regroupe')) {
            return;
        }

        $section->data = SectionContentSync::stamp(is_array($section->data) ? $section->data : [], $html);
        $section->params = SectionContentSync::stamp(is_array($section->params) ? $section->params : [], $html);
        $section->save();
    }

    /**
     * Page documentaire « Les métiers » (Bibliothèques).
     *
     * Contrairement aux autres pages du groupe, elle ne liste pas une entité de
     * base : elle explique le système et embarque le tableau vivant des runes.
     */
    private function seedJobsPage(?int $creatorId): void
    {
        $path = database_path('seeders/data/jobs-page.php');
        if (! is_file($path)) {
            return;
        }

        $config = require $path;
        if (! is_array($config) || ! isset($config['slug'], $config['sections'])) {
            return;
        }

        $page = $this->createOrRestorePage([
            'title' => (string) $config['title'],
            'slug' => (string) $config['slug'],
            'in_menu' => true,
            'state' => Page::STATE_PLAYABLE,
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_ADMIN,
            'menu_order' => (int) $config['menu_order'],
            'menu_group' => 'Bibliothèques',
            'parent_id' => null,
            'entity_key' => (string) ($config['entity_key'] ?? 'job'),
            'icon' => $config['icon'] ?? null,
            'menu_item_css_classes' => 'color-'.(string) ($config['entity_key'] ?? 'job').'-500 box-shadow-glass',
            'created_by' => $creatorId,
        ]);
        $page->fill([
            'title' => (string) $config['title'],
            'in_menu' => true,
            'menu_order' => (int) $config['menu_order'],
            'menu_group' => 'Bibliothèques',
            'entity_key' => (string) ($config['entity_key'] ?? 'job'),
            'icon' => $config['icon'] ?? null,
            'menu_item_css_classes' => 'color-'.(string) ($config['entity_key'] ?? 'job').'-500 box-shadow-glass',
        ]);
        if ($page->isDirty()) {
            $page->save();
        }

        $krefReplacer = KrefShortcodeReplacer::forEssentialPages();
        $expectedSlugs = [];
        $order = 0;

        foreach ($config['sections'] as $section) {
            $slug = (string) $config['slug'].'-'.$section['slug'];
            $expectedSlugs[] = $slug;

            if (($section['template'] ?? 'text') === SectionType::FORGEMAGIE_RUNE_TABLE->value) {
                $this->ensureForgemagieRuneTableSection(
                    $page,
                    $slug,
                    (string) $section['title'],
                    is_array($section['settings'] ?? null) ? $section['settings'] : [],
                    $order++,
                    $creatorId
                );

                continue;
            }

            $this->ensureTextSection(
                $page,
                $slug,
                (string) $section['title'],
                $krefReplacer->replace((string) $section['html']),
                $order++,
                $creatorId,
                true
            );
        }

        if (SeedMode::overwrite()) {
            Section::query()
                ->where('page_id', $page->id)
                ->whereNotIn('slug', $expectedSlugs)
                ->each(fn (Section $section) => $section->delete());
        }
    }

    /**
     * Page « Ressources » (sous « Ressources et équilibrage ») : livre compilé, fiches, logo.
     */
    private function seedResourcesPage(?int $creatorId): void
    {
        $path = database_path('seeders/data/ressources-page.php');
        if (! is_file($path)) {
            return;
        }

        $config = require $path;
        if (! is_array($config) || ! isset($config['slug'], $config['sections'])) {
            return;
        }

        $parentSlug = (string) ($config['parent_slug'] ?? '');
        $parent = $parentSlug !== ''
            ? Page::query()->where('slug', $parentSlug)->first()
            : null;

        if ($parentSlug !== '' && $parent === null && $this->command) {
            $this->command->warn(
                "Page parente « {$parentSlug} » introuvable : « {$config['slug']} » reste à la racine du menu Règles."
            );
        }

        $page = $this->createOrRestorePage([
            'title' => (string) $config['title'],
            'slug' => (string) $config['slug'],
            'in_menu' => true,
            'state' => Page::STATE_PLAYABLE,
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_ADMIN,
            'menu_order' => $parent !== null
                ? (int) $config['menu_order']
                : (int) ($config['fallback_menu_order'] ?? $config['menu_order']),
            'menu_group' => 'Règles',
            'parent_id' => $parent?->id,
            'icon' => $config['icon'] ?? null,
            'created_by' => $creatorId,
        ]);

        $krefReplacer = KrefShortcodeReplacer::forEssentialPages();
        $expectedSlugs = [];
        $order = 0;

        foreach ($config['sections'] as $section) {
            $slug = (string) $config['slug'].'-'.$section['slug'];
            $expectedSlugs[] = $slug;

            if (($section['template'] ?? 'text') === SectionType::DOWNLOAD_CATALOG->value) {
                $this->ensureDownloadCatalogSection(
                    $page,
                    $slug,
                    (string) $section['title'],
                    is_array($section['settings'] ?? null) ? $section['settings'] : [],
                    $order++,
                    $creatorId
                );

                continue;
            }

            $this->ensureTextSection(
                $page,
                $slug,
                (string) $section['title'],
                $krefReplacer->replace((string) $section['html']),
                $order++,
                $creatorId,
                true
            );
        }

        if (SeedMode::overwrite()) {
            Section::query()
                ->where('page_id', $page->id)
                ->whereNotIn('slug', $expectedSlugs)
                ->each(fn (Section $section) => $section->delete());
        }
    }

    /**
     * Page « Ressources MJ » : PDF d’atelier, menu Pour les MJ.
     */
    private function seedMjResourcesPage(?int $creatorId): void
    {
        $path = database_path('seeders/data/ressources-mj-page.php');
        if (! is_file($path)) {
            return;
        }

        $config = require $path;
        if (! is_array($config) || ! isset($config['slug'], $config['sections'])) {
            return;
        }

        $page = $this->createOrRestorePage([
            'title' => (string) $config['title'],
            'slug' => (string) $config['slug'],
            'in_menu' => true,
            'state' => Page::STATE_PLAYABLE,
            'read_level' => User::ROLE_GAME_MASTER,
            'write_level' => User::ROLE_ADMIN,
            'menu_order' => (int) ($config['menu_order'] ?? 860),
            'menu_group' => 'Pour les MJ',
            'parent_id' => null,
            'icon' => $config['icon'] ?? null,
            'created_by' => $creatorId,
        ]);

        $krefReplacer = KrefShortcodeReplacer::forEssentialPages();
        $expectedSlugs = [];
        $order = 0;

        foreach ($config['sections'] as $section) {
            $slug = (string) $config['slug'].'-'.$section['slug'];
            $expectedSlugs[] = $slug;

            if (($section['template'] ?? 'text') === SectionType::DOWNLOAD_CATALOG->value) {
                $this->ensureDownloadCatalogSection(
                    $page,
                    $slug,
                    (string) $section['title'],
                    is_array($section['settings'] ?? null) ? $section['settings'] : [],
                    $order++,
                    $creatorId,
                    User::ROLE_GAME_MASTER
                );

                continue;
            }

            $this->ensureTextSection(
                $page,
                $slug,
                (string) $section['title'],
                $krefReplacer->replace((string) $section['html']),
                $order++,
                $creatorId,
                true
            );
        }

        if (SeedMode::overwrite()) {
            Section::query()
                ->where('page_id', $page->id)
                ->whereNotIn('slug', $expectedSlugs)
                ->each(fn (Section $section) => $section->delete());
        }
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function ensureDownloadCatalogSection(
        Page $page,
        string $slug,
        string $title,
        array $settings,
        int $order,
        ?int $creatorId,
        int $readLevel = User::ROLE_GUEST
    ): Section {
        $settings = array_merge(
            config('section_templates.download_catalog.settings', []),
            $settings
        );

        return $this->ensureSection($page, $slug, [
            'title' => $title,
            'order' => $order,
            'template' => SectionType::DOWNLOAD_CATALOG->value,
            'type' => SectionType::DOWNLOAD_CATALOG->value,
            'settings' => $settings,
            'data' => [],
            'params' => $settings,
            'state' => Section::STATE_PLAYABLE,
            'read_level' => $readLevel,
            'write_level' => User::ROLE_ADMIN,
            'created_by' => $creatorId,
        ]);
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function ensureForgemagieRuneTableSection(
        Page $page,
        string $slug,
        string $title,
        array $settings,
        int $order,
        ?int $creatorId
    ): Section {
        $settings = array_merge(
            config('section_templates.forgemagie_rune_table.settings', []),
            $settings
        );

        return $this->ensureSection($page, $slug, [
            'title' => $title,
            'order' => $order,
            'template' => SectionType::FORGEMAGIE_RUNE_TABLE->value,
            'type' => SectionType::FORGEMAGIE_RUNE_TABLE->value,
            'settings' => $settings,
            'data' => [],
            'params' => $settings,
            'state' => Section::STATE_PLAYABLE,
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_ADMIN,
            'created_by' => $creatorId,
        ]);
    }

    private function libraryEntityTableType(string $entityKey): string
    {
        return match ($entityKey) {
            'breed' => 'breeds',
            'specialization' => 'specializations',
            'spell' => 'spells',
            'capability' => 'capabilities',
            'aptitude' => 'aptitudes',
            'monster' => 'monsters',
            'npc' => 'npcs',
            'item' => 'items',
            'panoply' => 'panoplies',
            'consumable' => 'consumables',
            'resource' => 'resources',
            'condition' => 'conditions',
            'creature-trait' => 'creature-traits',
            'language' => 'languages',
            default => 'spells',
        };
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function ensureSection(Page $page, string $slug, array $attributes): Section
    {
        $section = Section::withTrashed()
            ->where('page_id', $page->id)
            ->where('slug', $slug)
            ->first();

        $attributes = array_merge(['page_id' => $page->id, 'slug' => $slug], $attributes);

        $content = $attributes['data']['content'] ?? null;
        if (is_string($content)) {
            $attributes['data'] = SectionContentSync::stamp($attributes['data'], $content);
            $attributes['params'] = SectionContentSync::stamp(
                is_array($attributes['params'] ?? null) ? $attributes['params'] : [],
                $content,
            );
        }

        if ($section) {
            if (! SeedMode::overwrite()) {
                return is_string($content) ? $this->syncSectionContent($section, $content) : $section;
            }
            if ($section->trashed()) {
                $section->restore();
            }
            $section->fill($attributes);
            $section->save();

            return $section;
        }

        return Section::create($attributes);
    }

    /**
     * Hors --overwrite : le contenu suit le fichier tant que la section n’a pas été éditée dans le CMS.
     */
    private function syncSectionContent(Section $section, string $content): Section
    {
        $plan = SectionContentSync::plan($section, $content);
        if ($plan === SectionContentSync::CONFLICT) {
            $this->command?->warn("  Section « {$section->slug} » modifiée dans le CMS : contenu conservé (project:seed --overwrite pour imposer le fichier).");

            return $section;
        }

        $data = is_array($section->data) ? $section->data : [];
        if ($plan === SectionContentSync::SAME && ($data[SectionContentSync::HASH_KEY] ?? null) === SectionContentSync::hash($content)) {
            return $section;
        }

        $section->data = SectionContentSync::stamp($data, $content);
        $section->params = SectionContentSync::stamp(is_array($section->params) ? $section->params : [], $content);
        $section->save();

        return $section;
    }

    private function ensureEntityTableSection(
        Page $page,
        string $slug,
        string $title,
        string $entity,
        int $order,
        ?int $creatorId
    ): Section {
        $payload = [
            'entity' => $entity,
            'filters' => [],
            'limit' => 50,
            'columns' => [],
        ];
        $section = Section::withTrashed()
            ->where('page_id', $page->id)
            ->where('slug', $slug)
            ->first();

        if (! $section) {
            $section = Section::withTrashed()
                ->where('page_id', $page->id)
                ->where('template', SectionType::ENTITY_TABLE->value)
                ->where('order', $order)
                ->first();
        }

        $attributes = [
            'page_id' => $page->id,
            'title' => $title,
            'slug' => $slug,
            'order' => $order,
            'template' => SectionType::ENTITY_TABLE->value,
            'type' => SectionType::ENTITY_TABLE->value,
            'settings' => $payload,
            'data' => $payload,
            'params' => $payload,
            'state' => Section::STATE_PLAYABLE,
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_ADMIN,
            'created_by' => $creatorId,
        ];

        if ($section) {
            if (! SeedMode::overwrite()) {
                return $section;
            }
            if ($section->trashed()) {
                $section->restore();
            }
            $section->fill($attributes);
            $section->save();

            return $section;
        }

        return Section::create($attributes);
    }

    private function resolveDefaultCreatorId(): ?int
    {
        $systemUser = User::query()->where('email', User::SYSTEM_USER_EMAIL)->first();
        if ($systemUser) {
            return (int) $systemUser->id;
        }

        $superAdmin = User::query()->where('role', User::ROLE_SUPER_ADMIN)->orderBy('id')->first();
        if ($superAdmin) {
            return (int) $superAdmin->id;
        }

        $firstUser = User::query()->orderBy('id', 'asc')->first();

        return $firstUser ? (int) $firstUser->id : null;
    }
}
