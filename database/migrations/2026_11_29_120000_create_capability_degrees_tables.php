<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Paliers de capacités : surcharge des paramètres d’usage, du texte d’effet et des états.
 *
 * Une valeur null reprend le palier précédent (héritage en chaîne). La base reste `capabilities`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('capability_degrees', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('capability_id')->constrained('capabilities')->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->unsignedSmallInteger('required_level');
            $table->string('pa', 64)->nullable();
            $table->boolean('pa_from_wakfu_reserve')->nullable();
            $table->string('po', 64)->nullable();
            $table->boolean('po_editable')->nullable();
            $table->string('time_before_use_again', 255)->nullable();
            $table->string('casting_time', 255)->nullable();
            $table->string('duration', 255)->nullable();
            $table->boolean('ritual_available')->nullable();
            $table->string('powerful', 255)->nullable();
            $table->longText('effect')->nullable();
            $table->string('note', 255)->nullable();
            $table->boolean('inherits_conditions')->default(true);
            $table->timestamps();

            $table->unique(['capability_id', 'position']);
            $table->index(['capability_id', 'required_level']);
        });

        Schema::create('capability_degree_condition', function (Blueprint $table): void {
            $table->foreignId('capability_degree_id')->constrained('capability_degrees')->cascadeOnDelete();
            $table->foreignId('condition_id')->constrained('conditions')->cascadeOnDelete();
            $table->primary(['capability_degree_id', 'condition_id'], 'capability_degree_condition_pk');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('capability_degree_condition');
        Schema::dropIfExists('capability_degrees');
    }
};
