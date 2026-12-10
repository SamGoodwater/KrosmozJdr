<?php

declare(strict_types=1);

namespace Tests\Feature\Entity;

use App\Models\Entity\Monster;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Régression : boss_pa NOT NULL + upload d’image créature depuis la fiche monstre.
 */
class MonsterBossPaAndImageUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_update_coerces_null_boss_pa_to_empty_string(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create([
            'is_boss' => false,
            'boss_pa' => '',
        ]);

        $this->actingAs($admin)
            ->patch(route('entities.monsters.update', $monster), [
                'is_boss' => false,
                'boss_pa' => null,
            ])
            ->assertRedirect();

        $this->assertSame('', $monster->fresh()->boss_pa);
    }

    public function test_stay_update_returns_json_without_leaving_the_editor(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create([
            'is_boss' => true,
            'boss_pa' => '',
        ]);

        $this->actingAs($admin)
            ->patchJson(route('entities.monsters.update', $monster), [
                'is_boss' => true,
                'boss_pa' => '12',
                'redirect_after_update' => 'stay',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertSame('12', $monster->fresh()->boss_pa);
    }

    public function test_page_update_returns_to_the_edit_page(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create([
            'is_boss' => false,
            'boss_pa' => '',
        ]);

        $this->actingAs($admin)
            ->from(route('entities.monsters.index'))
            ->patch(route('entities.monsters.update', $monster), [
                'is_boss' => false,
                'boss_pa' => '4',
            ])
            ->assertRedirect(route('entities.monsters.edit', $monster));
    }

    public function test_update_stores_boss_pa_when_boss(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create([
            'is_boss' => false,
            'boss_pa' => '',
        ]);

        $this->actingAs($admin)
            ->patch(route('entities.monsters.update', $monster), [
                'is_boss' => true,
                'boss_pa' => 4,
            ])
            ->assertRedirect();

        $fresh = $monster->fresh();
        $this->assertTrue((bool) $fresh->is_boss);
        $this->assertSame('4', $fresh->boss_pa);
    }

    public function test_update_with_null_level_preserves_existing_level(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create();
        $creature = $monster->creature;
        $this->assertNotNull($creature);
        $creature->update(['level' => '12']);

        $this->actingAs($admin)
            ->patch(route('entities.monsters.update', $monster), [
                'size' => 3,
                'level' => null,
            ])
            ->assertRedirect();

        $fresh = $monster->fresh();
        $this->assertSame(3, (int) $fresh->size);
        $this->assertSame('12', $fresh->creature?->fresh()->level);
    }

    public function test_update_with_empty_string_level_preserves_existing_level(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create();
        $creature = $monster->creature;
        $this->assertNotNull($creature);
        $creature->update(['level' => '8']);

        $this->actingAs($admin)
            ->patch(route('entities.monsters.update', $monster), [
                'level' => '',
            ])
            ->assertRedirect();

        $this->assertSame('8', $monster->fresh()->creature?->fresh()->level);
    }

    public function test_admin_can_upload_monster_creature_image(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create();
        $creature = $monster->creature;
        $this->assertNotNull($creature);

        $response = $this->actingAs($admin)
            ->postJson(route('api.entities.upload-image', [
                'entityType' => 'monsters',
                'id' => $monster->id,
            ]), [
                'file' => UploadedFile::fake()->image('boss.png', 64, 64),
            ]);

        $response->assertOk()
            ->assertJson(['success' => true]);
        $this->assertNotEmpty($response->json('url'));

        $creature->refresh();
        $this->assertNotEmpty($creature->image);
        $this->assertCount(1, $creature->getMedia('images'));
    }
}
