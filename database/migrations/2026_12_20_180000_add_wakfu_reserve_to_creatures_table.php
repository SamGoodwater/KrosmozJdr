<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rend la réserve de Wakfu composable : total forcé et bonus de fiche.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('creatures', function (Blueprint $table): void {
            if (! Schema::hasColumn('creatures', 'wakfu_reserve')) {
                $table->text('wakfu_reserve')->nullable()->after('heal_bonus');
            }
            if (! Schema::hasColumn('creatures', 'wakfu_reserve_context')) {
                $table->text('wakfu_reserve_context')->nullable()->after('heal_bonus_context');
            }
        });

        $characteristicId = DB::table('characteristics')
            ->where('key', 'wakfu_reserve_creature')
            ->value('id');

        if ($characteristicId !== null) {
            DB::table('characteristic_creature')
                ->where('characteristic_id', $characteristicId)
                ->where(function ($query): void {
                    $query->whereNull('db_column')->orWhere('db_column', '');
                })
                ->update([
                    'db_column' => 'wakfu_reserve',
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        $characteristicId = DB::table('characteristics')
            ->where('key', 'wakfu_reserve_creature')
            ->value('id');

        if ($characteristicId !== null) {
            DB::table('characteristic_creature')
                ->where('characteristic_id', $characteristicId)
                ->where('db_column', 'wakfu_reserve')
                ->update([
                    'db_column' => null,
                    'updated_at' => now(),
                ]);
        }

        Schema::table('creatures', function (Blueprint $table): void {
            $drop = [];
            if (Schema::hasColumn('creatures', 'wakfu_reserve_context')) {
                $drop[] = 'wakfu_reserve_context';
            }
            if (Schema::hasColumn('creatures', 'wakfu_reserve')) {
                $drop[] = 'wakfu_reserve';
            }
            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });
    }
};
