<?php

declare(strict_types=1);

namespace Tests\Feature\Entity;

use App\Models\Entity\Condition;
use App\Models\Entity\CreatureTrait;
use App\Models\Entity\Monster;
use App\Models\SpellDegree;
use App\Models\SpellDegreeEffect;
use App\Models\SubEffect;
use App\Models\User;
use App\Services\Characteristic\Getter\CharacteristicGetterService;
use App\Services\Creature\Runtime\CreatureRuntimeStatsService;
use Database\Seeders\CharacteristicSeeder;
use Database\Seeders\CreatureCharacteristicSeeder;
use Database\Seeders\SubEffectSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Traits et états : degrés d’effet et interaction avec les caractéristiques.
 */
class CreatureTraitConditionEffectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CharacteristicSeeder::class);
        $this->seed(CreatureCharacteristicSeeder::class);
        $this->seed(SubEffectSeeder::class);
        app(CharacteristicGetterService::class)->clearCache();
    }

    public function test_admin_can_create_degree_on_trait(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $trait = CreatureTrait::factory()->create(['created_by' => $admin->id]);

        $this->actingAs($admin)
            ->postJson("/api/creature-traits/{$trait->id}/degrees", [
                'required_level' => 1,
            ])
            ->assertCreated();

        $this->assertDatabaseHas('spell_degrees', [
            'degreeable_type' => CreatureTrait::class,
            'degreeable_id' => $trait->id,
            'required_level' => 1,
        ]);
    }

    public function test_trait_degree_rejects_unknown_sub_effect(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $trait = CreatureTrait::factory()->create(['created_by' => $admin->id]);

        $this->actingAs($admin)
            ->postJson("/api/creature-traits/{$trait->id}/degrees", [
                'required_level' => 1,
                'effects' => [['sub_effect_id' => 999999]],
            ])
            ->assertUnprocessable();
    }

    public function test_guest_cannot_create_degree_on_condition(): void
    {
        $condition = Condition::factory()->create();

        $this->postJson("/api/conditions/{$condition->id}/degrees", [
            'required_level' => 1,
        ])->assertUnauthorized();
    }

    public function test_player_cannot_create_degree_on_trait(): void
    {
        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $trait = CreatureTrait::factory()->create();

        $this->actingAs($player)
            ->postJson("/api/creature-traits/{$trait->id}/degrees", [
                'required_level' => 1,
            ])
            ->assertForbidden();
    }

    public function test_trait_booster_raises_unforced_movement_points(): void
    {
        $monster = $this->monsterWithoutForcedPm();
        $before = $this->movementPoints($monster);

        $trait = CreatureTrait::factory()->create(['state' => CreatureTrait::STATE_PLAYABLE]);
        $this->attachDegreeEffect($trait, 'booster', 'movement_points_spell', '1');
        $monster->creature->creatureTraits()->attach($trait->id);

        $this->assertSame($before + 1.0, $this->movementPoints($monster->fresh()));
    }

    public function test_condition_retirer_lowers_unforced_movement_points(): void
    {
        $monster = $this->monsterWithoutForcedPm();
        $before = $this->movementPoints($monster);

        $condition = Condition::factory()->create(['state' => Condition::STATE_PLAYABLE]);
        $this->attachDegreeEffect($condition, 'retirer', 'pm', '1');
        $monster->creature->conditions()->attach($condition->id);

        $row = $this->movementRow($monster->fresh());
        $this->assertSame($before - 1.0, (float) $row['total']);
        $this->assertSame(-1.0, (float) $row['condition']);
    }

    public function test_forced_movement_points_ignore_trait_bonus(): void
    {
        $monster = Monster::factory()->create(['state' => 'playable']);
        $monster->creature->update(['pm' => '5', 'level' => '4']);
        $monster->refresh();

        $trait = CreatureTrait::factory()->create(['state' => CreatureTrait::STATE_PLAYABLE]);
        $this->attachDegreeEffect($trait, 'booster', 'pm', '2');
        $monster->creature->creatureTraits()->attach($trait->id);

        $row = $this->movementRow($monster->fresh());
        $this->assertSame(5.0, (float) $row['total']);
        $this->assertSame(2.0, (float) $row['trait']);
    }

    private function monsterWithoutForcedPm(): Monster
    {
        $monster = Monster::factory()->create(['state' => 'playable']);
        $monster->creature->update(['pm' => null, 'level' => '4']);
        $monster->refresh();

        return $monster;
    }

    private function attachDegreeEffect(CreatureTrait|Condition $owner, string $slug, string $characteristic, string $value): void
    {
        $subEffect = SubEffect::query()->where('slug', $slug)->firstOrFail();
        $degree = SpellDegree::query()->create([
            'spell_id' => null,
            'degreeable_type' => $owner::class,
            'degreeable_id' => $owner->id,
            'position' => 1,
            'required_level' => 1,
            'inherits_effects' => false,
            'properties_source' => SpellDegree::PROPERTIES_SOURCE_OWN,
        ]);
        SpellDegreeEffect::query()->create([
            'spell_degree_id' => $degree->id,
            'sub_effect_id' => $subEffect->id,
            'order' => 0,
            'scope' => 'target',
            'params' => [
                'characteristic' => $characteristic,
                'value_formula' => $value,
            ],
        ]);
    }

    private function movementPoints(Monster $monster): float
    {
        return (float) $this->movementRow($monster)['total'];
    }

    /**
     * @return array<string, mixed>
     */
    private function movementRow(Monster $monster): array
    {
        $monster->load('creature');
        $resolved = app(CreatureRuntimeStatsService::class)->resolve($monster->creature, 'monster', [], 4);
        $row = $resolved['levels'][0]['characteristics']['movement_points_creature'] ?? null;
        $this->assertIsArray($row);

        return $row;
    }
}
