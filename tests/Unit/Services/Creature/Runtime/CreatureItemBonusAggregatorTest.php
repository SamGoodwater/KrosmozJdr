<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Creature\Runtime;

use App\Services\Creature\Runtime\CreatureItemBonusAggregator;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Test pur (sans base Laravel) : agrégation JSON bonus objets.
 */
final class CreatureItemBonusAggregatorTest extends TestCase
{
    #[Test]
    public function it_sums_bonuses_with_quantities(): void
    {
        $aggregator = new CreatureItemBonusAggregator;

        $a = (object) [
            'id' => 1,
            'name' => 'A',
            'bonus' => '{"strength": 2, "athletics": 1}',
            'pivot' => (object) ['quantity' => 2],
        ];

        $b = (object) [
            'id' => 2,
            'name' => 'B',
            'bonus' => '{"athletics": 3}',
            'pivot' => (object) ['quantity' => 1],
        ];

        $totals = $aggregator->aggregateTotals(new Collection([$a, $b]));

        $this->assertSame(4, $totals['strength']);
        $this->assertSame(5, $totals['athletics']);
    }

    #[Test]
    public function it_returns_empty_for_invalid_json(): void
    {
        $aggregator = new CreatureItemBonusAggregator;
        $item = (object) [
            'id' => 1,
            'name' => 'X',
            'bonus' => 'not-json',
            'pivot' => (object) ['quantity' => 1],
        ];

        $this->assertSame([], $aggregator->aggregateTotals(new Collection([$item])));
    }

    #[Test]
    public function it_prefers_effect_json_over_bonus(): void
    {
        $aggregator = new CreatureItemBonusAggregator;
        $item = (object) [
            'id' => 1,
            'name' => 'E',
            'effect' => '{"life_points_max": 3}',
            'bonus' => '{"life_points_max": 99}',
            'pivot' => (object) ['quantity' => 1],
        ];

        $totals = $aggregator->aggregateTotals(new Collection([$item]));
        $this->assertSame(3, $totals['life_points_max']);
    }

    #[Test]
    public function it_skips_an_item_until_the_creature_reaches_its_level(): void
    {
        $aggregator = new CreatureItemBonusAggregator;
        $item = (object) [
            'id' => 5,
            'name' => 'Anneau',
            'level' => '5',
            'effect' => '{"action_points": 1}',
            'pivot' => (object) ['quantity' => 1],
        ];
        $items = new Collection([$item]);

        $this->assertSame([], $aggregator->aggregateTotals($items, 4));
        $this->assertSame(1, $aggregator->aggregateTotals($items, 5)['action_points']);
        $this->assertSame(1, $aggregator->aggregateTotals($items, 7)['action_points']);
        $this->assertSame(5, $aggregator->aggregatePerItemLines($items)[0]['required_level']);
    }

    #[Test]
    public function it_skips_unequipped_items(): void
    {
        $aggregator = new CreatureItemBonusAggregator;
        $worn = (object) [
            'id' => 1,
            'name' => 'Porté',
            'bonus' => '{"strength": 2}',
            'pivot' => (object) ['quantity' => 1, 'equipped' => true],
        ];
        $bag = (object) [
            'id' => 2,
            'name' => 'Sac',
            'bonus' => '{"strength": 9}',
            'pivot' => (object) ['quantity' => 1, 'equipped' => false],
        ];

        $totals = $aggregator->aggregateTotals(new Collection([$worn, $bag]));
        $this->assertSame(2, $totals['strength']);
        $this->assertCount(1, $aggregator->aggregatePerItemLines(new Collection([$worn, $bag])));
    }
}
