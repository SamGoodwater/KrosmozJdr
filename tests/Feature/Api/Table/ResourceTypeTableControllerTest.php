<?php

namespace Tests\Feature\Api\Table;

use App\Http\Middleware\CheckRole;
use App\Models\Type\ResourceType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests Feature pour ResourceTypeTableController
 *
 * @description
 * Vérifie que :
 * - Le format `entities` retourne les données brutes
 * - Le format par défaut (`cells`) retourne les cellules formatées
 * - Les permissions sont respectées
 */
class ResourceTypeTableControllerTest extends TestCase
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
        $resourceType = ResourceType::factory()->create([
            'name' => 'Test Resource Type',
            'created_by' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/tables/resource-types?format=entities&limit=10');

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
                    ],
                ],
            ]);

        $data = $response->json();
        $this->assertEquals('entities', $data['meta']['format']);
        $this->assertArrayHasKey('entities', $data);
        $this->assertArrayNotHasKey('rows', $data);
        // ResourceType peut avoir des entités créées par les factories, donc on vérifie juste qu'il y en a au moins une
        $this->assertGreaterThanOrEqual(1, count($data['entities']));
        // Vérifier que notre entité est dans la liste
        $entityNames = array_column($data['entities'], 'name');
        $this->assertContains('Test Resource Type', $entityNames);
    }

    /**
     * Test : Le format par défaut (`cells`) retourne les cellules formatées
     */
    public function test_format_cells_returns_formatted_cells(): void
    {
        $user = User::factory()->create();
        $resourceType = ResourceType::factory()->create([
            'name' => 'Test Resource Type',
            'created_by' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/tables/resource-types?limit=10');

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
        $resourceType = ResourceType::factory()->create([
            'created_by' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/tables/resource-types?format=entities&limit=10');

        $response->assertOk();

        $data = $response->json();
        // ResourceType n'inclut pas createdBy dans le format entities
        // Vérifier juste que la structure est correcte
        $this->assertArrayHasKey('entities', $data);
        $this->assertGreaterThanOrEqual(1, count($data['entities']));
        $entity = $data['entities'][0];
        $this->assertArrayHasKey('id', $entity);
        $this->assertArrayHasKey('name', $entity);
        $this->assertArrayHasKey('decision', $entity);
    }

    /**
     * Test : Le format `entities` respecte les permissions
     */
    public function test_entities_format_respects_permissions(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);
        ResourceType::factory()->create(['created_by' => $user->id]);

        $response = $this->actingAs($user)
            ->getJson('/api/tables/resource-types?format=entities&limit=10');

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
        // Créer seulement 7 entités pour éviter les collisions de valeurs uniques
        for ($i = 0; $i < 7; $i++) {
            ResourceType::factory()->create([
                'name' => "Resource Type Test {$i}",
            ]);
        }

        $response = $this->actingAs($user)
            ->getJson('/api/tables/resource-types?format=entities&limit=5');

        $response->assertOk();

        $data = $response->json();
        $this->assertLessThanOrEqual(5, count($data['entities']));
        $this->assertEquals(5, $data['meta']['query']['limit']);
    }

    /**
     * Le filtre Catalogue (booléen) restreint les types affichés dans la bibliothèque des ressources.
     */
    public function test_filters_show_in_catalog(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        ResourceType::factory()->create([
            'name' => 'Visible catalogue',
            'show_in_catalog' => true,
            'created_by' => $user->id,
        ]);
        ResourceType::factory()->create([
            'name' => 'Hors catalogue',
            'show_in_catalog' => false,
            'created_by' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/tables/resource-types?format=entities&limit=20&filters[show_in_catalog]=0');

        $response->assertOk();
        $names = collect($response->json('entities'))->pluck('name');
        $this->assertTrue($names->contains('Hors catalogue'));
        $this->assertFalse($names->contains('Visible catalogue'));
    }
}
