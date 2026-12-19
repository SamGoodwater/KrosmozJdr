<?php

declare(strict_types=1);

namespace Tests\Feature\Entity;

use App\Models\Entity\Npc;
use App\Models\Entity\Resource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Inventaire ressources d’un PNJ : sync quantité, jeter une ligne.
 */
class NpcInventoryResourcesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_sync_and_discard_npc_resources(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $wheat = Resource::factory()->create(['name' => 'Blé', 'state' => 'playable']);
        $wood = Resource::factory()->create(['name' => 'Bois', 'state' => 'playable']);

        $this->actingAs($admin)
            ->patch(route('entities.npcs.updateResources', $npc), [
                'resources' => [
                    $wheat->id => ['quantity' => 2],
                    $wood->id => ['quantity' => 1],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $rows = $npc->creature->resources()->get()->keyBy('id');
        $this->assertSame(2, (int) $rows[$wheat->id]->pivot->quantity);
        $this->assertTrue($rows->has($wood->id));

        $this->actingAs($admin)
            ->patch(route('entities.npcs.updateResources', $npc), [
                'resources' => [
                    $wheat->id => ['quantity' => 2],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $remaining = $npc->creature->resources()->pluck('resources.id')->all();
        $this->assertSame([$wheat->id], $remaining);
    }

    public function test_player_cannot_update_npc_resources(): void
    {
        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $npc = Npc::factory()->create(['write_level' => 3, 'state' => 'playable']);
        $resource = Resource::factory()->create(['state' => 'playable']);

        $this->actingAs($player)
            ->patch(route('entities.npcs.updateResources', $npc), [
                'resources' => [
                    $resource->id => ['quantity' => 1],
                ],
            ])
            ->assertForbidden();
    }
}
