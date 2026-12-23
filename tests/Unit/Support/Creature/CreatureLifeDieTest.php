<?php

declare(strict_types=1);

namespace Tests\Unit\Support\Creature;

use App\Support\Creature\CreatureLifeDie;
use Tests\TestCase;

/**
 * @see CreatureLifeDie
 */
class CreatureLifeDieTest extends TestCase
{
    public function test_override_wins_over_breed(): void
    {
        $this->assertSame('1d10', CreatureLifeDie::resolve('d10', '1d8', null));
    }

    public function test_extracts_die_from_monster_formula(): void
    {
        $this->assertSame('1d6', CreatureLifeDie::extractDieFromFormula('5+2d6/2'));
        $this->assertSame('1d6', CreatureLifeDie::resolve(null, null, '5+2d6/2'));
    }

    public function test_rejects_unknown_class_die(): void
    {
        $this->assertNull(CreatureLifeDie::normalizeClassDie('1d7'));
    }
}
