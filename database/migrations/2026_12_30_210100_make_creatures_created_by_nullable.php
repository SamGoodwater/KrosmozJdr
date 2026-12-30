<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Une créature peut perdre son propriétaire, comme les autres entités.
 *
 * Avant, l’effacement d’un compte échouait s’il possédait un PNJ ou un monstre.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('creatures', function (Blueprint $table): void {
            $table->dropForeign(['created_by']);
        });
        Schema::table('creatures', function (Blueprint $table): void {
            $table->unsignedBigInteger('created_by')->nullable()->change();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    /**
     * La colonne reste nullable : des créatures sans propriétaire peuvent exister.
     */
    public function down(): void
    {
        Schema::table('creatures', function (Blueprint $table): void {
            $table->dropForeign(['created_by']);
        });
        Schema::table('creatures', function (Blueprint $table): void {
            $table->foreign('created_by')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
