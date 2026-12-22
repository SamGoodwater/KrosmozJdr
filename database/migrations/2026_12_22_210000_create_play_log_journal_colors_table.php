<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Couleurs de bulles par journal : soi-même ou une créature incarnée.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('play_log_journal_colors', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('scenario_key')->default(0);
            $table->unsignedBigInteger('speaker_user_id')->default(0);
            $table->unsignedBigInteger('speaker_creature_id')->default(0);
            $table->string('color', 32);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(
                ['scenario_key', 'speaker_user_id', 'speaker_creature_id'],
                'pljc_scope_speaker_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('play_log_journal_colors');
    }
};
