<?php

declare(strict_types=1);

namespace App\Support\Entity;

use App\Services\Characteristic\Formula\FormulaExpressionParser;

/**
 * Évalue la formule de prix d’un équipement (`[calculated_price]`, total forcé).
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
        int $calculated,
        ?string $formula,
        bool $totalForced,
        ?int $legacyCustom = null,
    ): int {
        $formula = $formula !== null ? trim($formula) : '';
        if ($formula === '') {
            $custom = $legacyCustom ?? 0;

            return max(0, (int) round($calculated + $custom));
        }

        $expression = $this->wrapIfNeeded($formula);
        try {
            $parser = $this->parser ?? app(FormulaExpressionParser::class);
            $value = $parser->evaluate($expression, [
                'calculated_price' => $calculated,
                'price_calculated' => $calculated,
            ]);
        } catch (\Throwable) {
            $custom = $legacyCustom ?? 0;

            return max(0, (int) round($calculated + $custom));
        }

        if ($value === null || ! is_numeric($value)) {
            return max(0, $calculated);
        }

        // Si non forcé et la formule n’utilise pas calculated_price, on l’ajoute
        // seulement quand l’utilisateur a saisi un ajustement nu (nombre).
        if (! $totalForced && $this->isBareNumber($formula)) {
            return max(0, (int) round($calculated + (float) $value));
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
