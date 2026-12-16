<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Usage général du consommable (accès) : distinct des timings d’un effet / capacité liés.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consumables', function (Blueprint $table) {
            $table->string('po_min', 64)->nullable()->after('level');
            $table->string('po_max', 64)->nullable()->after('po_min');
            $table->string('area', 64)->nullable()->after('po_max');
            $table->string('duration', 255)->nullable()->after('area');
            $table->string('casting_time', 255)->nullable()->after('duration');
        });
    }

    public function down(): void
    {
        Schema::table('consumables', function (Blueprint $table) {
            $table->dropColumn(['po_min', 'po_max', 'area', 'duration', 'casting_time']);
        });
    }
};
