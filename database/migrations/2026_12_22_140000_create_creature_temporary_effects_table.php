<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Effets temporaires persistés sur la créature cible.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('creature_temporary_effects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('creature_id')->constrained('creatures')->cascadeOnDelete();
            $table->string('source_type', 32);
            $table->unsignedBigInteger('source_id');
            $table->foreignId('caster_creature_id')->nullable()->constrained('creatures')->nullOnDelete();
            $table->string('label');
            $table->string('short_text', 500)->nullable();
            $table->string('icon', 255)->nullable();
            $table->string('duration', 120)->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->index(['creature_id', 'source_type', 'source_id'], 'cte_creature_source_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('creature_temporary_effects');
    }
};
