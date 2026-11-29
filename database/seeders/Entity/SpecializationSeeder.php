<?php

namespace Database\Seeders\Entity;

use App\Console\Concerns\WritesArtisanCommandOutput;
use App\Models\Entity\Aptitude;
use App\Models\Entity\Capability;
use App\Models\Entity\Specialization;
use App\Models\Page;
use App\Models\Section;
use App\Models\User;
use App\Services\Entity\LegacyEntitySectionImportService;
use App\Services\Entity\LegacySpecializationRealignService;
use App\Services\Seeder\Capability\CapabilityDegreesSeedApplier;
use App\Support\SpecializationImagePaths;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/**
 * Importe les 11 spécialisations depuis les fiches rédigées
 * ({@code database/seeders/data/playable-specializations/{slug}.php}),
 * avec repli HTML legacy si un fichier PHP manque.
 *
 * Fichiers legacy : {@code database/seeders/data/legacy-specializations/{slug}.html}
 * (ignorés par Git, à placer en local).
 * Brouillons optionnels : {@code database/seeders/data/draft-specializations.php}.
 */
class SpecializationSeeder extends Seeder
{
    use WritesArtisanCommandOutput;

    public function run(): void
    {
        $importer = app(LegacyEntitySectionImportService::class);

        $playables = [
            ['erudit', 'Érudit', 'erudit', 'import-specialization-erudit', 'Import legacy — Spécialisation Érudit', 'import-erudit', 'Spécialisation centrée sur le savoir, la magie et l’analyse.'],
            ['milicien', 'Milicien·ne', 'milicien_ne', 'import-specialization-milicien-ne', 'Import legacy — Spécialisation Milicien·ne', 'import-milicien-ne', 'Spécialisation axée sur l’ordre, la protection et le combat structuré.'],
            ['voleur', 'Voleur·euse', 'voleur_euse', 'import-specialization-voleur-euse', 'Import legacy — Spécialisation Voleur·euse', 'import-voleur-euse', 'Spécialisation tournée vers la discrétion, la ruse et la finesse.'],
            ['devot', 'Dévot', 'devot', 'import-specialization-devot', 'Import legacy — Spécialisation Dévot', 'import-devot', 'Spécialisation liée à la foi, au soutien et aux pouvoirs sacrés.'],
            ['artiste', 'Artiste', 'artiste', 'import-specialization-artiste', 'Import legacy — Spécialisation Artiste', 'import-artiste', 'Spécialisation axée sur la performance, le spectacle et la créativité.'],
            ['explorateur', 'Explorateur·rice', 'explorateur_rice', 'import-specialization-explorateur-rice', 'Import legacy — Spécialisation Explorateur·rice', 'import-explorateur-rice', 'Spécialisation orientée découverte, terrain et autonomie.'],
            ['artisan', 'Artisan·e', 'artisan_e', 'import-specialization-artisan-e', 'Import legacy — Spécialisation Artisan·e', 'import-artisan-e', 'Spécialisation tournée vers la fabrication, la réparation et les métiers.'],
            ['negociant', 'Négociant·e', 'negociant_e', 'import-specialization-negociant-e', 'Import legacy — Spécialisation Négociant·e', 'import-negociant-e', 'Spécialisation axée sur le commerce, la persuasion et les réseaux.'],
            ['sylvain', 'Sylvain·e', 'sylvain_e', 'import-specialization-sylvain-e', 'Import legacy — Spécialisation Sylvain·e', 'import-sylvain-e', 'Spécialisation liée à la nature, aux animaux et aux milieux sauvages habités.'],
            ['marin', 'Marin·e', 'marin_e', 'import-specialization-marin-e', 'Import legacy — Spécialisation Marin·e', 'import-marin-e', 'Spécialisation tournée vers la mer, les navires, l’équipage et Sufokia.'],
            ['courtisan', 'Courtisan·e', 'courtisan_e', 'import-specialization-courtisan-e', 'Import legacy — Spécialisation Courtisan·e', 'import-courtisan-e', 'Spécialisation tournée vers les cours, l’étiquette et l’intrigue politique.'],
        ];

        $this->seedSharedCapabilities(app(LegacyEntitySectionImportService::class)->resolveDefaultCreatorId());

        foreach ($playables as [$slug, $name, $legacySlug, $pageSlug, $pageTitle, $sectionPrefix, $short]) {
            if ($this->seedAuthoredPlayable($importer, $slug)) {
                continue;
            }

            $this->importLegacySpecialization(
                $importer,
                legacySlug: $legacySlug,
                specializationName: $name,
                importPageSlug: $pageSlug,
                importPageTitle: $pageTitle,
                sectionSlugPrefix: $sectionPrefix,
                shortDescription: $short,
            );
        }

        $this->seedDraftSpecializations($importer);

        $code = Artisan::call('pages:sync-bibliotheque-entities');
        $this->writeArtisanCommandOutput();
        if ($code !== 0) {
            $this->command?->error('Échec de pages:sync-bibliotheque-entities après import des spécialisations.');
        }
    }

