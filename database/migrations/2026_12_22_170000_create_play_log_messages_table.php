<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Messages du journal de table : texte ou jet, personnel ou de scénario.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('play_log_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('scenario_id')->nullable()->constrained('scenarios')->cascadeOnDelete();
            $table->foreignId('creature_id')->nullable()->constrained('creatures')->nullOnDelete();
            $table->string('kind', 16);
            $table->text('body');
            $table->json('payload')->nullable();
            $table->timestamp('edited_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['scenario_id', 'id'], 'plm_scenario_id_idx');
            $table->index(['user_id', 'scenario_id', 'id'], 'plm_user_scenario_id_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('play_log_messages');
    }
};
