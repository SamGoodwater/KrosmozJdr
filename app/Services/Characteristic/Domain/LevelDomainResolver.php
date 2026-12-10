<?php

declare(strict_types=1);

namespace App\Services\Characteristic\Domain;

use App\Services\Characteristic\Formula\FormulaExpressionParser;

/**
 * Résout le niveau d'une entité en liste de niveaux possibles.
 *
 * Le niveau est la seule caractéristique qui accepte un domaine variable : un nombre (`7`),
 * une liste (`2;4;5;7` ou l’ancienne `1,2,5`), une fourchette (`3|5`, `{[5-8]}`) ou un dé (`{8 + [1d4]}`). Toutes les autres
 * caractéristiques se calculent ensuite niveau par niveau.
 *
 * Niveaux retenus : entiers strictement positifs, plafonnés à {@see MAX_PLAYABLE_LEVEL}.
 * Le niveau `0` est ignoré ; si aucun niveau valide n’est produit, repli sur {@see FALLBACK_LEVEL}.
 *
 * @example
 *   $resolver->resolve('7');            // [7]
 *   $resolver->resolve('2;4;5;7');      // [2, 4, 5, 7]
 *   $resolver->resolve('3|5');          // [3, 4, 5]
 *   $resolver->resolve('{[5-8]}');      // [5, 6, 7, 8]
 *   $resolver->resolve('{8 + [1d4]}');  // [9, 10, 11, 12]
 *   $resolver->resolve('1d4');          // [1, 2, 3, 4] (forme héritée, sans accolades)
 *   $resolver->resolve('{8}d4');        // [8 … 27] (8d4, 20 premiers niveaux jouables)
 *   $resolver->resolve('{8}|{12}');     // [8, 9, 10, 11, 12]
 *   $resolver->resolve('0');            // [1] (niveau 0 exclu)
 *
 * @see docs/features/characteristics/COMPUTED_VALUES.md
 */
final class LevelDomainResolver
{
    /** Nombre maximal de niveaux retournés (évite les tableaux ingérables côté UI). */
    public const MAX_LEVELS = 20;

    /** Niveau JDR minimum retenu après filtrage (0 exclu). */
    public const MIN_PLAYABLE_LEVEL = 1;

    /** Niveau JDR maximum retenu (valeurs au-delà sont ignorées). */
    public const MAX_PLAYABLE_LEVEL = 30;

    /** Niveau utilisé quand la saisie est vide ou illisible. */
    private const FALLBACK_LEVEL = 1;

    public function __construct(
        private readonly FormulaExpressionParser $parser
    ) {}

    /**
     * @return list<int> Niveaux possibles, triés, bornés à MAX_LEVELS
     */
    public function resolve(int|string|null $level, int $maxLevels = self::MAX_LEVELS): array
    {
        $raw = trim((string) $level);
        if ($raw === '') {
            return [self::FALLBACK_LEVEL];
        }

        $list = self::parseList($raw);
        if ($list !== null) {
            $list = array_slice($list, 0, $maxLevels);

            return $list !== [] ? $list : [self::FALLBACK_LEVEL];
        }

        $expanded = (new LevelSyntax)->expand($raw, $this->parser, $maxLevels);
        if ($expanded !== null && $expanded !== []) {
            return $expanded;
        }

        $outcomes = $this->parser->enumerateOutcomes($this->normalizeLegacySyntax($raw), [], $maxLevels);

        $levels = [];
        foreach ($outcomes as $outcome) {
            $value = (int) round($outcome);
            if ($value < self::MIN_PLAYABLE_LEVEL || $value > self::MAX_PLAYABLE_LEVEL) {
                continue;
            }
            if (! in_array($value, $levels, true)) {
                $levels[] = $value;
            }
        }

        if ($levels === []) {
            return [self::FALLBACK_LEVEL];
        }

        sort($levels);

        return $levels;
    }

    /**
     * Premier niveau possible : celui affiché par défaut sur les fiches.
     */
    public function defaultLevel(int|string|null $level): int
    {
        return $this->resolve($level)[0];
    }

    public function isVariable(int|string|null $level): bool
    {
        return count($this->resolve($level)) > 1;
    }

    /**
     * Liste explicite de niveaux (`2;4;5;7`, ou l’ancienne `1,2,5`) : entiers 1–30, dédoublonnés et triés.
     * Retourne null si la saisie n’est pas une liste (au moins un séparateur, que des entiers).
     *
     * @example LevelDomainResolver::parseList('2;4;5;7') // [2, 4, 5, 7]
     *
     * @return list<int>|null
     */
    public static function parseList(string $raw): ?array
    {
        if (preg_match('/^\s*\d+\s*(?:[,;]\s*\d+\s*)+[,;]?\s*$/', $raw) !== 1) {
            return null;
        }

        $levels = [];
        foreach (preg_split('/[,;]/', $raw) ?: [] as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            $value = (int) $part;
            if ($value >= self::MIN_PLAYABLE_LEVEL && $value <= self::MAX_PLAYABLE_LEVEL) {
                $levels[$value] = $value;
            }
        }
        sort($levels);

        return array_values($levels);
    }

    /**
     * Accepte les écritures historiques sans accolades (`1d4`, `[5-8]`, `5-8`) en les ramenant
     * à la forme canonique `{...}`.
     */
    private function normalizeLegacySyntax(string $raw): string
    {
        if (str_starts_with($raw, '{')) {
            return $raw;
        }
        if (is_numeric($raw)) {
            return $raw;
        }

        if (preg_match('/^\[?\s*\d+\s*(?:-|–|\.\.)\s*\d+\s*\]?$/', $raw) === 1) {
            $inner = trim($raw, '[]');

            return '{['.trim($inner).']}';
        }

        if (preg_match('/^\d*[dD]\d+$/', $raw) === 1) {
            return '{'.$raw.'}';
        }

        return $raw;
    }
}
