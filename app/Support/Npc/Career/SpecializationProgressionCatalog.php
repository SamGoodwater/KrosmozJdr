<?php

declare(strict_types=1);

namespace App\Support\Npc\Career;

use App\Models\Entity\Specialization;

/**
 * Lit les fiches jouables et en tire les menus d’un palier (styles, quotas, listes).
 *
 * Chaque palier porte un bloc `offers` à côté du texte joueur. Si le bloc manque,
 * les listes sont encore lues dans les phrases de maîtrise.
 *
 * @example $catalog->forSpecialization($npc->specialization)
 */
final class SpecializationProgressionCatalog
{
    /** @var array<string, array<string, mixed>>|null */
    private static ?array $byName = null;

    /**
     * @return array<string, mixed>|null
     */
    public function forSpecialization(?Specialization $specialization): ?array
    {
        if ($specialization === null) {
            return null;
        }

        $sheet = self::sheetsByName()[$specialization->name] ?? null;
        if ($sheet === null) {
            return null;
        }

        $capabilities = $specialization->relationLoaded('capabilities')
            ? $specialization->capabilities
            : $specialization->capabilities()->get();
        $aptitudes = $specialization->relationLoaded('aptitudes')
            ? $specialization->aptitudes
            : $specialization->aptitudes()->get();

        $capabilityIds = [];
        foreach ($capabilities as $capability) {
            $capabilityIds[mb_strtolower(trim((string) $capability->name))] = (int) $capability->id;
        }
        $aptitudeIds = [];
        foreach ($aptitudes as $aptitude) {
            $aptitudeIds[mb_strtolower(trim((string) $aptitude->name))] = (int) $aptitude->id;
        }

        $styles = [];
        foreach (is_array($sheet['styles'] ?? null) ? $sheet['styles'] : [] as $slug => $style) {
            if (! is_string($slug) || ! is_array($style)) {
                continue;
            }
            $styles[] = [
                'slug' => $slug,
                'name' => (string) ($style['name'] ?? $slug),
                'save' => self::saveColumn((string) ($style['save'] ?? '')),
                'save_label' => trim((string) ($style['save'] ?? '')),
            ];
        }

        $levels = [];
        foreach (NpcCareerRules::SPEC_LEVELS as $level) {
            $source = $sheet['levels'][$level] ?? null;
            if (! is_array($source)) {
                continue;
            }
            $levels[$level] = $this->levelOffer($level, $source, $sheet, $capabilityIds, $aptitudeIds);
        }

        return [
            'name' => (string) ($sheet['name'] ?? $specialization->name),
            'styles' => $styles,
            'levels' => $levels,
        ];
    }

    /**
     * Bloc `offers` d’un palier, dérivé du texte si le fichier ne l’a pas encore.
     *
     * @param  array<string, mixed>  $source
     * @param  array<string, mixed>  $sheet
     * @return array<string, mixed>
     */
    public function offersFromSource(int $level, array $source, array $sheet, bool $preferStored = true): array
    {
        if ($preferStored && is_array($source['offers'] ?? null) && $source['offers'] !== []) {
            return self::normalizeOffers($source['offers']);
        }

        return self::deriveOffers($level, $source, $sheet);
    }

    /**
     * Vide le cache des fiches (après réécriture des fichiers en test / script).
     */
    public static function forgetSheets(): void
    {
        self::$byName = null;
    }

