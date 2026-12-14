<?php

namespace Tests\Feature\Entity;

use App\Http\Middleware\CheckRole;
use App\Models\Entity\Consumable;
use App\Models\Entity\Resource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase; // pragma: allowlist secret
use Tests\TestCase;

/**
 * Recette de consommable : l’authorize doit viser le consommable, pas un item.
 */
class ConsumableControllerUpdateResourcesTest extends TestCase
{
    use RefreshDatabase; // pragma: allowlist secret

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(CheckRole::class);
        $this->withSession(['_token' => 'test-token']);
    }

    public function test_admin_can_update_consumable_recipe_resources(): void // pragma: allowlist secret
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $consumable = Consumable::factory()->create();
        $resource1 = Resource::factory()->create();
        $resource2 = Resource::factory()->create();

        $response = $this->actingAs($admin)
            ->from(route('entities.consumables.edit', $consumable))
            ->post(route('entities.consumables.updateResources', $consumable), [
                '_method' => 'PATCH',
                'resources' => [
                    $resource1->id => ['quantity' => 2],
                    $resource2->id => ['quantity' => 4],
                ],
            ]);

        $response->assertRedirect();
        $fresh = $consumable->fresh()->resources;
        $this->assertCount(2, $fresh);
        $this->assertSame(2, (int) $fresh->find($resource1->id)->pivot->quantity);
        $this->assertSame(4, (int) $fresh->find($resource2->id)->pivot->quantity);
    }

    public function test_player_cannot_update_consumable_recipe_resources(): void // pragma: allowlist secret
    {
        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $consumable = Consumable::factory()->create();
        $resource = Resource::factory()->create();

        $response = $this->actingAs($player)
            ->post(route('entities.consumables.updateResources', $consumable), [
                '_method' => 'PATCH',
                'resources' => [
                    $resource->id => ['quantity' => 1],
                ],
            ]);

        $response->assertForbidden();
        $this->assertCount(0, $consumable->fresh()->resources);
    }
}