    /**
     * Pose les spécialisations encore en rédaction (absentes du HTML legacy).
     *
     * Rafraîchit les fiches restées à l’état brouillon, mais n’écrase jamais une
     * fiche sortie du brouillon (passée jouable ou retravaillée à la main).
     */
    private function seedDraftSpecializations(LegacyEntitySectionImportService $importer): void
    {
        $path = database_path('seeders/data/draft-specializations.php');
        if (! is_file($path)) {
            $this->command?->warn('Brouillons de spécialisations ignorés : fichier data/draft-specializations.php manquant.');

            return;
        }

        /** @var mixed $drafts */
        $drafts = require $path;
        if (! is_array($drafts)) {
            $this->command?->error('Brouillons de spécialisations ignorés : le fichier data ne retourne pas un tableau.');

            return;
        }

        $renderer = new DraftSpecializationContentRenderer;
        $creatorId = $importer->resolveDefaultCreatorId();
        $created = 0;
        $skipped = 0;

        foreach ($drafts as $draft) {
            if (! is_array($draft)) {
                continue;
            }

            $name = trim((string) ($draft['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $specialization = Specialization::query()->where('name', $name)->first();

            if ($specialization !== null && $specialization->state !== Specialization::STATE_DRAFT) {
                $skipped++;
                $this->command?->info("Spécialisation {$name} sortie du brouillon, mise à jour ignorée.");

                continue;
            }

            $specialization ??= new Specialization;
            $specialization->fill([
                'name' => $name,
                'short_description' => (string) ($draft['shortDescription'] ?? ''),
                'description' => (string) ($draft['description'] ?? ''),
                'state' => Specialization::STATE_DRAFT,
                'read_level' => User::ROLE_GUEST,
                'write_level' => User::ROLE_ADMIN,
                'created_by' => $creatorId,
            ])->save();

            $page = $importer->ensureImportPage(
                (string) ($draft['importPageSlug'] ?? 'import-specialization-draft'),
                (string) ($draft['importPageTitle'] ?? 'Brouillon — Spécialisation '.$name),
                $creatorId,
                Page::STATE_DRAFT,
            );

            $sync = $importer->importParsedSections(
                $specialization,
                $page,
                (string) ($draft['sectionSlugPrefix'] ?? 'draft-specialization'),
                $renderer->sections($draft),
                $creatorId,
                null,
                Section::STATE_DRAFT,
            );

            $this->pruneImportPage($page, $sync);

            $created++;
        }

        $this->command?->info(sprintf(
            'Brouillons de spécialisations : %d écrite(s), %d hors brouillon ignorée(s).',
            $created,
            $skipped,
        ));
    }

    /**
     * Pose une fiche jouable rédigée (gabarit 2.4.2.6), prioritaire sur le HTML legacy.
     *
     * Toujours rafraîchie : le fichier PHP est la source de vérité de la fiche modèle.
     */
    private function seedAuthoredPlayable(LegacyEntitySectionImportService $importer, string $slug): bool
    {
        $path = database_path('seeders/data/playable-specializations/'.$slug.'.php');
        if (! is_file($path)) {
            return false;
        }

        /** @var mixed $spec */
        $spec = require $path;
        if (! is_array($spec)) {
            $this->command?->error("Fiche jouable {$slug} ignorée : le fichier ne retourne pas un tableau.");

            return false;
        }

        $name = trim((string) ($spec['name'] ?? ''));
        if ($name === '') {
            $this->command?->error("Fiche jouable {$slug} ignorée : nom manquant.");

            return false;
        }

        $creatorId = $importer->resolveDefaultCreatorId();
        $specialization = Specialization::query()->where('name', $name)->first() ?? new Specialization;
        $specialization->fill([
            'name' => $name,
            'short_description' => (string) ($spec['shortDescription'] ?? ''),
            'description' => (string) ($spec['description'] ?? ''),
            'state' => Specialization::STATE_PLAYABLE,
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_ADMIN,
            'created_by' => $creatorId,
        ])->save();
        $this->assignLocalImage($specialization);

        $page = $importer->ensureImportPage(
            (string) ($spec['importPageSlug'] ?? 'import-specialization-'.$slug),
            (string) ($spec['importPageTitle'] ?? 'Spécialisation '.$name),
            $creatorId,
            Page::STATE_PLAYABLE,
        );
        $page->fill([
            'title' => (string) ($spec['importPageTitle'] ?? 'Spécialisation '.$name),
            'state' => Page::STATE_PLAYABLE,
        ])->save();

        $this->upsertAuthoredCapabilities($spec, $creatorId);
        $this->upsertAuthoredAptitudes($spec, $creatorId);

        $renderer = new DraftSpecializationContentRenderer;
        $specializationCapabilitySync = [];
        $specializationAptitudeSync = [];
        $sync = $importer->importParsedSections(
            $specialization,
            $page,
            (string) ($spec['sectionSlugPrefix'] ?? 'import-'.$slug),
            $renderer->sections($spec),
            $creatorId,
            function (array $capabilityNames, int $palier) use (&$specializationCapabilitySync): void {
                foreach ($capabilityNames as $capabilityName) {
                    $capabilityName = trim((string) $capabilityName);
                    if ($capabilityName === '') {
                        continue;
                    }

                    $capability = Capability::query()->where('name', $capabilityName)->first();
                    if (! $capability) {
                        continue;
                    }

                    // Une même fiche peut être proposée à plusieurs paliers : on garde le premier (minimum).
                    $existing = $specializationCapabilitySync[$capability->id]['level'] ?? null;
                    if ($existing === null || $palier < (int) $existing) {
                        $specializationCapabilitySync[$capability->id] = ['level' => $palier];
                    }
                }
            },
            Section::STATE_PLAYABLE,
            function (array $aptitudeNames, int $palier) use (&$specializationAptitudeSync): void {
                foreach ($aptitudeNames as $aptitudeName) {
                    $aptitudeName = trim((string) $aptitudeName);
                    if ($aptitudeName === '') {
                        continue;
                    }

                    $aptitude = Aptitude::query()->where('name', $aptitudeName)->first();
                    if (! $aptitude) {
                        continue;
                    }

                    $specializationAptitudeSync[$aptitude->id] = ['level' => $palier];
                }
            },
        );

        $this->pruneImportPage($page, $sync);

        if ($specializationCapabilitySync !== []) {
            $specialization->capabilities()->sync($specializationCapabilitySync);
        }
        if ($specializationAptitudeSync !== []) {
            $specialization->aptitudes()->sync($specializationAptitudeSync);
        }

        $this->command?->info("Fiche jouable {$name} écrite depuis playable-specializations/{$slug}.php.");

        return true;
    }

    private function importLegacySpecialization(
        LegacyEntitySectionImportService $importer,
        string $legacySlug,
        string $specializationName,
        string $importPageSlug,
        string $importPageTitle,
        string $sectionSlugPrefix,
        string $shortDescription,
    ): void {
        $legacyHtml = $importer->loadLegacyPageHtml(
            LegacyEntitySectionImportService::DATA_SUBDIR_SPECIALIZATIONS,
            $legacySlug,
        );
        if ($legacyHtml === null) {
            $this->command?->warn("Import spécialisation {$specializationName} ignoré : fichier manquant ou vide (slug: {$legacySlug}).");

            return;
        }

        $creatorId = $importer->resolveDefaultCreatorId();

        $specialization = Specialization::query()->firstOrCreate(
            ['name' => $specializationName],
            [
                'short_description' => $shortDescription,
                'description' => '',
                'state' => Specialization::STATE_PLAYABLE,
                'read_level' => User::ROLE_GUEST,
                'write_level' => User::ROLE_ADMIN,
                'created_by' => $creatorId,
            ]
        );
        $this->assignLocalImage($specialization);

        $page = $importer->ensureImportPage($importPageSlug, $importPageTitle, $creatorId);
        $parsedSections = app(LegacySpecializationRealignService::class)->realign(
            $importer->parseLegacySections($legacyHtml),
            $this->realignmentPlan($legacySlug),
        );
        $specializationCapabilitySync = [];

        $sync = $importer->importParsedSections(
            $specialization,
            $page,
            $sectionSlugPrefix,
            $parsedSections,
            $creatorId,
            function (array $capabilityNames, int $palier) use (&$specializationCapabilitySync): void {
                foreach ($capabilityNames as $capabilityName) {
                    $capabilityName = trim((string) $capabilityName);
                    if ($capabilityName === '') {
                        continue;
                    }

                    $capability = Capability::query()->where('name', $capabilityName)->first();
                    if (! $capability) {
                        continue;
                    }

                    $existing = $specializationCapabilitySync[$capability->id]['level'] ?? null;
                    if ($existing === null || $palier < (int) $existing) {
                        $specializationCapabilitySync[$capability->id] = ['level' => $palier];
                    }
                }
            },
        );

        $this->pruneImportPage($page, $sync);

        if ($specializationCapabilitySync !== []) {
            $specialization->capabilities()->sync($specializationCapabilitySync);
        }
    }

    /**
     * Pose l’icône locale si la fiche n’a pas d’image choisie à la main.
     */
    private function assignLocalImage(Specialization $specialization): void
    {
        if (SpecializationImagePaths::assignIfMissing($specialization)) {
            $specialization->save();
        }
    }

    /**
     * Supprime les sections de l’ancienne grille de paliers restées sur la page
     * d’import après un redécoupage.
     *
     * @param  array<int, array{level: int}>  $sync
     */
    private function pruneImportPage(Page $page, array $sync): void
    {
        if ($sync === []) {
            return;
        }

        Section::query()
            ->where('page_id', $page->id)
            ->whereNotIn('id', array_keys($sync))
            ->delete();
    }

    /**
     * Crée ou met à jour les capacités / aptitudes d’une fiche rédigée
     * pour que les kref `[[kref:entity:capabilities:…]]` se résolvent à l’import.
     *
     * @param  array<string, mixed>  $spec
     */
    private function upsertAuthoredCapabilities(array $spec, ?int $creatorId): void
    {
        $levels = $spec['levels'] ?? [];
        if (! is_array($levels)) {
            return;
        }

        foreach ($levels as $level => $levelData) {
            if (! is_array($levelData)) {
                continue;
            }

            $palier = (int) $level;
            foreach ($levelData['capacities'] ?? [] as $entry) {
                if (! is_array($entry)) {
                    continue;
                }
                $this->upsertSpecializationCapability($entry, false, $palier, $creatorId);
                foreach ($entry['archetype_variants'] ?? [] as $variant) {
                    if (is_array($variant)) {
                        $this->upsertSpecializationCapability($variant, false, $palier, $creatorId);
                    }
                }
            }
        }
    }

    /**
     * Crée ou met à jour les aptitudes d’une fiche rédigée
     * pour que les kref `[[kref:entity:aptitudes:…]]` se résolvent à l’import.
     *
     * @param  array<string, mixed>  $spec
     */
    private function upsertAuthoredAptitudes(array $spec, ?int $creatorId): void
    {
        $levels = $spec['levels'] ?? [];
        if (! is_array($levels)) {
            return;
        }

        foreach ($levels as $level => $levelData) {
            if (! is_array($levelData)) {
                continue;
            }

            foreach ($levelData['aptitudes'] ?? [] as $entry) {
                if (is_array($entry)) {
                    $this->upsertSpecializationAptitude($entry, $creatorId);
                }
            }
        }
    }

    /**
     * Capacités partagées entre plusieurs spécialisations (catalogue + fiches écrites).
     * Ne doit pas écraser un effet déjà en base quand on ne fait que lier.
     */
    private function seedSharedCapabilities(?int $creatorId): void
    {
        $path = database_path('seeders/data/playable-specializations/_shared-capabilities.php');
        if (! is_file($path)) {
            return;
        }

        /** @var mixed $shared */
        $shared = require $path;
        if (! is_array($shared)) {
            return;
        }

        foreach ($shared['authored'] ?? [] as $entry) {
            if (is_array($entry)) {
                $this->upsertSpecializationCapability($entry, false, (int) ($entry['level'] ?? 3), $creatorId);
            }
        }

        foreach ($shared['catalog_rewrites'] ?? [] as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $name = trim((string) ($entry['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $capability = Capability::query()->where('name', $name)->first();
            if (! $capability) {
                $this->command?->warn("Réécriture catalogue ignorée : capacité « {$name} » absente.");

                continue;
            }
            $fill = [];
            foreach (['effect', 'description', 'pa', 'casting_time', 'duration', 'time_before_use_again', 'po', 'state'] as $field) {
                if (array_key_exists($field, $entry)) {
                    $fill[$field] = $entry[$field];
                }
            }
            if (array_key_exists('ritual_available', $entry)) {
                $fill['ritual_available'] = (bool) $entry['ritual_available'];
            }
            if (array_key_exists('is_magic', $entry)) {
                $fill['is_magic'] = (bool) $entry['is_magic'];
            }
            if (array_key_exists('level', $entry)) {
                $fill['level'] = (string) $entry['level'];
            }
            if ($fill !== []) {
                $capability->fill($fill)->save();
            }
            if (is_array($entry['degrees'] ?? null)) {
                app(CapabilityDegreesSeedApplier::class)->apply(
                    $capability,
                    $entry['degrees'],
                    filter_var((string) env('SEED_OVERWRITE', 'false'), FILTER_VALIDATE_BOOLEAN),
                );
            }
        }

        $this->seedCatalogDegrees();
    }

    /**
     * Paliers des capacités du catalogue proposées par les fiches (`_catalog-degrees*.php` : nom => paliers).
     */
    private function seedCatalogDegrees(): void
    {
        $overwrite = filter_var((string) env('SEED_OVERWRITE', 'false'), FILTER_VALIDATE_BOOLEAN);
        $files = glob(database_path('seeders/data/playable-specializations/_catalog-degrees*.php')) ?: [];
        sort($files);
        foreach ($files as $file) {
            /** @var mixed $byName */
            $byName = require $file;
            if (! is_array($byName)) {
                continue;
            }
            foreach ($byName as $name => $degrees) {
                if (! is_array($degrees)) {
                    continue;
                }
                $capability = Capability::query()->where('name', (string) $name)->first();
                if (! $capability) {
                    $this->command?->warn("Paliers ignorés : capacité « {$name} » absente.");

                    continue;
                }
                app(CapabilityDegreesSeedApplier::class)->apply($capability, $degrees, $overwrite);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $entry
     */
    private function upsertSpecializationCapability(array $entry, bool $isPassive, int $palier, ?int $creatorId): void
    {
        $name = trim((string) ($entry['name'] ?? ''));
        if ($name === '') {
            return;
        }

        $capability = Capability::query()->where('name', $name)->first();
        $linkOnly = (bool) ($entry['link'] ?? false);

        // Lien catalogue : on attache le nom sans réécrire l’effet existant.
        if ($linkOnly) {
            if (! $capability) {
                $this->command?->warn("Lien capacité « {$name} » : fiche absente du catalogue, entrée ignorée.");
            }

            return;
        }

        $capability ??= new Capability;
        $wasNew = ! $capability->exists;
        $type = trim((string) ($entry['type'] ?? ''));
        if (in_array($type, ['emplacement libre', '2ᵉ capacité'], true)) {
            $type = 'choix';
        }

        $fill = [
            'name' => $name,
            'description' => $type !== ''
                ? $type
                : ($isPassive ? 'Aptitude de spécialisation' : 'Capacité de spécialisation'),
            'effect' => trim((string) ($entry['effect'] ?? '')),
            'level' => (string) max(1, (int) ($entry['level'] ?? $palier)),
            'pa' => $isPassive ? '0' : (string) ($entry['pa'] ?? '0'),
            'po' => (string) ($entry['po'] ?? '0'),
            'po_editable' => (bool) ($entry['po_editable'] ?? false),
            'time_before_use_again' => (string) ($entry['time_before_use_again'] ?? '0'),
            'casting_time' => (string) ($entry['casting_time'] ?? '0'),
            'duration' => $isPassive ? 'permanent' : (string) ($entry['duration'] ?? '0'),
            'element' => (int) ($entry['element'] ?? 0),
            'is_magic' => (bool) ($entry['is_magic'] ?? true),
            'ritual_available' => (bool) ($entry['ritual_available'] ?? false),
            'is_passive' => $isPassive,
        ];
        $capability->fill($fill);
        if ($wasNew) {
            $capability->state = Capability::STATE_PLAYABLE;
            $capability->read_level = User::ROLE_GUEST;
            $capability->write_level = User::ROLE_ADMIN;
            $capability->created_by = $creatorId;
        }
        $capability->save();

        $overwrite = filter_var((string) env('SEED_OVERWRITE', 'false'), FILTER_VALIDATE_BOOLEAN);
        $degrees = $entry['degrees'] ?? null;
        if (is_array($degrees)) {
            app(CapabilityDegreesSeedApplier::class)->apply(
                $capability,
                $degrees,
                $overwrite || $wasNew,
            );
        }
    }

    /**
     * @param  array<string, mixed>  $entry
     */
    private function upsertSpecializationAptitude(array $entry, ?int $creatorId): void
    {
        $name = trim((string) ($entry['name'] ?? ''));
        if ($name === '') {
            return;
        }

        $aptitude = Aptitude::query()->where('name', $name)->first() ?? new Aptitude;
        $wasNew = ! $aptitude->exists;

        $aptitude->fill([
            'name' => $name,
            'description' => trim((string) ($entry['description'] ?? 'Aptitude de spécialisation')) ?: 'Aptitude de spécialisation',
            'effect' => trim((string) ($entry['effect'] ?? '')),
            'reuse' => trim((string) ($entry['reuse'] ?? $entry['reuse_type'] ?? 'Illimitée')) ?: 'Illimitée',
            'duration' => trim((string) ($entry['duration'] ?? $entry['duration_note'] ?? $entry['duration_type'] ?? 'Permanente')) ?: 'Permanente',
            'range' => trim((string) ($entry['range'] ?? $entry['range_note'] ?? $entry['range_type'] ?? 'Soi')) ?: 'Soi',
        ]);
        if ($wasNew) {
            $aptitude->state = Aptitude::STATE_PLAYABLE;
            $aptitude->read_level = User::ROLE_GUEST;
            $aptitude->write_level = User::ROLE_ADMIN;
            $aptitude->created_by = $creatorId;
        }
        $aptitude->save();
    }

    /**
     * Charge le plan de réalignement (quels bonus nommés deviennent des aptitudes).
     *
     * @return array{aptitudes?: array<string, int>, authored?: array<int, array{name: string, html: string}>}
     */
    private function realignmentPlan(string $legacySlug): array
    {
        static $plans = null;

        if ($plans === null) {
            $path = database_path('seeders/data/legacy-specialization-realignment.php');
            /** @var mixed $loaded */
            $loaded = is_file($path) ? require $path : [];
            $plans = is_array($loaded) ? $loaded : [];
        }

        $plan = $plans[$legacySlug] ?? [];

        return is_array($plan) ? $plan : [];
    }
}
