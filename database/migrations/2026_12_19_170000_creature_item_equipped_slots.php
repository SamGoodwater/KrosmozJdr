<?php

use App\Services\Npc\NpcEquipmentSlotValidator;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('creature_item', function (Blueprint $table) {
            $table->boolean('equipped')->default(true)->after('quantity');
            $table->string('slot', 32)->nullable()->after('equipped');
            $table->unsignedTinyInteger('slot_index')->default(0)->after('slot');
        });

        $validator = new NpcEquipmentSlotValidator;
        $rows = DB::table('creature_item')
            ->join('items', 'items.id', '=', 'creature_item.item_id')
            ->leftJoin('item_types', 'item_types.id', '=', 'items.item_type_id')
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
            $creatureId = (int) $row->creature_id;
            $index = 0;
            $equipped = true;
            if ($slot !== null) {
                $key = $creatureId.':'.$slot;
                $taken = $used[$key] ?? [];
                $max = $validator->slotCapacity($slot);
                $index = 0;
                while (in_array($index, $taken, true) && $index < $max) {
                    $index++;
                }
                if ($index >= $max) {
                    $equipped = false;
                    $slot = null;
                    $index = 0;
                } else {
                    $taken[] = $index;
                    $used[$key] = $taken;
                }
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

    public function down(): void
    {
        Schema::table('creature_item', function (Blueprint $table) {
            $table->dropColumn(['equipped', 'slot', 'slot_index']);
        });
    }
};
