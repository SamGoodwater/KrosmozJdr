<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Purge les paliers dont la capacité parente a disparu (FK orpheline).
 *
 * Cas constaté : capability_id = 2 sans ligne capabilities (FK cascade
 * déjà en place, mais lignes historiques restées).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('capability_degrees') || ! Schema::hasTable('capabilities')) {
            return;
        }

        DB::table('capability_degrees')
            ->whereNotIn('capability_id', DB::table('capabilities')->select('id'))
            ->delete();
    }

    public function down(): void
    {
        // Irreversible data cleanup.
    }
};