    /**
     * @param  array<string, mixed>  $source
     * @param  array<string, mixed>  $sheet
     * @param  array<string, int>  $capabilityIds
     * @param  array<string, int>  $aptitudeIds
     * @return array<string, mixed>
     */
    private function levelOffer(int $level, array $source, array $sheet, array $capabilityIds, array $aptitudeIds): array
    {
        $offers = $this->offersFromSource($level, $source, $sheet);
        $masteries = is_array($source['masteries'] ?? null) ? $source['masteries'] : [];
        $skillText = (string) ($masteries['Compétences'] ?? '');
        $saveText = (string) ($masteries['Jets de sauvegarde'] ?? '');

        $styleSkills = is_array($offers['style_skills'] ?? null) ? $offers['style_skills'] : [];
        $styleSaves = is_array($offers['style_saves'] ?? null) ? $offers['style_saves'] : [];
        foreach (is_array($source['style_masteries'] ?? null) ? $source['style_masteries'] : [] as $slug => $block) {
            if (! is_string($slug) || ! is_array($block)) {
                continue;
            }
            if (! isset($styleSkills[$slug])) {
                $styleSkills[$slug] = self::skillColumns((string) ($block['Compétences'] ?? ''));
            }
            if (! isset($styleSaves[$slug])) {
                $save = self::saveColumn((string) ($block['Jets de sauvegarde'] ?? ''));
                if ($save !== null) {
                    $styleSaves[$slug] = $save;
                }
            }
        }
        foreach (is_array($sheet['styles'] ?? null) ? $sheet['styles'] : [] as $slug => $style) {
            if (! is_string($slug) || ! is_array($style) || isset($styleSaves[$slug])) {
                continue;
            }
            $save = self::saveColumn((string) ($style['save'] ?? ''));
            if ($save !== null && $level === 3) {
                $styleSaves[$slug] = $save;
            }
        }

        $skills = is_array($offers['skills'] ?? null) && $offers['skills'] !== []
            ? $offers['skills']
            : self::skillColumns($skillText);
        $save = isset($offers['save']) && is_string($offers['save']) && $offers['save'] !== ''
            ? $offers['save']
            : self::saveColumn($saveText);
        $styleMasteries = is_array($source['style_masteries'] ?? null) ? $source['style_masteries'] : [];
        $languageSlots = NpcMasteryOffers::languageSlots(
            $level,
            $masteries,
            $styleMasteries,
            (bool) ($offers['languages_open'] ?? false),
        );
        $jobSlots = NpcMasteryOffers::jobSlots(
            $masteries,
            $styleMasteries,
            (bool) ($offers['jobs_open'] ?? false),
            self::stringList($offers['jobs'] ?? []),
            is_array($offers['style_jobs'] ?? null) ? $offers['style_jobs'] : [],
        );

        return [
            'points' => NpcCareerRules::specPoints($level),
            'capacity_pick' => (int) ($source['capacity_pick'] ?? 0),
            'aptitude_pick' => (int) ($source['aptitude_pick'] ?? 0),
            'skill_pick' => NpcCareerRules::fixedSkillPicks($level),
            'expertise' => in_array($level, NpcCareerRules::EXPERTISE_LEVELS, true),
            'trait_instead' => in_array($level, NpcCareerRules::TRAIT_INSTEAD_LEVELS, true),
            'save' => $save,
            'skills' => $skills,
            'style_skills' => $styleSkills,
            'style_saves' => $styleSaves,
            'languages_open' => (bool) ($offers['languages_open'] ?? false) || $languageSlots !== [],
            'tools' => self::stringList($offers['tools'] ?? []),
            'granted_tools' => self::stringList($offers['granted_tools'] ?? []),
            'instruments' => self::stringList($offers['instruments'] ?? []),
            'games' => self::stringList($offers['games'] ?? []),
            'jobs' => self::stringList($offers['jobs'] ?? []),
            'jobs_open' => (bool) ($offers['jobs_open'] ?? false) || $jobSlots !== [],
            'style_tools' => is_array($offers['style_tools'] ?? null) ? $offers['style_tools'] : [],
            'style_instruments' => is_array($offers['style_instruments'] ?? null) ? $offers['style_instruments'] : [],
            'style_games' => is_array($offers['style_games'] ?? null) ? $offers['style_games'] : [],
            'style_jobs' => is_array($offers['style_jobs'] ?? null) ? $offers['style_jobs'] : [],
            'language_slots' => $languageSlots,
            'job_slots' => $jobSlots,
            'capabilities' => self::namedOffers($source['capacities'] ?? [], $capabilityIds),
            'aptitudes' => self::namedOffers($source['aptitudes'] ?? [], $aptitudeIds),
            'prose' => isset($source['gains']) ? (string) $source['gains'] : '',
            'masteries' => is_array($source['masteries'] ?? null) ? $source['masteries'] : [],
            'style_masteries' => is_array($source['style_masteries'] ?? null) ? $source['style_masteries'] : [],
        ];
    }

