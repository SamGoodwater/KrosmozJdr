<?php

declare(strict_types=1);

namespace Tests\Unit\Seeder;

use Tests\TestCase;

/**
 * Fiches jouables : barème 2.4.6 (points de maîtrise, aptitudes 1/6/9/15/20, capacités par palier, styles).
 */
final class PlayableSpecializationGabaritTest extends TestCase
{
    private const SKILL_NAMES = [
        'Arcanes', 'Histoire', 'Investigation', 'Médecine', 'Perspicacité', 'Religion',
        'Athlétisme', 'Acrobaties', 'Discrétion', 'Escamotage', 'Nature',
        'Connaissance des créatures', 'Dressage', 'Perception', 'Survie', 'Herbaliste',
        'Persuasion', 'Représentation', 'Supercherie', 'Intimidation',
    ];

    private const LEVELS = [1, 3, 6, 9, 12, 15, 20];

    private const CAPACITY_PICKS = [1 => [1, 2], 3 => [1], 6 => [2], 9 => [1], 12 => [1], 15 => [1], 20 => [1]];

    private const APTITUDE_LEVELS = [1, 6, 9, 15, 20];

    /**
     * @return list<string>
     */
    private function sheetPaths(): array
    {
        $files = glob(database_path('seeders/data/playable-specializations/*.php'));
        $this->assertNotFalse($files);
        $files = array_values(array_filter(
            $files,
            static fn (string $path): bool => ! str_starts_with(basename($path), '_')
        ));
        sort($files);

        return $files;
    }

    public function test_all_playable_sheets_follow_the_bareme(): void
    {
        $this->assertCount(11, $this->sheetPaths());

        foreach ($this->sheetPaths() as $path) {
            $spec = require $path;
            $name = (string) ($spec['name'] ?? basename($path));
            $this->assertTrue($spec['playable'] ?? false, $name);
            $this->assertSame('2.4.6', $spec['envelope'] ?? null, $name);
            $this->assertSame(self::LEVELS, array_keys($spec['levels'] ?? []), $name);
            $this->assertSame(self::LEVELS, array_map('intval', array_keys($spec['progression'] ?? [])), $name.' : progression incomplète.');
            $this->assertSame(3, (int) ($spec['styles_at'] ?? 3), $name.' : styles au niveau 3.');
            $this->assertTrue((bool) ($spec['levels'][3]['unlock_style'] ?? false), $name.' : unlock_style attendu au niveau 3.');

            $skillsLine = (string) ($spec['levels'][1]['masteries']['Compétences'] ?? '');
            $found = array_filter(self::SKILL_NAMES, static fn (string $skill): bool => str_contains($skillsLine, $skill));
            $this->assertGreaterThanOrEqual(4, count($found), $name.' : liste de compétences niv. 1 trop courte.');

            foreach ($spec['levels'] as $level => $data) {
                $label = $name.' palier '.$level;
                $this->assertNotSame('', trim((string) ($data['masteries']['Points'] ?? '')), $label.' : budget de points manquant.');
                $this->assertContains((int) ($data['capacity_pick'] ?? 0), self::CAPACITY_PICKS[$level], $label.' : capacity_pick.');

                if (in_array($level, self::APTITUDE_LEVELS, true)) {
                    $this->assertSame(1, (int) ($data['aptitude_pick'] ?? 0), $label.' : aptitude_pick.');
                } else {
                    $this->assertSame([], $data['aptitudes'] ?? [], $label.' : pas d’aptitude à ce palier.');
                }

                $imposed = array_filter($data['capacities'] ?? [], static fn (array $cap): bool => ($cap['type'] ?? '') === 'garantie');
                if ($imposed !== []) {
                    $this->assertSame(1, $level, $label.' : capacité imposée hors niveau 1.');
                    $this->assertCount(1, $imposed, $label.' : une seule signature.');
                    $this->assertSame(2, (int) $data['capacity_pick'], $label.' : signature + 1 choix.');
                }
            }

            $level1 = $spec['levels'][1];
            $this->assertGreaterThanOrEqual(3, count($level1['aptitudes'] ?? []), $name.' : 3 aptitudes au niveau 1.');
            $this->assertSame([], array_filter(array_column($this->styledEntries($level1['aptitudes'] ?? []), 1)), $name.' : aptitudes du niveau 1 communes.');
            $this->assertSame([], array_filter(array_column($this->styledEntries($level1['capacities'] ?? []), 1)), $name.' : capacités du niveau 1 communes.');
        }
    }

    /**
     * Dès le niveau 3, chaque style a ses maîtrises et au moins deux capacités à chaque palier,
     * et sa propre aptitude aux niveaux 6, 9, 15 et 20.
     */
    public function test_each_style_has_its_own_content_from_level_three(): void
    {
        foreach ($this->sheetPaths() as $path) {
            $spec = require $path;
            $name = (string) ($spec['name'] ?? basename($path));
            $styleKeys = array_keys($spec['styles'] ?? []);
            $this->assertGreaterThanOrEqual(3, count($styleKeys), $name.' : au moins 3 styles.');

            foreach ($spec['levels'] as $level => $data) {
                $level = (int) $level;
                $capStyles = array_column($this->styledEntries($data['capacities'] ?? []), 1);
                $aptStyles = array_column($this->styledEntries($data['aptitudes'] ?? []), 1);
                foreach (array_merge($capStyles, $aptStyles) as $style) {
                    if ($style !== null) {
                        $this->assertContains($style, $styleKeys, $name.' palier '.$level.' : style inconnu « '.$style.' ».');
                    }
                }
                if ($level < 3) {
                    continue;
                }

                $masteryStyles = array_keys($data['style_masteries'] ?? []);
                foreach ($styleKeys as $style) {
                    $count = count(array_filter($capStyles, static fn (?string $s): bool => $s === $style));
                    $this->assertGreaterThanOrEqual(2, $count, $name.' palier '.$level.' : moins de 2 capacités pour le style '.$style.'.');
                    $this->assertContains($style, $masteryStyles, $name.' palier '.$level.' : maîtrises manquantes pour le style '.$style.'.');
                    if (in_array($level, self::APTITUDE_LEVELS, true)) {
                        $this->assertContains($style, $aptStyles, $name.' palier '.$level.' : aptitude manquante pour le style '.$style.'.');
                    }
                }
            }
        }
    }

