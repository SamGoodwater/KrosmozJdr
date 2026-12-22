<?php

declare(strict_types=1);

namespace App\Services\Seeder\Consumable;

use Illuminate\Support\Facades\File;
use JsonException;
use RuntimeException;

/**
 * Catalogue des consommables utilitaires JDR (sans recette, prix custom).
 *
 * @example $catalog = UtilityConsumableCatalog::load();
 */
final class UtilityConsumableCatalog
{
    public const SCHEMA_VERSION = '1';

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(private readonly array $payload) {}

    public static function path(): string
    {
        return database_path('seeders/data/entities/consumables/utility-playable.json');
    }

    /**
     * @throws JsonException
     */
    public static function load(?string $path = null): self
    {
        $file = $path ?? self::path();
        if (! File::isFile($file)) {
            throw new RuntimeException('Catalogue de consommables utilitaires introuvable : '.$file);
        }

        /** @var array<string, mixed> $payload */
        $payload = json_decode(File::get($file), true, 512, JSON_THROW_ON_ERROR);

        return new self($payload);
    }

    /**
     * @return list<array{dofusdb_type_id: int, name: string}>
     */
    public function types(): array
    {
        $types = [];
        foreach (is_array($this->payload['types'] ?? null) ? $this->payload['types'] : [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $types[] = [
                'dofusdb_type_id' => (int) ($row['dofusdb_type_id'] ?? 0),
                'name' => (string) ($row['name'] ?? ''),
            ];
        }

        return $types;
    }

    /**
     * @return list<array{
     *     name: string,
     *     dofusdb_id: string|null,
     *     official_id: string|null,
     *     type_dofus_id: int,
     *     level: string,
     *     rarity: int,
     *     price: int,
     *     effect: string,
     *     bonus: string|null,
     *     description: string|null
     * }>
     */
    public function entries(): array
    {
        $entries = [];
        foreach (is_array($this->payload['entries'] ?? null) ? $this->payload['entries'] : [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $name = trim((string) ($row['name'] ?? ''));
            $typeId = (int) ($row['type_dofus_id'] ?? 0);
            if ($name === '' || $typeId < 1) {
                continue;
            }
            $dofusdbId = $this->nullableString($row['dofusdb_id'] ?? null);
            $officialId = $this->nullableString($row['official_id'] ?? null);
            if ($dofusdbId === null && $officialId === null) {
                continue;
            }

            $entries[] = [
                'name' => $name,
                'dofusdb_id' => $dofusdbId,
                'official_id' => $officialId,
                'type_dofus_id' => $typeId,
                'level' => (string) ($row['level'] ?? '1'),
                'rarity' => max(0, min(5, (int) ($row['rarity'] ?? 0))),
                'price' => max(0, (int) ($row['price'] ?? 0)),
                'effect' => (string) ($row['effect'] ?? ''),
                'bonus' => $this->encodeBonus($row['bonus'] ?? null),
                'description' => $this->nullableString($row['description'] ?? null),
                'po_min' => $this->nullableString($row['po_min'] ?? null) ?? '0',
                'po_max' => $this->nullableString($row['po_max'] ?? null) ?? '0',
                'area' => $this->nullableString($row['area'] ?? null) ?? 'point',
                'duration' => $this->nullableString($row['duration'] ?? null)
                    ?? $this->inferDuration((string) ($row['effect'] ?? ''), $row['bonus'] ?? null),
                'casting_time' => $this->nullableString($row['casting_time'] ?? null)
                    ?? $this->inferCastingTime((string) ($row['effect'] ?? '')),
            ];
        }

        return $entries;
    }

    /**
     * @param  mixed  $bonus
     */
    private function inferDuration(string $effect, mixed $bonus): string
    {
        $lower = mb_strtolower($effect);
        if (str_contains($lower, 'repos long') || str_contains($lower, '8 h')) {
            return 'Jusqu’au prochain repos long (8 h max)';
        }
        if (is_array($bonus)) {
            foreach (['temporary_life_points', 'shield_points', 'deception', 'investigation'] as $key) {
                if (array_key_exists($key, $bonus)) {
                    return 'Jusqu’au prochain repos long (8 h max)';
                }
            }
        }

        return 'Instantané';
    }

    private function inferCastingTime(string $effect): ?string
    {
        $lower = mb_strtolower($effect);
        if (str_contains($lower, 'usage unique') || str_contains($lower, 'repos long')) {
            return 'Instantané';
        }

        return null;
    }

    /**
     * @param  mixed  $raw
     */
    private function encodeBonus(mixed $raw): ?string
    {
        if (! is_array($raw) || $raw === []) {
            return null;
        }
        $flat = [];
        foreach ($raw as $key => $value) {
            if (! is_string($key) || ! is_numeric($value)) {
                continue;
            }
            $flat[$key] = (int) $value;
        }
        if ($flat === []) {
            return null;
        }

        return json_encode($flat, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
