<?php

declare(strict_types=1);

namespace Tests\Unit\Support\Entity;

use App\Support\Entity\KrosmozEquipmentBonusKey;
use PHPUnit\Framework\TestCase;

final class KrosmozEquipmentBonusKeyTest extends TestCase
{
    public function test_strips_object_and_creature_suffixes(): void
    {
        $this->assertSame('failure_hit', KrosmozEquipmentBonusKey::canonicalShort('failure_hit_creature'));
        $this->assertSame('critical_hit', KrosmozEquipmentBonusKey::canonicalShort('critical_hit_object'));
        $this->assertSame('soin_consumable', KrosmozEquipmentBonusKey::canonicalShort('soin_consumable'));
        $this->assertSame('strength', KrosmozEquipmentBonusKey::canonicalShort('strength'));
    }
}
