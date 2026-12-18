<?php

declare(strict_types=1);

use App\Support\Npc\Career\NpcCareerMigrator;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La carrière (niveaux 1–20) devient la source des choix du PNJ.
 * Les colonnes plates de style et de picks sont reprises puis retirées.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('npcs', function (Blueprint $table): void {
            $table->json('career')->nullable()->after('specialization_id');
        });

        app(NpcCareerMigrator::class)->migrateMissing();

        Schema::table('npcs', function (Blueprint $table): void {
            $table->dropColumn(['specialization_style', 'specialization_picks']);
        });
    }

    public function down(): void
    {
        Schema::table('npcs', function (Blueprint $table): void {
            $table->string('specialization_style', 64)->nullable()->after('specialization_id');
            $table->json('specialization_picks')->nullable()->after('specialization_style');
        });

        Schema::table('npcs', function (Blueprint $table): void {
            $table->dropColumn('career');
        });
    }
};
