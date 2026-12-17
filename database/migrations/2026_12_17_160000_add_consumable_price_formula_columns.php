<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Formule de prix consommable (alignée équipements) : composition + flags parties.
 * Défauts : bonus off (pas de barème carac), ressources on (somme de recette).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consumables', function (Blueprint $table) {
            if (! Schema::hasColumn('consumables', 'price_formula')) {
                $table->string('price_formula', 512)->nullable()->after('price_custom');
            }
            if (! Schema::hasColumn('consumables', 'price_total_forced')) {
                $table->boolean('price_total_forced')->default(false)->after('price_formula');
            }
            if (! Schema::hasColumn('consumables', 'price_include_bonus')) {
                $table->boolean('price_include_bonus')->default(false)->after('price_total_forced');
            }
            if (! Schema::hasColumn('consumables', 'price_include_resources')) {
                $table->boolean('price_include_resources')->default(true)->after('price_include_bonus');
            }
        });

        DB::table('consumables')
            ->whereNotNull('price_custom')
            ->whereNull('price_formula')
            ->orderBy('id')
            ->chunkById(500, function ($rows): void {
                foreach ($rows as $row) {
                    $n = (int) $row->price_custom;
                    if ($n === 0) {
                        continue;
                    }
                    // Consommable = recette (ressources), pas le barème bonus équipement.
                    $formula = $n > 0
                        ? '[base_price] + '.$n
                        : '[base_price] - '.abs($n);
                    DB::table('consumables')->where('id', $row->id)->update([
                        'price_formula' => $formula,
                        'price_total_forced' => false,
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('consumables', function (Blueprint $table) {
            foreach (['price_include_resources', 'price_include_bonus', 'price_total_forced', 'price_formula'] as $col) {
                if (Schema::hasColumn('consumables', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
