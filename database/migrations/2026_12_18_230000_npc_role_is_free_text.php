<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Le rôle d’un PNJ est un texte libre, plus une liste fermée.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE npcs MODIFY npc_role TEXT NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE npcs MODIFY npc_role VARCHAR(255) NULL');
    }
};
