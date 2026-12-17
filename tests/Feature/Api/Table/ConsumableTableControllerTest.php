<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Table;

use App\Http\Middleware\CheckRole;
use App\Models\Entity\Consumable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Filtre bonus (picked-range) sur le catalogue consommables.
 */
final class ConsumableTableControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(CheckRole::class);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function playableAttrs(array $overrides = []): array
    {
        return array_merge([
            'state' => Consumable::STATE_PLAYABLE,
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
        ], $overrides);
    }

    public function test_bonus_filter_keeps_consumables_with_characteristic_in_range(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $strong = Consumable::factory()->create($this->playableAttrs([
            'name' => 'Potion Force',
            'bonus' => json_encode(['life_points_restore' => 10], JSON_THROW_ON_ERROR),
            'effect' => 'Restaure 10 PV. Hors combat uniquement.',
        ]));
        $weak = Consumable::factory()->create($this->playableAttrs([
            'name' => 'Potion Faible',
            'bonus' => json_encode(['life_points_restore' => 2], JSON_THROW_ON_ERROR),
            'effect' => 'Restaure 2 PV. Hors combat uniquement.',
        ]));
        $other = Consumable::factory()->create($this->playableAttrs([
            'name' => 'Potion Bouclier',
            'bonus' => json_encode(['shield_points' => 10], JSON_THROW_ON_ERROR),
            'effect' => '+10 points de bouclier.',
        ]));

        $response = $this->actingAs($user)
            ->getJson('/api/tables/consumables?format=entities&limit=20&filters[bonus][life_points_restore][min]=5');

        $response->assertOk();
        $ids = collect($response->json('entities'))->pluck('id')->all();
        $this->assertContains($strong->id, $ids);
        $this->assertNotContains($weak->id, $ids);
        $this->assertNotContains($other->id, $ids);
        $this->assertIsArray($response->json('meta.filterOptions.bonus'));
    }

    public function test_playable_filter_and_official_id_search_find_the_example(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $playable = Consumable::factory()->create($this->playableAttrs([
            'name' => 'Friandise de vitalité',
            'official_id' => 'jdr:temp-hp:candy:5',
        ]));
        $draft = Consumable::factory()->create([
            'name' => 'Brouillon secret',
            'official_id' => 'jdr:draft:hidden',
            'state' => Consumable::STATE_DRAFT,
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
        ]);

        $byState = $this->actingAs($user)->getJson(
            '/api/tables/consumables?format=entities&limit=20&filters[state]=playable&sort=updated_at&order=desc'
        );
        $byState->assertOk();
        $ids = collect($byState->json('entities'))->pluck('id')->all();
        $this->assertContains($playable->id, $ids);
        $this->assertNotContains($draft->id, $ids);

        $byOfficial = $this->actingAs($user)->getJson(
            '/api/tables/consumables?format=entities&limit=20&filters[state]=playable&search='.urlencode('jdr:temp-hp:candy:5')
        );
        $byOfficial->assertOk();
        $this->assertSame([$playable->id], collect($byOfficial->json('entities'))->pluck('id')->all());
    }

    public function test_filter_options_include_translated_entity_states(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        Consumable::factory()->create($this->playableAttrs());

        $response = $this->actingAs($user)
            ->getJson('/api/tables/consumables?format=entities&limit=1');

        $response->assertOk();
        $states = collect($response->json('meta.filterOptions.state'))
            ->mapWithKeys(fn ($row) => [(string) $row['value'] => (string) $row['label']])
            ->all();

        $this->assertSame([
            'raw' => 'Brut',
            'draft' => 'Brouillon',
            'auto' => 'Auto',
            'playable' => 'Jouable',
            'archived' => 'Archivé',
        ], $states);
    }

    public function test_default_sort_is_state_rank_then_level_then_name(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $raw = Consumable::factory()->create($this->playableAttrs([
            'name' => 'Aaa brut',
            'state' => Consumable::STATE_RAW,
            'level' => 1,
        ]));
        $draft = Consumable::factory()->create($this->playableAttrs([
            'name' => 'Brouillon',
            'state' => Consumable::STATE_DRAFT,
            'level' => 1,
        ]));
        $archived = Consumable::factory()->create($this->playableAttrs([
            'name' => 'Archive',
            'state' => Consumable::STATE_ARCHIVED,
            'level' => 1,
        ]));
        $auto = Consumable::factory()->create($this->playableAttrs([
            'name' => 'Auto',
            'state' => Consumable::STATE_AUTO,
            'level' => 1,
        ]));
        $playableHigh = Consumable::factory()->create($this->playableAttrs([
            'name' => 'Zzz',
            'state' => Consumable::STATE_PLAYABLE,
            'level' => 10,
        ]));
        $playableLow = Consumable::factory()->create($this->playableAttrs([
            'name' => 'Mmm',
            'state' => Consumable::STATE_PLAYABLE,
            'level' => 2,
        ]));

        $response = $this->actingAs($user)
            ->getJson('/api/tables/consumables?format=entities&limit=20');

        $response->assertOk();
        $this->assertSame([
            $playableLow->id,
            $playableHigh->id,
            $auto->id,
            $archived->id,
            $draft->id,
            $raw->id,
        ], collect($response->json('entities'))->pluck('id')->all());
    }
}
