<?php

declare(strict_types=1);

namespace Tests\Feature\Entity;

use App\Models\Entity\Creature;
use App\Models\Entity\Npc;
use App\Models\Entity\Spell;
use App\Models\EntityUserShare;
use App\Models\User;
use App\Policies\Entity\BaseEntityPolicy;
use App\Support\Entity\LibraryEntityRegistry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Lecture, écriture et partage sont trois droits distincts sur une fiche du grimoire.
 *
 * @see BaseEntityPolicy
 */
class LibrarySharePermissionsTest extends TestCase
{
    use RefreshDatabase;

    private function gm(): User
    {
        return User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
    }

    private function privateSpell(User $owner): Spell
    {
        return Spell::factory()->create([
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
            'created_by' => $owner->id,
            'is_public' => false,
        ]);
    }

    /**
     * @param  array<string, bool>  $rights
     */
    private function share(User $actor, Model $sheet, User $target, array $rights = [], string $type = 'spells'): TestResponse
    {
        return $this->actingAs($actor)->postJson(
            route('api.entities.share', ['entityType' => $type, 'id' => $sheet->getKey()]),
            ['user_id' => $target->id, ...$rights],
        );
    }

    private function unshare(User $actor, Model $sheet, User $target): TestResponse
    {
        return $this->actingAs($actor)->deleteJson(route('api.entities.unshare', [
            'entityType' => 'spells',
            'id' => $sheet->getKey(),
            'userId' => $target->id,
        ]));
    }

    public function test_each_right_is_independent_on_every_library_type(): void
    {
        $owner = $this->gm();
        foreach (LibraryEntityRegistry::TYPES as $type => $class) {
            $attributes = ['is_public' => false];
            if (Schema::hasColumn((new $class)->getTable(), 'created_by')) {
                $attributes['created_by'] = $owner->id;
            } else {
                $attributes['creature_id'] = Creature::factory()->create(['created_by' => $owner->id])->id;
            }
            $sheet = $class::factory()->create($attributes);

            $cases = [
                [[], false, false],
                [['can_edit' => true], true, false],
                [['can_share' => true], false, true],
                [['can_edit' => true, 'can_share' => true], true, true],
            ];
            foreach ($cases as [$rights, $canEdit, $canShare]) {
                $target = $this->gm();
                $this->share($owner, $sheet, $target, $rights, $type)->assertOk();
                $gate = Gate::forUser($target);
                $this->assertTrue($gate->allows('view', $sheet), $type);
                $this->assertSame($canEdit, $gate->allows('update', $sheet), $type.' écriture');
                $this->assertFalse($gate->allows('delete', $sheet), $type.' suppression');
                $this->share($target, $sheet, $this->gm(), [], $type)->assertStatus($canShare ? 200 : 403);
            }
        }
    }

    public function test_sharer_without_edit_cannot_give_or_remove_edit(): void
    {
        $owner = $this->gm();
        $sharer = $this->gm();
        $editor = $this->gm();
        $other = $this->gm();
        $spell = $this->privateSpell($owner);
        $this->share($owner, $spell, $sharer, ['can_share' => true])->assertOk();
        $this->share($owner, $spell, $editor, ['can_edit' => true])->assertOk();

        $this->share($sharer, $spell, $other, ['can_edit' => true])->assertForbidden();
        $this->share($sharer, $spell, $editor, ['can_edit' => false])->assertForbidden();
        $this->unshare($sharer, $spell, $editor)->assertForbidden();

        $this->share($sharer, $spell, $other, ['can_share' => true])
            ->assertOk()
            ->assertJsonPath('can_share', true)
            ->assertJsonPath('can_grant_edit', false);
        $this->share($sharer, $spell, $editor, ['can_edit' => true, 'can_share' => true])->assertOk();
        $this->unshare($sharer, $spell, $other)->assertOk();
    }

    public function test_nobody_can_raise_their_own_rights_or_downgrade_the_owner(): void
    {
        $owner = $this->gm();
        $sharer = $this->gm();
        $spell = $this->privateSpell($owner);
        $this->share($owner, $spell, $sharer, ['can_share' => true])->assertOk();

        $this->share($sharer, $spell, $sharer, ['can_edit' => true])->assertStatus(422);
        $this->share($sharer, $spell, $owner)->assertStatus(422);
        $this->assertFalse(Gate::forUser($sharer)->allows('update', $spell));
    }

    public function test_a_person_can_leave_a_shared_sheet(): void
    {
        $owner = $this->gm();
        $reader = $this->gm();
        $spell = $this->privateSpell($owner);
        $this->share($owner, $spell, $reader)->assertOk();

        $this->unshare($reader, $spell, $reader)->assertOk()->assertJson(['left' => true]);
        $this->assertFalse(Gate::forUser($reader)->allows('view', $spell));
        $this->unshare($reader, $spell, $reader)->assertNotFound();
    }

    public function test_migration_keeps_existing_rights(): void
    {
        $owner = $this->gm();
        $reader = $this->gm();
        $editor = $this->gm();
        $npc = Npc::factory()->create(['is_public' => false]);
        $migration = require database_path('migrations/2026_12_30_210000_split_library_share_permissions.php');

        $migration->down();
        foreach ([[$reader, 'read'], [$editor, 'edit']] as [$user, $permission]) {
            DB::table('entity_user_shares')->insert([
                'shareable_type' => Npc::class,
                'shareable_id' => $npc->id,
                'user_id' => $user->id,
                'permission' => $permission,
                'granted_by' => $owner->id,
            ]);
        }
        $migration->up();

        $read = EntityUserShare::query()->where('user_id', $reader->id)->firstOrFail();
        $edit = EntityUserShare::query()->where('user_id', $editor->id)->firstOrFail();
        $this->assertSame([false, false], [$read->can_edit, $read->can_share]);
        $this->assertSame([true, true], [$edit->can_edit, $edit->can_share]);
    }
}
