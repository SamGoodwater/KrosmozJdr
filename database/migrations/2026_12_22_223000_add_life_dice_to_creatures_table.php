<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dé de vie propre à une créature (surcharge de la classe ou du monstre).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('creatures', function (Blueprint $table): void {
            $table->string('life_dice', 64)->nullable()->after('life_dice_total');
        });
    }

    public function down(): void
    {
        Schema::table('creatures', function (Blueprint $table): void {
            $table->dropColumn('life_dice');
        });
    }
};
