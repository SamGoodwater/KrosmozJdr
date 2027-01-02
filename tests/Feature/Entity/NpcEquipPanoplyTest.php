<?php

declare(strict_types=1);

namespace Tests\Feature\Entity;

use App\Models\Entity\Creature;
use App\Models\Entity\Item;
use App\Models\Entity\Npc;
use App\Models\Entity\Panoply;
use App\Models\Type\ItemType;
use App\Models\User;
use App\Services\Npc\NpcEquipmentSlotValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Équiper une panoplie remplit le kit porté du PNJ.
 */
class NpcEquipPanoplyTest extends TestCase
{
    use RefreshDatabase;

    public function test_equip_panoply_fills_worn_kit_and_keeps_other_slots(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $hatType = ItemType::factory()->create(['dofusdb_type_id' => 16, 'name' => 'Chapeau']);
        $capeType = ItemType::factory()->create(['dofusdb_type_id' => 17, 'name' => 'Cape']);
        $amuletType = ItemType::factory()->create(['dofusdb_type_id' => 1, 'name' => 'Amulette']);

        $hat = Item::factory()->create([
            'name' => 'Chapeau du set',
            'item_type_id' => $hatType->id,
            'state' => 'playable',
        ]);
        $cape = Item::factory()->create([
            'name' => 'Cape du set',
            'item_type_id' => $capeType->id,
            'state' => 'playable',
        ]);
        $amulet = Item::factory()->create([
            'name' => 'Amulette hors set',
            'item_type_id' => $amuletType->id,
            'state' => 'playable',
        ]);

        $panoply = Panoply::factory()->create(['name' => 'Panoplie Test', 'state' => 'playable']);
        $panoply->items()->attach([$hat->id, $cape->id]);

        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $npc->creature->items()->sync([
            $amulet->id => ['quantity' => 1, 'equipped' => true, 'slot' => 'amulet', 'slot_index' => 0],
        ]);

        $this->actingAs($admin)
            ->post(route('entities.npcs.equipPanoply', ['npc' => $npc->id, 'panoply' => $panoply->id]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $npc->refresh();
        $this->assertTrue($npc->panoplies()->whereKey($panoply->id)->exists());

        $wornIds = $npc->creature->items()->pluck('items.id')->sort()->values()->all();
        $this->assertSame(
            collect([$amulet->id, $hat->id, $cape->id])->sort()->values()->all(),
            $wornIds
        );

        $validator = new NpcEquipmentSlotValidator;
        $worn = $npc->creature->items()->with('itemType')->get()
            ->filter(fn ($item) => (bool) $item->pivot->equipped);
        $validator->assertWornKit($worn);
        $this->assertTrue((bool) $npc->creature->items()->whereKey($amulet->id)->first()->pivot->equipped);
    }

    public function test_unequip_keeps_item_in_inventory(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $hatType = ItemType::factory()->create(['dofusdb_type_id' => 16, 'name' => 'Chapeau']);
        $hat = Item::factory()->create([
            'name' => 'Chapeau inventaire',
            'item_type_id' => $hatType->id,
            'state' => 'playable',
        ]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $npc->creature->items()->attach($hat->id, [
            'quantity' => 1,
            'equipped' => true,
            'slot' => 'hat',
            'slot_index' => 0,
        ]);

        $this->actingAs($admin)
            ->patch(route('entities.npcs.unequipItem', ['npc' => $npc->id, 'item' => $hat->id]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $pivot = $npc->creature->fresh()->items()->whereKey($hat->id)->first()?->pivot;
        $this->assertNotNull($pivot);
        $this->assertFalse((bool) $pivot->equipped);
    }

    public function test_unequip_json_returns_kit_snapshot_without_redirect(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $hatType = ItemType::factory()->create(['dofusdb_type_id' => 16, 'name' => 'Chapeau']);
        $hat = Item::factory()->create([
            'name' => 'Chapeau JSON',
            'item_type_id' => $hatType->id,
            'state' => 'playable',
        ]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $npc->creature->items()->attach($hat->id, [
            'quantity' => 1,
            'equipped' => true,
            'slot' => 'hat',
            'slot_index' => 0,
        ]);

        $response = $this->actingAs($admin)
            ->patchJson(route('entities.npcs.unequipItem', ['npc' => $npc->id, 'item' => $hat->id]))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('message', 'Pièce déséquipée.');

        $items = collect($response->json('creature.items'));
        $row = $items->firstWhere('id', $hat->id);
        $this->assertNotNull($row);
        $this->assertFalse((bool) ($row['pivot']['equipped'] ?? true));
    }

    public function test_possess_json_accepts_item_ids_lot(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $hatType = ItemType::factory()->create(['dofusdb_type_id' => 16, 'name' => 'Chapeau']);
        $capeType = ItemType::factory()->create(['dofusdb_type_id' => 17, 'name' => 'Cape']);
        $hat = Item::factory()->create([
            'name' => 'Chapeau lot',
            'item_type_id' => $hatType->id,
            'state' => 'playable',
        ]);
        $cape = Item::factory()->create([
            'name' => 'Cape lot',
            'item_type_id' => $capeType->id,
            'state' => 'playable',
        ]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);

        $this->actingAs($admin)
            ->postJson(route('entities.npcs.possessItem', $npc), [
                'item_ids' => [$hat->id, $cape->id],
                'equip' => true,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $ids = $npc->creature->fresh()->items()->pluck('items.id')->sort()->values()->all();
        $this->assertSame(
            collect([$hat->id, $cape->id])->sort()->values()->all(),
            $ids
        );
    }

    public function test_cannot_equip_inaccessible_private_panoply(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $stranger = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $hatType = ItemType::factory()->create(['dofusdb_type_id' => 16, 'name' => 'Chapeau']);
        $hat = Item::factory()->create([
            'name' => 'Chapeau privé secret',
            'item_type_id' => $hatType->id,
            'state' => 'playable',
            'created_by' => $stranger->id,
            'is_public' => false,
        ]);
        $panoply = Panoply::factory()->create([
            'name' => 'Set privé secret',
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
            'created_by' => $stranger->id,
            'is_public' => false,
        ]);
        $panoply->items()->attach($hat->id);
        $creature = Creature::factory()->create(['created_by' => $owner->id, 'name' => 'PNJ kit panoplie']);
        $npc = Npc::factory()->create([
            'creature_id' => $creature->id,
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
            'is_public' => false,
        ]);

        $this->actingAs($owner)->get(route('entities.panoplies.show', $panoply))->assertForbidden();

        $this->actingAs($owner)
            ->post(route('entities.npcs.equipPanoply', ['npc' => $npc->id, 'panoply' => $panoply->id]))
            ->assertForbidden();

        $this->assertFalse($npc->panoplies()->whereKey($panoply->id)->exists());
        $this->assertFalse($npc->creature->fresh()->items()->whereKey($hat->id)->exists());
        $this->actingAs($owner)->get(route('entities.items.show', $hat))->assertForbidden();
    }

    public function test_public_npc_cannot_equip_private_panoply(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $hatType = ItemType::factory()->create(['dofusdb_type_id' => 16, 'name' => 'Chapeau']);
        $hat = Item::factory()->create([
            'name' => 'Chapeau set privé',
            'item_type_id' => $hatType->id,
            'state' => 'playable',
            'created_by' => $gm->id,
            'is_public' => false,
        ]);
        $panoply = Panoply::factory()->create([
            'name' => 'Set privé du MJ',
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
            'created_by' => $gm->id,
            'is_public' => false,
        ]);
        $panoply->items()->attach($hat->id);
        $creature = Creature::factory()->create(['created_by' => $gm->id, 'name' => 'PNJ public kit']);
        $npc = Npc::factory()->create([
            'creature_id' => $creature->id,
            'state' => Npc::STATE_DRAFT,
            'is_public' => true,
        ]);

        $this->actingAs($gm)
            ->from(route('entities.npcs.edit', $npc))
            ->post(route('entities.npcs.equipPanoply', ['npc' => $npc->id, 'panoply' => $panoply->id]))
            ->assertSessionHasErrors();

        $this->assertFalse($npc->panoplies()->whereKey($panoply->id)->exists());
        $this->assertFalse($npc->creature->fresh()->items()->whereKey($hat->id)->exists());
    }

    public function test_owner_can_equip_own_private_panoply_on_private_npc(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $hatType = ItemType::factory()->create(['dofusdb_type_id' => 16, 'name' => 'Chapeau']);
        $hat = Item::factory()->create([
            'name' => 'Chapeau set légitime',
            'item_type_id' => $hatType->id,
            'state' => 'playable',
            'created_by' => $gm->id,
            'is_public' => false,
        ]);
        $panoply = Panoply::factory()->create([
            'name' => 'Set privé légitime',
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
            'created_by' => $gm->id,
            'is_public' => false,
        ]);
        $panoply->items()->attach($hat->id);
        $creature = Creature::factory()->create(['created_by' => $gm->id, 'name' => 'PNJ privé kit']);
        $npc = Npc::factory()->create([
            'creature_id' => $creature->id,
            'state' => 'playable',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
            'is_public' => false,
        ]);

        $this->actingAs($gm)
            ->post(route('entities.npcs.equipPanoply', ['npc' => $npc->id, 'panoply' => $panoply->id]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertTrue($npc->panoplies()->whereKey($panoply->id)->exists());
        $this->assertTrue($npc->creature->fresh()->items()->whereKey($hat->id)->exists());
    }
}
