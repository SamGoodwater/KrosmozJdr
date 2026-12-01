<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Abrégé long (`medium_name`) entre `short_name` et `name` pour les libellés Full.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('characteristics', function (Blueprint $table) {
            $table->string('medium_name', 128)
                ->nullable()
                ->after('short_name');
        });
    }

    public function down(): void
    {
        Schema::table('characteristics', function (Blueprint $table) {
            $table->dropColumn('medium_name');
        });
    }
};
