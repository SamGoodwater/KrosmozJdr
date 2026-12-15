<?php

declare(strict_types=1);

namespace App\Support\Entity;

/**
 * Liste ordonnée de bonus d’équipement + projection vers bonus/effect plats.
 */
final class ItemBonusEntries
{
    public const TYPE_CHARACTERISTIC = 'characteristic';

    public const TYPE_TRAIT = 'trait';

    public const TYPE_CAPABILITY = 'capability';

    public const TYPE_SPELL = 'spell';

    public const TYPE_TEXT = 'text';

    public const TYPE_DEGREE = 'degree';

    /** @var list<string> */
    public const TYPES = [
        self::TYPE_CHARACTERISTIC,
        self::TYPE_TRAIT,
        self::TYPE_CAPABILITY,
        self::TYPE_SPELL,
        self::TYPE_TEXT,
        self::TYPE_DEGREE,
    ];

    /**
     * Normalise et filtre une liste d’entrées soumise par le formulaire.
     *
     * @param  mixed  $raw
     * @return list<array<string, mixed>>
     */
    public static function normalize(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $out = [];
        foreach ($raw as $row) {
            if (! is_array($row)) {
                continue;
            }
            $type = (string) ($row['type'] ?? '');
            if (! in_array($type, self::TYPES, true)) {
                continue;
            }
            $entry = [
                'id' => isset($row['id']) ? (string) $row['id'] : uniqid('be_', true),
                'type' => $type,
                'condition' => self::nullableString($row['condition'] ?? null),
                'comment' => self::nullableString($row['comment'] ?? null),
            ];
            switch ($type) {
                case self::TYPE_CHARACTERISTIC:
                    $key = trim((string) ($row['characteristic_key'] ?? $row['key'] ?? ''));
                    if ($key === '') {
                        continue 2;
                    }
                    $entry['characteristic_key'] = $key;
                    $entry['value'] = $row['value'] ?? null;
                    break;
                case self::TYPE_TRAIT:
                case self::TYPE_CAPABILITY:
                case self::TYPE_SPELL:
                    $entityId = (int) ($row['entity_id'] ?? $row['id_ref'] ?? 0);
                    if ($entityId <= 0) {
                        continue 2;
                    }
                    $entry['entity_id'] = $entityId;
                    $entry['entity_name'] = self::nullableString($row['entity_name'] ?? null);
                    break;
                case self::TYPE_TEXT:
                    $text = trim((string) ($row['text'] ?? ''));
                    if ($text === '') {
                        continue 2;
                    }
                    $entry['text'] = $text;
                    break;
                case self::TYPE_DEGREE:
                    $degreeId = (int) ($row['degree_id'] ?? 0);
                    if ($degreeId <= 0) {
                        continue 2;
                    }
                    $entry['degree_id'] = $degreeId;
                    break;
            }
            $out[] = $entry;
        }

        return array_values($out);
    }

    /**
     * Construit des lignes caractéristique depuis l’ancien JSON plat bonus/effect.
     *
     * Utilise {@see KrosmozItemBonusDecoder} : JSON objet Krosmoz **et** liste d’effets DofusDB.
     * L’`effect` converti prime sur le `bonus` brut.
     *
     * @return list<array<string, mixed>>
     */
    public static function fromFlatBonusEffect(mixed $bonus, mixed $effect): array
    {
        $map = (new KrosmozItemBonusDecoder)->decode($effect, $bonus);
        $out = [];
        foreach ($map as $key => $value) {
            if (! is_string($key) || $key === '') {
                continue;
            }
            if (! is_numeric($value) && ! is_string($value)) {
                continue;
            }
            $out[] = [
                'id' => 'legacy_'.$key,
                'type' => self::TYPE_CHARACTERISTIC,
                'characteristic_key' => $key,
                'value' => is_numeric($value) ? self::numericScalar($value) : (string) $value,
                'condition' => null,
                'comment' => null,
            ];
        }

        return $out;
    }

    /**
     * Projection numérique (clés → nombres) pour prix / chips / filtres.
     *
     * @param  list<array<string, mixed>>  $entries
     * @return array<string, int|float>
     */
    public static function flatNumericMap(array $entries): array
    {
        $map = [];
        foreach ($entries as $entry) {
            if (($entry['type'] ?? '') !== self::TYPE_CHARACTERISTIC) {
                continue;
            }
            $key = (string) ($entry['characteristic_key'] ?? '');
            $value = $entry['value'] ?? null;
            if ($key === '' || ! is_numeric($value)) {
                continue;
            }
            $map[$key] = 0 + $value;
        }

        return $map;
    }

    /**
     * @param  array<string, int|float>  $map
     */
    public static function encodeFlat(array $map): ?string
    {
        if ($map === []) {
            return null;
        }

        return json_encode($map, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: null;
    }

    /**
     * @return array<string, mixed>
     */
    public static function decodeFlat(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (! is_array($decoded) || array_is_list($decoded)) {
            return [];
        }

        return $decoded;
    }

    /**
     * Entier si la valeur est un nombre entier, sinon float (le décodeur DofusDB sort des float).
     */
    private static function numericScalar(mixed $value): int|float
    {
        $n = 0 + $value;

        return is_float($n) && $n == (int) $n ? (int) $n : $n;
    }

    private static function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }
}
