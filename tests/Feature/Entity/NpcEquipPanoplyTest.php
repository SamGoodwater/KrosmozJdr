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
            $amulet->id => ['quantity' => 1],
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
        $validator->assertWornKit($npc->creature->items()->with('itemType')->get());
    }
}
