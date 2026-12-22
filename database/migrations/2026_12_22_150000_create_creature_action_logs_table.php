<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Historique des actions notables d’une créature.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('creature_action_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('creature_id')->constrained('creatures')->cascadeOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kind', 32);
            $table->string('summary', 255);
            $table->json('payload')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['creature_id', 'created_at'], 'cal_creature_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('creature_action_logs');
    }
};
