<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Flags d’inclusion bonus / ressources dans la composition du prix équipement.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            if (! Schema::hasColumn('items', 'price_include_bonus')) {
                $table->boolean('price_include_bonus')->default(true)->after('price_total_forced');
            }
            if (! Schema::hasColumn('items', 'price_include_resources')) {
                $table->boolean('price_include_resources')->default(false)->after('price_include_bonus');
            }
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            if (Schema::hasColumn('items', 'price_include_resources')) {
                $table->dropColumn('price_include_resources');
            }
            if (Schema::hasColumn('items', 'price_include_bonus')) {
                $table->dropColumn('price_include_bonus');
            }
        });
    }
};
