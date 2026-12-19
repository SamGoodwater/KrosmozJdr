<?php

declare(strict_types=1);

namespace Tests\Feature\Entity;

use App\Models\Entity\Aptitude;
use App\Models\Entity\Capability;
use App\Models\Entity\Consumable;
use App\Models\Entity\Item;
use App\Models\Entity\Monster;
use App\Models\Entity\Resource;
use App\Models\Entity\Spell;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fiche monstre : droits ligne du catalogue, capacités et butin (ndX + chance de drop).
 */
class MonsterKitAndLootTest extends TestCase
{
    use RefreshDatabase;

    public function test_table_payload_exposes_state_and_row_permissions(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create(['state' => 'playable']);

        $response = $this->actingAs($admin)
            ->getJson(route('api.tables.monsters', ['format' => 'entities', 'limit' => 50]))
            ->assertOk();

        $row = collect($response->json('entities'))->firstWhere('id', $monster->id);
        $this->assertNotNull($row);
        $this->assertSame('playable', $row['state']);
        $this->assertTrue($row['can']['update']);
    }

    public function test_admin_can_sync_loot_with_dice_quantity_and_drop_rate(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create();
        $wool = Resource::factory()->create();
        $leather = Resource::factory()->create();

        $this->actingAs($admin)
            ->patch(route('entities.monsters.updateResources', $monster), [
                'resources' => [
                    $wool->id => ['quantity' => '1d3', 'drop_rate' => '25'],
                    $leather->id => ['quantity' => '', 'drop_rate' => '1D20'],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $rows = $monster->creature->resources()->get()->keyBy('id');
        $this->assertSame('1d3', $rows[$wool->id]->pivot->quantity);
        $this->assertSame('25', $rows[$wool->id]->pivot->drop_rate);
        $this->assertSame('1', $rows[$leather->id]->pivot->quantity);
        $this->assertSame('1d20', $rows[$leather->id]->pivot->drop_rate);
    }

    public function test_loot_rejects_invalid_quantity_and_rate(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create();
        $resource = Resource::factory()->create();

        $this->actingAs($admin)
            ->from(route('entities.monsters.edit', $monster))
            ->patch(route('entities.monsters.updateResources', $monster), [
                'resources' => [
                    $resource->id => ['quantity' => 'beaucoup', 'drop_rate' => '150'],
                ],
            ])
            ->assertSessionHasErrors([
                "resources.{$resource->id}.quantity",
                "resources.{$resource->id}.drop_rate",
            ]);

        $this->assertSame(0, $monster->creature->resources()->count());
    }

    public function test_game_master_cannot_sync_loot(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $monster = Monster::factory()->create();
        $resource = Resource::factory()->create();

        $this->actingAs($gm)
            ->patch(route('entities.monsters.updateResources', $monster), [
                'resources' => [$resource->id => ['quantity' => '1']],
            ])
            ->assertForbidden();
    }

    public function test_show_exposes_capabilities_and_loot(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create();
        $capability = Capability::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST]);
        $resource = Resource::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST]);
        $monster->creature->capabilities()->attach($capability->id);
        $monster->creature->resources()->attach($resource->id, ['quantity' => '2d4', 'drop_rate' => '10']);

        $this->actingAs($admin)
            ->get(route('entities.monsters.show', $monster))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('monster.data.creature.capabilities.0.id', $capability->id)
                ->where('monster.data.creature.resources.0.pivot.quantity', '2d4')
                ->where('monster.data.creature.resources.0.pivot.drop_rate', '10'));
    }

    public function test_admin_can_sync_creature_spells_and_capabilities(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create();
        $spell = Spell::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST]);
        $capability = Capability::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST]);

        $this->actingAs($admin)
            ->patch(route('entities.monsters.updateSpells', $monster), [
                'spells' => [$spell->id],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->patch(route('entities.monsters.updateCapabilities', $monster), [
                'capabilities' => [$capability->id],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertTrue($monster->creature->spells()->whereKey($spell->id)->exists());
        $this->assertTrue($monster->creature->capabilities()->whereKey($capability->id)->exists());
    }

    public function test_full_sheet_can_add_and_remove_spells_as_json(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create();
        $first = Spell::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST]);
        $second = Spell::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST]);

        $this->actingAs($admin)
            ->patchJson(route('entities.monsters.updateSpells', $monster), [
                'action' => 'add_spell',
                'spell_ids' => [$first->id, $second->id],
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('message', 'Sorts ajoutés.')
            ->assertJsonCount(2, 'spells');

        $this->actingAs($admin)
            ->patchJson(route('entities.monsters.updateSpells', $monster), [
                'action' => 'remove_spell',
                'spell_id' => $first->id,
            ])
            ->assertOk()
            ->assertJsonCount(1, 'spells')
            ->assertJsonPath('spells.0.id', $second->id);

        $this->assertFalse($monster->creature->spells()->whereKey($first->id)->exists());
        $this->assertTrue($monster->creature->spells()->whereKey($second->id)->exists());
    }

    public function test_full_sheet_can_add_and_remove_aptitudes_as_json(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create();
        $first = Aptitude::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST]);
        $second = Aptitude::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST]);

        $this->actingAs($admin)
            ->patchJson(route('entities.monsters.updateAptitudes', $monster), [
                'action' => 'add_aptitude',
                'aptitude_ids' => [$first->id, $second->id],
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('message', 'Aptitudes ajoutées.')
            ->assertJsonCount(2, 'aptitudes');

        $this->actingAs($admin)
            ->get(route('entities.monsters.show', $monster))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('monster.data.creature.aptitudes', 2));

        $this->actingAs($admin)
            ->patchJson(route('entities.monsters.updateAptitudes', $monster), [
                'action' => 'remove_aptitude',
                'aptitude_id' => $first->id,
            ])
            ->assertOk()
            ->assertJsonCount(1, 'aptitudes')
            ->assertJsonPath('aptitudes.0.id', $second->id);

        $this->assertFalse($monster->creature->aptitudes()->whereKey($first->id)->exists());
        $this->assertTrue($monster->creature->aptitudes()->whereKey($second->id)->exists());
    }

    public function test_admin_can_sync_creature_items_and_consumables(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create();
        $item = Item::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST]);
        $consumable = Consumable::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST]);

        $this->actingAs($admin)
            ->patch(route('entities.monsters.updateItems', $monster), [
                'items' => [$item->id],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->patch(route('entities.monsters.updateConsumables', $monster), [
                'consumables' => [
                    $consumable->id => ['quantity' => 3],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertTrue($monster->creature->items()->whereKey($item->id)->exists());
        $this->assertSame(1, (int) $monster->creature->items()->whereKey($item->id)->first()->pivot->quantity);
        $this->assertTrue($monster->creature->consumables()->whereKey($consumable->id)->exists());
        $this->assertSame(3, (int) $monster->creature->consumables()->whereKey($consumable->id)->first()->pivot->quantity);
    }
}
