<?php

declare(strict_types=1);

namespace Tests\Feature\Entity;

use App\Models\Entity\Consumable;
use App\Models\Entity\Item;
use App\Models\Entity\Npc;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Quantités d’inventaire PNJ : pièce, consommable.
 */
class NpcKitQuantityTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_item_quantity_as_json(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $item = Item::factory()->create(['name' => 'Cape quantité', 'state' => 'playable']);
        $npc->creature->items()->attach($item->id, [
            'quantity' => 1,
            'equipped' => false,
            'slot' => null,
            'slot_index' => 0,
        ]);

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.updateItemQuantity', [$npc, $item]), [
                'quantity' => 4,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('message', 'Quantité mise à jour.');

        $owned = $npc->creature->fresh()->items()->whereKey($item->id)->first();
        $this->assertNotNull($owned);
        $this->assertSame(4, (int) $owned->pivot->quantity);
    }

    public function test_item_quantity_rejects_zero(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $item = Item::factory()->create(['state' => 'playable']);
        $npc->creature->items()->attach($item->id, [
            'quantity' => 1,
            'equipped' => false,
            'slot' => null,
            'slot_index' => 0,
        ]);

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.updateItemQuantity', [$npc, $item]), [
                'quantity' => 0,
            ])
            ->assertStatus(422);
    }

    public function test_admin_can_set_consumable_quantity(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $bread = Consumable::factory()->create(['name' => 'Pain quantité', 'state' => 'playable']);

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.updateConsumables', $npc), [
                'consumables' => [
                    $bread->id => ['quantity' => 5],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $row = $npc->creature->fresh()->consumables()->whereKey($bread->id)->first();
        $this->assertNotNull($row);
        $this->assertSame(5, (int) $row->pivot->quantity);
    }

    public function test_player_cannot_update_item_quantity(): void
    {
        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $npc = Npc::factory()->create(['write_level' => 3, 'state' => 'playable']);
        $item = Item::factory()->create(['state' => 'playable']);
        $npc->creature->items()->attach($item->id, [
            'quantity' => 1,
            'equipped' => false,
            'slot' => null,
            'slot_index' => 0,
        ]);

        $this->actingAs($player)
            ->patchJson(route('entities.npcs.updateItemQuantity', [$npc, $item]), [
                'quantity' => 2,
            ])
            ->assertForbidden();
    }
}
