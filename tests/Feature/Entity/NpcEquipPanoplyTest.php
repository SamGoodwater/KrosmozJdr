<?php

declare(strict_types=1);

namespace Tests\Feature\Entity;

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
}
