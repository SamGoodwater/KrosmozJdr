<?php

declare(strict_types=1);

namespace App\Support\Creature;

use App\Services\Jdr\LifeDiceCalculator;

/**
 * Résout le dé de vie d’une créature : surcharge de fiche, classe, puis formule monstre.
 *
 * @example CreatureLifeDie::resolve('1d10', '1d8', null) // '1d10'
 */
final class CreatureLifeDie
{
    /** @var list<int> */
    public const CLASS_SIDES = [6, 8, 10, 12];

    /**
     * Normalise un dé de classe (`d8`, `1d8`) en `1dN`, ou null.
     */
    public static function normalizeClassDie(?string $raw): ?string
    {
        $sides = app(LifeDiceCalculator::class)->parseClassDieSides($raw);
        if ($sides === null || ! in_array($sides, self::CLASS_SIDES, true)) {
            return null;
        }

        return '1d'.$sides;
    }

    /**
     * Premier dé d’une formule (`5+2d6/2` → `1d6`).
     */
    public static function extractDieFromFormula(?string $formula): ?string
    {
        if ($formula === null) {
            return null;
        }
        $trimmed = trim($formula);
        if ($trimmed === '') {
            return null;
        }
        if (preg_match('/(?:\d*)d(\d+)/i', $trimmed, $matches) !== 1) {
            return null;
        }
        $sides = (int) $matches[1];
        if ($sides < 2) {
            return null;
        }

        return '1d'.$sides;
    }

    /**
     * Dé affiché et utilisé pour les dés de vie.
     */
    public static function resolve(?string $override, ?string $breedDie, ?string $monsterFormula): ?string
    {
        $fromOverride = self::normalizeClassDie($override);
        if ($fromOverride !== null) {
            return $fromOverride;
        }
        $overrideTrim = is_string($override) ? trim($override) : '';
        if ($overrideTrim !== '') {
            return $overrideTrim;
        }

        $fromBreed = self::normalizeClassDie($breedDie);
        if ($fromBreed !== null) {
            return $fromBreed;
        }
        $breedTrim = is_string($breedDie) ? trim($breedDie) : '';
        if ($breedTrim !== '') {
            return $breedTrim;
        }

        $fromFormula = self::extractDieFromFormula($monsterFormula);
        if ($fromFormula !== null) {
            return $fromFormula;
        }
        $formulaTrim = is_string($monsterFormula) ? trim($monsterFormula) : '';

        return $formulaTrim !== '' ? $formulaTrim : null;
    }
}