    /**
     * @param  array<string, mixed>  $source
     * @param  array<string, mixed>  $sheet
     * @return array<string, mixed>
     */
    private static function deriveOffers(int $level, array $source, array $sheet): array
    {
        $masteries = is_array($source['masteries'] ?? null) ? $source['masteries'] : [];
        $blob = implode(' ', array_map(static fn (mixed $value): string => is_string($value) ? $value : '', $masteries));
        $toolsText = (string) ($masteries['Outils'] ?? $masteries['Outil'] ?? '');
        $styleSkills = [];
        $styleSaves = [];
        $styleTools = [];
        $styleInstruments = [];
        $styleGames = [];
        $styleJobs = [];
        foreach (is_array($source['style_masteries'] ?? null) ? $source['style_masteries'] : [] as $slug => $block) {
            if (! is_string($slug) || ! is_array($block)) {
                continue;
            }
            $styleSkills[$slug] = self::skillColumns((string) ($block['Compétences'] ?? ''));
            $save = self::saveColumn((string) ($block['Jets de sauvegarde'] ?? ''));
            if ($save !== null) {
                $styleSaves[$slug] = $save;
            }
            $styleTools[$slug] = self::styleHighlightLabels((string) ($block['Outil'] ?? $block['Outils'] ?? ''));
            $styleInstruments[$slug] = self::styleHighlightLabels((string) ($block['Instrument'] ?? $block['Instruments'] ?? ''));
            $styleGames[$slug] = self::styleHighlightLabels((string) ($block['Jeu'] ?? $block['Jeux'] ?? ''));
            $styleJobs[$slug] = self::styleHighlightLabels((string) ($block['Métier'] ?? $block['Métiers'] ?? ''));
        }
        foreach (is_array($sheet['styles'] ?? null) ? $sheet['styles'] : [] as $slug => $style) {
            if (! is_string($slug) || ! is_array($style) || isset($styleSaves[$slug])) {
                continue;
            }
            $save = self::saveColumn((string) ($style['save'] ?? ''));
            if ($save !== null && $level === 3) {
                $styleSaves[$slug] = $save;
            }
        }

        $jobsText = (string) ($masteries['Métiers'] ?? $masteries['Métier'] ?? '');

        return [
            'skills' => self::skillColumns((string) ($masteries['Compétences'] ?? '')),
            'save' => self::saveColumn((string) ($masteries['Jets de sauvegarde'] ?? '')),
            'style_skills' => $styleSkills,
            'style_saves' => $styleSaves,
            'languages_open' => self::languagesOpen($blob),
            'tools' => self::labelsFromText($toolsText),
            'granted_tools' => self::grantedTools($toolsText),
            'instruments' => self::labelsFromText((string) ($masteries['Instruments'] ?? $masteries['Instrument'] ?? '')),
            'games' => self::labelsFromText((string) ($masteries['Jeux'] ?? $masteries['Jeu'] ?? '')),
            'jobs' => self::labelsFromText($jobsText),
            'jobs_open' => self::jobsOpen($jobsText, $blob),
            'style_tools' => $styleTools,
            'style_instruments' => $styleInstruments,
            'style_games' => $styleGames,
            'style_jobs' => $styleJobs,
        ];
    }

