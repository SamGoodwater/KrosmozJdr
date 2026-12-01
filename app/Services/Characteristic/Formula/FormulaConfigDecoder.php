<?php

declare(strict_types=1);

namespace App\Services\Characteristic\Formula;

/**
 * Décodage / encodage du champ formula des caractéristiques.
 *
 * Le champ peut contenir :
 * - Une formule simple (chaîne) : ex. "[vitality]*10+[level]*2"
 * - Un tableau par caractéristique (JSON) : ex. {"characteristic":"level","1":0,"7":2,"14":4}
 * - La forme courte d'une table par niveau : ex. {1:3,2:4,6:4} ou {"1":3,"6":4} (caractéristique `level`)
 *
 * @see docs/features/characteristics/README.md
 */
final class FormulaConfigDecoder
{
    /**
     * @return array{type: 'formula', expression: string}|array{type: 'table', characteristic: string, entries: list<array{from: int, value: int|float|string}>}
     */
    public static function decode(?string $formula): array
    {
        if ($formula === null || $formula === '') {
            return ['type' => 'formula', 'expression' => ''];
        }

        $trimmed = trim($formula);
        if ($trimmed === '') {
            return ['type' => 'formula', 'expression' => ''];
        }

        if (str_starts_with($trimmed, '{')) {
            $decoded = json_decode($trimmed, true);
            if (! is_array($decoded)) {
                $decoded = self::decodeShortLevelTable($trimmed);
            }
            if (! is_array($decoded)) {
                return ['type' => 'formula', 'expression' => $formula];
            }
            if (! isset($decoded['characteristic']) && $decoded !== [] && self::allKeysNumeric($decoded)) {
                $decoded['characteristic'] = 'level';
            }
            $char = $decoded['characteristic'] ?? null;
            if (! is_string($char) || $char === '') {
                return ['type' => 'formula', 'expression' => $formula];
            }
            $entries = [];
            foreach ($decoded as $key => $value) {
                if ($key === 'characteristic') {
                    continue;
                }
                if (is_numeric($key)) {
                    $from = (int) $key;
                    $entries[] = [
                        'from' => $from,
                        'value' => is_numeric($value) ? (float) $value : (string) $value,
                    ];
                }
            }
            usort($entries, static fn (array $a, array $b) => $a['from'] <=> $b['from']);

            return [
                'type' => 'table',
                'characteristic' => $char,
                'entries' => $entries,
            ];
        }

        return ['type' => 'formula', 'expression' => $formula];
    }

    /**
     * @param  array{type: 'formula', expression: string}|array{type: 'table', characteristic: string, entries: list<array{from: int, value: int|float|string}>}  $decoded
     */
    public static function encode(array $decoded): string
    {
        if ($decoded['type'] === 'formula') {
            return (string) ($decoded['expression'] ?? '');
        }

        if ($decoded['type'] !== 'table' || empty($decoded['entries'])) {
            return '';
        }

        $char = $decoded['characteristic'] ?? '';
        $obj = ['characteristic' => $char];
        foreach ($decoded['entries'] as $entry) {
            $from = (int) ($entry['from'] ?? 0);
            $value = $entry['value'] ?? 0;
            $obj[(string) $from] = is_int($value) || is_float($value) ? $value : (string) $value;
        }

        $json = json_encode($obj, JSON_UNESCAPED_UNICODE);

        return $json !== false ? $json : '';
    }

    public static function isTable(?string $formula): bool
    {
        $decoded = self::decode($formula);

        return $decoded['type'] === 'table';
    }

    /**
     * Forme courte d'une table par niveau, sans guillemets : `{1:3, 2:4, 6:[level]/2}`.
     * Les formules `{...}` n'utilisent jamais `:`, ce qui évite toute ambiguïté.
     *
     * @return array<string, int|float|string>|null
     */
    private static function decodeShortLevelTable(string $raw): ?array
    {
        if (preg_match('/^\{\s*(\d+\s*:\s*[^,{}]+?\s*)(,\s*\d+\s*:\s*[^,{}]+?\s*)*,?\s*\}$/', $raw) !== 1) {
            return null;
        }

        $out = [];
        foreach (explode(',', trim($raw, "{} \t")) as $pair) {
            if (trim($pair) === '') {
                continue;
            }
            [$from, $value] = array_map('trim', explode(':', $pair, 2));
            $out[(string) (int) $from] = is_numeric($value) ? (float) $value : $value;
        }

        return $out;
    }

    /**
     * @param  array<array-key, mixed>  $decoded
     */
    private static function allKeysNumeric(array $decoded): bool
    {
        foreach (array_keys($decoded) as $key) {
            if (! is_numeric($key)) {
                return false;
            }
        }

        return true;
    }
}
