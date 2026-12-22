<?php

declare(strict_types=1);

namespace Tests\Feature\Entity;

use App\Models\CreatureActionLog;
use App\Models\CreatureTemporaryEffect;
use App\Models\Entity\Consumable;
use App\Models\Entity\Npc;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Historique de fiche et soin Instantané hors effets temporaires.
 */
class CreatureActionLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_instant_heal_is_logged_and_not_kept_as_temporary_effect(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => 'playable']);
        $heal = Consumable::factory()->create([
            'name' => 'Potion de Mini Soin',
            'state' => 'playable',
            'duration' => 'Instantané',
            'effect' => 'Restaure 1 PV. Hors combat uniquement.',
            'bonus' => '{"life_points_restore":1}',
        ]);
        $npc->creature->consumables()->attach($heal->id, ['quantity' => 1]);

        $this->actingAs($admin)
            ->postJson(route('entities.npcs.consumeConsumable', [$npc, $heal]))
            ->assertOk()
            ->assertJsonPath('immediate_heal', 1)
            ->assertJsonPath('temporary_effects', []);

        $this->assertSame(0, CreatureTemporaryEffect::query()->where('creature_id', $npc->creature_id)->count());
        $this->assertDatabaseHas('creature_action_logs', [
            'creature_id' => $npc->creature_id,
            'kind' => CreatureActionLog::KIND_CONSUMABLE,
        ]);

        $this->actingAs($admin)
            ->getJson(route('entities.creatures.actionLogs', $npc->creature_id))
            ->assertOk()
            ->assertJsonPath('logs.0.kind', 'consumable')
            ->assertJsonPath('logs.0.summary', 'A consommé Potion de Mini Soin : soin 1.');
    }

    public function test_beer_is_kept_as_temporary_effect_and_logged(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => 'playable']);
        $beer = Consumable::factory()->create([
            'name' => 'Bière d\'Amakna',
            'state' => 'playable',
            'duration' => 'Jusqu’au prochain repos long (8 h max)',
            'effect' => '+1 Supercherie',
            'bonus' => '{"deception":1}',
        ]);
        $npc->creature->consumables()->attach($beer->id, ['quantity' => 1]);

        $this->actingAs($admin)
            ->postJson(route('entities.npcs.consumeConsumable', [$npc, $beer]))
            ->assertOk()
            ->assertJsonPath('temporary_effects.0.name', 'Bière d\'Amakna');

        $this->assertSame(1, CreatureTemporaryEffect::query()->where('creature_id', $npc->creature_id)->count());
        $this->assertDatabaseHas('creature_action_logs', [
            'creature_id' => $npc->creature_id,
            'kind' => CreatureActionLog::KIND_CONSUMABLE,
        ]);
    }

    public function test_session_log_is_refused_without_update_right(): void
    {
        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $npc = Npc::factory()->create(['state' => 'playable', 'write_level' => 3]);

        $this->postJson(route('entities.creatures.storeActionLog', $npc->creature_id), [
            'kind' => 'vitals',
            'summary' => 'PV : 12 → 8',
        ])->assertUnauthorized();

        $this->actingAs($player)
            ->postJson(route('entities.creatures.storeActionLog', $npc->creature_id), [
                'kind' => 'vitals',
                'summary' => 'PV : 12 → 8',
            ])
            ->assertForbidden();
    }

    public function test_history_list_can_be_filtered(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => 'playable']);
        CreatureActionLog::query()->create([
            'creature_id' => $npc->creature_id,
            'actor_user_id' => $admin->id,
            'kind' => CreatureActionLog::KIND_CONSUMABLE,
            'summary' => 'A consommé un pain.',
            'payload' => ['source_id' => 1],
            'created_at' => now()->subMinute(),
        ]);
        CreatureActionLog::query()->create([
            'creature_id' => $npc->creature_id,
            'actor_user_id' => $admin->id,
            'kind' => CreatureActionLog::KIND_VITALS,
            'summary' => 'PV : 12 → 8',
            'payload' => ['before' => 12, 'after' => 8],
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->getJson(route('entities.creatures.actionLogs', [$npc->creature_id, 'filter' => 'session']))
            ->assertOk()
            ->assertJsonPath('logs.0.kind', 'vitals')
            ->assertJsonMissing(['kind' => 'consumable']);

        $this->actingAs($admin)
            ->getJson(route('entities.creatures.actionLogs', [$npc->creature_id, 'filter' => 'effects']))
            ->assertOk()
            ->assertJsonPath('logs.0.kind', 'consumable')
            ->assertJsonCount(1, 'logs');
    }
}
