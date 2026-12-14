<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Degrés partagés sorts / équipements : morph degreeable + colonnes équipement/consommable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spell_degrees', function (Blueprint $table) {
            $table->nullableMorphs('degreeable');
            $table->boolean('pa_from_wakfu_reserve')->nullable()->after('pa');
            $table->boolean('exclude_allies')->nullable()->after('area');
            $table->boolean('exclude_enemies')->nullable()->after('exclude_allies');
        });

        // Backfill morph depuis spell_id (canal sort existant).
        DB::table('spell_degrees')
            ->whereNotNull('spell_id')
            ->orderBy('id')
            ->chunkById(500, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('spell_degrees')->where('id', $row->id)->update([
                        'degreeable_type' => 'App\\Models\\Entity\\Spell',
                        'degreeable_id' => $row->spell_id,
                    ]);
                }
            });

        Schema::table('spell_degrees', function (Blueprint $table) {
            $table->dropForeign(['spell_id']);
            $table->unsignedBigInteger('spell_id')->nullable()->change();
            $table->foreign('spell_id')->references('id')->on('spells')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('spell_degrees', function (Blueprint $table) {
            $table->dropForeign(['spell_id']);
        });

        // Remettre spell_id pour les lignes Spell avant de le forcer NOT NULL.
        DB::table('spell_degrees')
            ->where('degreeable_type', 'App\\Models\\Entity\\Spell')
            ->whereNull('spell_id')
            ->update(['spell_id' => DB::raw('degreeable_id')]);

        DB::table('spell_degrees')
            ->whereNull('spell_id')
            ->delete();

        Schema::table('spell_degrees', function (Blueprint $table) {
            $table->unsignedBigInteger('spell_id')->nullable(false)->change();
            $table->foreign('spell_id')->references('id')->on('spells')->cascadeOnDelete();
            $table->dropMorphs('degreeable');
            $table->dropColumn(['pa_from_wakfu_reserve', 'exclude_allies', 'exclude_enemies']);
        });
    }
};
