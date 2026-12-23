<?php

namespace Tests\Feature\Api\Table;

use App\Http\Middleware\CheckRole;
use App\Models\Entity\Capability;
use App\Models\Entity\Creature;
use App\Models\Entity\CreatureTrait;
use App\Models\Entity\Item;
use App\Models\Entity\Monster;
use App\Models\Entity\Spell;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests Feature pour MonsterTableController
 *
 * @description
 * Vérifie que :
 * - Le format `entities` retourne les données brutes
 * - Le format par défaut (`cells`) retourne les cellules formatées
 * - Les permissions sont respectées
 * - La structure des données est correcte
 */
class MonsterTableControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(CheckRole::class);
    }

    /**
     * Test : Le format `entities` retourne les données brutes
     */
    public function test_format_entities_returns_raw_data(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create();

        $response = $this->actingAs($user)
            ->getJson('/api/tables/monsters?format=entities&limit=10');

        $response->assertOk()
            ->assertJsonStructure([
                'meta' => [
                    'entityType',
                    'query',
                    'capabilities',
                    'format',
                ],
                'entities' => [
                    '*' => [
                        'id',
                        'size',
                        'is_boss',
                        'creature_id',
                    ],
                ],
            ]);

        $data = $response->json();
        $this->assertEquals('entities', $data['meta']['format']);
        $this->assertArrayHasKey('entities', $data);
        $this->assertArrayNotHasKey('rows', $data);
        $this->assertCount(1, $data['entities']);
        $this->assertEquals($monster->id, $data['entities'][0]['id']);
    }

    /**
     * Test : Le format par défaut (`cells`) retourne les cellules formatées
     */
    public function test_format_cells_returns_formatted_cells(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create();

        $response = $this->actingAs($user)
            ->getJson('/api/tables/monsters?limit=10');

        $response->assertOk()
            ->assertJsonStructure([
                'meta' => [
                    'entityType',
                    'query',
                    'capabilities',
                ],
                'rows' => [
                    '*' => [
                        'id',
                        'cells',
                    ],
                ],
            ]);

        $data = $response->json();
        $this->assertArrayHasKey('rows', $data);
        $this->assertArrayNotHasKey('entities', $data);
        $this->assertArrayHasKey('cells', $data['rows'][0]);
    }

    /**
     * Test : Le format `entities` inclut les relations
     */
    public function test_entities_format_includes_relations(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $creature = Creature::factory()->create(['created_by' => $user->id]);
        $monster = Monster::factory()->create(['creature_id' => $creature->id]);

        $response = $this->actingAs($user)
            ->getJson('/api/tables/monsters?format=entities&limit=10');

        $response->assertOk();

        $data = $response->json();
        $entity = $data['entities'][0];
        // Monster n'a pas createdBy directement, mais via creature
        $this->assertArrayHasKey('creature', $entity);
        $this->assertNotNull($entity['creature']);
        $this->assertArrayHasKey('spells', $entity['creature']);
        $this->assertIsArray($entity['creature']['spells']);
        $this->assertArrayHasKey('items', $entity['creature']);
        $this->assertIsArray($entity['creature']['items']);
        // Payload sorts liés : chips d’effets pour la vue minimale, pas l’arbre `effects`.
        foreach ($entity['creature']['spells'] as $spellRow) {
            $this->assertArrayNotHasKey('effects', $spellRow);
            $this->assertArrayHasKey('effect_usages_chips', $spellRow);
            $this->assertArrayHasKey('effect_usages_summary', $spellRow);
        }
        $this->assertArrayHasKey('acrobatie_mastery', $entity['creature']);
        $this->assertArrayHasKey('athletisme_mastery', $entity['creature']);
        $this->assertIsInt($entity['creature']['athletisme_mastery']);
    }

    /**
     * Test : le format `entities` embarque le dé de vie pour la fiche Full du catalogue.
     */
    public function test_entities_format_includes_life_dice(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $creature = Creature::factory()->create([
            'created_by' => $user->id,
            'life_dice' => '1d6',
            'life_dice_total' => 14,
        ]);
        $monster = Monster::factory()->create([
            'creature_id' => $creature->id,
            'life_formula' => '6+1d2',
        ]);

        $entity = collect(
            $this->actingAs($user)
                ->getJson('/api/tables/monsters?format=entities&limit=10&whitelist[]='.$monster->id)
                ->assertOk()
                ->json('entities')
        )->firstWhere('id', $monster->id);

        $this->assertIsArray($entity);
        $this->assertSame('1d6', $entity['creature']['life_dice']);
        $this->assertSame(14, $entity['creature']['life_dice_total']);
        $this->assertSame('6+1d2', $entity['life_formula']);
    }

    /**
     * Test : le format `entities` inclut les équipements de créature (payload allégé).
     */
    public function test_entities_format_includes_creature_items(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $creature = Creature::factory()->create(['created_by' => $user->id]);
        $monster = Monster::factory()->create(['creature_id' => $creature->id]);
        $item = Item::factory()->create([
            'state' => Item::STATE_PLAYABLE,
            'read_level' => User::ROLE_GUEST,
            'name' => 'Coiffe de test',
        ]);
        $creature->items()->attach($item->id, ['quantity' => 2]);

        $response = $this->actingAs($user)
            ->getJson('/api/tables/monsters?format=entities&limit=10');

        $response->assertOk();

        $entity = collect($response->json('entities'))->firstWhere('id', $monster->id);
        $this->assertIsArray($entity);
        $this->assertArrayHasKey('items', $entity['creature']);
        $this->assertCount(1, $entity['creature']['items']);
        $this->assertSame($item->id, $entity['creature']['items'][0]['id']);
        $this->assertSame('Coiffe de test', $entity['creature']['items'][0]['name']);
        $this->assertSame(2, (int) $entity['creature']['items'][0]['pivot']['quantity']);
        $this->assertArrayHasKey('image', $entity['creature']['items'][0]);
    }

    /**
     * Test : Le format `entities` respecte les permissions
     */
    public function test_entities_format_respects_permissions(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);
        Monster::factory()->create();

        $response = $this->actingAs($user)
            ->getJson('/api/tables/monsters?format=entities&limit=10');

        $response->assertOk();

        $data = $response->json();
        $this->assertArrayHasKey('capabilities', $data['meta']);
        $this->assertIsBool($data['meta']['capabilities']['viewAny']);
        $this->assertIsBool($data['meta']['capabilities']['updateAny']);
    }

    /**
     * Test : Le format `entities` gère la pagination/limite
     */
    public function test_entities_format_respects_limit(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        Monster::factory()->count(15)->create();

        $response = $this->actingAs($user)
            ->getJson('/api/tables/monsters?format=entities&limit=5');

        $response->assertOk();

        $data = $response->json();
        $this->assertCount(5, $data['entities']);
        $this->assertEquals(5, $data['meta']['query']['limit']);
    }

    /**
     * Test : Le format `entities` gère la recherche
     */
    public function test_entities_format_supports_search(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $creature1 = Creature::factory()->create(['name' => 'Dragon']);
        $creature2 = Creature::factory()->create(['name' => 'Goblin']);
        $creature3 = Creature::factory()->create(['name' => 'Orc']);
        Monster::factory()->create(['creature_id' => $creature1->id]);
        Monster::factory()->create(['creature_id' => $creature2->id]);
        Monster::factory()->create(['creature_id' => $creature3->id]);

        $response = $this->actingAs($user)
            ->getJson('/api/tables/monsters?format=entities&search=Dragon&limit=10');

        $response->assertOk();

        $data = $response->json();
        $this->assertGreaterThanOrEqual(1, count($data['entities']));
        $this->assertTrue(
            collect($data['entities'])->contains(fn ($e) => $e['creature'] && str_contains($e['creature']['name'], 'Dragon')
            )
        );
    }

    /**
     * Test : Le format `entities` gère le tri
     */
    public function test_entities_format_supports_sorting(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $creature1 = Creature::factory()->create(['name' => 'Z Monster']);
        $creature2 = Creature::factory()->create(['name' => 'A Monster']);
        Monster::factory()->create(['creature_id' => $creature1->id]);
        Monster::factory()->create(['creature_id' => $creature2->id]);

        $response = $this->actingAs($user)
            ->getJson('/api/tables/monsters?format=entities&sort=creature.name&order=asc&limit=10');

        $response->assertOk();

        $data = $response->json();
        $this->assertCount(2, $data['entities']);
        // Vérifier que les créatures sont triées (via la relation creature)
        $this->assertArrayHasKey('creature', $data['entities'][0]);
    }

    public function test_non_admin_can_sort_playable_monsters_by_creature_name(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);
        $creatureZ = Creature::factory()->create(['name' => 'Zibouya']);
        $creatureA = Creature::factory()->create(['name' => 'Abraknyde']);
        Monster::factory()->create([
            'creature_id' => $creatureZ->id,
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
        ]);
        Monster::factory()->create([
            'creature_id' => $creatureA->id,
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/tables/monsters?format=entities&sort=creature_name&order=asc&limit=10');

        $response->assertOk();
        $names = collect($response->json('entities'))->pluck('creature.name')->all();
        $this->assertSame(['Abraknyde', 'Zibouya'], $names);
    }

    public function test_creature_level_filter_and_sort(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $low = Creature::factory()->create(['name' => 'Low', 'level' => '1']);
        $high = Creature::factory()->create(['name' => 'High', 'level' => '50']);
        Monster::factory()->create(['creature_id' => $low->id]);
        Monster::factory()->create(['creature_id' => $high->id]);

        $filterResponse = $this->actingAs($user)
            ->getJson('/api/tables/monsters?format=entities&limit=20&filters[creature_level][]=50');
        $filterResponse->assertOk();
        $filterNames = collect($filterResponse->json('entities'))->pluck('creature.name')->all();
        $this->assertSame(['High'], $filterNames);

        $sortResponse = $this->actingAs($user)
            ->getJson('/api/tables/monsters?format=entities&limit=20&sort=creature_level&order=asc');
        $sortResponse->assertOk();
        $sortNames = collect($sortResponse->json('entities'))->pluck('creature.name')->all();
        $this->assertSame(['Low', 'High'], $sortNames);
    }

    public function test_creature_level_range_and_monster_state_filters(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $low = Creature::factory()->create(['name' => 'Low', 'level' => '1']);
        $mid = Creature::factory()->create(['name' => 'Mid', 'level' => '50']);
        $high = Creature::factory()->create(['name' => 'High', 'level' => '200']);
        Monster::factory()->create(['creature_id' => $low->id, 'state' => 'playable']);
        Monster::factory()->create(['creature_id' => $mid->id, 'state' => 'playable']);
        Monster::factory()->create(['creature_id' => $high->id, 'state' => 'draft']);

        $rangeResponse = $this->actingAs($user)
            ->getJson('/api/tables/monsters?format=entities&limit=20&filters[creature_level][min]=1&filters[creature_level][max]=50');
        $rangeResponse->assertOk();
        $rangeNames = collect($rangeResponse->json('entities'))->pluck('creature.name')->sort()->values()->all();
        $this->assertSame(['Low', 'Mid'], $rangeNames);

        $stateResponse = $this->actingAs($user)
            ->getJson('/api/tables/monsters?format=entities&limit=20&filters[state][]=playable');
        $stateResponse->assertOk();
        $stateNames = collect($stateResponse->json('entities'))->pluck('creature.name')->sort()->values()->all();
        $this->assertSame(['Low', 'Mid'], $stateNames);

        $bounds = $rangeResponse->json('meta.filterOptions.creature_level');
        $this->assertIsArray($bounds);
        $this->assertArrayHasKey('min', $bounds);
        $this->assertArrayHasKey('max', $bounds);
    }

    public function test_entities_format_nested_spells_include_effect_chips(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $creature = Creature::factory()->create(['created_by' => $user->id]);
        $spell = Spell::factory()->create([
            'name' => 'Maxquale',
            'state' => Spell::STATE_PLAYABLE,
            'read_level' => User::ROLE_GUEST,
            'created_by' => $user->id,
        ]);
        $creature->spells()->attach($spell->id);
        Monster::factory()->create(['creature_id' => $creature->id]);

        $response = $this->actingAs($user)
            ->getJson('/api/tables/monsters?format=entities&limit=10');

        $response->assertOk();
        $spellRow = collect($response->json('entities.0.creature.spells'))
            ->firstWhere('id', $spell->id);
        $this->assertIsArray($spellRow);
        $this->assertSame('Maxquale', $spellRow['name']);
        $this->assertArrayHasKey('effect_usages_chips', $spellRow);
        $this->assertIsArray($spellRow['effect_usages_chips']);
        $this->assertArrayHasKey('effect_usages_summary', $spellRow);
        $this->assertArrayNotHasKey('effects', $spellRow);
        $this->assertArrayHasKey('resolution_mode', $spellRow);
    }

    /**
     * Un joueur qui voit un monstre jouable ne doit pas recevoir les sorts brouillon liés.
     */
    public function test_nested_spells_hide_foreign_draft_from_player(): void
    {
        $author = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $creature = Creature::factory()->create(['created_by' => $author->id]);
        $playableSpell = Spell::factory()->create([
            'name' => 'Coup Public',
            'state' => Spell::STATE_PLAYABLE,
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
            'created_by' => $author->id,
        ]);
        $draftSpell = Spell::factory()->create([
            'name' => 'Mécanique Secrète',
            'state' => Spell::STATE_DRAFT,
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
            'created_by' => $author->id,
        ]);
        $creature->spells()->attach([$playableSpell->id, $draftSpell->id]);
        Monster::factory()->create([
            'creature_id' => $creature->id,
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
        ]);

        $response = $this->actingAs($player)
            ->getJson('/api/tables/monsters?format=entities&limit=10');

        $response->assertOk();
        $spellIds = collect($response->json('entities.0.creature.spells'))->pluck('id')->all();
        $this->assertContains($playableSpell->id, $spellIds);
        $this->assertNotContains($draftSpell->id, $spellIds);
    }

    /**
     * Un MJ voit encore les sorts brouillon liés à un monstre jouable.
     */
    public function test_nested_spells_still_include_draft_for_game_master(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $creature = Creature::factory()->create(['created_by' => $gm->id]);
        $draftSpell = Spell::factory()->create([
            'name' => 'Mécanique MJ',
            'state' => Spell::STATE_DRAFT,
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
            'created_by' => $gm->id,
        ]);
        $creature->spells()->attach($draftSpell->id);
        Monster::factory()->create([
            'creature_id' => $creature->id,
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
        ]);

        $response = $this->actingAs($gm)
            ->getJson('/api/tables/monsters?format=entities&limit=10');

        $response->assertOk();
        $spellIds = collect($response->json('entities.0.creature.spells'))->pluck('id')->all();
        $this->assertContains($draftSpell->id, $spellIds);
    }

    /**
     * Un joueur qui voit un monstre jouable ne doit pas recevoir les traits brouillon liés.
     */
    public function test_nested_creature_traits_hide_foreign_draft_from_player(): void
    {
        $author = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $creature = Creature::factory()->create(['created_by' => $author->id]);
        $playableTrait = CreatureTrait::factory()->create([
            'name' => 'Trait Public',
            'state' => CreatureTrait::STATE_PLAYABLE,
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
            'created_by' => $author->id,
        ]);
        $draftTrait = CreatureTrait::factory()->create([
            'name' => 'Trait Secret XYZ',
            'state' => CreatureTrait::STATE_DRAFT,
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
            'created_by' => $author->id,
        ]);
        $creature->creatureTraits()->attach([$playableTrait->id, $draftTrait->id]);
        Monster::factory()->create([
            'creature_id' => $creature->id,
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
        ]);

        $response = $this->actingAs($player)
            ->getJson('/api/tables/monsters?format=entities&limit=10');

        $response->assertOk();
        $traitIds = collect($response->json('entities.0.creature.creatureTraits'))->pluck('id')->all();
        $this->assertContains($playableTrait->id, $traitIds);
        $this->assertNotContains($draftTrait->id, $traitIds);
    }

    /**
     * La cellule Boss fusionne le nombre de PA légendaires.
     */
    public function test_boss_cell_includes_legendary_pa(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create([
            'is_boss' => 1,
            'boss_pa' => '3',
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/tables/monsters?limit=50');

        $response->assertOk();
        $row = collect($response->json('rows'))->firstWhere('id', $monster->id);
        $this->assertNotNull($row);
        $this->assertSame('Boss +3', $row['cells']['is_boss']['value']);
        $this->assertSame(4, $row['cells']['is_boss']['params']['sortValue']);
        $this->assertStringContainsString('PA légendaires', $row['cells']['is_boss']['params']['tooltip']);
    }

    public function test_cells_row_embeds_spells_and_capabilities_for_minimal_view(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $creature = Creature::factory()->create(['created_by' => $user->id]);
        $spell = Spell::factory()->create([
            'name' => 'Picore',
            'state' => Spell::STATE_PLAYABLE,
            'read_level' => User::ROLE_GUEST,
            'created_by' => $user->id,
        ]);
        $capability = Capability::factory()->create([
            'name' => 'Troupeau',
            'state' => Capability::STATE_PLAYABLE,
            'read_level' => User::ROLE_GUEST,
            'created_by' => $user->id,
        ]);
        $creature->spells()->attach($spell->id);
        $creature->capabilities()->attach($capability->id);
        $monster = Monster::factory()->create(['creature_id' => $creature->id]);

        $response = $this->actingAs($user)->getJson('/api/tables/monsters?limit=50');

        $response->assertOk();
        $row = collect($response->json('rows'))->firstWhere('id', $monster->id);
        $this->assertNotNull($row);
        $this->assertSame('Picore', $row['rowParams']['entity']['creature']['spells'][0]['name']);
        $this->assertSame('Troupeau', $row['rowParams']['entity']['creature']['capabilities'][0]['name']);
    }

    public function test_cells_include_creature_image(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $creature = Creature::factory()->create([
            'name' => 'Bouftou Image',
            'image' => 'https://api.dofusdb.fr/img/monsters/3.png',
        ]);
        $monster = Monster::factory()->create(['creature_id' => $creature->id]);

        $response = $this->actingAs($user)
            ->getJson('/api/tables/monsters?limit=50');

        $response->assertOk();
        $row = collect($response->json('rows'))->firstWhere('id', $monster->id);
        $this->assertNotNull($row);
        $this->assertSame(
            'https://api.dofusdb.fr/img/monsters/3.png',
            $row['cells']['creature_image']['value']
        );
        $this->assertSame(
            'https://api.dofusdb.fr/img/monsters/3.png',
            $row['rowParams']['entity']['creature']['image']
        );
    }

    public function test_a_player_sees_the_dofusdb_link_of_a_same_name_sheet(): void
    {
        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $sourceCreature = Creature::factory()->create([
            'name' => 'Bouftou lien table',
            'created_by' => $player->id,
        ]);
        $sheetCreature = Creature::factory()->create([
            'name' => 'Bouftou lien table',
            'created_by' => $player->id,
        ]);
        Monster::factory()->create([
            'creature_id' => $sourceCreature->id,
            'dofusdb_id' => '101',
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
        ]);
        $sheet = Monster::factory()->create([
            'creature_id' => $sheetCreature->id,
            'dofusdb_id' => null,
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
        ]);

        $response = $this->actingAs($player)
            ->getJson('/api/tables/monsters?format=entities&limit=50');

        $response->assertOk();
        $entity = collect($response->json('entities'))->firstWhere('id', $sheet->id);
        $this->assertNotNull($entity);
        $this->assertNull($entity['dofusdb_id']);
        $this->assertSame('101', $entity['dofusdb_link_id']);
    }
}