    /**
     * Une capacité ou une aptitude n’est proposée qu’une fois à un même public (commun ou style) :
     * la montée en puissance passe par ses paliers (`degrees`), pas par une répétition.
     */
    public function test_an_entry_is_not_repeated_across_levels_for_the_same_style(): void
    {
        foreach ($this->sheetPaths() as $path) {
            $spec = require $path;
            $name = (string) ($spec['name'] ?? basename($path));
            foreach (['capacities', 'aptitudes'] as $kind) {
                /** @var array<string, list<array{int, ?string}>> $seen */
                $seen = [];
                foreach ($spec['levels'] as $level => $data) {
                    foreach ($this->styledEntries($data[$kind] ?? []) as [$entryName, $style]) {
                        foreach ($seen[$entryName] ?? [] as [$otherLevel, $otherStyle]) {
                            if ($otherLevel === (int) $level) {
                                continue;
                            }
                            $overlap = $style === null || $otherStyle === null || $style === $otherStyle;
                            $this->assertFalse(
                                $overlap,
                                $name.' : « '.$entryName.' » proposée aux niveaux '.$otherLevel.' et '.$level
                                    .' pour le même public ('.($style ?? 'commun').' / '.($otherStyle ?? 'commun').').'
                            );
                        }
                        $seen[$entryName][] = [(int) $level, $style];
                    }
                }
            }
        }
    }

    public function test_capacities_and_aptitudes_deal_no_damage(): void
    {
        $pattern = '/(\d+d\d+[^.]{0,30}(d[ée]g[âa]ts|dommages)|(d[ée]g[âa]ts|dommages)[^.]{0,25}(de plus|suppl[ée]mentaires|bonus)|\binflige)/iu';
        foreach ($this->sheetPaths() as $path) {
            $spec = require $path;
            foreach ($spec['levels'] as $level => $data) {
                foreach (['capacities', 'aptitudes'] as $kind) {
                    foreach ($data[$kind] ?? [] as $entry) {
                        $variants = $entry['archetype_variants'] ?? [$entry];
                        foreach ($variants as $variant) {
                            $texts = [(string) ($variant['effect'] ?? '')];
                            foreach ($variant['degrees'] ?? [] as $degree) {
                                $texts[] = (string) ($degree['effect'] ?? '');
                            }
                            foreach ($texts as $text) {
                                $this->assertDoesNotMatchRegularExpression(
                                    $pattern,
                                    (string) preg_replace('/d[ée]g[âa]ts de chute/iu', '', $text),
                                    basename($path).' palier '.$level.' — '.($variant['name'] ?? $entry['name'] ?? '?')
                                );
                            }
                        }
                    }
                }
            }
        }
    }

    /**
     * @param  array<int|string, mixed>  $entries
     * @return list<array{string, ?string}>
     */
    private function styledEntries(array $entries): array
    {
        $out = [];
        foreach ($entries as $entry) {
            if (! is_array($entry) || trim((string) ($entry['name'] ?? '')) === '') {
                continue;
            }
            $style = trim((string) ($entry['style'] ?? ''));
            $variants = $entry['archetype_variants'] ?? null;
            if (is_array($variants) && $variants !== []) {
                foreach ($variants as $key => $variant) {
                    if (is_array($variant) && trim((string) ($variant['name'] ?? '')) !== '') {
                        $out[] = [trim((string) $variant['name']), (string) $key];
                    }
                }

                continue;
            }
            $out[] = [trim((string) $entry['name']), $style !== '' ? $style : null];
        }

        return $out;
    }

    public function test_wakfu_costs_are_written_in_pa_from_the_reserve(): void
    {
        foreach ($this->sheetPaths() as $path) {
            $spec = require $path;
            foreach ($spec['levels'] as $level => $data) {
                foreach ($data['capacities'] ?? [] as $cap) {
                    $label = basename($path).' palier '.$level.' — '.($cap['name'] ?? '?');
                    $effect = (string) ($cap['effect'] ?? '');
                    $this->assertDoesNotMatchRegularExpression('/\d+\s+réserves?\s+de\s+Wakfu/u', $effect, $label);

                    if (preg_match('/(\d+)\s+PA\s+depuis\s+la\s+réserve\s+de\s+Wakfu/u', $effect, $m) === 1) {
                        $this->assertSame($m[1], (string) ($cap['pa'] ?? ''), $label.' : champ pa incohérent.');
                    }

                    foreach ($cap['archetype_variants'] ?? [] as $slug => $variant) {
                        $vEffect = (string) ($variant['effect'] ?? '');
                        $vLabel = $label.' / '.$slug;
                        $this->assertDoesNotMatchRegularExpression('/\d+\s+réserves?\s+de\s+Wakfu/u', $vEffect, $vLabel);
                        if (preg_match('/(\d+)\s+PA\s+depuis\s+la\s+réserve\s+de\s+Wakfu/u', $vEffect, $m) === 1) {
                            $this->assertSame($m[1], (string) ($variant['pa'] ?? ''), $vLabel.' : champ pa incohérent.');
                        }
                    }
                }
            }
        }
    }
}
