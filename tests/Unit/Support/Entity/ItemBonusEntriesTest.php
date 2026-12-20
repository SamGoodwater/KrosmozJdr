<?php

declare(strict_types=1);

namespace Tests\Unit\Support\Entity;

use App\Support\Entity\ItemBonusEntries;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ItemBonusEntriesTest extends TestCase
{
    #[Test]
    public function normalize_keeps_ordered_entries_and_drops_invalid(): void
    {
        $out = ItemBonusEntries::normalize([
            [
                'type' => 'characteristic',
                'characteristic_key' => 'strength',
                'value' => 10,
                'condition' => ' Si équipé ',
                'comment' => '',
            ],
            [
                'type' => 'spell',
                'entity_id' => 42,
                'entity_name' => 'Flamiche',
            ],
            [
                'type' => 'text',
                'text' => '  ',
            ],
            [
                'type' => 'degree',
                'degree_id' => 7,
            ],
            [
                'type' => 'unknown',
                'value' => 1,
            ],
        ]);

        $this->assertCount(3, $out);
        $this->assertSame('characteristic', $out[0]['type']);
        $this->assertSame('strength', $out[0]['characteristic_key']);
        $this->assertSame(10, $out[0]['value']);
        $this->assertSame('Si équipé', $out[0]['condition']);
        $this->assertNull($out[0]['comment']);
        $this->assertSame('spell', $out[1]['type']);
        $this->assertSame(42, $out[1]['entity_id']);
        $this->assertSame('degree', $out[2]['type']);
        $this->assertSame(7, $out[2]['degree_id']);
    }

    #[Test]
    public function flat_numeric_map_only_uses_numeric_characteristics(): void
    {
        $map = ItemBonusEntries::flatNumericMap([
            ['type' => 'characteristic', 'characteristic_key' => 'strength', 'value' => 5],
            ['type' => 'characteristic', 'characteristic_key' => 'vitality', 'value' => '12'],
            ['type' => 'characteristic', 'characteristic_key' => 'chance', 'value' => '[level]'],
            ['type' => 'spell', 'entity_id' => 1],
        ]);

        $this->assertSame(['strength' => 5, 'vitality' => 12], $map);
    }

    #[Test]
    public function flat_numeric_map_canonicalizes_creature_keys(): void
    {
        $map = ItemBonusEntries::flatNumericMap([
            ['type' => 'characteristic', 'characteristic_key' => 'failure_hit_creature', 'value' => 1],
            ['type' => 'characteristic', 'characteristic_key' => 'failure_hit', 'value' => 2],
        ]);

        $this->assertSame(['failure_hit' => 3], $map);
    }

    #[Test]
    public function from_flat_bonus_effect_builds_characteristic_rows(): void
    {
        $rows = ItemBonusEntries::fromFlatBonusEffect('{"strength":3}', null);
        $this->assertCount(1, $rows);
        $this->assertSame('characteristic', $rows[0]['type']);
        $this->assertSame('strength', $rows[0]['characteristic_key']);
        $this->assertSame(3, $rows[0]['value']);
    }

    #[Test]
    public function normalize_canonicalizes_creature_characteristic_keys(): void
    {
        $out = ItemBonusEntries::normalize([
            [
                'type' => 'characteristic',
                'characteristic_key' => 'failure_hit_creature',
                'value' => 1,
            ],
        ]);

        $this->assertSame('failure_hit', $out[0]['characteristic_key']);
    }
}
