<?php

declare(strict_types=1);

namespace App\Support\Npc\Career;

use App\Models\Entity\Specialization;

/**
 * Lit les fiches jouables et en tire les menus d’un palier (styles, quotas, listes).
 *
 * Les capacités et aptitudes sont déjà structurées dans le fichier. Les compétences
 * et la sauvegarde sont lues dans les phrases de la fiche, via les libellés canoniques.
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
     * @param  array<string, mixed>  $source
     * @param  array<string, mixed>  $sheet
     * @param  array<string, int>  $capabilityIds
     * @param  array<string, int>  $aptitudeIds
     * @return array<string, mixed>
     */
    private function levelOffer(int $level, array $source, array $sheet, array $capabilityIds, array $aptitudeIds): array
    {
        $masteries = is_array($source['masteries'] ?? null) ? $source['masteries'] : [];
        $skillText = (string) ($masteries['Compétences'] ?? '');
        $saveText = (string) ($masteries['Jets de sauvegarde'] ?? '');

        $styleSkills = [];
        $styleSaves = [];
        foreach (is_array($source['style_masteries'] ?? null) ? $source['style_masteries'] : [] as $slug => $block) {
            if (! is_string($slug) || ! is_array($block)) {
                continue;
            }
            $styleSkills[$slug] = self::skillColumns((string) ($block['Compétences'] ?? ''));
            $save = self::saveColumn((string) ($block['Jets de sauvegarde'] ?? ''));
            if ($save !== null) {
                $styleSaves[$slug] = $save;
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

        return [
            'points' => NpcCareerRules::specPoints($level),
            'capacity_pick' => (int) ($source['capacity_pick'] ?? 0),
            'aptitude_pick' => (int) ($source['aptitude_pick'] ?? 0),
            'skill_pick' => NpcCareerRules::fixedSkillPicks($level),
            'expertise' => in_array($level, NpcCareerRules::EXPERTISE_LEVELS, true),
            'trait_instead' => in_array($level, NpcCareerRules::TRAIT_INSTEAD_LEVELS, true),
            'save' => self::saveColumn($saveText),
            'skills' => self::skillColumns($skillText),
            'style_skills' => $styleSkills,
            'style_saves' => $styleSaves,
            'capabilities' => self::namedOffers($source['capacities'] ?? [], $capabilityIds),
            'aptitudes' => self::namedOffers($source['aptitudes'] ?? [], $aptitudeIds),
            'prose' => isset($source['gains']) ? (string) $source['gains'] : '',
        ];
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
