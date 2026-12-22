<?php

declare(strict_types=1);

namespace Tests\Feature\Npc;

use App\Models\Entity\Creature;
use App\Models\Entity\Npc;
use App\Models\User;
use App\Support\Npc\Career\NpcCareerApplier;
use App\Support\Npc\Career\NpcCareerMigrator;
use Tests\TestCase;

/**
 * Projection carrière → colonnes créature : ne pas écraser un score hors carrière.
 */
class NpcCareerProjectionTest extends TestCase
{
    public function test_empty_career_save_preserves_context_ability_bonus(): void // pragma: allowlist secret
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $npc->creature->update([
            'strong' => '',
            'intel' => '',
            'agi' => '',
            'chance' => '',
            'sagesse' => '',
            'vitality' => '',
            'strong_context' => '6',
            'intel_context' => '',
            'agi_context' => '',
            'chance_context' => '',
            'sagesse_context' => '',
            'vitality_context' => '',
        ]);

        $this->actingAs($admin)
            ->from(route('entities.npcs.edit', $npc))
            ->patch(route('entities.npcs.update', $npc), [
                'name' => 'Garde inchangé',
                'career' => ['levels' => []],
            ])
            ->assertRedirect(route('entities.npcs.edit', $npc))
            ->assertSessionHasNoErrors();

        $creature = $npc->creature->fresh();
        $this->assertFalse($creature->hasExplicitTotal('strong')); // pragma: allowlist secret
        $this->assertSame('6', $creature->strong_context);
    }

    public function test_apply_skips_scores_when_career_has_no_ability_decision(): void // pragma: allowlist secret
    {
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $npc->creature->update([
            'strong' => '',
            'strong_context' => '6',
        ]);
        $npc->career = ['levels' => []];
        $npc->save();

        app(NpcCareerApplier::class)->apply($npc->fresh(['creature']));

        $creature = $npc->creature->fresh();
        $this->assertFalse($creature->hasExplicitTotal('strong')); // pragma: allowlist secret
        $this->assertSame('6', $creature->strong_context);
    }

    public function test_apply_projects_forced_career_stat_onto_ability_column(): void // pragma: allowlist secret
    {
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $npc->creature->update([
            'strong' => '',
            'strong_context' => '6',
        ]);
        $npc->career = [
            'levels' => [
                '1' => [
                    'stats' => ['strong' => ['mode' => 'forced', 'value' => 14]],
                ],
            ],
        ];
        $npc->save();

        app(NpcCareerApplier::class)->apply($npc->fresh(['creature']));

        $creature = $npc->creature->fresh();
        $this->assertSame('14', $creature->strong);
        $this->assertSame('', (string) $creature->strong_context);
    }

    public function test_migrator_captures_numeric_context_as_bonus_stat(): void // pragma: allowlist secret
    {
        $creature = Creature::factory()->create([
            'strong' => '',
            'intel' => '12',
            'agi' => '',
            'chance' => '',
            'sagesse' => '',
            'vitality' => '',
            'strong_context' => '6',
            'intel_context' => '',
        ]);
        $npc = Npc::factory()->create([
            'creature_id' => $creature->id,
            'state' => Npc::STATE_DRAFT,
        ]);

        $career = app(NpcCareerMigrator::class)->fromNpc($npc->fresh(['creature']));
        $level1 = $career->level(1);

        $this->assertSame(['mode' => 'bonus', 'value' => 6], $level1['stats']['strong'] ?? []);
        $this->assertSame(['mode' => 'forced', 'value' => 12], $level1['stats']['intel'] ?? []);
        $this->assertTrue($career->definesAbilityScores()); // pragma: allowlist secret
    }
}
