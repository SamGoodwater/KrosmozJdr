<?php

declare(strict_types=1);

namespace Tests\Feature\Entity;

use App\Models\Entity\CreatureTrait;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Fiche full et corbeille d’un trait de créature.
 *
 * @example php artisan test --filter=CreatureTraitControllerTest
 */
class CreatureTraitControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_created_trait_is_visible_on_its_show_page(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $trait = CreatureTrait::factory()->create([
            'name' => 'Trait de test',
            'description' => 'Une fiche créée à la main.',
            'state' => CreatureTrait::STATE_DRAFT,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('entities.creature-traits.show', $trait))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pages/entity/creature-trait/Show')
                ->where('creatureTrait.data.name', 'Trait de test'));
    }

    public function test_delete_impact_keeps_the_trait_then_soft_delete_removes_it_from_show(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $trait = CreatureTrait::factory()->create([
            'name' => 'Trait à mettre en corbeille',
            'state' => CreatureTrait::STATE_DRAFT,
            'created_by' => $admin->id,
        ]);

        $impact = $this->actingAs($admin)
            ->getJson("/api/entities/creature-traits/{$trait->id}/delete-impact")
            ->assertOk()
            ->assertJsonPath('media_count', 0);

        $this->assertEqualsCanonicalizing(
            ['creatures', 'breeds', 'specializations'],
            $impact->json('relations'),
        );

        $this->assertDatabaseHas('creature_traits', [
            'id' => $trait->id,
            'name' => 'Trait à mettre en corbeille',
            'deleted_at' => null,
        ]);

        $this->actingAs($admin)
            ->deleteJson("/api/entities/creature-traits/{$trait->id}")
            ->assertOk();

        $this->assertSoftDeleted('creature_traits', ['id' => $trait->id]);

        $this->actingAs($admin)
            ->get(route('entities.creature-traits.show', $trait))
            ->assertNotFound();
    }

    public function test_inertia_delete_from_the_sheet_redirects_to_the_index(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $trait = CreatureTrait::factory()->create([
            'name' => 'Trait page',
            'state' => CreatureTrait::STATE_DRAFT,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->from(route('entities.creature-traits.show', $trait))
            ->withHeader('X-Inertia', 'true')
            ->delete(route('entities.creature-traits.delete', $trait))
            ->assertRedirect(route('entities.creature-traits.index'));

        $this->assertSoftDeleted('creature_traits', ['id' => $trait->id]);
    }
}
