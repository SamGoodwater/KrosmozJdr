<?php

declare(strict_types=1);

namespace Tests\Feature\Entity;

use App\Models\Entity\Item;
use App\Models\Entity\Npc;
use App\Models\Type\ItemType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Six emplacements Dofus / trophée ; l’index 6 est refusé.
 */
class NpcKitDofusSlotTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_equip_six_dofus_on_distinct_indexes(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $type = ItemType::factory()->create(['dofusdb_type_id' => 23, 'name' => 'Dofus']);

        $ids = [];
        for ($i = 0; $i < 6; $i++) {
            $item = Item::factory()->create([
                'name' => 'Dofus '.$i,
                'item_type_id' => $type->id,
                'state' => 'playable',
            ]);
            $ids[] = $item->id;
            $npc->creature->items()->attach($item->id, [
                'quantity' => 1,
                'equipped' => false,
                'slot' => null,
                'slot_index' => 0,
            ]);

            $this->actingAs($admin)
                ->patchJson(route('entities.npcs.equipItem', [$npc, $item]), [
                    'slot_index' => $i,
                ])
                ->assertOk()
                ->assertJsonPath('ok', true);
        }

        $worn = $npc->creature->fresh()->items()
            ->wherePivot('equipped', true)
            ->wherePivot('slot', 'dofus')
            ->get();
        $this->assertCount(6, $worn);
        $this->assertEqualsCanonicalizing(
            [0, 1, 2, 3, 4, 5],
            $worn->map(fn (Item $item): int => (int) $item->pivot->slot_index)->all(),
        );
    }

    public function test_slot_index_above_five_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $type = ItemType::factory()->create(['dofusdb_type_id' => 23, 'name' => 'Dofus']);
        $item = Item::factory()->create([
            'item_type_id' => $type->id,
            'state' => 'playable',
        ]);
        $npc->creature->items()->attach($item->id, [
            'quantity' => 1,
            'equipped' => false,
            'slot' => null,
            'slot_index' => 0,
        ]);

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.equipItem', [$npc, $item]), [
                'slot_index' => 6,
            ])
            ->assertStatus(422);
    }
}
