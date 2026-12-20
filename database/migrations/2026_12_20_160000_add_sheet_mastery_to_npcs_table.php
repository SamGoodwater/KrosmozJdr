<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Écarts de maîtrise posés depuis la fiche, appliqués tout de suite.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('npcs', function (Blueprint $table): void {
            $table->json('sheet_mastery')->nullable()->after('stat_overrides');
        });
    }

    public function down(): void
    {
        Schema::table('npcs', function (Blueprint $table): void {
            $table->dropColumn('sheet_mastery');
        });
    }
};
