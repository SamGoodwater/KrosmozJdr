<?php

use App\Services\Npc\NpcEquipmentSlotValidator;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Place les Dofus et trophées déjà possédés sur les six emplacements.
     */
    public function up(): void
    {
        $validator = new NpcEquipmentSlotValidator;
        $rows = DB::table('creature_item')
            ->join('items', 'items.id', '=', 'creature_item.item_id')
            ->leftJoin('item_types', 'item_types.id', '=', 'items.item_type_id')
            ->where('creature_item.equipped', true)
            ->select([
                'creature_item.creature_id',
                'creature_item.item_id',
                'item_types.dofusdb_type_id',
            ])
            ->orderBy('creature_item.creature_id')
            ->orderBy('creature_item.item_id')
            ->get();

        $used = [];
        foreach ($rows as $row) {
            $slot = $validator->slotForTypeId($row->dofusdb_type_id !== null ? (int) $row->dofusdb_type_id : null);
            if ($slot !== NpcEquipmentSlotValidator::SLOT_DOFUS) {
                continue;
            }
            $creatureId = (int) $row->creature_id;
            $taken = $used[$creatureId] ?? [];
            $index = 0;
            $equipped = true;
            while (in_array($index, $taken, true) && $index < 6) {
                $index++;
            }
            if ($index >= 6) {
                $equipped = false;
                $slot = null;
                $index = 0;
            } else {
                $taken[] = $index;
                $used[$creatureId] = $taken;
            }
            DB::table('creature_item')
                ->where('creature_id', $creatureId)
                ->where('item_id', (int) $row->item_id)
                ->update([
                    'equipped' => $equipped,
                    'slot' => $slot,
                    'slot_index' => $index,
                ]);
        }
    }

    /**
     * Retire les Dofus des emplacements sans les jeter.
     */
    public function down(): void
    {
        DB::table('creature_item')
            ->where('slot', NpcEquipmentSlotValidator::SLOT_DOFUS)
            ->update([
                'equipped' => false,
                'slot' => null,
                'slot_index' => 0,
            ]);
    }
};
