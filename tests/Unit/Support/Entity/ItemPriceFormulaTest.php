<?php

declare(strict_types=1);

namespace Tests\Unit\Support\Entity;

use App\Support\Entity\ItemPriceFormula;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ItemPriceFormulaTest extends TestCase
{
    #[Test]
    public function bare_number_adds_to_calculated_when_not_forced(): void
    {
        $svc = new ItemPriceFormula;
        $this->assertSame(1500, $svc->evaluate(1000, '500', false));
    }

    #[Test]
    public function multiply_formula_uses_calculated_price(): void
    {
        $svc = new ItemPriceFormula;
        $this->assertSame(2000, $svc->evaluate(1000, '[calculated_price] * 2', false));
    }

    #[Test]
    public function forced_total_ignores_calculated_addition(): void
    {
        $svc = new ItemPriceFormula;
        $this->assertSame(250, $svc->evaluate(1000, '250', true));
    }

    #[Test]
    public function empty_formula_falls_back_to_legacy_custom(): void
    {
        $svc = new ItemPriceFormula;
        $this->assertSame(1100, $svc->evaluate(1000, null, false, 100));
    }
}
