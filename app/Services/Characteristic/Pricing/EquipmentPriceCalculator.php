<?php

declare(strict_types=1);

namespace App\Services\Characteristic\Pricing;

/**
 * Prix automatique d’un équipement : bonus + 150 kamas / niveau + 200 kamas / rareté.
 *
 * @example
 * $price = $calculator->calculate(['strength' => 2], ['strength' => 1000], 8, 1);
 */
final class EquipmentPriceCalculator
{
    public const KAMAS_PER_LEVEL = 150;

    public const KAMAS_PER_RARITY = 200;

    /**
     * @param  array<string, int|float>  $bonus
     * @param  array<string, int|float|null>  $basePricePerUnit
     */
    public function calculate(array $bonus, array $basePricePerUnit, int $level, int $rarity): int
    {
        return (int) ($this->explain($bonus, $basePricePerUnit, $level, $rarity)['total'] ?? 0);
    }

    /**
     * Détail de calcul pour l’UI « Prix des bonus ».
     *
     * @param  array<string, int|float>  $bonus
     * @param  array<string, int|float|null>  $basePricePerUnit
     * @return array{
     *   total: int,
     *   characteristics_subtotal: int,
     *   level: int,
     *   level_kamas: int,
     *   rarity: int,
     *   rarity_kamas: int,
     *   characteristic_lines: list<array{key: string, value: float|int, unit_price: float, subtotal: int}>
     * }
     */
    public function explain(array $bonus, array $basePricePerUnit, int $level, int $rarity): array
    {
        $characteristicLines = [];
        $characteristicsSubtotal = 0.0;
        foreach ($bonus as $key => $value) {
            $unit = $basePricePerUnit[$key] ?? null;
            if ($unit === null || ! is_numeric($unit) || ! is_numeric($value)) {
                continue;
            }
            $subtotal = (float) $value * (float) $unit;
            $characteristicsSubtotal += $subtotal;
            $characteristicLines[] = [
                'key' => (string) $key,
                'value' => 0 + $value,
                'unit_price' => (float) $unit,
                'subtotal' => (int) round($subtotal),
            ];
        }

        $level = max(0, $level);
        $rarity = max(0, $rarity);
        $levelKamas = self::KAMAS_PER_LEVEL * $level;
        $rarityKamas = self::KAMAS_PER_RARITY * $rarity;
        $total = (int) max(0, round($characteristicsSubtotal + $levelKamas + $rarityKamas));

        return [
            'total' => $total,
            'characteristics_subtotal' => (int) round($characteristicsSubtotal),
            'level' => $level,
            'level_kamas' => $levelKamas,
            'rarity' => $rarity,
            'rarity_kamas' => $rarityKamas,
            'characteristic_lines' => $characteristicLines,
            'kamas_per_level' => self::KAMAS_PER_LEVEL,
            'kamas_per_rarity' => self::KAMAS_PER_RARITY,
        ];
    }
}
