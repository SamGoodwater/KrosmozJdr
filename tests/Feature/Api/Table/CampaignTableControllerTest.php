<?php

namespace Tests\Feature\Api\Table;

use App\Http\Middleware\CheckRole;
use App\Models\Entity\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests Feature pour CampaignTableController
 *
 * @description
 * Vérifie que :
 * - Le format `entities` retourne les données brutes
 * - Le format par défaut (`cells`) retourne les cellules formatées
 * - Les permissions sont respectées
 */
class CampaignTableControllerTest extends TestCase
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
        $user = User::factory()->create();
        $campaign = Campaign::factory()->create([
            'name' => 'Test Campaign',
            'progress_state' => 1,
            'state' => Campaign::STATE_DRAFT,
            'created_by' => $user->id,
            'read_level' => (int) ($user->role ?? 0),
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/tables/campaigns?format=entities&limit=10');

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
                        'name',
                        'state',
                    ],
                ],
            ]);

        $data = $response->json();
        $this->assertEquals('entities', $data['meta']['format']);
        $this->assertArrayHasKey('entities', $data);
        $this->assertArrayNotHasKey('rows', $data);
        $this->assertCount(1, $data['entities']);
        $this->assertEquals('Test Campaign', $data['entities'][0]['name']);
    }

    /**
     * Test : Le format par défaut (`cells`) retourne les cellules formatées
     */
    public function test_format_cells_returns_formatted_cells(): void
    {
        $user = User::factory()->create();
        $campaign = Campaign::factory()->create([
            'name' => 'Test Campaign',
            'created_by' => $user->id,
            'read_level' => (int) ($user->role ?? 0),
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/tables/campaigns?limit=10');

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
                        'cells' => [
                            'name',
                        ],
                    ],
                ],
            ]);

        $data = $response->json();
        $this->assertArrayHasKey('rows', $data);
        $this->assertArrayNotHasKey('entities', $data);
        $this->assertArrayHasKey('cells', $data['rows'][0]);
        $this->assertEquals('route', $data['rows'][0]['cells']['name']['type']);
    }

    /**
     * Test : Le format `entities` inclut les relations
     */
    public function test_entities_format_includes_relations(): void
    {
        $user = User::factory()->create();
        $campaign = Campaign::factory()->create([
            'created_by' => $user->id,
            'read_level' => (int) ($user->role ?? 0),
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/tables/campaigns?format=entities&limit=10');

        $response->assertOk();

        $data = $response->json();
        $entity = $data['entities'][0];
        $this->assertArrayHasKey('createdBy', $entity);
        $this->assertNotNull($entity['createdBy']);
        $this->assertEquals($user->id, $entity['createdBy']['id']);
    }

    /**
     * Test : Le format `entities` respecte les permissions
     */
    public function test_entities_format_respects_permissions(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);
        Campaign::factory()->create(['created_by' => $user->id, 'read_level' => User::ROLE_USER]);

        $response = $this->actingAs($user)
            ->getJson('/api/tables/campaigns?format=entities&limit=10');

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
        $user = User::factory()->create();
        $readLevel = (int) ($user->role ?? 0);
        Campaign::factory()->count(15)->create(['created_by' => $user->id, 'read_level' => $readLevel]);

        $response = $this->actingAs($user)
            ->getJson('/api/tables/campaigns?format=entities&limit=5');

        $response->assertOk();

        $data = $response->json();
        $this->assertCount(5, $data['entities']);
        $this->assertEquals(5, $data['meta']['query']['limit']);
    }

    /**
     * La progression est un filtre multi : une pastille ne doit pas devenir l’entier 1 pour toute liste.
     */
    public function test_filters_progress_state_as_list(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        Campaign::factory()->create([
            'name' => 'Campagne en cours',
            'progress_state' => 1,
            'state' => Campaign::STATE_PLAYABLE,
            'created_by' => $user->id,
            'read_level' => 0,
        ]);
        Campaign::factory()->create([
            'name' => 'Campagne finie',
            'progress_state' => 2,
            'state' => Campaign::STATE_PLAYABLE,
            'created_by' => $user->id,
            'read_level' => 0,
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/tables/campaigns?format=entities&limit=20&filters[progress_state][]=2');

        $response->assertOk();
        $names = collect($response->json('entities'))->pluck('name');
        $this->assertTrue($names->contains('Campagne finie'));
        $this->assertFalse($names->contains('Campagne en cours'));
    }
}
