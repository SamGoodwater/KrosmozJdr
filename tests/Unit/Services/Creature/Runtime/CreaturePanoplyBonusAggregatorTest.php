<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Creature\Runtime;

use App\Models\Entity\Item;
use App\Models\Entity\Npc;
use App\Models\Entity\Panoply;
use App\Models\Type\ItemType;
use App\Services\Creature\Runtime\CreaturePanoplyBonusAggregator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Paliers de panoplie : un set incomplet accorde déjà les bonus atteints.
 */
class CreaturePanoplyBonusAggregatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_partial_set_grants_reached_tier_only(): void
    {
        $hatType = ItemType::factory()->create(['dofusdb_type_id' => 16]);
        $capeType = ItemType::factory()->create(['dofusdb_type_id' => 17]);
        $amuletType = ItemType::factory()->create(['dofusdb_type_id' => 1]);

        $hat = Item::factory()->create(['item_type_id' => $hatType->id, 'bonus' => null, 'effect' => null]);
        $cape = Item::factory()->create(['item_type_id' => $capeType->id, 'bonus' => null, 'effect' => null]);
        $amulet = Item::factory()->create(['item_type_id' => $amuletType->id, 'bonus' => null, 'effect' => null]);

        $panoply = Panoply::factory()->create([
            'bonus' => '{"2":{"agility":1},"3":{"strength":2}}',
        ]);
        $panoply->items()->attach([$hat->id, $cape->id, $amulet->id]);

        $npc = Npc::factory()->create();
        $npc->creature->items()->attach($hat->id, [
            'quantity' => 1,
            'equipped' => true,
            'slot' => 'hat',
            'slot_index' => 0,
        ]);
        $npc->creature->items()->attach($cape->id, [
            'quantity' => 1,
            'equipped' => true,
            'slot' => 'cape',
            'slot_index' => 0,
        ]);
        $npc->creature->items()->attach($amulet->id, [
            'quantity' => 1,
            'equipped' => false,
            'slot' => null,
            'slot_index' => 0,
        ]);

        $npc->creature->load(['items.itemType', 'items.panoplies.items.itemType']);
        $totals = (new CreaturePanoplyBonusAggregator)->aggregateTotals($npc->creature->items);

        $this->assertSame(1, $totals['agility'] ?? null);
        $this->assertArrayNotHasKey('strength', $totals);
    }

    public function test_unequipped_pieces_do_not_count_toward_tiers(): void
    {
        $hatType = ItemType::factory()->create(['dofusdb_type_id' => 16]);
        $hat = Item::factory()->create(['item_type_id' => $hatType->id, 'bonus' => null, 'effect' => null]);
        $panoply = Panoply::factory()->create([
            'bonus' => '{"2":{"agility":1}}',
        ]);
        $panoply->items()->attach([$hat->id]);

        $npc = Npc::factory()->create();
        $npc->creature->items()->attach($hat->id, [
            'quantity' => 1,
            'equipped' => false,
            'slot' => null,
            'slot_index' => 0,
        ]);

        $npc->creature->load(['items.itemType', 'items.panoplies.items.itemType']);
        $totals = (new CreaturePanoplyBonusAggregator)->aggregateTotals($npc->creature->items);

        $this->assertSame([], $totals);
    }
}
