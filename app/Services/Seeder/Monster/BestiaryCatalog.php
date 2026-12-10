<?php

declare(strict_types=1);

namespace App\Services\Seeder\Monster;

use App\Models\Entity\Spell;
use Illuminate\Support\Facades\File;
use JsonException;
use RuntimeException;

/**
 * Catalogue du bestiaire JDR (JSON `entities/monsters/*.json`, hors invocations).
 *
 * @example $catalog = BestiaryCatalog::load(BestiaryCatalog::filePath('incarnam.json'));
 */
final class BestiaryCatalog
{
    public const SCHEMA_VERSION = '1';

    public const OFFICIAL_ID_PREFIX = 'jdr:bestiary:';

    private const SUMMONS_FILENAME = 'class-summons.json';

    /** @var list<string> */
    private const SPELL_KINDS = [
        'frapper',
        'soigner',
        'appliquer-etat',
        'protéger',
        'donner-pv-temporaires',
        'booster',
        'retirer',
        'autre',
    ];

    /** @var list<string> */
    private const STAT_KEYS = [
        'life', 'pa', 'pm', 'po', 'ini', 'invocation', 'touch', 'ca',
        'dodge_pa', 'dodge_pm', 'fuite', 'tacle', 'tacle_context',
        'vitality', 'sagesse', 'strong', 'intel', 'agi', 'chance',
    ];

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(private readonly array $payload) {}

    public static function directory(): string
    {
        return database_path('seeders/data/entities/monsters');
    }

    public static function filePath(string $filename): string
    {
        return self::directory().DIRECTORY_SEPARATOR.$filename;
    }

    /**
     * @return list<self>
     *
     * @throws JsonException
     */
    public static function loadAll(): array
    {
        $files = File::glob(self::directory().'/*.json') ?: [];
        sort($files);

        $catalogs = [];
        foreach ($files as $file) {
            if (basename($file) === self::SUMMONS_FILENAME) {
                continue;
            }
            $catalogs[] = self::load($file);
        }

        return $catalogs;
    }

    /**
     * @throws JsonException
     */
    public static function load(string $path): self
    {
        if (! File::isFile($path)) {
            throw new RuntimeException('Catalogue bestiaire introuvable : '.$path);
        }

        /** @var array<string, mixed> $payload */
        $payload = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);

