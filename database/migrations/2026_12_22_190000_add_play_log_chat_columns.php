<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Journal de table : destinataire privé, locuteur incarné, couleur de bulle, attribution.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('play_log_messages', function (Blueprint $table): void {
            $table->foreignId('recipient_user_id')
                ->nullable()
                ->after('creature_id')
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('speaker_creature_id')
                ->nullable()
                ->after('recipient_user_id')
                ->constrained('creatures')
                ->nullOnDelete();
            $table->index(['scenario_id', 'recipient_user_id'], 'plm_scenario_recipient_idx');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('play_log_color', 32)->nullable()->after('avatar');
        });

        Schema::create('scenario_creature_user', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('scenario_id')->constrained('scenarios')->cascadeOnDelete();
            $table->foreignId('creature_id')->constrained('creatures')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['scenario_id', 'creature_id'], 'scu_scenario_creature_unique');
            $table->index(['scenario_id', 'user_id'], 'scu_scenario_user_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scenario_creature_user');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('play_log_color');
        });

        Schema::table('play_log_messages', function (Blueprint $table): void {
            $table->dropIndex('plm_scenario_recipient_idx');
            $table->dropConstrainedForeignId('speaker_creature_id');
            $table->dropConstrainedForeignId('recipient_user_id');
        });
    }
};
