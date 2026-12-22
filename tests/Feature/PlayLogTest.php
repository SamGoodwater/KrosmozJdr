<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Entity\Npc;
use App\Models\Entity\Scenario;
use App\Models\PlayLogMessage;
use App\Models\User;
use App\Services\Characteristic\Getter\CharacteristicGetterService;
use Database\Seeders\CharacteristicSeeder;
use Database\Seeders\ConsumableCharacteristicSeeder;
use Database\Seeders\CreatureCharacteristicSeeder;
use Database\Seeders\ObjectCharacteristicSeeder;
use Database\Seeders\ProfileCharacteristicSeeder;
use Database\Seeders\SpellCharacteristicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Journal de table : droits, jets serveur, édition et relance.
 */
class PlayLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CharacteristicSeeder::class);
        $this->seed(CreatureCharacteristicSeeder::class);
        $this->seed(ObjectCharacteristicSeeder::class);
        $this->seed(SpellCharacteristicSeeder::class);
        $this->seed(ConsumableCharacteristicSeeder::class);
        $this->seed(ProfileCharacteristicSeeder::class);
        app(CharacteristicGetterService::class)->clearCache();
    }

    public function test_guest_cannot_read_the_play_log(): void
    {
        $this->getJson(route('play-log.index'))->assertUnauthorized();
    }

    public function test_personal_log_is_hidden_from_another_account(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $other = User::factory()->create(['role' => User::ROLE_PLAYER]);

        $this->actingAs($owner)
            ->postJson(route('play-log.store'), ['body' => 'Secret de table'])
            ->assertCreated();

        $this->actingAs($other)
            ->getJson(route('play-log.index'))
            ->assertOk()
            ->assertJsonCount(0, 'messages');
    }

    public function test_scenario_member_can_read_and_write(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $member = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $scenario = Scenario::factory()->create([
            'created_by' => $owner->id,
            'is_public' => false,
            'state' => 'playable',
        ]);
        $scenario->users()->attach($member->id);

        $this->actingAs($member)
            ->postJson(route('play-log.store'), [
                'scenario_id' => $scenario->id,
                'body' => 'On commence',
            ])
            ->assertCreated();

        $this->actingAs($owner)
            ->getJson(route('play-log.index', ['scenario_id' => $scenario->id]))
            ->assertOk()
            ->assertJsonPath('messages.0.body', 'On commence');
    }

    public function test_public_scenario_is_not_enough_without_membership(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $stranger = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $scenario = Scenario::factory()->create([
            'created_by' => $owner->id,
            'is_public' => true,
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
        ]);

        $this->actingAs($stranger)
            ->getJson(route('play-log.index', ['scenario_id' => $scenario->id]))
            ->assertForbidden();
    }

    public function test_slash_roll_stores_a_server_total(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_PLAYER]);

        $response = $this->actingAs($user)
            ->postJson(route('play-log.store'), [
                'body' => '/r 1d20+5',
                'mode' => 'normal',
            ])
            ->assertCreated();

        $this->assertSame('roll', $response->json('message.kind'));
        $this->assertSame('1d20+5', $response->json('message.payload.formula'));
        $this->assertIsNumeric($response->json('message.payload.total'));
        $this->assertGreaterThanOrEqual(6, (int) $response->json('message.payload.total'));
        $this->assertLessThanOrEqual(25, (int) $response->json('message.payload.total'));
    }

    public function test_sheet_roll_uses_runtime_bonus_not_client_total(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $npc = Npc::factory()->create([
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('play-log.rolls'), [
                'creature_id' => $npc->creature_id,
                'source' => 'skill',
                'key' => 'perception_creature',
                'body' => 'Perception',
            ])
            ->assertCreated();

        $formula = (string) $response->json('message.payload.formula');
        $this->assertMatchesRegularExpression('/^1d20([+-]\d+)?$/', $formula);
        $this->assertSame('skill', $response->json('message.payload.source'));
        $this->assertSame('perception_creature', $response->json('message.payload.key'));
        $this->assertArrayNotHasKey('client_total', $response->json('message.payload') ?? []);
    }

    public function test_advantage_keeps_two_rolls(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_PLAYER]);

        $response = $this->actingAs($user)
            ->postJson(route('play-log.store'), [
                'body' => '/roll 1d20',
                'mode' => 'advantage',
            ])
            ->assertCreated();

        $rolls = $response->json('message.payload.rolls');
        $this->assertCount(2, $rolls);
        $kept = (int) $response->json('message.payload.total');
        $this->assertSame(max((int) $rolls[0]['total'], (int) $rolls[1]['total']), $kept);
    }

    public function test_roll_text_cannot_be_edited(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $created = $this->actingAs($user)
            ->postJson(route('play-log.store'), ['body' => '/r 1d20'])
            ->assertCreated();

        $this->actingAs($user)
            ->patchJson(route('play-log.update', $created->json('message.id')), [
                'body' => 'triche',
            ])
            ->assertStatus(422);
    }

    public function test_reroll_creates_a_linked_message(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $created = $this->actingAs($user)
            ->postJson(route('play-log.store'), ['body' => '/r 1d20+1'])
            ->assertCreated();
        $originId = (int) $created->json('message.id');

        $reroll = $this->actingAs($user)
            ->postJson(route('play-log.reroll', $originId), ['mode' => 'advantage'])
            ->assertCreated();

        $this->assertNotSame($originId, (int) $reroll->json('message.id'));
        $this->assertSame($originId, (int) $reroll->json('message.payload.origin_roll_id'));
        $this->assertSame(2, PlayLogMessage::query()->count());
        $this->assertSame('1d20+1', PlayLogMessage::query()->find($originId)?->payload['formula'] ?? null);
    }
}
