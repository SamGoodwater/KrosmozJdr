<?php

declare(strict_types=1);

namespace Tests\Feature\Entity;

use App\Models\Entity\Language;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Lecture publique d'une langue, écriture réservée aux admins.
 *
 * @example php artisan test --filter=LanguageControllerTest
 */
class LanguageControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_open_the_language_page(): void
    {
        $language = Language::factory()->create(['name' => 'Sylvestre']);

        $this->get(route('entities.languages.show', $language))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pages/entity/language/Show')
                ->where('language.data.name', 'Sylvestre'));
    }

    public function test_game_master_cannot_create_update_or_delete_a_language(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $language = Language::factory()->create();

        $this->actingAs($gm)
            ->postJson(route('entities.languages.store'), ['name' => 'Interdite'])
            ->assertForbidden();

        $this->actingAs($gm)
            ->patchJson(route('entities.languages.update', $language), ['name' => 'Interdite'])
            ->assertForbidden();

        $this->actingAs($gm)
            ->deleteJson(route('entities.languages.delete', $language))
            ->assertForbidden();

        $this->assertDatabaseHas('languages', ['id' => $language->id, 'deleted_at' => null]);
    }

    public function test_admin_can_create_show_update_and_trash_a_language(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $created = $this->actingAs($admin)
            ->postJson(route('entities.languages.store'), [
                'name' => 'Langue de vérif',
                'description' => 'Une fiche.',
            ])
            ->assertCreated()
            ->json('id');

        $language = Language::query()->findOrFail($created);
        $this->assertSame('#64748b', $language->color);

        $this->actingAs($admin)
            ->get(route('entities.languages.edit', $language))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Pages/entity/language/Edit'));

        $this->actingAs($admin)
            ->patchJson(route('entities.languages.update', $language), [
                'name' => 'Langue corrigée',
                'color' => '#112233',
            ])
            ->assertOk();

        $this->assertSame('Langue corrigée', $language->fresh()->name);

        $this->actingAs($admin)
            ->getJson("/api/entities/languages/{$language->id}/delete-impact")
            ->assertOk();

        $this->assertNull($language->fresh()->deleted_at);

        $this->actingAs($admin)
            ->deleteJson(route('entities.languages.delete', $language))
            ->assertOk();

        $this->assertSoftDeleted('languages', ['id' => $language->id]);
        $this->get(route('entities.languages.show', $language))->assertNotFound();
    }

    public function test_admin_cannot_reuse_a_language_name_even_in_trash(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $language = Language::factory()->create(['name' => 'Commun']);
        $language->delete();

        $this->actingAs($admin)
            ->postJson(route('entities.languages.store'), [
                'name' => 'commun',
                'color' => '#64748b',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }
}
