<?php

declare(strict_types=1);

namespace Tests\Feature\Entity;

use App\Models\Entity\Campaign;
use App\Models\Entity\Capability;
use App\Models\Entity\Condition;
use App\Models\Entity\Consumable;
use App\Models\Entity\Creature;
use App\Models\Entity\Item;
use App\Models\Entity\Monster;
use App\Models\Entity\Npc;
use App\Models\Entity\Panoply;
use App\Models\Entity\Scenario;
use App\Models\Entity\Spell;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Isolation Public / grimoire, partages, nested, campagne, copie et publication.
 */
class UserLibraryVisibilityTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function playable(array $overrides = []): array
    {
        return array_merge([
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
        ], $overrides);
    }

    /**
     * Les lignes polymorphes existantes (degrés, médias) stockent le FQCN : un alias les rendrait invisibles.
     */
    public function test_polymorphic_types_keep_their_class_name(): void
    {
        foreach ([Npc::class, Monster::class, Panoply::class, Capability::class, Condition::class] as $class) {
            $this->assertSame($class, (new $class)->getMorphClass());
        }
    }

    public function test_public_catalog_hides_private_sheets_even_for_author_and_admin(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $public = Spell::factory()->create($this->playable(['name' => 'Sort public catalogue', 'created_by' => $gm->id]));
        $private = Spell::factory()->create($this->playable([
            'name' => 'Sort privé catalogue',
            'created_by' => $gm->id,
            'is_public' => false,
        ]));

        foreach ([$gm, $admin] as $viewer) {
            $ids = collect($this->actingAs($viewer)
                ->getJson('/api/tables/spells?format=entities&limit=50')
                ->assertOk()
                ->json('entities'))
                ->pluck('id')
                ->all();

            $this->assertContains($public->id, $ids);
            $this->assertNotContains($private->id, $ids);
        }

        $libraryIds = collect($this->actingAs($gm)
            ->getJson('/api/tables/spells?format=entities&limit=50&library_scope=library')
            ->assertOk()
            ->json('entities'))
            ->pluck('id')
            ->all();

        $this->assertContains($private->id, $libraryIds);
        $this->assertNotContains($public->id, $libraryIds);
    }

    public function test_share_read_cannot_edit_and_share_edit_cannot_delete(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $reader = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $editor = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $spell = Spell::factory()->create($this->playable([
            'name' => 'Sort partagé',
            'created_by' => $gm->id,
            'is_public' => false,
        ]));

        $this->actingAs($gm)->postJson(route('api.entities.share', ['entityType' => 'spells', 'id' => $spell->id]), [
            'user_id' => $reader->id,
        ])->assertOk();

        $this->actingAs($gm)->postJson(route('api.entities.share', ['entityType' => 'spells', 'id' => $spell->id]), [
            'user_id' => $editor->id,
            'can_edit' => true,
        ])->assertOk();

        $this->actingAs($reader)->get(route('entities.spells.show', $spell))->assertOk();
        $this->actingAs($reader)->patch(route('entities.spells.update', $spell), [
            'name' => 'Lecture interdite',
        ])->assertForbidden();

        $this->actingAs($editor)->patch(route('entities.spells.update', $spell), [
            'name' => 'Sort partagé édité',
        ])->assertRedirect();
        $this->assertSame('Sort partagé édité', $spell->fresh()->name);

        $this->actingAs($editor)->deleteJson("/api/entities/spells/{$spell->id}")->assertForbidden();
        $this->actingAs($gm)->deleteJson("/api/entities/spells/{$spell->id}")->assertOk();
    }

    public function test_nested_private_spell_is_readable_with_parent_but_absent_from_recipient_library(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $creature = Creature::factory()->create(['created_by' => $gm->id, 'name' => 'PNJ nested']);
        $npc = Npc::factory()->create($this->playable([
            'creature_id' => $creature->id,
            'is_public' => false,
        ]));
        $spell = Spell::factory()->create($this->playable([
            'name' => 'Sort nested privé',
            'created_by' => $gm->id,
            'is_public' => false,
        ]));
        $npc->spells()->attach($spell->id, ['character_level' => 1, 'slot_index' => 1]);

        $this->actingAs($player)->get(route('entities.spells.show', $spell))->assertForbidden();

        $this->actingAs($gm)->postJson(route('api.entities.share', ['entityType' => 'npcs', 'id' => $npc->id]), [
            'user_id' => $player->id,
        ])->assertOk();

        $this->actingAs($player)->get(route('entities.npcs.show', $npc))->assertOk();
        $this->actingAs($player)->get(route('entities.spells.show', $spell))->assertOk();

        $libraryIds = collect($this->actingAs($player)
            ->getJson('/api/tables/spells?format=entities&limit=50&library_scope=library')
            ->assertOk()
            ->json('entities'))
            ->pluck('id')
            ->all();
        $this->assertNotContains($spell->id, $libraryIds);
    }

    public function test_campaign_member_can_read_linked_private_sheet_but_cannot_edit(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $member = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $creature = Creature::factory()->create(['created_by' => $gm->id, 'name' => 'PNJ campagne']);
        $npc = Npc::factory()->create($this->playable([
            'creature_id' => $creature->id,
            'is_public' => false,
        ]));
        $campaign = Campaign::factory()->create([
            'created_by' => $gm->id,
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
        ]);
        $campaign->users()->attach($member->id);
        $npc->campaigns()->attach($campaign->id);

        $this->actingAs($member)->get(route('entities.npcs.show', $npc))->assertOk();
        $this->actingAs($member)->patch(route('entities.npcs.update', $npc), [
            'name' => 'Tentative membre',
        ])->assertForbidden();

        $libraryIds = collect($this->actingAs($member)
            ->getJson('/api/tables/npcs?format=entities&limit=50&library_scope=library')
            ->assertOk()
            ->json('entities'))
            ->pluck('id')
            ->all();
        $this->assertContains($npc->id, $libraryIds);
    }

    public function test_copy_private_and_public_sheets_into_library(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $otherGm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $public = Spell::factory()->create($this->playable([
            'name' => 'Sort public à copier',
            'created_by' => $gm->id,
        ]));
        $ownPrivate = Spell::factory()->create($this->playable([
            'name' => 'Sort privé MJ à copier',
            'created_by' => $gm->id,
            'is_public' => false,
        ]));
        $hiddenPrivate = Spell::factory()->create($this->playable([
            'name' => 'Sort privé inaccessible',
            'created_by' => $otherGm->id,
            'is_public' => false,
        ]));

        $publicCopyId = $this->actingAs($gm)
            ->postJson(route('api.entities.copy-to-library', ['entityType' => 'spells', 'id' => $public->id]))
            ->assertOk()
            ->json('id');
        $this->assertSame('Sort public à copier (copie)', Spell::query()->findOrFail($publicCopyId)->name);

        $privateCopyId = $this->actingAs($gm)
            ->postJson(route('api.entities.copy-to-library', ['entityType' => 'spells', 'id' => $ownPrivate->id]))
            ->assertOk()
            ->json('id');
        $privateCopy = Spell::query()->findOrFail($privateCopyId);
        $this->assertFalse((bool) $privateCopy->is_public);
        $this->assertSame('Sort privé MJ à copier (copie)', $privateCopy->name);
        $this->assertSame($gm->id, (int) $privateCopy->created_by);

        $this->actingAs($gm)
            ->postJson(route('api.entities.copy-to-library', ['entityType' => 'spells', 'id' => $hiddenPrivate->id]))
            ->assertForbidden();

        $this->actingAs($player)
            ->postJson(route('api.entities.copy-to-library', ['entityType' => 'spells', 'id' => $public->id]))
            ->assertForbidden();
    }

    public function test_copy_public_sheet_into_library_and_admin_can_publish(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $spell = Spell::factory()->create($this->playable([
            'name' => 'Sort à copier',
            'created_by' => $admin->id,
        ]));

        $copyId = $this->actingAs($gm)
            ->postJson(route('api.entities.copy-to-library', ['entityType' => 'spells', 'id' => $spell->id]))
            ->assertOk()
            ->json('id');

        $copy = Spell::query()->findOrFail($copyId);
        $this->assertFalse((bool) $copy->is_public);
        $this->assertSame('Sort à copier (copie)', $copy->name);
        $this->assertSame($gm->id, (int) $copy->created_by);

        $this->actingAs($gm)
            ->postJson(route('api.entities.publish-library', ['entityType' => 'spells', 'id' => $copy->id]))
            ->assertForbidden();

        $this->actingAs($admin)
            ->postJson(route('api.entities.publish-library', ['entityType' => 'spells', 'id' => $copy->id]))
            ->assertOk();
        $this->assertTrue((bool) $copy->fresh()->is_public);
    }

    public function test_public_parent_cannot_link_private_spell(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $creature = Creature::factory()->create(['name' => 'PNJ public lien']);
        $npc = Npc::factory()->create($this->playable([
            'creature_id' => $creature->id,
            'is_public' => true,
        ]));
        $private = Spell::factory()->create($this->playable([
            'name' => 'Sort privé interdit',
            'created_by' => $admin->id,
            'is_public' => false,
        ]));

        $this->actingAs($admin)
            ->from(route('entities.npcs.edit', $npc))
            ->patch(route('entities.npcs.updateSpells', $npc), [
                'spells' => [$private->id],
            ])
            ->assertSessionHasErrors();
    }

    public function test_game_master_creates_private_library_types_and_player_cannot_create(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $payloads = [
            'entities.spells.store' => ['name' => 'Sort MJ privé'],
            'entities.items.store' => ['name' => 'Objet MJ privé'],
            'entities.consumables.store' => ['name' => 'Conso MJ privée'],
            'entities.panoplies.store' => ['name' => 'Panoplie MJ privée'],
            'entities.capabilities.store' => ['name' => 'Capacité MJ privée'],
            'entities.conditions.store' => ['name' => 'État MJ privé'],
            'entities.npcs.store' => ['name' => 'PNJ MJ privé'],
            'entities.monsters.store' => ['name' => 'Monstre MJ privé'],
        ];

        foreach ($payloads as $routeName => $payload) {
            $this->actingAs($player)->postJson(route($routeName), $payload)->assertForbidden();

            $created = $this->actingAs($gm)->postJson(route($routeName), $payload)->assertCreated();
            $this->assertFalse((bool) $created->json('is_public'));
        }

        $publicSpell = $this->actingAs($admin)->postJson(route('entities.spells.store'), [
            'name' => 'Sort admin public',
            'is_public' => true,
        ])->assertCreated();
        $this->assertTrue((bool) $publicSpell->json('is_public'));

        $privateSpell = $this->actingAs($admin)->postJson(route('entities.spells.store'), [
            'name' => 'Sort admin grimoire',
            'is_public' => false,
        ])->assertCreated();
        $this->assertFalse((bool) $privateSpell->json('is_public'));
    }

    public function test_user_library_page_requires_auth(): void
    {
        $this->get(route('user-library.index'))->assertRedirect();

        $user = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $this->actingAs($user)->get(route('user-library.index'))->assertOk();
    }

    public function test_admin_can_toggle_library_visibility_from_metadata_api(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $spell = Spell::factory()->create($this->playable([
            'name' => 'Sort visibilité metadata',
            'created_by' => $admin->id,
            'is_public' => true,
        ]));

        $this->actingAs($gm)
            ->patchJson(route('api.entities.library-visibility', ['entityType' => 'spells', 'id' => $spell->id]), [
                'is_public' => false,
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->patchJson(route('api.entities.library-visibility', ['entityType' => 'spells', 'id' => $spell->id]), [
                'is_public' => false,
            ])
            ->assertOk()
            ->assertJson(['is_public' => false]);
        $this->assertFalse((bool) $spell->fresh()->is_public);

        $this->actingAs($admin)
            ->postJson(route('api.entities.share', ['entityType' => 'spells', 'id' => $spell->id]), [
                'user_id' => $gm->id,
                'can_edit' => true,
            ])
            ->assertOk();

        $this->actingAs($admin)
            ->patchJson(route('api.entities.library-visibility', ['entityType' => 'spells', 'id' => $spell->id]), [
                'is_public' => true,
            ])
            ->assertOk()
            ->assertJson(['is_public' => true]);
        $this->assertTrue((bool) $spell->fresh()->is_public);
    }

    public function test_cannot_move_public_spell_linked_to_public_npc_into_library(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $creature = Creature::factory()->create(['name' => 'PNJ public visibilité']);
        $npc = Npc::factory()->create($this->playable([
            'creature_id' => $creature->id,
            'is_public' => true,
        ]));
        $spell = Spell::factory()->create($this->playable([
            'name' => 'Sort lié public',
            'created_by' => $admin->id,
            'is_public' => true,
        ]));
        $npc->spells()->attach($spell->id, ['character_level' => 1, 'slot_index' => 0]);

        $this->actingAs($admin)
            ->patchJson(route('api.entities.library-visibility', ['entityType' => 'spells', 'id' => $spell->id]), [
                'is_public' => false,
            ])
            ->assertStatus(422);
        $this->assertTrue((bool) $spell->fresh()->is_public);
    }

    public function test_can_edit_cannot_attach_private_npc_to_own_campaign(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $editor = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $creature = Creature::factory()->create(['created_by' => $owner->id, 'name' => 'PNJ partage écriture']);
        $npc = Npc::factory()->create($this->playable([
            'creature_id' => $creature->id,
            'is_public' => false,
        ]));
        $editorCampaign = Campaign::factory()->create([
            'created_by' => $editor->id,
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
        ]);

        $this->actingAs($owner)
            ->postJson(route('api.entities.share', ['entityType' => 'npcs', 'id' => $npc->id]), [
                'user_id' => $editor->id,
                'can_edit' => true,
            ])
            ->assertOk();

        $this->actingAs($editor)
            ->from(route('entities.npcs.edit', $npc))
            ->patch(route('entities.npcs.updateCampaigns', $npc), [
                'campaigns' => [$editorCampaign->id],
            ])
            ->assertForbidden();

        $this->assertFalse($npc->campaigns()->whereKey($editorCampaign->id)->exists());

        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $editorCampaign->users()->attach($player->id);
        $this->actingAs($player)->get(route('entities.npcs.show', $npc))->assertForbidden();
        $this->actingAs($editor)->get(route('entities.npcs.show', $npc))->assertOk();
    }

    public function test_owner_cannot_attach_private_npc_to_unreadable_campaign(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $stranger = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $creature = Creature::factory()->create(['created_by' => $owner->id, 'name' => 'PNJ campagne cachée']);
        $npc = Npc::factory()->create($this->playable([
            'creature_id' => $creature->id,
            'is_public' => false,
        ]));
        $hiddenCampaign = Campaign::factory()->create([
            'created_by' => $stranger->id,
            'state' => 'draft',
            'read_level' => User::ROLE_ADMIN,
            'write_level' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($owner)->get(route('entities.campaigns.show', $hiddenCampaign))->assertForbidden();

        $this->actingAs($owner)
            ->from(route('entities.npcs.edit', $npc))
            ->patch(route('entities.npcs.updateCampaigns', $npc), [
                'campaigns' => [$hiddenCampaign->id],
            ])
            ->assertForbidden();

        $this->assertFalse($npc->campaigns()->whereKey($hiddenCampaign->id)->exists());
        $this->actingAs($stranger)->get(route('entities.npcs.show', $npc))->assertForbidden();
    }

    public function test_owner_can_attach_private_npc_to_own_campaign_and_scenario(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $creature = Creature::factory()->create(['created_by' => $gm->id, 'name' => 'PNJ table légitime']);
        $npc = Npc::factory()->create($this->playable([
            'creature_id' => $creature->id,
            'is_public' => false,
        ]));
        $campaign = Campaign::factory()->create([
            'created_by' => $gm->id,
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
        ]);
        $scenario = Scenario::factory()->create([
            'created_by' => $gm->id,
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
        ]);

        $this->actingAs($gm)
            ->from(route('entities.npcs.edit', $npc))
            ->patch(route('entities.npcs.updateCampaigns', $npc), [
                'campaigns' => [$campaign->id],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->actingAs($gm)
            ->from(route('entities.npcs.edit', $npc))
            ->patch(route('entities.npcs.updateScenarios', $npc), [
                'scenarios' => [$scenario->id],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertTrue($npc->campaigns()->whereKey($campaign->id)->exists());
        $this->assertTrue($npc->scenarios()->whereKey($scenario->id)->exists());
    }

    public function test_can_edit_cannot_attach_private_monster_to_own_campaign(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $editor = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $creature = Creature::factory()->create(['created_by' => $owner->id, 'name' => 'Monstre partage écriture']);
        $monster = Monster::factory()->create($this->playable([
            'creature_id' => $creature->id,
            'is_public' => false,
        ]));
        $editorCampaign = Campaign::factory()->create([
            'created_by' => $editor->id,
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
        ]);

        $this->actingAs($owner)
            ->postJson(route('api.entities.share', ['entityType' => 'monsters', 'id' => $monster->id]), [
                'user_id' => $editor->id,
                'can_edit' => true,
            ])
            ->assertOk();

        $this->actingAs($editor)
            ->from(route('entities.monsters.edit', $monster))
            ->patch(route('entities.monsters.updateCampaigns', $monster), [
                'campaigns' => [$editorCampaign->id],
            ])
            ->assertForbidden();

        $this->assertFalse($monster->campaigns()->whereKey($editorCampaign->id)->exists());

        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $editorCampaign->users()->attach($player->id);
        $this->actingAs($player)->get(route('entities.monsters.show', $monster))->assertForbidden();
    }

    public function test_can_edit_and_can_share_can_attach_private_npc_to_own_campaign(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $collaborator = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $creature = Creature::factory()->create(['created_by' => $owner->id, 'name' => 'PNJ partage complet']);
        $npc = Npc::factory()->create($this->playable([
            'creature_id' => $creature->id,
            'is_public' => false,
        ]));
        $campaign = Campaign::factory()->create([
            'created_by' => $collaborator->id,
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
        ]);

        $this->actingAs($owner)
            ->postJson(route('api.entities.share', ['entityType' => 'npcs', 'id' => $npc->id]), [
                'user_id' => $collaborator->id,
                'can_edit' => true,
                'can_share' => true,
            ])
            ->assertOk();

        $this->actingAs($collaborator)
            ->from(route('entities.npcs.edit', $npc))
            ->patch(route('entities.npcs.updateCampaigns', $npc), [
                'campaigns' => [$campaign->id],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertTrue($npc->campaigns()->whereKey($campaign->id)->exists());
        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $campaign->users()->attach($player->id);
        $this->actingAs($player)->get(route('entities.npcs.show', $npc))->assertOk();
    }

    public function test_existing_factory_rows_remain_public(): void
    {
        $this->assertTrue((bool) Spell::factory()->create()->is_public);
        $this->assertTrue((bool) Item::factory()->create()->is_public);
        $this->assertTrue((bool) Consumable::factory()->create()->is_public);
        $this->assertTrue((bool) Panoply::factory()->create()->is_public);
        $this->assertTrue((bool) Capability::factory()->create()->is_public);
        $this->assertTrue((bool) Condition::factory()->create()->is_public);
        $this->assertTrue((bool) Npc::factory()->create()->is_public);
        $this->assertTrue((bool) Monster::factory()->create()->is_public);
    }
}
