<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Entity\Breed;
use App\Models\Entity\Npc;
use App\Models\Entity\Scenario;
use App\Models\PlayLogJournalColor;
use App\Models\PlayLogMessage;
use App\Models\User;
use App\Services\Characteristic\Getter\CharacteristicGetterService;
use App\Services\Privacy\UserErasureService;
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

    public function test_private_message_is_hidden_from_a_third_member(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER, 'name' => 'Meneur']);
        $alice = User::factory()->create(['role' => User::ROLE_PLAYER, 'name' => 'Alice']);
        $bob = User::factory()->create(['role' => User::ROLE_PLAYER, 'name' => 'Bob']);
        $scenario = Scenario::factory()->create([
            'created_by' => $gm->id,
            'is_public' => false,
            'state' => 'playable',
        ]);
        $scenario->users()->attach([$alice->id, $bob->id]);

        $this->actingAs($alice)
            ->postJson(route('play-log.store'), [
                'scenario_id' => $scenario->id,
                'body' => '/mp Bob secret',
            ])
            ->assertCreated()
            ->assertJsonPath('message.is_private', true)
            ->assertJsonPath('message.body', 'secret');

        $this->actingAs($bob)
            ->getJson(route('play-log.index', ['scenario_id' => $scenario->id]))
            ->assertOk()
            ->assertJsonPath('messages.0.body', 'secret');

        $this->actingAs($gm)
            ->getJson(route('play-log.index', ['scenario_id' => $scenario->id]))
            ->assertOk()
            ->assertJsonCount(0, 'messages');
    }

    public function test_mj_command_reaches_the_scenario_creator(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER, 'name' => 'Meneur']);
        $player = User::factory()->create(['role' => User::ROLE_PLAYER, 'name' => 'Alice']);
        $scenario = Scenario::factory()->create([
            'created_by' => $gm->id,
            'is_public' => false,
            'state' => 'playable',
        ]);
        $scenario->users()->attach($player->id);

        $this->actingAs($player)
            ->postJson(route('play-log.store'), [
                'scenario_id' => $scenario->id,
                'body' => '/mj pour toi',
            ])
            ->assertCreated()
            ->assertJsonPath('message.recipient_user_id', $gm->id)
            ->assertJsonPath('message.private_label', 'au MJ');

        $this->actingAs($gm)
            ->getJson(route('play-log.index', ['scenario_id' => $scenario->id]))
            ->assertOk()
            ->assertJsonPath('messages.0.body', 'pour toi');
    }

    public function test_roll_flag_advantage_overrides_header_mode(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_PLAYER]);

        $response = $this->actingAs($user)
            ->postJson(route('play-log.store'), [
                'body' => '/r 1d20 -a',
                'mode' => 'normal',
            ])
            ->assertCreated();

        $this->assertSame('advantage', $response->json('message.payload.mode'));
        $this->assertCount(2, $response->json('message.payload.rolls'));
        $this->assertSame('1d20', $response->json('message.payload.formula'));
    }

    public function test_player_cannot_speak_as_unassigned_monster(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $npc = Npc::factory()->create([
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
        ]);
        $scenario = Scenario::factory()->create([
            'created_by' => $gm->id,
            'is_public' => false,
            'state' => 'playable',
        ]);
        $scenario->users()->attach($player->id);
        $scenario->npcs()->attach($npc->id);

        $this->actingAs($player)
            ->postJson(route('play-log.store'), [
                'scenario_id' => $scenario->id,
                'body' => 'Je parle',
                'speaker_creature_id' => $npc->creature_id,
            ])
            ->assertForbidden();
    }

    public function test_game_master_can_speak_as_scenario_npc(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $npc = Npc::factory()->create([
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
        ]);
        $scenario = Scenario::factory()->create([
            'created_by' => $gm->id,
            'is_public' => false,
            'state' => 'playable',
        ]);
        $scenario->npcs()->attach($npc->id);

        $this->actingAs($gm)
            ->postJson(route('play-log.store'), [
                'scenario_id' => $scenario->id,
                'body' => 'Bienvenue',
                'speaker_creature_id' => $npc->creature_id,
            ])
            ->assertCreated()
            ->assertJsonPath('message.speaker_creature_id', $npc->creature_id);
    }

    public function test_assignment_is_refused_below_player_role(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $user = User::factory()->create(['role' => User::ROLE_USER]);
        $npc = Npc::factory()->create([
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
        ]);
        $scenario = Scenario::factory()->create([
            'created_by' => $gm->id,
            'is_public' => false,
            'state' => 'playable',
        ]);
        $scenario->users()->attach($user->id);
        $scenario->npcs()->attach($npc->id);

        $this->actingAs($user)
            ->postJson(route('play-log.assignment.store'), [
                'scenario_id' => $scenario->id,
                'creature_id' => $npc->creature_id,
            ])
            ->assertForbidden();
    }

    public function test_death_save_records_life_or_death_without_client_total(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $npc = Npc::factory()->create([
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('play-log.rolls'), [
                'creature_id' => $npc->creature_id,
                'source' => 'death_save',
                'body' => 'Jet contre la mort',
                'mode' => 'advantage',
            ])
            ->assertCreated();

        $this->assertSame('1d20', $response->json('message.payload.formula'));
        $this->assertSame('normal', $response->json('message.payload.mode'));
        $this->assertTrue($response->json('message.payload.death_save'));
        $this->assertIsBool($response->json('message.payload.death_success'));
        $total = (int) $response->json('message.payload.total');
        $this->assertGreaterThanOrEqual(1, $total);
        $this->assertLessThanOrEqual(20, $total);
        $this->assertSame($total >= 10, $response->json('message.payload.death_success'));
        $this->assertArrayNotHasKey('client_total', $response->json('message.payload') ?? []);
    }

    public function test_shield_formula_roll_uses_server_total(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $npc = Npc::factory()->create([
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('play-log.rolls'), [
                'creature_id' => $npc->creature_id,
                'source' => 'shield',
                'formula' => '1d6',
                'body' => 'Bouclier',
                'mode' => 'advantage',
                'client_total' => 99,
            ])
            ->assertCreated();

        $this->assertSame('shield', $response->json('message.payload.source'));
        $this->assertSame('1d6', $response->json('message.payload.formula'));
        $this->assertSame('normal', $response->json('message.payload.mode'));
        $this->assertSame('Bouclier', $response->json('message.body'));
        $total = (int) $response->json('message.payload.total');
        $this->assertGreaterThanOrEqual(1, $total);
        $this->assertLessThanOrEqual(6, $total);
    }

    public function test_roll_flag_b_is_disadvantage_and_can_sit_before_the_formula(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_PLAYER]);

        $response = $this->actingAs($user)
            ->postJson(route('play-log.store'), [
                'body' => '/r -b 1d20',
                'mode' => 'normal',
            ])
            ->assertCreated();

        $this->assertSame('disadvantage', $response->json('message.payload.mode'));
        $this->assertCount(2, $response->json('message.payload.rolls'));
        $this->assertSame('1d20', $response->json('message.payload.formula'));
    }

    public function test_roll_private_flags_need_a_scenario(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_PLAYER]);

        $this->actingAs($user)
            ->postJson(route('play-log.store'), ['body' => '/r 1d20 -mj'])
            ->assertStatus(422);
    }

    public function test_roll_to_mj_is_private(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER, 'name' => 'Meneur']);
        $player = User::factory()->create(['role' => User::ROLE_PLAYER, 'name' => 'Alice']);
        $scenario = Scenario::factory()->create([
            'created_by' => $gm->id,
            'is_public' => false,
            'state' => 'playable',
        ]);
        $scenario->users()->attach($player->id);

        $this->actingAs($player)
            ->postJson(route('play-log.store'), [
                'scenario_id' => $scenario->id,
                'body' => '/r 1d20 -a -mj',
            ])
            ->assertCreated()
            ->assertJsonPath('message.is_private', true)
            ->assertJsonPath('message.recipient_user_id', $gm->id)
            ->assertJsonPath('message.payload.mode', 'advantage')
            ->assertJsonPath('message.private_label', 'au MJ');
    }

    public function test_roll_mp_at_name_reaches_the_member(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER, 'name' => 'Meneur']);
        $alice = User::factory()->create(['role' => User::ROLE_PLAYER, 'name' => 'Alice Martin']);
        $bob = User::factory()->create(['role' => User::ROLE_PLAYER, 'name' => 'Bob']);
        $scenario = Scenario::factory()->create([
            'created_by' => $gm->id,
            'is_public' => false,
            'state' => 'playable',
        ]);
        $scenario->users()->attach([$alice->id, $bob->id]);

        $this->actingAs($bob)
            ->postJson(route('play-log.store'), [
                'scenario_id' => $scenario->id,
                'body' => '/r 1d20 -mp @Alice Martin',
            ])
            ->assertCreated()
            ->assertJsonPath('message.is_private', true)
            ->assertJsonPath('message.recipient_user_id', $alice->id)
            ->assertJsonPath('message.payload.formula', '1d20');
    }

    public function test_journal_colors_stay_on_the_chosen_journal(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $scenarioA = Scenario::factory()->create([
            'created_by' => $user->id,
            'is_public' => false,
            'state' => 'playable',
        ]);
        $scenarioB = Scenario::factory()->create([
            'created_by' => $user->id,
            'is_public' => false,
            'state' => 'playable',
        ]);

        $this->actingAs($user)
            ->patchJson(route('play-log.color'), [
                'play_log_color' => 'red-800',
                'scenario_id' => $scenarioA->id,
            ])
            ->assertOk()
            ->assertJsonPath('play_log_color', 'red-800');

        $this->actingAs($user)
            ->patchJson(route('play-log.color'), [
                'play_log_color' => 'blue-800',
                'scenario_id' => $scenarioB->id,
            ])
            ->assertOk();

        $this->actingAs($user)
            ->getJson(route('play-log.index', ['scenario_id' => $scenarioA->id]))
            ->assertOk()
            ->assertJsonPath('play_log_color', 'red-800')
            ->assertJsonPath('resolved_color', 'red-800');

        $this->actingAs($user)
            ->getJson(route('play-log.index', ['scenario_id' => $scenarioB->id]))
            ->assertOk()
            ->assertJsonPath('play_log_color', 'blue-800')
            ->assertJsonPath('resolved_color', 'blue-800');
    }

    public function test_creature_color_is_used_when_speaking_as_that_npc(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $npc = Npc::factory()->create([
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
        ]);
        $scenario = Scenario::factory()->create([
            'created_by' => $gm->id,
            'is_public' => false,
            'state' => 'playable',
        ]);
        $scenario->npcs()->attach($npc->id);

        $this->actingAs($gm)
            ->patchJson(route('play-log.color'), [
                'play_log_color' => 'green-800',
                'scenario_id' => $scenario->id,
                'creature_id' => $npc->creature_id,
            ])
            ->assertOk();

        $this->actingAs($gm)
            ->postJson(route('play-log.store'), [
                'scenario_id' => $scenario->id,
                'body' => 'Salut',
                'speaker_creature_id' => $npc->creature_id,
            ])
            ->assertCreated()
            ->assertJsonPath('message.color', 'green-800');

        $this->assertSame(
            'green-800',
            PlayLogJournalColor::query()
                ->where('scenario_key', $scenario->id)
                ->where('speaker_creature_id', $npc->creature_id)
                ->value('color'),
        );
    }

    public function test_npc_speaker_falls_back_to_the_class_logo(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $breed = Breed::factory()->create([
            'logo_male' => '/storage/images/breeds/iop/logo_m.png',
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
        ]);
        $npc = Npc::factory()->create([
            'breed_id' => $breed->id,
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
        ]);
        $npc->creature?->update(['image' => null]);
        $scenario = Scenario::factory()->create([
            'created_by' => $gm->id,
            'is_public' => false,
            'state' => 'playable',
        ]);
        $scenario->npcs()->attach($npc->id);

        $this->actingAs($gm)
            ->postJson(route('play-log.store'), [
                'scenario_id' => $scenario->id,
                'body' => 'Bienvenue',
                'speaker_creature_id' => $npc->creature_id,
            ])
            ->assertCreated()
            ->assertJsonPath('message.avatar_url', '/storage/images/breeds/iop/logo_m.png');
    }

    public function test_session_formula_without_dice_is_rejected(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $npc = Npc::factory()->create([
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
        ]);

        $this->actingAs($user)
            ->postJson(route('play-log.rolls'), [
                'creature_id' => $npc->creature_id,
                'source' => 'health',
                'formula' => '8',
                'body' => 'Soin',
            ])
            ->assertStatus(422);
    }

    public function test_player_cannot_sheet_roll_as_unassigned_scenario_npc(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $npc = Npc::factory()->create([
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
        ]);
        $scenario = Scenario::factory()->create([
            'created_by' => $gm->id,
            'is_public' => false,
            'state' => 'playable',
        ]);
        $scenario->users()->attach($player->id);
        $scenario->npcs()->attach($npc->id);

        $this->actingAs($player)
            ->postJson(route('play-log.rolls'), [
                'scenario_id' => $scenario->id,
                'creature_id' => $npc->creature_id,
                'source' => 'skill',
                'key' => 'perception_creature',
                'body' => 'Perception',
            ])
            ->assertForbidden();

        $this->assertSame(0, PlayLogMessage::query()->where('scenario_id', $scenario->id)->count());
    }

    public function test_assigned_player_can_sheet_roll_as_scenario_npc(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $npc = Npc::factory()->create([
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
        ]);
        $scenario = Scenario::factory()->create([
            'created_by' => $gm->id,
            'is_public' => false,
            'state' => 'playable',
        ]);
        $scenario->users()->attach($player->id);
        $scenario->npcs()->attach($npc->id);

        $this->actingAs($player)
            ->postJson(route('play-log.assignment.store'), [
                'scenario_id' => $scenario->id,
                'creature_id' => $npc->creature_id,
            ])
            ->assertOk();

        $this->actingAs($player)
            ->postJson(route('play-log.rolls'), [
                'scenario_id' => $scenario->id,
                'creature_id' => $npc->creature_id,
                'source' => 'skill',
                'key' => 'perception_creature',
                'body' => 'Perception',
            ])
            ->assertCreated()
            ->assertJsonPath('message.speaker_creature_id', $npc->creature_id)
            ->assertJsonPath('message.user_id', $player->id);
    }

    public function test_player_cannot_sheet_roll_unlinked_creature_into_scenario_log(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $npc = Npc::factory()->create([
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
        ]);
        $scenario = Scenario::factory()->create([
            'created_by' => $gm->id,
            'is_public' => false,
            'state' => 'playable',
        ]);
        $scenario->users()->attach($player->id);

        $this->actingAs($player)
            ->postJson(route('play-log.rolls'), [
                'scenario_id' => $scenario->id,
                'creature_id' => $npc->creature_id,
                'source' => 'skill',
                'key' => 'perception_creature',
                'body' => 'Perception',
            ])
            ->assertForbidden();
    }

    public function test_player_cannot_reroll_unassigned_npc_sheet_roll(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $npc = Npc::factory()->create([
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
        ]);
        $scenario = Scenario::factory()->create([
            'created_by' => $gm->id,
            'is_public' => false,
            'state' => 'playable',
        ]);
        $scenario->users()->attach($player->id);
        $scenario->npcs()->attach($npc->id);

        $created = $this->actingAs($gm)
            ->postJson(route('play-log.rolls'), [
                'scenario_id' => $scenario->id,
                'creature_id' => $npc->creature_id,
                'source' => 'skill',
                'key' => 'perception_creature',
                'body' => 'Perception',
            ])
            ->assertCreated();

        $this->actingAs($player)
            ->postJson(route('play-log.reroll', $created->json('message.id')), [
                'mode' => 'normal',
            ])
            ->assertForbidden();

        $this->assertSame(1, PlayLogMessage::query()->where('scenario_id', $scenario->id)->count());
    }

    public function test_erasing_a_recipient_does_not_publish_private_play_log_messages(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER, 'name' => 'Meneur']);
        $alice = User::factory()->create(['role' => User::ROLE_PLAYER, 'name' => 'Alice']);
        $bob = User::factory()->create(['role' => User::ROLE_PLAYER, 'name' => 'Bob']);
        $charlie = User::factory()->create(['role' => User::ROLE_PLAYER, 'name' => 'Charlie']);
        $scenario = Scenario::factory()->create([
            'created_by' => $gm->id,
            'is_public' => false,
            'state' => 'playable',
        ]);
        $scenario->users()->attach([$alice->id, $bob->id, $charlie->id]);

        $this->actingAs($alice)
            ->postJson(route('play-log.store'), [
                'scenario_id' => $scenario->id,
                'body' => '/mp Bob secret',
            ])
            ->assertCreated();

        app(UserErasureService::class)->execute($bob);

        $this->actingAs($charlie)
            ->getJson(route('play-log.index', ['scenario_id' => $scenario->id]))
            ->assertOk()
            ->assertJsonCount(0, 'messages');

        $this->actingAs($alice)
            ->getJson(route('play-log.index', ['scenario_id' => $scenario->id]))
            ->assertOk()
            ->assertJsonPath('messages.0.body', 'secret')
            ->assertJsonPath('messages.0.is_private', true);
    }
}
