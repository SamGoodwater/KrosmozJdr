<?php

declare(strict_types=1);

namespace App\Services\Characteristic\Domain;

use App\Services\Characteristic\Formula\FormulaExpressionParser;

/**
 * Formes propres au niveau : liste `2;4;7`, fourchette `3|5`, dé `ndX`.
 *
 * Le tiret reste une soustraction. Une fourchette s’écrit avec `|` (comme un
 * choix de pages), une liste avec `;`. Les deux côtés d’un `|` ou d’un `d`
 * peuvent être un nombre ou une formule `{…}`. La première borne numérique
 * est inférieure ou égale à la seconde. Un `1-5` déjà enregistré (deux entiers)
 * reste lisible. Les `d` et `-` à l’intérieur d’accolades restent une formule.
 *
 * @example
 *   $syntax->validate('3|5', $parser, null);                         // []
 *   $syntax->validate('{[force]}|{[ini]}', $parser, null);           // []
 *   $syntax->validate('{[sagesse_score] - 1}d{[intel] + 2}', $parser, null); // []
 *   $syntax->validate('5|1', $parser, null);                         // ordre
 *   $syntax->validate('{[force]}-{[ini]}', $parser, null);           // tiret
 */
final class LevelSyntax
{
    public const ERROR_MIXED = 'Un niveau ne peut pas être à la fois un dé et une fourchette.';

    public const ERROR_ORDER = 'Dans une fourchette, la première valeur doit être inférieure ou égale à la seconde (ex. 3|5).';

    public const ERROR_HYPHEN = 'Le tiret est une soustraction. Pour une fourchette de niveau, écris 3|5 ou {formule}|{formule}.';

    /**
     * @param  list<string>|null  $allowedIdentifiers
     * @return list<string>
     */
    public function validate(
        string $raw,
        FormulaExpressionParser $parser,
        ?array $allowedIdentifiers,
        int $min = LevelDomainResolver::MIN_PLAYABLE_LEVEL,
        int $max = LevelDomainResolver::MAX_PLAYABLE_LEVEL,
    ): array {
        $value = trim($raw);
        $kind = $this->kind($value);
        if ($value === '' || $kind === 'plain') {
            return [];
        }
        if ($kind === 'mixed') {
            return [self::ERROR_MIXED];
        }
        if ($kind === 'hyphen') {
            return [self::ERROR_HYPHEN];
        }

        $ops = $this->topLevelOps($value);
        if ($ops['bar'] > 1) {
            return ['Une fourchette de niveau n’a qu’une seule barre verticale.'];
        }
        if ($ops['dice'] > 1) {
            return ['Un niveau ne peut contenir qu’un seul dé.'];
        }
        if ($kind === 'range') {
            return $this->validateRange($value, $parser, $allowedIdentifiers, $min, $max);
        }
        if ($kind === 'dice') {
            return $this->validateDice($value, $parser, $allowedIdentifiers, $min, $max);
        }

        return $parser->validate($value, true, $allowedIdentifiers);
    }

    /**
     * `plain` : nombre, liste ou vide. `hyphen` : tiret hors fourchette d’entiers.
     */
    public function kind(string $raw): string
    {
        $value = trim($raw);
        if ($value === '' || is_numeric($value) || LevelDomainResolver::parseList($value) !== null) {
            return 'plain';
        }
        if ($this->isLegacyIntegerRange($value)) {
            return 'range';
        }
        $ops = $this->topLevelOps($value);
        if (($ops['bar'] > 0 && $ops['dice'] > 0) || ($ops['hyphen'] > 0 && $ops['dice'] > 0)) {
            return 'mixed';
        }
        if ($ops['bar'] > 0) {
            return 'range';
        }
        if ($ops['dice'] > 0) {
            return 'dice';
        }
        if ($ops['hyphen'] > 0) {
            return 'hyphen';
        }
        if (str_starts_with($value, '{')) {
            return 'formula';
        }

        return 'unknown';
    }

    /**
     * Niveaux jouables d’un dé ou d’une fourchette dont chaque côté se calcule sans variable.
     *
     * @return list<int>|null
     */
    public function expand(string $raw, FormulaExpressionParser $parser, int $maxLevels = LevelDomainResolver::MAX_LEVELS): ?array
    {
        $value = trim($raw);
        $kind = $this->kind($value);
        if ($kind === 'dice') {
            $parts = $this->splitDice($value);
            if ($parts === null) {
                return null;
            }
            $counts = $this->numbersOf($parts['count'], $parser, $maxLevels);
            $faces = $this->numbersOf($parts['faces'], $parser, $maxLevels);
            if ($counts === null || $faces === null || $counts === [] || $faces === []) {
                return null;
            }
            $levels = [];
            foreach ($counts as $count) {
                $n = max(1, $count);
                foreach ($faces as $face) {
                    $span = max(1, $face);
                    for ($roll = $n; $roll <= $n * $span; $roll++) {
                        if ($roll >= LevelDomainResolver::MIN_PLAYABLE_LEVEL && $roll <= LevelDomainResolver::MAX_PLAYABLE_LEVEL) {
                            $levels[$roll] = $roll;
                        }
                    }
                }
            }
            $out = array_values($levels);
            sort($out);

            return array_slice($out, 0, $maxLevels);
        }
        if ($kind === 'range') {
            $sides = $this->splitRange($value);
            if ($sides === null) {
                return null;
            }
            $left = $this->numbersOf($sides[0], $parser, $maxLevels);
            $right = $this->numbersOf($sides[1], $parser, $maxLevels);
            if ($left === null || $right === null || $left === [] || $right === []) {
                return null;
            }
            $from = min($left);
            $to = max($right);
            if ($from > $to) {
                return null;
            }
            $levels = [];
            for ($level = $from; $level <= $to; $level++) {
                if ($level >= LevelDomainResolver::MIN_PLAYABLE_LEVEL && $level <= LevelDomainResolver::MAX_PLAYABLE_LEVEL) {
                    $levels[] = $level;
                }
            }

            return array_slice($levels, 0, $maxLevels);
        }

        return null;
    }

