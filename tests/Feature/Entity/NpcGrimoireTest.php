<?php

declare(strict_types=1);

namespace Tests\Feature\Entity;

use App\Models\Entity\Aptitude;
use App\Models\Entity\Breed;
use App\Models\Entity\Capability;
use App\Models\Entity\Item;
use App\Models\Entity\Npc;
use App\Models\Entity\Specialization;
use App\Models\Entity\Spell;
use App\Models\User;
use App\Support\Npc\Career\NpcCareer;
use App\Support\Npc\Career\NpcCareerApplier;
use App\Support\Spell\SpellImageFallback;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Grille Full du grimoire PNJ : lecture, variante, ajouts, visibilité.
 */
class NpcGrimoireTest extends TestCase
{
    use RefreshDatabase;

    public function test_show_exposes_class_spells_then_extras(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        [$npc, $classSpell, $extraSpell, $extraCap] = $this->npcWithGrimoire();

        $this->actingAs($admin)
            ->get(route('entities.npcs.show', $npc))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pages/entity/npc/Show')
                ->where('npc.data.grimoire.class_spells.0.spell_id', $classSpell->id)
                ->where('npc.data.grimoire.class_spells.0.origin_label', 'Classe')
                ->where('npc.data.grimoire.extra_spells.0.spell_id', $extraSpell->id)
                ->where('npc.data.grimoire.extra_spells.0.origin_label', 'Manuel')
                ->where('npc.data.grimoire.extra_capabilities.0.id', $extraCap->id)
                ->where('npc.data.grimoire.extra_capabilities.0.origin_label', 'Manuel')
            );
    }

    public function test_class_variant_updates_career_and_projection(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $breed = Breed::factory()->create();
        $first = Spell::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST]);
        $second = Spell::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST]);
        $breed->spells()->attach($first->id, ['character_level' => 1, 'slot_index' => 1, 'choice_order' => 0]);
        $breed->spells()->attach($second->id, ['character_level' => 1, 'slot_index' => 1, 'choice_order' => 1]);
        $npc = Npc::factory()->create(['breed_id' => $breed->id, 'state' => Npc::STATE_DRAFT]);
        $npc->creature?->update(['level' => '1']);
        $npc->career = NpcCareer::empty()->withClassSpellSlot(1, 1, $first->id)->toArray();
        $npc->save();
        app(NpcCareerApplier::class)->apply($npc->fresh(['creature', 'breed.capabilities']));

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.updateGrimoire', $npc), [
                'action' => 'class_variant',
                'spell_id' => $second->id,
                'character_level' => 1,
                'slot_index' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('grimoire.class_spells.0.spell_id', $second->id);

        $npc->refresh();
        $this->assertTrue($npc->spells()->whereKey($second->id)->exists());
        $this->assertFalse($npc->spells()->whereKey($first->id)->exists());
    }

    public function test_add_and_remove_extra_spell_and_capability(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $npc->creature?->update(['level' => '2']);
        $spell = Spell::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST]);
        $capability = Capability::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST]);

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.updateGrimoire', $npc), [
                'action' => 'add_spell',
                'spell_id' => $spell->id,
            ])
            ->assertOk()
            ->assertJsonPath('grimoire.extra_spells.0.spell_id', $spell->id);

        $this->assertTrue(
            $npc->creature?->spells()->whereKey($spell->id)->exists() ?? false
        );

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.updateGrimoire', $npc), [
                'action' => 'add_capability',
                'capability_id' => $capability->id,
            ])
            ->assertOk()
            ->assertJsonPath('grimoire.extra_capabilities.0.id', $capability->id);

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.updateGrimoire', $npc), [
                'action' => 'remove_spell',
                'spell_id' => $spell->id,
            ])
            ->assertOk()
            ->assertJsonPath('grimoire.extra_spells', []);

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.updateGrimoire', $npc), [
                'action' => 'remove_capability',
                'capability_id' => $capability->id,
            ])
            ->assertOk()
            ->assertJsonPath('grimoire.extra_capabilities', []);
    }

    public function test_add_accepts_several_spells_and_capabilities(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $npc->creature?->update(['level' => '2']);
        $firstSpell = Spell::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST]);
        $secondSpell = Spell::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST]);
        $firstCap = Capability::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST]);
        $secondCap = Capability::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST]);

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.updateGrimoire', $npc), [
                'action' => 'add_spell',
                'spell_ids' => [$firstSpell->id, $secondSpell->id],
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Sorts ajoutés.')
            ->assertJsonCount(2, 'grimoire.extra_spells');

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.updateGrimoire', $npc), [
                'action' => 'add_capability',
                'capability_ids' => [$firstCap->id, $secondCap->id],
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Capacités ajoutées.')
            ->assertJsonCount(2, 'grimoire.extra_capabilities');
    }

    public function test_class_spell_without_image_uses_same_name_donor(): void
    {
        SpellImageFallback::flush();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $breed = Breed::factory()->create();
        Spell::factory()->create([
            'name' => 'Souvenir Miroir',
            'image' => 'https://example.test/souvenir.png',
            'official_id' => null,
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
        ]);
        $classSpell = Spell::factory()->create([
            'name' => 'Souvenir Miroir',
            'image' => null,
            'official_id' => 'jdr:xelor:souvenir-miroir',
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
        ]);
        $breed->spells()->attach($classSpell->id, ['character_level' => 1, 'slot_index' => 1, 'choice_order' => 0]);
        $npc = Npc::factory()->create(['breed_id' => $breed->id, 'state' => Npc::STATE_DRAFT]);
        $npc->creature?->update(['level' => '1']);
        $npc->career = NpcCareer::empty()->withClassSpellSlot(1, 1, $classSpell->id)->toArray();
        $npc->save();
        app(NpcCareerApplier::class)->apply($npc->fresh(['creature', 'breed.capabilities']));

        $this->actingAs($admin)
            ->get(route('entities.npcs.show', $npc))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('npc.data.grimoire.class_spells.0.spell.image', 'https://example.test/souvenir.png')
            );
    }

    public function test_equipped_item_grant_appears_as_equipment_origin(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $spell = Spell::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST, 'name' => 'Sort d’anneau']);
        $item = Item::factory()->create([
            'name' => 'Anneau du savoir',
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'bonus_entries' => [[
                'id' => 'be_spell',
                'type' => 'spell',
                'entity_id' => $spell->id,
                'entity_name' => $spell->name,
            ]],
        ]);
        $npc->creature?->items()->attach($item->id, [
            'quantity' => 1,
            'equipped' => true,
            'slot' => 'ring',
            'slot_index' => 0,
        ]);

        $this->actingAs($admin)
            ->get(route('entities.npcs.show', $npc))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('npc.data.grimoire.extra_spells.0.spell_id', $spell->id)
                ->where('npc.data.grimoire.extra_spells.0.origin', 'item')
                ->where('npc.data.grimoire.extra_spells.0.origin_label', 'Équipement · Anneau du savoir')
            );
    }

    public function test_show_lists_future_class_spell_slots(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $breed = Breed::factory()->create();
        $current = Spell::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST]);
        $future = Spell::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST, 'name' => 'Sort futur']);
        $breed->spells()->attach($current->id, ['character_level' => 1, 'slot_index' => 1, 'choice_order' => 0]);
        $breed->spells()->attach($future->id, ['character_level' => 2, 'slot_index' => 1, 'choice_order' => 0]);
        $npc = Npc::factory()->create(['breed_id' => $breed->id, 'state' => Npc::STATE_DRAFT]);
        $npc->creature?->update(['level' => '1']);
        $npc->career = NpcCareer::empty()->withClassSpellSlot(1, 1, $current->id)->toArray();
        $npc->save();
        app(NpcCareerApplier::class)->apply($npc->fresh(['creature', 'breed.capabilities']));

        $this->actingAs($admin)
            ->get(route('entities.npcs.show', $npc))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('npc.data.grimoire.class_spells.0.spell_id', $current->id)
                ->where('npc.data.grimoire.class_spells.1.spell_id', $future->id)
                ->where('npc.data.grimoire.class_spells.1.acquired_level', 2)
                ->where('npc.data.grimoire.class_spells.1.stored', false)
            );
    }

    public function test_future_class_variant_is_stored_then_applied_on_level_up(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $breed = Breed::factory()->create();
        $current = Spell::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST]);
        $defaultFuture = Spell::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST]);
        $chosenFuture = Spell::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST]);
        $breed->spells()->attach($current->id, ['character_level' => 1, 'slot_index' => 1, 'choice_order' => 0]);
        $breed->spells()->attach($defaultFuture->id, ['character_level' => 2, 'slot_index' => 1, 'choice_order' => 0]);
        $breed->spells()->attach($chosenFuture->id, ['character_level' => 2, 'slot_index' => 1, 'choice_order' => 1]);
        $npc = Npc::factory()->create(['breed_id' => $breed->id, 'state' => Npc::STATE_DRAFT]);
        $npc->creature?->update(['level' => '1']);
        $npc->career = NpcCareer::empty()->withClassSpellSlot(1, 1, $current->id)->toArray();
        $npc->save();
        app(NpcCareerApplier::class)->apply($npc->fresh(['creature', 'breed.capabilities']));

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.updateGrimoire', $npc), [
                'action' => 'class_variant',
                'spell_id' => $chosenFuture->id,
                'character_level' => 2,
                'slot_index' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('grimoire.class_spells.1.spell_id', $chosenFuture->id)
            ->assertJsonPath('grimoire.class_spells.1.stored', true);

        $npc->refresh();
        $this->assertFalse($npc->spells()->whereKey($chosenFuture->id)->exists());

        $npc->creature?->update(['level' => '2']);
        app(NpcCareerApplier::class)->apply($npc->fresh(['creature', 'breed.capabilities']));
        $this->assertTrue($npc->fresh()->spells()->whereKey($chosenFuture->id)->exists());
        $this->assertFalse($npc->fresh()->spells()->whereKey($defaultFuture->id)->exists());
    }

    public function test_future_specialization_capability_can_be_picked_in_advance(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $specialization = Specialization::factory()->create([
            'name' => 'Érudit',
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
        ]);
        $identification = Capability::factory()->create([
            'name' => 'Identification',
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
        ]);
        $choice = Capability::factory()->create([
            'name' => 'Érudition supérieure',
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
        ]);
        $specialization->capabilities()->attach([$identification->id, $choice->id]);
        $npc = Npc::factory()->create([
            'specialization_id' => $specialization->id,
            'state' => Npc::STATE_DRAFT,
        ]);
        $npc->creature?->update(['level' => '4']);
        $npc->career = NpcCareer::empty()->toArray();
        $npc->save();

        $this->actingAs($admin)
            ->get(route('entities.npcs.show', $npc))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('npc.data.grimoire.capabilities', function ($rows): bool {
                    foreach ($rows as $row) {
                        if (($row['pending'] ?? false) === true && (int) ($row['acquired_level'] ?? 0) === 6) {
                            return true;
                        }
                    }

                    return false;
                })
            );

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.updateGrimoire', $npc), [
                'action' => 'capability_pick',
                'to_id' => $choice->id,
                'acquired_level' => 6,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $npc->refresh();
        $this->assertSame($choice->id, (int) ($npc->career['levels'][6]['capabilities'][0] ?? 0));
        $this->assertFalse(
            $npc->creature?->capabilities()->whereKey($choice->id)->exists() ?? false
        );
    }

    public function test_future_specialization_aptitude_can_be_picked_in_advance(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $specialization = Specialization::factory()->create([
            'name' => 'Érudit',
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
        ]);
        $levelOne = Aptitude::factory()->create([
            'name' => 'Carte de lecteur',
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
        ]);
        $future = Aptitude::factory()->create([
            'name' => 'Pédagogue',
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
        ]);
        $specialization->aptitudes()->attach([$levelOne->id, $future->id]);
        $npc = Npc::factory()->create([
            'specialization_id' => $specialization->id,
            'state' => Npc::STATE_DRAFT,
        ]);
        $npc->creature?->update(['level' => '4']);
        $npc->career = NpcCareer::empty()->toArray();
        $npc->save();

        $this->actingAs($admin)
            ->get(route('entities.npcs.show', $npc))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('npc.data.grimoire.aptitudes', function ($rows): bool {
                    $pendingLevels = [];
                    foreach ($rows as $row) {
                        if (($row['pending'] ?? false) === true) {
                            $pendingLevels[] = (int) ($row['acquired_level'] ?? 0);
                        }
                    }

                    return in_array(1, $pendingLevels, true) && in_array(6, $pendingLevels, true);
                })
            );

        $response = $this->actingAs($admin)
            ->patchJson(route('entities.npcs.updateGrimoire', $npc), [
                'action' => 'aptitude_pick',
                'aptitude_to_id' => $future->id,
                'acquired_level' => 6,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $activeIds = array_map(
            static fn (array $row): int => (int) ($row['id'] ?? 0),
            $response->json('career_sheet.active.aptitudes') ?? [],
        );
        $this->assertNotContains($future->id, $activeIds);

        $npc->refresh();
        $this->assertSame($future->id, (int) ($npc->career['levels'][6]['aptitudes'][0] ?? 0));
    }

    public function test_full_sheet_can_add_and_remove_extra_aptitudes(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $npc->creature?->update(['level' => '2']);
        $first = Aptitude::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST]);
        $second = Aptitude::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST]);

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.updateGrimoire', $npc), [
                'action' => 'add_aptitude',
                'aptitude_ids' => [$first->id, $second->id],
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('message', 'Aptitudes ajoutées.')
            ->assertJsonCount(2, 'grimoire.extra_aptitudes');

        $npc->refresh();
        $addedIds = [];
        foreach ($npc->career['levels'][2]['additions'] ?? [] as $addition) {
            if (($addition['type'] ?? '') === 'aptitude') {
                $addedIds[] = (int) ($addition['id'] ?? 0);
            }
        }
        $this->assertEqualsCanonicalizing([$first->id, $second->id], $addedIds);

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.updateGrimoire', $npc), [
                'action' => 'remove_aptitude',
                'aptitude_id' => $first->id,
            ])
            ->assertOk()
            ->assertJsonCount(1, 'grimoire.extra_aptitudes')
            ->assertJsonPath('grimoire.extra_aptitudes.0.id', $second->id);
    }

    public function test_game_master_cannot_add_hidden_spell(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $npc = Npc::factory()->create([
            'state' => 'playable',
            'read_level' => 0,
            'write_level' => User::ROLE_GAME_MASTER,
        ]);
        $hidden = Spell::factory()->create([
            'state' => 'playable',
            'read_level' => User::ROLE_ADMIN,
            'write_level' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($gm)
            ->patchJson(route('entities.npcs.updateGrimoire', $npc), [
                'action' => 'add_spell',
                'spell_id' => $hidden->id,
            ])
            ->assertForbidden();
    }

    /**
     * @return array{0: Npc, 1: Spell, 2: Spell, 3: Capability}
     */
    private function npcWithGrimoire(): array
    {
        $breed = Breed::factory()->create();
        $classSpell = Spell::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST]);
        $extraSpell = Spell::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST]);
        $extraCap = Capability::factory()->create(['state' => 'playable', 'read_level' => User::ROLE_GUEST]);
        $breed->spells()->attach($classSpell->id, [
            'character_level' => 1,
            'slot_index' => 1,
            'choice_order' => 0,
        ]);
        $npc = Npc::factory()->create(['breed_id' => $breed->id, 'state' => Npc::STATE_DRAFT]);
        $npc->creature?->update(['level' => '1']);
        $npc->career = NpcCareer::empty()
            ->withClassSpellSlot(1, 1, $classSpell->id)
            ->withAddition(1, ['type' => 'creature_spell', 'spell_id' => $extraSpell->id])
            ->withAddition(1, ['type' => 'capability', 'id' => $extraCap->id])
            ->toArray();
        $npc->save();
        app(NpcCareerApplier::class)->apply($npc->fresh(['creature', 'breed.capabilities']));

        return [$npc->fresh(['creature', 'spells']), $classSpell, $extraSpell, $extraCap];
    }
}
