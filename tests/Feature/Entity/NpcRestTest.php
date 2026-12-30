<?php

declare(strict_types=1);

namespace Tests\Feature\Entity;

use App\Models\CreatureTemporaryEffect;
use App\Models\Entity\Consumable;
use App\Models\Entity\Npc;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Repos court et long d’un PNJ.
 */
class NpcRestTest extends TestCase
{
    use RefreshDatabase;

    public function test_short_rest_lists_healing_consumables_and_rolls_dice(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => 'playable']);
        $npc->creature->update(['level' => '4']);
        $bread = Consumable::factory()->create([
            'name' => 'Pain de soin',
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_ADMIN,
            'duration' => 'Instantané',
            'effect' => 'Restaure 3 PV. Hors combat uniquement.',
            'bonus' => '{"life_points_restore":3}',
        ]);
        $potion = Consumable::factory()->create([
            'name' => 'Potion de dés',
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_ADMIN,
            'duration' => 'Instantané',
            'effect' => 'Restaure 1d4 PV.',
            'bonus' => '{"life_points_restore":"1d4"}',
        ]);
        $beer = Consumable::factory()->create([
            'name' => 'Bière d\'Amakna',
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_ADMIN,
            'duration' => 'Jusqu’au prochain repos long (8 h max)',
            'effect' => '+1 Supercherie',
            'bonus' => '{"deception":1}',
        ]);
        $npc->creature->consumables()->attach($bread->id, ['quantity' => 2]);
        $npc->creature->consumables()->attach($potion->id, ['quantity' => 1]);
        $npc->creature->consumables()->attach($beer->id, ['quantity' => 1]);

        $this->actingAs($admin)
            ->getJson(route('entities.npcs.restOptions', $npc))
            ->assertOk()
            ->assertJsonCount(2, 'consumables')
            ->assertJsonPath('hit_dice', 4)
            ->assertJsonPath('consumables.0.name', 'Pain de soin')
            ->assertJsonPath('consumables.1.has_dice', true)
            ->assertJsonPath('consumables.1.formula', '1d4');

        $response = $this->actingAs($admin)
            ->postJson(route('entities.npcs.rest', $npc), [
                'kind' => 'short',
                'consumables' => [
                    ['id' => $bread->id, 'quantity' => 1],
                    ['id' => $potion->id, 'quantity' => 1],
                ],
            ])
            ->assertOk();

        $heal = (int) $response->json('immediate_heal');
        $this->assertGreaterThanOrEqual(4, $heal);
        $this->assertLessThanOrEqual(7, $heal);
        $this->assertSame('1d4', $response->json('rolls.0.formula'));
        $this->assertSame(1, (int) $npc->creature->fresh()->consumables()->whereKey($bread->id)->first()?->pivot->quantity);
        $this->assertNull($npc->creature->fresh()->consumables()->whereKey($potion->id)->first());
        $this->assertSame(1, (int) $npc->creature->fresh()->consumables()->whereKey($beer->id)->first()?->pivot->quantity);
    }

    public function test_short_rest_rejects_more_consumables_than_hit_dice(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => 'playable']);
        $npc->creature->update(['level' => '1']);
        $bread = Consumable::factory()->create([
            'name' => 'Pain de soin',
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_ADMIN,
            'duration' => 'Instantané',
            'effect' => 'Restaure 3 PV. Hors combat uniquement.',
            'bonus' => '{"life_points_restore":3}',
        ]);
        $npc->creature->consumables()->attach($bread->id, ['quantity' => 3]);

        $this->actingAs($admin)
            ->postJson(route('entities.npcs.rest', $npc), [
                'kind' => 'short',
                'consumables' => [
                    ['id' => $bread->id, 'quantity' => 2],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['consumables']);

        $this->assertSame(3, (int) $npc->creature->fresh()->consumables()->whereKey($bread->id)->first()?->pivot->quantity);
    }

    public function test_long_rest_expires_effects_until_long_rest(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => 'playable']);
        $beer = Consumable::factory()->create([
            'name' => 'Bière d\'Amakna',
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_ADMIN,
            'duration' => 'Jusqu’au prochain repos long (8 h max)',
            'effect' => '+1 Supercherie',
            'bonus' => '{"deception":1}',
        ]);
        $npc->creature->consumables()->attach($beer->id, ['quantity' => 1]);

        $this->actingAs($admin)
            ->postJson(route('entities.npcs.consumeConsumable', [$npc, $beer]))
            ->assertOk();
        $this->assertSame(1, CreatureTemporaryEffect::query()->where('creature_id', $npc->creature_id)->count());

        $this->actingAs($admin)
            ->postJson(route('entities.npcs.rest', $npc), ['kind' => 'long'])
            ->assertOk()
            ->assertJsonPath('temporary_effects', [])
            ->assertJsonPath('expired.0', 'Bière d\'Amakna');

        $this->assertSame(0, CreatureTemporaryEffect::query()->where('creature_id', $npc->creature_id)->count());
    }

    public function test_short_rest_expires_one_hour_effects(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => 'playable']);
        CreatureTemporaryEffect::query()->create([
            'creature_id' => $npc->creature_id,
            'source_type' => CreatureTemporaryEffect::SOURCE_CONSUMABLE,
            'source_id' => 1,
            'caster_creature_id' => $npc->creature_id,
            'label' => 'Pain de force',
            'short_text' => '+2 Force',
            'icon' => 'fa-solid fa-flask',
            'duration' => '1 heure',
            'payload' => ['bonuses' => ['strong_consumable' => 2], 'condition_ids' => [], 'heal' => 0, 'temp' => 0, 'shield' => 0],
        ]);

        $this->actingAs($admin)
            ->postJson(route('entities.npcs.rest', $npc), ['kind' => 'short'])
            ->assertOk()
            ->assertJsonPath('expired.0', 'Pain de force');

        $this->assertSame(0, CreatureTemporaryEffect::query()->where('creature_id', $npc->creature_id)->count());
    }

    public function test_player_cannot_rest_foreign_npc(): void
    {
        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $npc = Npc::factory()->create([
            'state' => 'playable',
            'write_level' => User::ROLE_GAME_MASTER,
        ]);

        $this->actingAs($player)
            ->postJson(route('entities.npcs.rest', $npc), ['kind' => 'long'])
            ->assertForbidden();
    }
}
