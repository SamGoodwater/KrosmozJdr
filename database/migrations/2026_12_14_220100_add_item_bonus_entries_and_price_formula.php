<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bonus structurés équipements + formule de prix (ajouter / multiplier / total forcé).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->json('bonus_entries')->nullable()->after('bonus');
            $table->string('price_formula', 512)->nullable()->after('price_custom');
            $table->boolean('price_total_forced')->default(false)->after('price_formula');
        });

        // Lecture legacy : price_custom entier → formule d’ajout.
        DB::table('items')
            ->whereNotNull('price_custom')
            ->whereNull('price_formula')
            ->orderBy('id')
            ->chunkById(500, function ($rows): void {
                foreach ($rows as $row) {
                    $n = (int) $row->price_custom;
                    if ($n === 0) {
                        continue;
                    }
                    $formula = $n > 0
                        ? '[calculated_price] + '.$n
                        : '[calculated_price] - '.abs($n);
                    DB::table('items')->where('id', $row->id)->update([
                        'price_formula' => $formula,
                        'price_total_forced' => false,
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn(['bonus_entries', 'price_formula', 'price_total_forced']);
        });
    }
};
