<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Characteristic\Pricing;

use App\Services\Characteristic\Pricing\EquipmentPriceCalculator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EquipmentPriceExplainTest extends TestCase
{
    #[Test]
    public function explain_breaks_down_bonus_level_and_rarity(): void
    {
        $calc = new EquipmentPriceCalculator;
        $out = $calc->explain(
            ['strength' => 2],
            ['strength' => 100],
            8,
            1,
        );

        $this->assertSame(200, $out['characteristics_subtotal']);
        $this->assertSame(150 * 8, $out['level_kamas']);
        $this->assertSame(200 * 1, $out['rarity_kamas']);
        $this->assertSame(200 + 150 * 8 + 200, $out['total']);
        $this->assertCount(1, $out['characteristic_lines']);
        $this->assertSame('strength', $out['characteristic_lines'][0]['key']);
    }
}
