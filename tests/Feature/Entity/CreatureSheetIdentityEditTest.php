<?php

declare(strict_types=1);

namespace Tests\Feature\Entity;

use App\Models\Entity\Monster;
use App\Models\Entity\Npc;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Mode Modifier de la fiche Full : identité, droits, propriétaire, lieu monstre.
 */
class CreatureSheetIdentityEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_load_edit_options(): void
    {
        $this->getJson(route('api.entities.creature-sheet-edit-options', ['kind' => 'npc']))
            ->assertUnauthorized();
    }

    public function test_gm_loads_npc_options_without_owners(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);

        $this->actingAs($gm)
            ->getJson(route('api.entities.creature-sheet-edit-options', ['kind' => 'npc']))
            ->assertOk()
            ->assertJsonPath('owners', [])
            ->assertJsonStructure(['breeds', 'specializations', 'owners']);
    }

    public function test_admin_loads_owners(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->getJson(route('api.entities.creature-sheet-edit-options', ['kind' => 'npc']))
            ->assertOk()
            ->assertJsonFragment(['id' => $admin->id, 'name' => $admin->name]);
    }

    public function test_unknown_kind_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->getJson(route('api.entities.creature-sheet-edit-options', ['kind' => 'spell']))
            ->assertStatus(422);
    }

    public function test_npc_identity_patch_stays_json_and_updates_fields(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $owner = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $npc = Npc::factory()->create([
            'state' => Npc::STATE_DRAFT,
            'age' => '20 ans',
            'size' => 'Moyen',
        ]);
        $npc->creature?->forceFill(['created_by' => $admin->id, 'level' => '2'])->save();

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.update', $npc), [
                'name' => 'Ganymède modifié',
                'description' => '<p>Portrait</p>',
                'level' => '4',
                'location' => 'Incarnam',
                'life_dice' => '1d8',
                'size' => '1m70',
                'weight' => '60 kg',
                'age' => '21 ans',
                'npc_role' => '<p>Guide</p>',
                'story' => '<p>Histoire</p>',
                'temperament' => '<p>Calme</p>',
                'read_level' => 1,
                'write_level' => 3,
                'created_by' => $owner->id,
                'redirect_after_update' => 'stay',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $npc->refresh();
        $npc->load('creature');
        $this->assertSame('Ganymède modifié', $npc->creature?->name);
        $this->assertSame('4', (string) $npc->creature?->level);
        $this->assertSame('Incarnam', $npc->creature?->location);
        $this->assertSame('1d8', $npc->creature?->life_dice);
        $this->assertSame('21 ans', $npc->age);
        $this->assertSame('<p>Histoire</p>', $npc->story);
        $this->assertSame(1, (int) $npc->read_level);
        $this->assertSame($owner->id, (int) $npc->creature?->created_by);
    }

    public function test_gm_cannot_change_npc_owner_or_rights(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $npc = Npc::factory()->create([
            'state' => Npc::STATE_DRAFT,
            'read_level' => 0,
            'write_level' => 3,
        ]);
        $npc->creature?->forceFill(['created_by' => $admin->id])->save();

        $this->actingAs($gm)
            ->patchJson(route('entities.npcs.update', $npc), [
                'age' => '30 ans',
                'read_level' => 4,
                'write_level' => 4,
                'created_by' => $gm->id,
                'redirect_after_update' => 'stay',
            ])
            ->assertOk();

        $npc->refresh();
        $npc->load('creature');
        $this->assertSame('30 ans', $npc->age);
        $this->assertSame(0, (int) $npc->read_level);
        $this->assertSame(3, (int) $npc->write_level);
        $this->assertSame($admin->id, (int) $npc->creature?->created_by);
    }

    public function test_monster_identity_patch_updates_location_hostility_and_owner(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $owner = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $monster = Monster::factory()->create(['state' => 'draft', 'size' => 2]);
        $monster->creature?->forceFill([
            'created_by' => $admin->id,
            'location' => 'Astrub',
            'hostility' => 3,
            'level' => '1',
        ])->save();

        $this->actingAs($admin)
            ->patchJson(route('entities.monsters.update', $monster), [
                'name' => 'Bouftou modifié',
                'description' => 'Laine',
                'level' => '3',
                'location' => 'Incarnam',
                'hostility' => 1,
                'life_dice' => '1d10',
                'size' => 3,
                'is_boss' => false,
                'life_formula' => '10+1d10',
                'created_by' => $owner->id,
                'redirect_after_update' => 'stay',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $monster->refresh();
        $monster->load('creature');
        $this->assertSame('Bouftou modifié', $monster->creature?->name);
        $this->assertSame('Incarnam', $monster->creature?->location);
        $this->assertSame(1, (int) $monster->creature?->hostility);
        $this->assertSame('1d10', $monster->creature?->life_dice);
        $this->assertSame(3, (int) $monster->size);
        $this->assertSame($owner->id, (int) $monster->creature?->created_by);
    }
}