    /**
     * @param  array<string, mixed>  $offers
     * @return array<string, mixed>
     */
    private static function normalizeOffers(array $offers): array
    {
        $styleSkills = [];
        foreach (is_array($offers['style_skills'] ?? null) ? $offers['style_skills'] : [] as $slug => $columns) {
            if (is_string($slug)) {
                $styleSkills[$slug] = self::stringList($columns);
            }
        }
        $styleSaves = [];
        foreach (is_array($offers['style_saves'] ?? null) ? $offers['style_saves'] : [] as $slug => $column) {
            if (is_string($slug) && is_string($column) && $column !== '') {
                $styleSaves[$slug] = $column;
            }
        }

        return [
            'skills' => self::stringList($offers['skills'] ?? []),
            'save' => isset($offers['save']) && is_string($offers['save']) ? $offers['save'] : null,
            'style_skills' => $styleSkills,
            'style_saves' => $styleSaves,
            'languages_open' => (bool) ($offers['languages_open'] ?? false),
            'tools' => self::stringList($offers['tools'] ?? []),
            'granted_tools' => self::stringList($offers['granted_tools'] ?? []),
            'instruments' => self::stringList($offers['instruments'] ?? []),
            'games' => self::stringList($offers['games'] ?? []),
            'jobs' => self::stringList($offers['jobs'] ?? []),
            'jobs_open' => (bool) ($offers['jobs_open'] ?? false),
            'style_tools' => self::styleLabelMap($offers['style_tools'] ?? []),
            'style_instruments' => self::styleLabelMap($offers['style_instruments'] ?? []),
            'style_games' => self::styleLabelMap($offers['style_games'] ?? []),
            'style_jobs' => self::styleLabelMap($offers['style_jobs'] ?? []),
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    private static function styleLabelMap(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }
        $out = [];
        foreach ($value as $slug => $labels) {
            if (is_string($slug)) {
                $out[$slug] = self::stringList($labels);
            }
        }

        return $out;
    }

    /**
     * @param  array<string, int>  $idsByName
     * @return list<array{id: int|null, name: string, style: string|null, imposed: bool}>
     */
    private static function namedOffers(mixed $entries, array $idsByName): array
    {
        if (! is_array($entries)) {
            return [];
        }
        $out = [];
        foreach ($entries as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $name = trim((string) ($entry['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $style = isset($entry['style']) && is_string($entry['style']) && $entry['style'] !== ''
                ? $entry['style']
                : null;
            $out[] = [
                'id' => $idsByName[mb_strtolower($name)] ?? null,
                'name' => $name,
                'style' => $style,
                'imposed' => ($entry['type'] ?? '') === 'garantie',
            ];
        }

        return $out;
    }

    /**
     * @return list<string>
     */
    private static function skillColumns(string $text): array
    {
        $found = [];
        foreach (NpcCareerRules::SKILL_LABELS as $label => $column) {
            if (mb_stripos($text, $label) !== false) {
                $found[] = $column;
            }
        }

        return $found;
    }

    private static function saveColumn(string $text): ?string
    {
        $text = str_replace(['’', '`'], "'", $text);
        foreach (NpcCareerRules::SAVE_BY_ABILITY as $label => $column) {
            if (mb_stripos($text, $label) !== false) {
                return $column;
            }
        }

        return null;
    }

    private static function languagesOpen(string $text): bool
    {
        $normalized = mb_strtolower($text);

        return str_contains($normalized, 'langue')
            && (str_contains($normalized, 'apprendre')
                || str_contains($normalized, 'jusqu')
                || str_contains($normalized, 'peux'));
    }

    private static function jobsOpen(string $jobsText, string $blob): bool
    {
        $normalized = mb_strtolower($jobsText !== '' ? $jobsText : $blob);
        if (str_contains($normalized, 'pas de métier')) {
            return false;
        }

        return $jobsText !== '' || str_contains($normalized, 'métier');
    }

    /**
     * @return list<string>
     */
    private static function styleHighlightLabels(string $text): array
    {
        $fromList = self::labelsFromText($text);
        if ($fromList !== []) {
            return $fromList;
        }
        if (preg_match('/en avant\s+(.+)$/iu', $text, $match)) {
            return self::splitLabels($match[1]);
        }
        if (preg_match('/:\s*(.+)$/u', $text, $match)) {
            return self::splitLabels($match[1]);
        }

        return [];
    }

    /**
     * @return list<string>
     */
    private static function grantedTools(string $text): array
    {
        if (! preg_match('/offert[^:]*:\s*([^.]+)/iu', $text, $match)) {
            return [];
        }

        return self::splitLabels($match[1]);
    }

    /**
     * @return list<string>
     */
    private static function labelsFromText(string $text): array
    {
        if ($text === '') {
            return [];
        }
        if (preg_match('/parmi\s*:\s*(.+)$/iu', $text, $match)) {
            return self::splitLabels($match[1]);
        }
        if (preg_match('/:\s*(.+)$/u', $text, $match) && ! str_contains(mb_strtolower($text), 'pas de ')) {
            return self::splitLabels($match[1]);
        }
        if (preg_match('/maîtriser\s+(.+)$/iu', $text, $match)) {
            return self::splitLabels($match[1]);
        }

        return [];
    }

    /**
     * @return list<string>
     */
    private static function splitLabels(string $text): array
    {
        $text = str_replace(['.', ';'], ',', $text);
        $text = preg_replace('/\s+ou\s+/iu', ',', $text) ?? $text;
        $text = preg_replace('/\s+et\s+/iu', ',', $text) ?? $text;
        $parts = [];
        foreach (explode(',', $text) as $part) {
            $label = trim($part);
            $label = preg_replace('/^(un|une|des|du|de la|de l[’\']|le|la|les)\s+/iu', '', $label) ?? $label;
            $label = trim($label, " \t\n\r\0\x0B()«»\"'");
            if ($label === '' || mb_strlen($label) > 80) {
                continue;
            }
            if (preg_match('/^(tu |le reste|pas de |jusqu)/iu', $label)) {
                continue;
            }
            $parts[] = $label;
        }

        return array_values(array_unique($parts));
    }

    /**
     * @return list<string>
     */
    private static function stringList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }
        $out = [];
        foreach ($value as $item) {
            $label = trim((string) $item);
            if ($label !== '') {
                $out[] = $label;
            }
        }

        return array_values(array_unique($out));
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private static function sheetsByName(): array
    {
        if (self::$byName !== null) {
            return self::$byName;
        }
        self::$byName = [];
        $files = glob(database_path('seeders/data/playable-specializations/*.php')) ?: [];
        foreach ($files as $file) {
            $base = basename($file);
            if (str_starts_with($base, '_')) {
                continue;
            }
            /** @var mixed $sheet */
            $sheet = require $file;
            if (! is_array($sheet)) {
                continue;
            }
            $name = trim((string) ($sheet['name'] ?? ''));
            if ($name !== '') {
                self::$byName[$name] = $sheet;
            }
        }

        return self::$byName;
    }
}
