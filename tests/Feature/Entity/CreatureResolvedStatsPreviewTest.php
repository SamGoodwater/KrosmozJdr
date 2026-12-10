<?php

declare(strict_types=1);

namespace Tests\Feature\Entity;

use App\Models\Entity\Monster;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * L’aperçu d’édition recalcule les stats sans écrire les colonnes brouillon.
 */
class CreatureResolvedStatsPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_uses_override_level_and_does_not_persist_columns(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $monster = Monster::factory()->create([
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
        ]);
        $creature = $monster->creature;
        $this->assertNotNull($creature);
        $originalPa = (string) $creature->pa;

        $this->actingAs($gm)
            ->postJson(route('entities.creatures.resolvedStatsPreview', $creature), [
                'entity' => 'monster',
                'level' => 4,
                'overrides' => [
                    'pa' => '7',
                    'not_a_column' => 'ignore',
                ],
            ])
            ->assertOk()
            ->assertJsonPath('entity', 'monster')
            ->assertJsonPath('default_level', 4);

        $this->assertSame($originalPa, (string) $creature->fresh()->pa);
    }

    public function test_preview_rejects_a_level_outside_playable_range(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $monster = Monster::factory()->create([
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
        ]);

        $this->actingAs($gm)
            ->postJson(route('entities.creatures.resolvedStatsPreview', $monster->creature), [
                'level' => 99,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['level']);
    }

    public function test_an_empty_level_override_returns_every_level_of_the_domain(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $monster = Monster::factory()->create([
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
        ]);
        $creature = $monster->creature;
        $this->assertNotNull($creature);
        $creature->update(['level' => '1-5', 'pa' => null]);

        $levels = $this->actingAs($gm)
            ->postJson(route('entities.creatures.resolvedStatsPreview', $creature), [
                'entity' => 'monster',
                'overrides' => [
                    'level' => '1-5',
                    'pa' => '',
                    'pa_context' => '2',
                ],
            ])
            ->assertOk()
            ->json('levels');

        $this->assertCount(5, $levels);
        $this->assertSame([1, 2, 3, 4, 5], array_column($levels, 'level'));
    }
}