        return new self($payload);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function entries(): array
    {
        $raw = $this->payload['entries'] ?? [];
        if (! is_array($raw)) {
            return [];
        }

        $defaultLocation = $this->nullableString($this->payload['location'] ?? null) ?? '';

        $entries = [];
        foreach ($raw as $row) {
            if (! is_array($row)) {
                continue;
            }
            $key = trim((string) ($row['key'] ?? ''));
            $name = trim((string) ($row['name'] ?? ''));
            if ($key === '' || $name === '') {
                continue;
            }

            $spells = $this->parseSpells($row['spells'] ?? null, $key);
            if ($spells === []) {
                continue;
            }

            $statsRaw = is_array($row['stats'] ?? null) ? $row['stats'] : [];
            $stats = [];
            foreach (self::STAT_KEYS as $statKey) {
                if (! array_key_exists($statKey, $statsRaw)) {
                    continue;
                }
                $stats[$statKey] = trim((string) $statsRaw[$statKey]);
            }

            $hostility = (int) ($row['hostility'] ?? 3);
            $hostility = max(0, min(4, $hostility));

            $entries[] = [
                'key' => $key,
                'official_id' => self::OFFICIAL_ID_PREFIX.$key,
                'name' => $name,
                'level' => $this->levelLabel($row['level'] ?? 1),
                'state' => $this->stateLabel($row['state'] ?? null),
                'life_formula' => $this->nullableString($row['life_formula'] ?? null),
                'derive' => $this->stringList($row['derive'] ?? null),
                'size' => max(0, min(5, (int) ($row['size'] ?? 1))),
                'monster_race' => $this->nullableString($row['monster_race'] ?? null),
                'hostility' => $hostility,
                'is_boss' => (bool) ($row['is_boss'] ?? false),
                'boss_pa' => trim((string) ($row['boss_pa'] ?? '')),
                'location' => (string) ($row['location'] ?? $defaultLocation),
                'description' => (string) ($row['description'] ?? ''),
                'other_info' => (string) ($row['other_info'] ?? ''),
                'traits' => $this->stringList($row['traits'] ?? null),
                'capabilities' => $this->stringList($row['capabilities'] ?? null),
                'stats' => $stats,
                'spells' => $spells,
                'image' => $this->nullableString($row['image'] ?? null),
            ];
        }

        return $entries;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function parseSpells(mixed $raw, string $monsterKey): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $spells = [];
        foreach ($raw as $row) {
            if (! is_array($row)) {
                continue;
            }
            $key = trim((string) ($row['key'] ?? ''));
            $name = trim((string) ($row['name'] ?? ''));
            $kind = trim((string) ($row['kind'] ?? ''));
            if ($key === '' || $name === '' || ! in_array($kind, self::SPELL_KINDS, true)) {
                continue;
            }
            $tiers = $this->parseDamageTiers($row['tiers'] ?? null);
            $value = $this->nullableString($row['value'] ?? null);
            if ($value === null && $tiers !== []) {
                $value = $tiers[0]['value'];
            }
            if (in_array($kind, ['frapper', 'soigner', 'protéger', 'donner-pv-temporaires', 'booster', 'retirer', 'autre'], true)
                && $value === null) {
                continue;
            }
            if ($kind === 'appliquer-etat' && trim((string) ($row['condition'] ?? '')) === '') {
                continue;
            }

            $spells[] = [
                'key' => $key,
                'official_id' => self::OFFICIAL_ID_PREFIX.$monsterKey.':'.$key,
                'name' => $name,
                'kind' => $kind,
                'element' => $this->nullableString($row['element'] ?? null),
                'value' => $value,
                'tiers' => $tiers,
                'pa' => trim((string) ($row['pa'] ?? '3')),
                'po_min' => trim((string) ($row['po_min'] ?? '1')),
                'po_max' => trim((string) ($row['po_max'] ?? '1')),
                'attack_characteristic_key' => $this->nullableString($row['attack_characteristic_key'] ?? null),
                'resolution_mode' => Spell::assertResolutionMode($row['resolution_mode'] ?? null, $name),
                'is_magic' => (bool) ($row['is_magic'] ?? false),
                'type' => trim((string) ($row['type'] ?? $this->defaultSpellType($kind))),
                'life_steal' => $this->nullableString($row['life_steal'] ?? null),
                'condition' => $this->nullableString($row['condition'] ?? null),
                'characteristic' => $this->nullableString($row['characteristic'] ?? null),
            ];
        }

        return $spells;
    }

    /**
     * Paliers de dégâts (niveau de créature → formule de dés).
     *
     * @return list<array{level: int, value: string}>
     */
    private function parseDamageTiers(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $tiers = [];
        foreach ($raw as $row) {
            if (! is_array($row)) {
                continue;
            }
            $level = (int) ($row['level'] ?? 0);
            $value = trim((string) ($row['value'] ?? ''));
            if ($level < 1 || $value === '') {
                continue;
            }
            $tiers[] = ['level' => $level, 'value' => $value];
        }
        usort($tiers, static fn (array $a, array $b): int => $a['level'] <=> $b['level']);

        return $tiers;
    }

    private function defaultSpellType(string $kind): string
    {
        return match ($kind) {
            'soigner' => 'Soin',
            'protéger', 'donner-pv-temporaires' => 'Protection',
            'booster' => 'Amélioration',
            'appliquer-etat', 'retirer' => 'Entrave',
            default => 'Dégâts',
        };
    }

    /**
     * @return list<string>
     */
    private function stringList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }
        $out = [];
        foreach ($value as $item) {
            $trimmed = trim((string) $item);
            if ($trimmed !== '') {
                $out[] = $trimmed;
            }
        }

        return $out;
    }

    /**
     * Niveau entier (`2`) ou fourchette (`1-5`).
     */
    private function levelLabel(mixed $value): string
    {
        $raw = trim((string) $value);
        if (preg_match('/^(\d+)\s*[-–]\s*(\d+)$/u', $raw, $match) === 1) {
            $from = max(1, (int) $match[1]);
            $to = max($from, (int) $match[2]);

            return $from.'-'.$to;
        }

        return (string) max(1, (int) $raw);
    }

    private function stateLabel(mixed $value): string
    {
        $raw = is_string($value) ? trim($value) : '';

        return in_array($raw, ['draft', 'auto', 'playable'], true) ? $raw : 'draft';
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }
        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }
}
