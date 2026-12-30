<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Entity\Creature;
use App\Models\Entity\Npc;
use App\Models\Entity\Spell;
use App\Models\EntityUserShare;
use App\Models\User;
use App\Services\Privacy\UserErasureService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * Fiches privées sans propriétaire : liste, corbeille et attribution réservées aux admins.
 */
class OrphanPrivateSheetControllerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()]);

        return $admin;
    }

    /**
     * @return array{owner: User, npc: Npc, spell: Spell, public: Spell, kept: Spell}
     */
    private function erasedAccount(): array
    {
        $owner = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $other = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $creature = Creature::factory()->create(['name' => 'PNJ orphelin', 'created_by' => $owner->id]);
        $sheets = [
            'owner' => $owner,
            'npc' => Npc::factory()->create(['creature_id' => $creature->id, 'is_public' => false]),
            'spell' => Spell::factory()->create(['name' => 'Sort orphelin', 'created_by' => $owner->id, 'is_public' => false]),
            'public' => Spell::factory()->create(['created_by' => $owner->id, 'is_public' => true]),
            'kept' => Spell::factory()->create(['created_by' => $other->id, 'is_public' => false]),
        ];
        app(UserErasureService::class)->execute($owner);

        return $sheets;
    }

    public function test_erasing_an_account_keeps_its_creatures_and_lists_private_sheets(): void
    {
        $sheets = $this->erasedAccount();
        $this->assertNull($sheets['npc']->creature->fresh()->created_by);

        $this->admin();
        $this->get(route('admin.orphan-sheets.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/orphan-sheets/Index')
                ->has('sheets', 2)
                ->where('sheets.0.name', 'PNJ orphelin')
                ->where('sheets.0.entity_type', 'npcs')
                ->where('sheets.1.name', 'Sort orphelin'));
    }

    public function test_sheet_of_a_deleted_account_counts_as_orphan(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        Spell::factory()->create(['created_by' => $owner->id, 'is_public' => false]);
        $owner->delete();

        $this->admin();
        $this->get(route('admin.orphan-sheets.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('sheets', 1));
    }

    public function test_trash_ignores_sheets_that_have_an_owner(): void
    {
        $sheets = $this->erasedAccount();
        $this->admin();

        $this->delete(route('admin.orphan-sheets.destroy'), ['items' => [
            ['entity_type' => 'npcs', 'id' => $sheets['npc']->id],
            ['entity_type' => 'spells', 'id' => $sheets['spell']->id],
            ['entity_type' => 'spells', 'id' => $sheets['kept']->id],
            ['entity_type' => 'spells', 'id' => $sheets['public']->id],
        ]])->assertRedirect();

        $this->assertSoftDeleted($sheets['npc']);
        $this->assertSoftDeleted($sheets['spell']);
        $this->assertNotSoftDeleted($sheets['kept']);
        $this->assertNotSoftDeleted($sheets['public']);
    }

    public function test_admin_can_give_a_sheet_to_someone(): void
    {
        $sheets = $this->erasedAccount();
        $target = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        EntityUserShare::query()->create([
            'shareable_type' => Npc::class,
            'shareable_id' => $sheets['npc']->id,
            'user_id' => $target->id,
        ]);
        $this->admin();

        $payload = ['entity_type' => 'npcs', 'id' => $sheets['npc']->id, 'user_id' => $target->id];
        $this->patch(route('admin.orphan-sheets.assign'), $payload)->assertRedirect();

        $this->assertSame($target->id, (int) $sheets['npc']->creature->fresh()->created_by);
        $this->assertDatabaseCount('entity_user_shares', 0);
        $this->patch(route('admin.orphan-sheets.assign'), $payload)->assertNotFound();
    }

    public function test_page_is_admin_only(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $this->actingAs($gm)->withSession(['auth.password_confirmed_at' => time()]);

        $this->get(route('admin.orphan-sheets.index'))->assertForbidden();
        $this->delete(route('admin.orphan-sheets.destroy'), ['items' => [['entity_type' => 'spells', 'id' => 1]]])
            ->assertForbidden();
    }
}
