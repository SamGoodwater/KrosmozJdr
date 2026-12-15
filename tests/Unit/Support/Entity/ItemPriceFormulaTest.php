<?php

declare(strict_types=1);

namespace Tests\Unit\Support\Entity;

use App\Support\Entity\ItemPriceFormula;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ItemPriceFormulaTest extends TestCase
{
    #[Test]
    public function bare_number_adds_to_included_base_when_not_forced(): void
    {
        $svc = new ItemPriceFormula;
        $this->assertSame(1500, $svc->evaluate(1000, 200, true, false, '500', false));
    }

    #[Test]
    public function multiply_formula_uses_calculated_price_alias(): void
    {
        $svc = new ItemPriceFormula;
        $this->assertSame(2000, $svc->evaluate(1000, 50, true, false, '[calculated_price] * 2', false));
    }

    #[Test]
    public function formula_can_use_resources_and_combined_even_when_toggles_off(): void
    {
        $svc = new ItemPriceFormula;
        $this->assertSame(
            1300,
            $svc->evaluate(1000, 300, false, false, '[bonus_price] + [resources_price]', false),
        );
        $this->assertSame(
            1300,
            $svc->evaluate(1000, 300, false, false, '[combined_price]', false),
        );
    }

    #[Test]
    public function both_toggles_off_with_bare_number_sets_total(): void
    {
        $svc = new ItemPriceFormula;
        $this->assertSame(250, $svc->evaluate(1000, 300, false, false, '250', false));
    }

    #[Test]
    public function forced_total_uses_formula_as_absolute(): void
    {
        $svc = new ItemPriceFormula;
        $this->assertSame(250, $svc->evaluate(1000, 0, true, false, '250', true));
    }

    #[Test]
    public function empty_formula_falls_back_to_legacy_custom_on_base(): void
    {
        $svc = new ItemPriceFormula;
        $this->assertSame(1100, $svc->evaluate(1000, 0, true, false, null, false, 100));
        $this->assertSame(400, $svc->evaluate(1000, 300, false, true, null, false, 100));
    }
}