    /**
     * Bornes numériques d’une fourchette d’entiers (contrôle des limites).
     *
     * @return list<int>
     */
    public function numericBounds(string $raw): array
    {
        $value = trim($raw);
        if ($this->kind($value) !== 'range') {
            return [];
        }
        $sides = $this->splitRange($value);
        if ($sides === null) {
            return [];
        }
        $bounds = [];
        foreach ($sides as $side) {
            if (is_numeric($side)) {
                $bounds[] = (int) $side;
            }
        }

        return $bounds;
    }

    /**
     * @param  list<string>|null  $allowedIdentifiers
     * @return list<string>
     */
    private function validateRange(
        string $value,
        FormulaExpressionParser $parser,
        ?array $allowedIdentifiers,
        int $min,
        int $max,
    ): array {
        $sides = $this->splitRange($value);
        if ($sides === null) {
            return ['Fourchette de niveau illisible. Exemples : 3|5 ou {[agilite]}|{[force]}.'];
        }
        $errors = [];
        $numbers = [];
        foreach ($sides as $index => $side) {
            $label = $index === 0 ? 'première' : 'seconde';
            if (is_numeric($side)) {
                $number = (int) $side;
                $numbers[] = $number;
                if ($number < $min || $number > $max) {
                    $errors[] = "La {$label} borne {$number} est hors limites ({$min} à {$max}).";
                }

                continue;
            }
            if (! str_starts_with($side, '{')) {
                $errors[] = "La {$label} borne doit être un nombre ou une formule entre accolades.";

                continue;
            }
            foreach ($parser->validate($side, false, $allowedIdentifiers) as $message) {
                $errors[] = $message;
            }
            $resolved = $this->numbersOf($side, $parser, LevelDomainResolver::MAX_LEVELS);
            if ($resolved !== null && $resolved !== []) {
                $numbers[] = $index === 0 ? min($resolved) : max($resolved);
            }
        }
        if (count($numbers) === 2 && $numbers[0] > $numbers[1]) {
            $errors[] = self::ERROR_ORDER;
        }

        return array_values(array_unique($errors));
    }

    /**
     * @param  list<string>|null  $allowedIdentifiers
     * @return list<string>
     */
    private function validateDice(
        string $value,
        FormulaExpressionParser $parser,
        ?array $allowedIdentifiers,
        int $min,
        int $max,
    ): array {
        $parts = $this->splitDice($value);
        if ($parts === null) {
            return ['Dé de niveau illisible. Exemples : 2d6 ou {[niveau] - 1}d{[force] + 2}.'];
        }
        $errors = [];
        foreach (['count' => 'nombre de dés', 'faces' => 'nombre de faces'] as $part => $label) {
            $side = $parts[$part];
            if (is_numeric($side)) {
                $n = (int) $side;
                if ($n < ($part === 'faces' ? 1 : $min)) {
                    $errors[] = "Le {$label} doit être au moins 1.";
                } elseif ($part === 'count' && $n > $max) {
                    $errors[] = "Le nombre de dés {$n} est hors limites (1 à {$max}).";
                }

                continue;
            }
            if (! str_starts_with($side, '{')) {
                $errors[] = "Le {$label} doit être un entier ou une formule entre accolades.";

                continue;
            }
            foreach ($parser->validate($side, false, $allowedIdentifiers) as $message) {
                $errors[] = $message;
            }
        }

        return array_values(array_unique($errors));
    }

    /**
     * @return array{bar: int, dice: int, hyphen: int}
     */
    private function topLevelOps(string $value): array
    {
        $bar = 0;
        $dice = 0;
        $hyphen = 0;
        $depth = 0;
        $length = strlen($value);
        for ($i = 0; $i < $length; $i++) {
            $char = $value[$i];
            if ($char === '{') {
                $depth++;

                continue;
            }
            if ($char === '}') {
                $depth = max(0, $depth - 1);

                continue;
            }
            if ($depth !== 0) {
                continue;
            }
            if ($char === '|' && $i > 0) {
                $bar++;

                continue;
            }
            if (($char === '-' || $char === '–') && $i > 0) {
                $hyphen++;

                continue;
            }
            if ($this->isDiceOperatorAt($value, $i)) {
                $dice++;
            }
        }

        return ['bar' => $bar, 'dice' => $dice, 'hyphen' => $hyphen];
    }

