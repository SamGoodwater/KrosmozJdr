<?php

declare(strict_types=1);

namespace Tests\Feature\Entity;

use App\Models\Entity\Item;
use App\Models\Entity\Npc;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Le kit JSON et les mutations respectent la visibilité des pièces.
 */
class NpcKitVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_game_master_cannot_possess_hidden_item(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $npc = Npc::factory()->create([
            'state' => 'playable',
            'read_level' => 0,
            'write_level' => User::ROLE_GAME_MASTER,
        ]);
        $hidden = Item::factory()->create([
            'name' => 'Pièce cachée',
            'state' => 'playable',
            'read_level' => User::ROLE_ADMIN,
            'write_level' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($gm)
            ->postJson(route('entities.npcs.possessItem', $npc), [
                'item_id' => $hidden->id,
                'equip' => false,
            ])
            ->assertForbidden();

        $this->assertFalse($npc->creature->items()->whereKey($hidden->id)->exists());
    }

    public function test_kit_snapshot_omits_hidden_item_already_possessed(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $npc = Npc::factory()->create([
            'state' => 'playable',
            'read_level' => 0,
            'write_level' => User::ROLE_GAME_MASTER,
        ]);
        $visible = Item::factory()->create([
            'name' => 'Cape visible',
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
        ]);
        $hidden = Item::factory()->create([
            'name' => 'Cape secrète',
            'state' => 'playable',
            'read_level' => User::ROLE_ADMIN,
            'write_level' => User::ROLE_ADMIN,
        ]);
        $npc->creature->items()->attach($visible->id, [
            'quantity' => 1,
            'equipped' => false,
            'slot' => null,
            'slot_index' => 0,
        ]);
        $npc->creature->items()->attach($hidden->id, [
            'quantity' => 1,
            'equipped' => false,
            'slot' => null,
            'slot_index' => 0,
        ]);

        $response = $this->actingAs($gm)
            ->patchJson(route('entities.npcs.updateItemQuantity', [$npc, $visible]), [
                'quantity' => 2,
            ])
            ->assertOk();

        $ids = collect($response->json('creature.items'))->pluck('id')->all();
        $this->assertContains($visible->id, $ids);
        $this->assertNotContains($hidden->id, $ids);
    }
}
