<?php

declare(strict_types=1);

use App\Support\Characteristic\CriticalFailureLegacyMigrator;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ajoute l’échec critique sur les créatures et convertit les anciens malus de critique.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('creatures', function (Blueprint $table): void {
            if (! Schema::hasColumn('creatures', 'failure_hit')) {
                $table->text('failure_hit')->nullable()->after('critical_hit');
            }
            if (! Schema::hasColumn('creatures', 'failure_hit_context')) {
                $table->text('failure_hit_context')->nullable()->after('critical_hit_context');
            }
        });

        CriticalFailureLegacyMigrator::migrateStoredValues();
    }

    public function down(): void
    {
        Schema::table('creatures', function (Blueprint $table): void {
            $drop = [];
            if (Schema::hasColumn('creatures', 'failure_hit')) {
                $drop[] = 'failure_hit';
            }
            if (Schema::hasColumn('creatures', 'failure_hit_context')) {
                $drop[] = 'failure_hit_context';
            }
            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });
    }
};
