<?php

declare(strict_types=1);

namespace App\Support\Entity;

use App\Services\Characteristic\Formula\FormulaExpressionParser;

/**
 * Évalue la formule de prix d’un équipement (bonus, ressources, toggles, total forcé).
 */
final class ItemPriceFormula
{
    public function __construct(
        private readonly ?FormulaExpressionParser $parser = null,
    ) {}

    /**
     * @return int Total kamas (plancher 0)
     */
    public function evaluate(
        int $bonusPrice,
        int $resourcesPrice,
        bool $includeBonus,
        bool $includeResources,
        ?string $formula,
        bool $totalForced,
        ?int $legacyCustom = null,
    ): int {
        $base = ($includeBonus ? $bonusPrice : 0) + ($includeResources ? $resourcesPrice : 0);
        $formula = $formula !== null ? trim($formula) : '';

        if ($formula === '') {
            $custom = $legacyCustom ?? 0;

            return max(0, (int) round($base + $custom));
        }

        $expression = $this->wrapIfNeeded($formula);
        $variables = [
            'bonus_price' => $bonusPrice,
            'calculated_price' => $bonusPrice,
            'price_calculated' => $bonusPrice,
            'resources_price' => $resourcesPrice,
            'combined_price' => $bonusPrice + $resourcesPrice,
            'base_price' => $base,
        ];

        try {
            $parser = $this->parser ?? app(FormulaExpressionParser::class);
            $value = $parser->evaluate($expression, $variables);
        } catch (\Throwable) {
            $custom = $legacyCustom ?? 0;

            return max(0, (int) round($base + $custom));
        }

        if ($value === null || ! is_numeric($value)) {
            return max(0, $base);
        }

        // Nombre nu hors « forcer le total » : ajout à la base (parties incluses).
        if (! $totalForced && $this->isBareNumber($formula)) {
            return max(0, (int) round($base + (float) $value));
        }

        return max(0, (int) round((float) $value));
    }

    private function wrapIfNeeded(string $formula): string
    {
        $trimmed = trim($formula);
        if ($trimmed === '') {
            return '{0}';
        }
        if (str_starts_with($trimmed, '{') && str_ends_with($trimmed, '}')) {
            return $trimmed;
        }
        if (is_numeric($trimmed)) {
            return $trimmed;
        }

        return '{'.$trimmed.'}';
    }

    private function isBareNumber(string $formula): bool
    {
        return is_numeric(trim($formula));
    }
}
