<?php

declare(strict_types=1);

namespace Tests\Feature\Entity;

use App\Models\Entity\Consumable;
use App\Models\Entity\Item;
use App\Models\Entity\Npc;
use App\Models\Entity\Resource;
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

    public function test_updating_visible_consumable_quantity_does_not_detach_hidden_one(): void // pragma: allowlist secret
    {
        [$gm, $npc, $bread, $potion] = $this->gmNpcWithHiddenConsumable();

        $response = $this->actingAs($gm)
            ->patchJson(route('entities.npcs.updateConsumables', $npc), [
                'consumables' => [
                    $bread->id => ['quantity' => 2],
                ],
            ])
            ->assertOk();

        $visibleIds = collect($response->json('creature.consumables'))->pluck('id')->all();
        $this->assertContains($bread->id, $visibleIds);
        $this->assertNotContains($potion->id, $visibleIds);

        $creature = $npc->creature->fresh();
        $owned = $creature->consumables()->get()->keyBy('id');
        $this->assertSame(2, (int) $owned[$bread->id]->pivot->quantity);
        $this->assertSame(1, $owned->has($potion->id) ? 1 : 0);
        $this->assertSame(3, (int) $owned[$potion->id]->pivot->quantity);
    }

    public function test_discarding_visible_consumable_does_not_detach_hidden_one(): void // pragma: allowlist secret
    {
        [$gm, $npc, $bread, $potion] = $this->gmNpcWithHiddenConsumable();

        $this->actingAs($gm)
            ->patchJson(route('entities.npcs.updateConsumables', $npc), [
                'consumables' => [],
            ])
            ->assertOk();

        $ids = $npc->creature->fresh()->consumables()->pluck('consumables.id')->all();
        $this->assertSame([$potion->id], $ids);
    }

    public function test_game_master_cannot_attach_hidden_consumable_via_sync(): void // pragma: allowlist secret
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $npc = Npc::factory()->create([
            'state' => 'playable',
            'read_level' => 0,
            'write_level' => User::ROLE_GAME_MASTER,
        ]);
        $hidden = Consumable::factory()->create([
            'name' => 'Potion secrète',
            'state' => 'playable',
            'read_level' => User::ROLE_ADMIN,
            'write_level' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($gm)
            ->patchJson(route('entities.npcs.updateConsumables', $npc), [
                'consumables' => [
                    $hidden->id => ['quantity' => 1],
                ],
            ])
            ->assertOk();

        $this->assertSame(0, $npc->creature->fresh()->consumables()->whereKey($hidden->id)->count());
    }

    public function test_updating_visible_resource_quantity_does_not_detach_hidden_one(): void // pragma: allowlist secret
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $npc = Npc::factory()->create([
            'state' => 'playable',
            'read_level' => 0,
            'write_level' => User::ROLE_GAME_MASTER,
        ]);
        $wheat = Resource::factory()->create([
            'name' => 'Blé visible',
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
        ]);
        $ore = Resource::factory()->create([
            'name' => 'Minerai secret',
            'state' => 'playable',
            'read_level' => User::ROLE_ADMIN,
            'write_level' => User::ROLE_ADMIN,
        ]);
        $npc->creature->resources()->attach($wheat->id, ['quantity' => 1]);
        $npc->creature->resources()->attach($ore->id, ['quantity' => 4]);

        $this->actingAs($gm)
            ->patchJson(route('entities.npcs.updateResources', $npc), [
                'resources' => [
                    $wheat->id => ['quantity' => 2],
                ],
            ])
            ->assertOk();

        $owned = $npc->creature->fresh()->resources()->get()->keyBy('id');
        $this->assertSame(2, (int) $owned[$wheat->id]->pivot->quantity);
        $this->assertSame(1, $owned->has($ore->id) ? 1 : 0);
        $this->assertSame(4, (int) $owned[$ore->id]->pivot->quantity);
    }

    /**
     * @return array{0: User, 1: Npc, 2: Consumable, 3: Consumable}
     */
    private function gmNpcWithHiddenConsumable(): array
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $npc = Npc::factory()->create([
            'state' => 'playable',
            'read_level' => 0,
            'write_level' => User::ROLE_GAME_MASTER,
        ]);
        $bread = Consumable::factory()->create([
            'name' => 'Pain visible',
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
        ]);
        $potion = Consumable::factory()->create([
            'name' => 'Potion admin',
            'state' => 'playable',
            'read_level' => User::ROLE_ADMIN,
            'write_level' => User::ROLE_ADMIN,
        ]);
        $npc->creature->consumables()->attach($bread->id, ['quantity' => 1]);
        $npc->creature->consumables()->attach($potion->id, ['quantity' => 3]);

        return [$gm, $npc, $bread, $potion];
    }
}
