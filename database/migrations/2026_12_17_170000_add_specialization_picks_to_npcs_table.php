<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Choix de spécialisation du PNJ : style (niv. ≥ 3) + capacités / aptitudes retenues.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('npcs', function (Blueprint $table) {
            $table->string('specialization_style', 64)->nullable()->after('specialization_id');
            $table->json('specialization_picks')->nullable()->after('specialization_style');
        });
    }

    public function down(): void
    {
        Schema::table('npcs', function (Blueprint $table) {
            $table->dropColumn(['specialization_style', 'specialization_picks']);
        });
    }
};
