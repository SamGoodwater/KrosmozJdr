<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Aligne degreeable_type sur les alias Relation::morphMap (`spell` / `item`).
 * Les écritures FQCN rendaient $item->degrees() vide (morphMany filtre sur l’alias).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('spell_degrees')
            ->where('degreeable_type', 'App\\Models\\Entity\\Spell')
            ->update(['degreeable_type' => 'spell']);

        DB::table('spell_degrees')
            ->where('degreeable_type', 'App\\Models\\Entity\\Item')
            ->update(['degreeable_type' => 'item']);
    }

    public function down(): void
    {
        DB::table('spell_degrees')
            ->where('degreeable_type', 'spell')
            ->update(['degreeable_type' => 'App\\Models\\Entity\\Spell']);

        DB::table('spell_degrees')
            ->where('degreeable_type', 'item')
            ->update(['degreeable_type' => 'App\\Models\\Entity\\Item']);
    }
};
