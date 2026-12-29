<?php

declare(strict_types=1);

namespace Tests\Feature\Entity;

use App\Models\Entity\Monster;
use App\Models\Entity\Npc;
use App\Models\Entity\Specialization;
use App\Models\User;
use App\Services\Characteristic\Getter\CharacteristicGetterService;
use App\Services\Creature\Runtime\CreatureRuntimeStatsService;
use App\Support\Npc\Career\NpcCareer;
use App\Support\Npc\Career\NpcCareerApplier;
use Database\Seeders\CharacteristicSeeder;
use Database\Seeders\CreatureCharacteristicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Édition Full : bonus, total forcé, et choix de carrière.
 */
class CreatureSheetCharacteristicTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CharacteristicSeeder::class);
        $this->seed(CreatureCharacteristicSeeder::class);
        app(CharacteristicGetterService::class)->clearCache();
    }

    public function test_guest_cannot_edit_npc_characteristic(): void
    {
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);

        $this->patchJson(route('entities.npcs.updateCharacteristic', $npc), [
            'column' => 'pa',
            'mode' => 'bonus',
            'value' => '1',
        ])->assertUnauthorized();
    }

    public function test_player_cannot_edit_npc_characteristic(): void
    {
        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_PLAYABLE]);

        $this->actingAs($player)
            ->patchJson(route('entities.npcs.updateCharacteristic', $npc), [
                'column' => 'pa',
                'mode' => 'bonus',
                'value' => '1',
            ])
            ->assertForbidden();
    }

    public function test_unknown_characteristic_column_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.updateCharacteristic', $npc), [
                'column' => 'created_by',
                'mode' => 'bonus',
                'value' => '1',
            ])
            ->assertUnprocessable();
    }

    public function test_npc_bonus_on_vitality_raises_life_points(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $npc->creature?->update([
            'level' => '4',
            'vitality' => null,
            'vitality_context' => '2',
            'life' => null,
        ]);
        $npc->refresh();
        $before = $this->lifeTotal($npc);

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.updateCharacteristic', $npc), [
                'column' => 'vitality',
                'mode' => 'bonus',
                'value' => '6',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $npc->refresh();
        $this->assertSame('6', (string) $npc->creature?->vitality_context);
        $this->assertGreaterThan($before, $this->lifeTotal($npc));
    }

    public function test_monster_can_force_action_points(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create(['state' => 'playable']);

        $this->actingAs($admin)
            ->patchJson(route('entities.monsters.updateCharacteristic', $monster), [
                'column' => 'pa',
                'mode' => 'forced',
                'value' => '7',
            ])
            ->assertOk()
            ->assertJsonPath('characteristic.force', true);

        $monster->refresh();
        $this->assertSame('7', (string) $monster->creature?->pa);
    }

    public function test_career_scores_apply_at_current_level(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $npc->creature?->update(['level' => '1']);
        $npc->career = NpcCareer::fromArray([
            'levels' => [
                1 => [
                    'scores' => [
                        'strong' => 10,
                        'intel' => 10,
                        'agi' => 10,
                        'chance' => 8,
                        'sagesse' => 8,
                        'vitality' => 12,
                    ],
                ],
            ],
        ])->toArray();
        $npc->save();
        app(NpcCareerApplier::class)->apply($npc->fresh(['creature', 'breed']));

        $this->actingAs($admin)
            ->getJson(route('entities.npcs.careerAbilities', $npc))
            ->assertOk()
            ->assertJsonPath('choices.0.level', 1)
            ->assertJsonPath('choices.1.future', true);

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.updateCareerAbilities', $npc), [
                'scores' => [
                    'strong' => 8,
                    'intel' => 10,
                    'agi' => 10,
                    'chance' => 8,
                    'sagesse' => 8,
                    'vitality' => 14,
                ],
                'abilities' => [
                    4 => [
                        'mode' => 'points',
                        'grants' => ['vitality' => 2],
                    ],
                ],
            ])
            ->assertOk();

        $npc->refresh();
        $this->assertSame(14, (int) ($npc->career['levels']['1']['scores']['vitality'] ?? 0));
        $this->assertSame('points', $npc->career['levels']['4']['ability']['mode'] ?? null);
        $this->assertNull($npc->creature?->vitality_context);

        $resolved = app(CreatureRuntimeStatsService::class)->resolve($npc->creature, 'npc');
        $this->assertSame(14.0, (float) ($resolved['computed']['vitality_creature']['value'] ?? 0));

        $this->actingAs($admin)
            ->getJson(route('entities.npcs.characteristic', ['npc' => $npc, 'column' => 'vitality']))
            ->assertOk()
            ->assertJsonPath('bonus', null)
            ->assertJsonPath('formula_parts.0.label', 'Choix niveau 1');
    }

    public function test_career_scores_override_forced_ability_stats(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $npc->creature?->update(['level' => '1', 'strong' => '8', 'vitality' => '8']);
        $npc->career = NpcCareer::fromArray([
            'levels' => [
                1 => [
                    'scores' => [
                        'strong' => 10,
                        'intel' => 10,
                        'agi' => 10,
                        'chance' => 8,
                        'sagesse' => 8,
                        'vitality' => 12,
                    ],
                    'stats' => [
                        'strong' => ['mode' => 'forced', 'value' => 8],
                        'intel' => ['mode' => 'forced', 'value' => 8],
                        'agi' => ['mode' => 'forced', 'value' => 8],
                        'chance' => ['mode' => 'forced', 'value' => 8],
                        'sagesse' => ['mode' => 'forced', 'value' => 8],
                        'vitality' => ['mode' => 'forced', 'value' => 8],
                    ],
                ],
            ],
        ])->toArray();
        $npc->save();
        app(NpcCareerApplier::class)->apply($npc->fresh(['creature', 'breed']));
        $npc->refresh();
        $this->assertSame('8', (string) $npc->creature?->strong);

        $this->actingAs($admin)
            ->getJson(route('entities.npcs.careerAbilities', $npc))
            ->assertOk()
            ->assertJsonPath('skill_choices', []);

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.updateCareerAbilities', $npc), [
                'scores' => [
                    'strong' => 10,
                    'intel' => 10,
                    'agi' => 10,
                    'chance' => 8,
                    'sagesse' => 8,
                    'vitality' => 12,
                ],
            ])
            ->assertOk();

        $npc->refresh();
        $this->assertArrayNotHasKey('stats', $npc->career['levels']['1'] ?? $npc->career['levels'][1] ?? []);
        $this->assertNull($npc->creature?->strong_context);

        $resolved = app(CreatureRuntimeStatsService::class)->resolve($npc->creature, 'npc');
        $this->assertSame(10.0, (float) ($resolved['computed']['strength_creature']['value'] ?? 0));
    }

    public function test_npc_expertise_from_sheet_applies_before_level_nine(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $specialization = Specialization::factory()->create(['name' => 'Érudit', 'state' => 'playable']);
        $npc = Npc::factory()->create([
            'state' => Npc::STATE_DRAFT,
            'specialization_id' => $specialization->id,
            'career' => NpcCareer::fromArray([
                'levels' => [
                    1 => [
                        'scores' => [
                            'strong' => 10,
                            'intel' => 10,
                            'agi' => 10,
                            'chance' => 12,
                            'sagesse' => 8,
                            'vitality' => 8,
                        ],
                    ],
                    3 => ['style' => 'arcaniste'],
                ],
            ])->toArray(),
        ]);
        $npc->creature?->update([
            'level' => '4',
            'chance' => '12',
            'supercherie_bonus' => null,
            'supercherie_bonus_context' => null,
        ]);
        $npc->refresh();

        $before = app(CreatureRuntimeStatsService::class)->resolve($npc->creature, 'npc', [], 4);
        $beforeLevel = collect($before['levels'])->firstWhere('level', 4);
        $beforeTotal = (float) ($beforeLevel['characteristics']['deception_creature']['total'] ?? 0);

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.updateCharacteristic', $npc), [
                'column' => 'supercherie_bonus',
                'mode' => 'bonus',
                'value' => '',
                'mastery' => 2,
            ])
            ->assertOk()
            ->assertJsonPath('characteristic.mastery', 2);

        $npc->refresh();
        $after = app(CreatureRuntimeStatsService::class)->resolve($npc->creature, 'npc', [], 4);
        $afterLevel = collect($after['levels'])->firstWhere('level', 4);

        $this->assertSame(2, (int) ($afterLevel['variables']['deception_mastery_profile'] ?? 0));
        $this->assertGreaterThan(
            $beforeTotal,
            (float) ($afterLevel['characteristics']['deception_creature']['total'] ?? 0),
        );
    }

    public function test_skill_formula_shows_mastery_amount(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create(['state' => 'playable']);
        $monster->update(['arcana_mastery' => 1]);

        $this->actingAs($admin)
            ->getJson(route('entities.monsters.characteristic', ['monster' => $monster, 'column' => 'arcane_bonus']))
            ->assertOk()
            ->assertJsonFragment(['label' => 'Maîtrise']);
    }

    public function test_npc_bonus_on_wakfu_reserve_raises_the_total(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $npc->creature?->update([
            'level' => '1',
            'wakfu_reserve' => null,
            'wakfu_reserve_context' => null,
        ]);
        $npc->refresh();

        $before = app(CreatureRuntimeStatsService::class)->resolve($npc->creature, 'npc');
        $beforeTotal = (float) ($before['computed']['wakfu_reserve_creature']['value'] ?? 0);

        $this->actingAs($admin)
            ->getJson(route('entities.npcs.characteristic', ['npc' => $npc, 'column' => 'wakfu_reserve']))
            ->assertOk()
            ->assertJsonPath('column', 'wakfu_reserve');

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.updateCharacteristic', $npc), [
                'column' => 'wakfu_reserve',
                'mode' => 'bonus',
                'value' => '1',
            ])
            ->assertOk();

        $npc->refresh();
        $this->assertSame('1', (string) $npc->creature?->wakfu_reserve_context);

        $after = app(CreatureRuntimeStatsService::class)->resolve($npc->creature, 'npc');
        $this->assertSame(
            $beforeTotal + 1.0,
            (float) ($after['computed']['wakfu_reserve_creature']['value'] ?? 0),
        );
    }

    public function test_monster_action_and_movement_defaults(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create(['state' => 'playable']);
        $monster->creature?->update(['pa' => null, 'pm' => null, 'pa_context' => null, 'pm_context' => null]);

        $this->actingAs($admin)
            ->getJson(route('entities.monsters.characteristic', ['monster' => $monster, 'column' => 'pa']))
            ->assertOk()
            ->assertJsonPath('limits.default', '4');

        $this->actingAs($admin)
            ->getJson(route('entities.monsters.characteristic', ['monster' => $monster, 'column' => 'pm']))
            ->assertOk()
            ->assertJsonPath('limits.default', '2');
    }

    public function test_reset_skill_career_keeps_score_overrides(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $npc->career = NpcCareer::fromArray([
            'levels' => [
                1 => [
                    'scores' => [
                        'strong' => 10,
                        'intel' => 10,
                        'agi' => 10,
                        'chance' => 8,
                        'sagesse' => 8,
                        'vitality' => 12,
                    ],
                ],
                6 => ['skills' => ['deception_mastery']],
            ],
        ])->toArray();
        $npc->stat_overrides = ['strong', 'strong_context'];
        $npc->save();
        $npc->creature?->update(['strong_context' => '2']);
        app(NpcCareerApplier::class)->apply($npc->fresh(['creature', 'breed']));

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.updateCharacteristic', $npc), [
                'column' => 'supercherie_bonus',
                'mode' => 'bonus',
                'value' => '',
                'reset_career' => true,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonStructure(['career_sheet']);

        $npc->refresh();
        $this->assertSame(['strong', 'strong_context'], $npc->stat_overrides);
        $this->assertSame('2', (string) $npc->creature?->strong_context);
        $skills = $npc->career['levels'][6]['skills'] ?? $npc->career['levels']['6']['skills'] ?? [];
        $this->assertNotContains('deception_mastery', $skills);
    }

    public function test_career_skill_save_keeps_ability_overrides(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $npc->career = NpcCareer::fromArray([
            'levels' => [
                1 => [
                    'scores' => [
                        'strong' => 10,
                        'intel' => 10,
                        'agi' => 10,
                        'chance' => 8,
                        'sagesse' => 8,
                        'vitality' => 12,
                    ],
                ],
            ],
        ])->toArray();
        $npc->stat_overrides = ['strong_context'];
        $npc->save();
        $npc->creature?->update(['level' => '1']);
        app(NpcCareerApplier::class)->apply($npc->fresh(['creature', 'breed']));
        $npc->creature?->update(['strong_context' => '2']);

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.updateCareerAbilities', $npc), [
                'skills' => [],
            ])
            ->assertOk();

        $npc->refresh();
        $this->assertSame(['strong_context'], $npc->stat_overrides);
        $this->assertSame('2', (string) $npc->creature?->strong_context);
    }

    public function test_unknown_characteristic_column_is_rejected_on_read(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);

        $this->actingAs($admin)
            ->getJson(route('entities.npcs.characteristic', ['npc' => $npc, 'column' => 'created_by']))
            ->assertUnprocessable();
    }

    public function test_monster_resistance_palier_and_skill_mastery(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create(['state' => 'playable']);

        $this->actingAs($admin)
            ->patchJson(route('entities.monsters.updateCharacteristic', $monster), [
                'column' => 'res_fixe_feu',
                'mode' => 'bonus',
                'value' => '',
                'resistance_percent' => 50,
            ])
            ->assertOk()
            ->assertJsonPath('characteristic.resistance_percent', 50);

        $this->actingAs($admin)
            ->patchJson(route('entities.monsters.updateCharacteristic', $monster), [
                'column' => 'arcane_bonus',
                'mode' => 'bonus',
                'value' => '',
                'mastery' => 2,
            ])
            ->assertOk()
            ->assertJsonPath('characteristic.mastery', 2);

        $monster->refresh();
        $this->assertSame('50', (string) $monster->creature?->res_feu);
        $this->assertSame(2, (int) $monster->arcana_mastery);
    }

    public function test_npc_mastery_and_scores_follow_the_resolved_level(): void
    {
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $npc->career = NpcCareer::fromArray([
            'levels' => [
                1 => [
                    'scores' => [
                        'strong' => 10,
                        'intel' => 10,
                        'agi' => 10,
                        'chance' => 8,
                        'sagesse' => 8,
                        'vitality' => 12,
                    ],
                ],
                4 => [
                    'ability' => ['mode' => 'points', 'grants' => ['strong' => 2]],
                ],
                6 => ['skills' => ['deception_mastery']],
            ],
        ])->toArray();
        $npc->save();
        $npc->creature?->update(['level' => '1|7', 'chance' => null, 'strong' => null]);
        $npc->refresh();
        app(NpcCareerApplier::class)->apply($npc->fresh(['creature', 'breed']));

        $runtime = app(CreatureRuntimeStatsService::class);
        $atFour = collect($runtime->resolve($npc->creature, 'npc', [], 4)['levels'])->firstWhere('level', 4);
        $atSix = collect($runtime->resolve($npc->creature, 'npc', [], 6)['levels'])->firstWhere('level', 6);

        $this->assertSame(0, (int) ($atFour['variables']['deception_mastery_profile'] ?? -1));
        $this->assertSame(1, (int) ($atSix['variables']['deception_mastery_profile'] ?? -1));
        $this->assertSame(12.0, (float) ($atFour['characteristics']['strength_creature']['total'] ?? $atFour['characteristics']['strength_creature']['value'] ?? 0));
        $this->assertSame(10.0, (float) (collect($runtime->resolve($npc->creature, 'npc', [], 1)['levels'])->firstWhere('level', 1)['characteristics']['strength_creature']['total'] ?? 0));
    }

    public function test_life_characteristic_exposes_calculator_tools(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $npc->creature?->update([
            'level' => '3',
            'life' => null,
            'life_dice_total' => 20,
            'life_dice' => '1d10',
        ]);

        $this->actingAs($admin)
            ->getJson(route('entities.npcs.characteristic', $npc).'?column=life')
            ->assertOk()
            ->assertJsonPath('life_tools.life_dice', '1d10')
            ->assertJsonPath('life_tools.life_dice_total', 20)
            ->assertJsonPath('life_tools.source_type', 'class');
    }

    public function test_npc_can_apply_life_dice_calculator(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $npc->creature?->update(['level' => '2', 'life' => '40']);

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.updateLifeDice', $npc), [
                'life_dice_total' => 18,
                'life_dice' => '1d8',
                'clear_explicit_life' => true,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('life_dice', '1d8')
            ->assertJsonPath('life_dice_total', 18);

        $npc->refresh();
        $this->assertSame('1d8', $npc->creature?->life_dice);
        $this->assertSame(18, $npc->creature?->life_dice_total);
        $this->assertNull($npc->creature?->life);
    }

    public function test_vitality_gain_returns_retroactive_catch_up(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $npc->creature?->update([
            'level' => '12',
            'vitality' => null,
            'vitality_context' => '0',
            'life' => null,
            'life_dice_total' => 50,
        ]);

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.updateCharacteristic', $npc), [
                'column' => 'vitality',
                'mode' => 'bonus',
                'value' => '2',
            ])
            ->assertOk();

        $before = $this->lifeTotal($npc->fresh());

        $response = $this->actingAs($admin)
            ->patchJson(route('entities.npcs.updateCharacteristic', $npc), [
                'column' => 'vitality',
                'mode' => 'bonus',
                'value' => '4',
            ])
            ->assertOk();

        $catchUp = $response->json('vita_catchup');
        $this->assertIsArray($catchUp);
        $this->assertGreaterThan(0, (int) ($catchUp['hp_delta'] ?? 0));
        $this->assertSame(12, (int) ($catchUp['level'] ?? 0));
        $this->assertGreaterThan($before, $this->lifeTotal($npc->fresh()));
    }

    public function test_recalculate_adds_catch_up_to_forced_life(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $npc->creature?->update(['life' => '30']);

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.recalculateLife', $npc), [
                'hp_delta' => 12,
            ])
            ->assertOk()
            ->assertJsonPath('hp_delta', 12);

        $npc->refresh();
        $this->assertSame('42', (string) $npc->creature?->life);
    }

    public function test_guest_cannot_apply_life_dice(): void
    {
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);

        $this->patchJson(route('entities.npcs.updateLifeDice', $npc), [
            'life_dice' => '1d8',
        ])->assertUnauthorized();
    }

    public function test_recalculate_does_not_replace_life_formula_with_delta(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $npc->creature?->update(['life' => '[life_dice_total]+max(0,[modifier_vitality_creature])']);

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.recalculateLife', $npc), [
                'hp_delta' => 12,
            ])
            ->assertOk();

        $npc->refresh();
        $this->assertSame(
            '[life_dice_total]+max(0,[modifier_vitality_creature])',
            (string) $npc->creature?->life,
        );
    }

    public function test_recalculate_leaves_computed_life_untouched(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $npc->creature?->update(['life' => null, 'life_dice_total' => 50]);

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.recalculateLife', $npc), [
                'hp_delta' => 12,
            ])
            ->assertOk();

        $npc->refresh();
        $this->assertNull($npc->creature?->life);
        $this->assertSame(50, (int) $npc->creature?->life_dice_total);
    }

    private function lifeTotal(Npc $npc): float
    {
        $npc->load('creature');
        $resolved = app(CreatureRuntimeStatsService::class)->resolve($npc->creature, 'npc');

        return (float) ($resolved['computed']['life_points_creature']['value'] ?? $resolved['computed']['life']['value'] ?? 0);
    }
}
