<?php

namespace Tests\Feature\Entity;

use App\Http\Middleware\CheckRole;
use App\Models\Entity\Item;
use App\Models\Entity\Panoply;
use App\Models\Entity\Resource;
use App\Models\Type\ItemType;
use App\Models\User;
use Database\Seeders\CharacteristicSeeder;
use Database\Seeders\ObjectCharacteristicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests Feature pour ItemController
 *
 * Vérifie que :
 * - Un utilisateur peut modifier un item qu'il a créé
 * - Un admin peut modifier n'importe quel item
 * - La méthode updateResources synchronise correctement les ressources avec quantités
 * - Les validations fonctionnent correctement
 * - Les policies fonctionnent correctement
 */
class ItemControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(CheckRole::class);
        // S'assurer que la session est configurée
        $this->withSession(['_token' => 'test-token']);
    }

    /**
     * Test : Un admin peut modifier un item
     */
    public function test_admin_can_update_item(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $item = Item::factory()->create([
            'name' => 'Item Test',
            'description' => 'Description originale',
        ]);

        $response = $this->actingAs($admin)
            ->from(route('entities.items.edit', $item))
            ->post(route('entities.items.update', $item), [
                '_method' => 'PATCH',
                'name' => 'Item Modifié',
                'description' => 'Nouvelle description',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'name' => 'Item Modifié',
            'description' => 'Nouvelle description',
        ]);
    }

    /**
     * Modal bibliothèque : stay sans X-Inertia → JSON (évite PATCH suivi vers la page CMS).
     */
    public function test_stay_update_returns_json_without_leaving_the_editor(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $item = Item::factory()->create([
            'name' => 'Item Stay',
        ]);

        $this->actingAs($admin)
            ->patchJson(route('entities.items.update', $item), [
                'name' => 'Item Stay Modifié',
                'redirect_after_update' => 'stay',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'name' => 'Item Stay Modifié',
        ]);
    }

    /**
     * Test : Un admin peut ajouter des ressources à un item avec quantités
     */
    public function test_admin_can_add_resources_to_item_with_quantities(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $item = Item::factory()->create();
        $resource1 = Resource::factory()->create();
        $resource2 = Resource::factory()->create();

        $response = $this->actingAs($admin)
            ->from(route('entities.items.edit', $item))
            ->post(route('entities.items.updateResources', $item), [
                '_method' => 'PATCH',
                'resources' => [
                    $resource1->id => ['quantity' => 5],
                    $resource2->id => ['quantity' => 10],
                ],
            ]);

        $response->assertRedirect();
        $this->assertCount(2, $item->fresh()->resources);
        $this->assertEquals(5, $item->fresh()->resources->find($resource1->id)->pivot->quantity);
        $this->assertEquals(10, $item->fresh()->resources->find($resource2->id)->pivot->quantity);
    }

    /**
     * Test : Un admin peut modifier les quantités des ressources
     */
    public function test_admin_can_update_resource_quantities(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $item = Item::factory()->create();
        $resource1 = Resource::factory()->create();
        $resource2 = Resource::factory()->create();

        // Ajouter initialement avec des quantités
        $item->resources()->attach([
            $resource1->id => ['quantity' => 3],
            $resource2->id => ['quantity' => 7],
        ]);

        // Modifier les quantités
        $response = $this->actingAs($admin)
            ->from(route('entities.items.edit', $item))
            ->post(route('entities.items.updateResources', $item), [
                '_method' => 'PATCH',
                'resources' => [
                    $resource1->id => ['quantity' => 15],
                    $resource2->id => ['quantity' => 20],
                ],
            ]);

        $response->assertRedirect();
        $this->assertEquals(15, $item->fresh()->resources->find($resource1->id)->pivot->quantity);
        $this->assertEquals(20, $item->fresh()->resources->find($resource2->id)->pivot->quantity);
    }

    /**
     * Test : Un admin peut retirer des ressources
     */
    public function test_admin_can_remove_resources_from_item(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $item = Item::factory()->create();
        $resource1 = Resource::factory()->create();
        $resource2 = Resource::factory()->create();
        $resource3 = Resource::factory()->create();

        // Ajouter initialement 3 ressources
        $item->resources()->attach([
            $resource1->id => ['quantity' => 5],
            $resource2->id => ['quantity' => 10],
            $resource3->id => ['quantity' => 15],
        ]);

        // Retirer resource2 et resource3, garder seulement resource1
        $response = $this->actingAs($admin)
            ->from(route('entities.items.edit', $item))
            ->post(route('entities.items.updateResources', $item), [
                '_method' => 'PATCH',
                'resources' => [
                    $resource1->id => ['quantity' => 5],
                ],
            ]);

        $response->assertRedirect();
        $this->assertCount(1, $item->fresh()->resources);
        $this->assertTrue($item->fresh()->resources->contains($resource1));
        $this->assertFalse($item->fresh()->resources->contains($resource2));
        $this->assertFalse($item->fresh()->resources->contains($resource3));
    }

    /**
     * Test : Un admin peut vider toutes les ressources d'un item
     */
    public function test_admin_can_clear_all_resources_from_item(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $item = Item::factory()->create();
        $resource1 = Resource::factory()->create();
        $resource2 = Resource::factory()->create();

        // Ajouter des ressources initialement
        $item->resources()->attach([
            $resource1->id => ['quantity' => 5],
            $resource2->id => ['quantity' => 10],
        ]);

        // Vider toutes les ressources
        $response = $this->actingAs($admin)
            ->from(route('entities.items.edit', $item))
            ->post(route('entities.items.updateResources', $item), [
                '_method' => 'PATCH',
                'resources' => [],
            ]);

        $response->assertRedirect();
        $this->assertCount(0, $item->fresh()->resources);
    }

    /**
     * Test : Un admin peut modifier les ressources de n'importe quel item
     */
    public function test_admin_can_update_resources_of_any_item(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $otherUser = User::factory()->create();
        $item = Item::factory()->create([
            'created_by' => $otherUser->id,
        ]);
        $resource1 = Resource::factory()->create();
        $resource2 = Resource::factory()->create();

        $response = $this->actingAs($admin)
            ->from(route('entities.items.edit', $item))
            ->post(route('entities.items.updateResources', $item), [
                '_method' => 'PATCH',
                'resources' => [
                    $resource1->id => ['quantity' => 5],
                    $resource2->id => ['quantity' => 10],
                ],
            ]);

        $response->assertRedirect();
        $this->assertCount(2, $item->fresh()->resources);
    }

    /**
     * Test : Un utilisateur non-admin ne peut pas modifier les ressources d'un item
     */
    public function test_user_cannot_update_resources_of_item(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);
        $item = Item::factory()->create([
            'created_by' => User::factory(),
            'write_level' => User::ROLE_GAME_MASTER,
        ]);
        $resource1 = Resource::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('entities.items.edit', $item))
            ->post(route('entities.items.updateResources', $item), [
                '_method' => 'PATCH',
                'resources' => [
                    $resource1->id => ['quantity' => 5],
                ],
            ]);

        $response->assertForbidden();
        $this->assertCount(0, $item->fresh()->resources);
    }

    /**
     * Test : La validation échoue si resources n'est pas un array
     */
    public function test_update_resources_fails_if_resources_is_not_array(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $item = Item::factory()->create();

        $response = $this->actingAs($admin)
            ->from(route('entities.items.edit', $item))
            ->post(route('entities.items.updateResources', $item), [
                '_method' => 'PATCH',
                'resources' => 'not-an-array',
            ]);

        $response->assertSessionHasErrors('resources');
    }

    /**
     * Test : La validation échoue si une ressource n'existe pas
     */
    public function test_update_resources_fails_if_resource_does_not_exist(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $item = Item::factory()->create();
        $resource = Resource::factory()->create();

        // Supprimer la ressource pour qu'elle n'existe plus
        $resource->delete();

        $response = $this->actingAs($admin)
            ->from(route('entities.items.edit', $item))
            ->post(route('entities.items.updateResources', $item), [
                '_method' => 'PATCH',
                'resources' => [
                    $resource->id => ['quantity' => 5],
                ],
            ]);

        $response->assertSessionHasErrors();
    }

    /**
     * Test : Un tableau vide vide toutes les ressources (pas d'erreur de validation)
     */
    public function test_update_resources_with_empty_array_clears_all(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $item = Item::factory()->create();
        $resource = Resource::factory()->create();
        $item->resources()->attach($resource->id, ['quantity' => 5]);

        $response = $this->actingAs($admin)
            ->from(route('entities.items.edit', $item))
            ->post(route('entities.items.updateResources', $item), [
                '_method' => 'PATCH',
                'resources' => [],
            ]);

        $response->assertRedirect();
        $this->assertCount(0, $item->fresh()->resources);
    }

    /**
     * Test : Un utilisateur non authentifié ne peut pas modifier les ressources
     */
    public function test_guest_cannot_update_resources(): void
    {
        $item = Item::factory()->create();
        $resource = Resource::factory()->create();

        $response = $this->post(route('entities.items.updateResources', $item), [
            '_method' => 'PATCH',
            'resources' => [
                $resource->id => ['quantity' => 5],
            ],
        ]);

        $response->assertRedirect(route('login'));
    }

    /**
     * Test : La page d'édition charge les ressources disponibles
     */
    public function test_edit_page_loads_available_resources(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $item = Item::factory()->create();
        $resource1 = Resource::factory()->create(['name' => 'Resource 1']);
        $resource2 = Resource::factory()->create(['name' => 'Resource 2']);
        $item->resources()->attach($resource1->id, ['quantity' => 5]);

        $response = $this->actingAs($admin)
            ->get(route('entities.items.edit', $item));

        $response->assertOk();

        // Vérifier la structure de base
        $response->assertInertia(fn ($page) => $page
            ->component('Pages/entity/item/Edit')
            ->has('item')
            ->has('availableResources')
        );

        // Vérifier que les ressources sont présentes
        // Note: Inertia enveloppe les ressources uniques dans une clé 'data'
        $response->assertInertia(fn ($page) => $page
            ->has('item.data.resources')
            ->where('item.data.resources.0.id', $resource1->id)
        );
    }

    /**
     * Payload allégé : pas de dump Effect::with(degrees) dans availableEffects.
     */
    public function test_edit_page_does_not_embed_full_effects_catalog(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $item = Item::factory()->create(['created_by' => $admin->id]);

        $this->actingAs($admin)
            ->get(route('entities.items.edit', $item))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Pages/entity/item/Edit')
                ->where('availableEffects', [])
                ->has('effectUsages'));
    }

    /**
     * Test : Les quantités zéro ou négatives sont ignorées
     */
    public function test_zero_or_negative_quantities_are_ignored(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $item = Item::factory()->create();
        $resource1 = Resource::factory()->create();
        $resource2 = Resource::factory()->create();

        $response = $this->actingAs($admin)
            ->from(route('entities.items.edit', $item))
            ->post(route('entities.items.updateResources', $item), [
                '_method' => 'PATCH',
                'resources' => [
                    $resource1->id => ['quantity' => 0],
                    $resource2->id => ['quantity' => -5],
                ],
            ]);

        $response->assertRedirect();
        $this->assertCount(0, $item->fresh()->resources);
    }

    public function test_show_page_includes_panoply_summary(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $hat = Item::factory()->create([
            'name' => 'Coiffe Show Panoply',
            'state' => Item::STATE_PLAYABLE,
            'read_level' => User::ROLE_GUEST,
        ]);
        $cape = Item::factory()->create([
            'name' => 'Cape Show Panoply',
            'state' => Item::STATE_PLAYABLE,
            'read_level' => User::ROLE_GUEST,
        ]);
        $panoply = Panoply::factory()->create([
            'name' => 'Panoplie Show Payload',
            'bonus' => json_encode(['2' => ['strength' => 3]], JSON_THROW_ON_ERROR),
            'state' => Panoply::STATE_PLAYABLE,
            'read_level' => User::ROLE_GUEST,
        ]);
        $panoply->items()->sync([$hat->id, $cape->id]);

        $response = $this->actingAs($admin)
            ->get(route('entities.items.show', $hat));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Pages/entity/item/Show')
            ->has('item.data.panoplies', 1)
            ->where('item.data.panoplies.0.name', 'Panoplie Show Payload')
            ->has('item.data.panoplies.0.items', 2)
        );
    }

    public function test_admin_can_update_bonus_entries_and_price_formula(): void
    {
        $this->seedItemBonusCharacteristics();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $item = Item::factory()->create([
            'level' => '5',
            'rarity' => 0,
            'bonus' => null,
            'price_calculated' => 100,
            'price_custom' => 0,
        ]);

        $response = $this->actingAs($admin)
            ->from(route('entities.items.edit', $item))
            ->post(route('entities.items.update', $item), [
                '_method' => 'PATCH',
                'bonus_entries' => [
                    [
                        'type' => 'characteristic',
                        'characteristic_key' => 'strength',
                        'value' => 4,
                        'condition' => null,
                        'comment' => null,
                    ],
                    [
                        'type' => 'text',
                        'text' => 'Bonus de style',
                    ],
                ],
                'price_formula' => '[calculated_price] * 2',
                'price_total_forced' => false,
            ]);

        $response->assertRedirect();
        $item->refresh();
        $this->assertIsArray($item->bonus_entries);
        $this->assertCount(2, $item->bonus_entries);
        $this->assertSame('{"strength":4}', $item->bonus);
        $this->assertSame('[calculated_price] * 2', $item->price_formula);
    }

    public function test_bonus_entries_store_canonical_short_keys(): void
    {
        $this->seedItemBonusCharacteristics();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $item = Item::factory()->create([
            'bonus' => null,
            'effect' => null,
        ]);

        $response = $this->actingAs($admin)
            ->from(route('entities.items.edit', $item))
            ->post(route('entities.items.update', $item), [
                '_method' => 'PATCH',
                'bonus_entries' => [
                    [
                        'type' => 'characteristic',
                        'characteristic_key' => 'strength_creature',
                        'value' => 2,
                    ],
                ],
            ]);

        $response->assertRedirect();
        $item->refresh();
        $this->assertSame('strength', $item->bonus_entries[0]['characteristic_key']);
        $this->assertSame('{"strength":2}', $item->bonus);
        $this->assertSame('{"strength":2}', $item->effect);
    }

    public function test_bonus_entries_reject_failure_hit_on_non_amulet(): void
    {
        $amulet = ItemType::factory()->create([
            'name' => 'Amulette validation',
            'dofusdb_type_id' => 1,
        ]);
        $ring = ItemType::factory()->create([
            'name' => 'Anneau validation',
            'dofusdb_type_id' => 9,
        ]);
        $this->seedItemBonusCharacteristics();

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $item = Item::factory()->create([
            'item_type_id' => $ring->id,
            'bonus' => null,
            'effect' => null,
        ]);

        $response = $this->actingAs($admin)
            ->from(route('entities.items.edit', $item))
            ->post(route('entities.items.update', $item), [
                '_method' => 'PATCH',
                'bonus_entries' => [
                    [
                        'type' => 'characteristic',
                        'characteristic_key' => 'failure_hit',
                        'value' => 1,
                    ],
                ],
            ]);

        $response->assertSessionHasErrors('bonus_entries');
        $item->refresh();
        $this->assertNull($item->bonus);

        $ok = $this->actingAs($admin)
            ->from(route('entities.items.edit', $item))
            ->post(route('entities.items.update', $item), [
                '_method' => 'PATCH',
                'item_type_id' => $amulet->id,
                'bonus_entries' => [
                    [
                        'type' => 'characteristic',
                        'characteristic_key' => 'failure_hit_object',
                        'value' => 1,
                    ],
                ],
            ]);

        $ok->assertRedirect();
        $item->refresh();
        $this->assertSame('{"failure_hit":1}', $item->bonus);
    }

    /**
     * Catalogue objet requis pour valider les clés de `bonus_entries`.
     */
    private function seedItemBonusCharacteristics(): void
    {
        $this->seed(CharacteristicSeeder::class);
        $this->seed(ObjectCharacteristicSeeder::class);
    }
}
