<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Un hard-delete du destinataire ne doit pas rendre un privé public (SET NULL).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('play_log_messages', function (Blueprint $table): void {
            $table->dropForeign(['recipient_user_id']);
        });
        Schema::table('play_log_messages', function (Blueprint $table): void {
            $table->foreign('recipient_user_id')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('play_log_messages', function (Blueprint $table): void {
            $table->dropForeign(['recipient_user_id']);
        });
        Schema::table('play_log_messages', function (Blueprint $table): void {
            $table->foreign('recipient_user_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }
};
