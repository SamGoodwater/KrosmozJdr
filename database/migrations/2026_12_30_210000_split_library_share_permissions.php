<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Partage du grimoire : lecture (la ligne), écriture et partage deviennent trois droits distincts.
 *
 * Un ancien partage « édition » permettait déjà de partager : il garde les deux droits.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entity_user_shares', function (Blueprint $table): void {
            $table->boolean('can_edit')->default(false)->after('user_id');
            $table->boolean('can_share')->default(false)->after('can_edit');
        });

        DB::table('entity_user_shares')
            ->where('permission', 'edit')
            ->update(['can_edit' => true, 'can_share' => true]);

        Schema::table('entity_user_shares', function (Blueprint $table): void {
            $table->dropColumn('permission');
        });
    }

    public function down(): void
    {
        Schema::table('entity_user_shares', function (Blueprint $table): void {
            $table->string('permission', 16)->default('read')->after('user_id');
        });

        DB::table('entity_user_shares')->where('can_edit', true)->update(['permission' => 'edit']);

        Schema::table('entity_user_shares', function (Blueprint $table): void {
            $table->dropColumn(['can_edit', 'can_share']);
        });
    }
};
