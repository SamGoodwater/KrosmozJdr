<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\AreaNotation;
use PHPUnit\Framework\TestCase;

final class AreaNotationTest extends TestCase
{
    public function test_empty_is_valid(): void
    {
        $this->assertTrue(AreaNotation::isValid(null));
        $this->assertTrue(AreaNotation::isValid(''));
        $this->assertTrue(AreaNotation::isValid('   '));
    }

    public function test_documented_shapes_are_valid(): void
    {
        $this->assertTrue(AreaNotation::isValid('point'));
        $this->assertTrue(AreaNotation::isValid('line-1x1'));
        $this->assertTrue(AreaNotation::isValid('cross-0-2'));
        $this->assertTrue(AreaNotation::isValid('circle-2-2'));
        $this->assertTrue(AreaNotation::isValid('rect-3x4'));
        $this->assertTrue(AreaNotation::isValid('shape-99'));
        $this->assertTrue(AreaNotation::isValid('shape-12-0-5'));
    }

    public function test_invalid_notations(): void
    {
        $this->assertFalse(AreaNotation::isValid('line-2x3'));
        $this->assertFalse(AreaNotation::isValid('cross-2-1'));
        $this->assertFalse(AreaNotation::isValid('shape-0'));
        $this->assertFalse(AreaNotation::isValid('shape-1-2'));
    }

    public function test_describe_in_french(): void
    {
        $this->assertSame('', AreaNotation::describeInFrench(null));
        $this->assertSame('', AreaNotation::describeInFrench(''));
        $this->assertSame('Unique', AreaNotation::describeInFrench('point'));
        $this->assertSame('Unique', AreaNotation::describeInFrench('line-1x1'));
        $this->assertSame('Ligne de 9', AreaNotation::describeInFrench('line-1x9'));
        $this->assertSame('Ligne de 4', AreaNotation::describeInFrench('rect-1x4'));
        $this->assertSame('Rectangle de 3 par 4', AreaNotation::describeInFrench('rect-3x4'));
        $this->assertSame('Rectangle de 2 par 2', AreaNotation::describeInFrench('rect-2x2'));
        $this->assertSame('Croix de 2', AreaNotation::describeInFrench('cross-0-2'));
        $this->assertSame('Croix de 1 à 2', AreaNotation::describeInFrench('cross-1-2'));
        $this->assertSame('Rectangle de 5 par 5', AreaNotation::describeInFrench('circle-0-2'));
        $this->assertSame('Cercle de 1 à 2', AreaNotation::describeInFrench('circle-1-2'));
        $this->assertSame('Cercle de 2', AreaNotation::describeInFrench('circle-2-2'));
        $this->assertSame('Forme 99', AreaNotation::describeInFrench('shape-99'));
        $this->assertSame('brute-inconnue', AreaNotation::describeInFrench('brute-inconnue'));
        $this->assertSame('line', AreaNotation::displayShape('rect-1x4'));
        $this->assertSame('point', AreaNotation::displayShape('rect-1x1'));
        $this->assertSame('rect', AreaNotation::displayShape('circle-0-2'));
        $this->assertSame('circle', AreaNotation::displayShape('circle-1-2'));
    }
}
