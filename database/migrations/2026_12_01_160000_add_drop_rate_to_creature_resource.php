<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Butin des créatures : quantité en notation ndX (`1`, `1d3`, `2d4+1`) et chance de drop (`15` %, `1d20`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('creature_resource', function (Blueprint $table) {
            $table->string('quantity', 32)->default('1')->change();
            $table->string('drop_rate', 32)->nullable()->after('quantity');
        });
    }

    public function down(): void
    {
        Schema::table('creature_resource', function (Blueprint $table) {
            $table->dropColumn('drop_rate');
        });

        Schema::table('creature_resource', function (Blueprint $table) {
            $table->unsignedInteger('quantity')->default(1)->change();
        });
    }
};
