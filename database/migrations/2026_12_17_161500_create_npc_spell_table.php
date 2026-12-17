<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Grimoire PNJ : une variante choisie par emplacement de classe (breed_spell).
 *
 * Remplace l’usage de creature_spell pour les PNJ (kit bestiaire).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('npc_spell', function (Blueprint $table) {
            $table->id();
            $table->foreignId('npc_id')->constrained('npcs')->cascadeOnDelete();
            $table->foreignId('spell_id')->constrained('spells')->cascadeOnDelete();
            $table->unsignedSmallInteger('character_level');
            $table->unsignedTinyInteger('slot_index');

            $table->unique(['npc_id', 'character_level', 'slot_index'], 'npc_spell_slot_unique');
            $table->index(['npc_id', 'spell_id'], 'npc_spell_npc_spell_idx');
        });

        // Repli : sorts déjà liés via creature_spell → emplacement breed_spell si possible.
        $rows = DB::table('npcs')
            ->join('creature_spell', 'creature_spell.creature_id', '=', 'npcs.creature_id')
            ->whereNotNull('npcs.breed_id')
            ->whereNotNull('npcs.creature_id')
            ->select([
                'npcs.id as npc_id',
                'npcs.breed_id',
                'creature_spell.spell_id',
            ])
            ->get();

        foreach ($rows as $row) {
            $slot = DB::table('breed_spell')
                ->where('breed_id', $row->breed_id)
                ->where('spell_id', $row->spell_id)
                ->orderBy('character_level')
                ->orderBy('slot_index')
                ->orderBy('choice_order')
                ->first(['character_level', 'slot_index']);

            if ($slot === null) {
                continue;
            }

            $exists = DB::table('npc_spell')
                ->where('npc_id', $row->npc_id)
                ->where('character_level', $slot->character_level)
                ->where('slot_index', $slot->slot_index)
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('npc_spell')->insert([
                'npc_id' => $row->npc_id,
                'spell_id' => $row->spell_id,
                'character_level' => $slot->character_level,
                'slot_index' => $slot->slot_index,
            ]);
        }

        // Retirer les liens bestiaire des créatures portées par un PNJ.
        $creatureIds = DB::table('npcs')->whereNotNull('creature_id')->pluck('creature_id');
        if ($creatureIds->isNotEmpty()) {
            DB::table('creature_spell')->whereIn('creature_id', $creatureIds)->delete();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('npc_spell');
    }
};