    private function isLegacyIntegerRange(string $value): bool
    {
        return preg_match('/^\d+\s*[-–]\s*\d+$/', $value) === 1;
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    private function splitRange(string $value): ?array
    {
        if ($this->isLegacyIntegerRange($value) && ! str_contains($value, '|')) {
            $parts = preg_split('/\s*[-–]\s*/', $value, 2);

            return is_array($parts) && count($parts) === 2 ? [$parts[0], $parts[1]] : null;
        }

        return $this->splitTopLevel($value, '|');
    }

    /**
     * @return array{count: string, faces: string}|null
     */
    private function splitDice(string $value): ?array
    {
        $at = null;
        $length = strlen($value);
        for ($i = 0; $i < $length; $i++) {
            if ($this->isDiceOperatorAt($value, $i)) {
                $at = $i;
            }
        }
        if ($at === null) {
            return null;
        }
        $count = trim(substr($value, 0, $at));
        $faces = $this->readOperand(ltrim(substr($value, $at + 1)));
        if ($faces === null) {
            return null;
        }

        return [
            'count' => $count === '' ? '1' : $count,
            'faces' => $faces,
        ];
    }

    private function isDiceOperatorAt(string $value, int $index): bool
    {
        $char = $value[$index] ?? '';
        if (($char !== 'd' && $char !== 'D') || $this->depthAt($value, $index) !== 0) {
            return false;
        }
        $before = $this->neighbor($value, $index, -1);
        $after = $this->neighbor($value, $index, 1);
        $beforeOk = $before === '' || ctype_digit($before) || $before === '}';
        $afterOk = $after !== '' && (ctype_digit($after) || $after === '{');

        return $beforeOk && $afterOk;
    }

    private function neighbor(string $value, int $index, int $direction): string
    {
        $i = $index + $direction;
        $length = strlen($value);
        while ($i >= 0 && $i < $length && $value[$i] === ' ') {
            $i += $direction;
        }
        if ($i < 0 || $i >= $length) {
            return '';
        }

        return $value[$i];
    }

    private function depthAt(string $value, int $index): int
    {
        $depth = 0;
        for ($i = 0; $i < $index; $i++) {
            if ($value[$i] === '{') {
                $depth++;
            } elseif ($value[$i] === '}') {
                $depth = max(0, $depth - 1);
            }
        }

        return $depth;
    }

    /**
     * Opérande après un `d` : entier, ou formule `{…}` éventuellement suivie de `+` / `-`.
     */
    private function readOperand(string $rest): ?string
    {
        if ($rest === '') {
            return null;
        }
        if (preg_match('/^\d+$/', $rest) === 1) {
            return $rest;
        }
        if (! str_starts_with($rest, '{')) {
            return null;
        }
        $depth = 0;
        $length = strlen($rest);
        for ($i = 0; $i < $length; $i++) {
            if ($rest[$i] === '{') {
                $depth++;
            } elseif ($rest[$i] === '}') {
                $depth--;
                if ($depth === 0) {
                    $end = $i + 1;
                    if ($end < $length && ($rest[$end] === '+' || $rest[$end] === '-')) {
                        $end++;
                    }
                    if (trim(substr($rest, $end)) !== '') {
                        return null;
                    }

                    return substr($rest, 0, $end);
                }
            }
        }

        return null;
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    private function splitTopLevel(string $value, string $separator): ?array
    {
        $depth = 0;
        $length = strlen($value);
        for ($i = 0; $i < $length; $i++) {
            $char = $value[$i];
            if ($char === '{') {
                $depth++;

                continue;
            }
            if ($char === '}') {
                $depth = max(0, $depth - 1);

                continue;
            }
            if ($depth === 0 && $i > 0 && $char === $separator) {
                $left = trim(substr($value, 0, $i));
                $right = trim(substr($value, $i + 1));
                if ($left === '' || $right === '') {
                    return null;
                }

                return [$left, $right];
            }
        }

        return null;
    }

    /**
     * @return list<int>|null
     */
    private function numbersOf(string $side, FormulaExpressionParser $parser, int $maxLevels): ?array
    {
        if (is_numeric($side)) {
            return [(int) $side];
        }
        if (! str_starts_with($side, '{') || preg_match('/\[[a-zA-Z_]/', $side) === 1) {
            return null;
        }
        if ($parser->validate($side, false, null) !== []) {
            return null;
        }
        $outcomes = $parser->enumerateOutcomes($side, [], $maxLevels);
        if ($outcomes === []) {
            return null;
        }
        $numbers = [];
        foreach ($outcomes as $outcome) {
            $numbers[] = (int) round($outcome);
        }

        return $numbers;
    }
}
