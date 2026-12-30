<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Visibilité bibliothèque : fiches publiques vs grimoire MJ, partages, liaisons campagne/scénario.
 */
return new class extends Migration
{
    /** @var list<string> */
    private const LIBRARY_TABLES = [
        'npcs',
        'monsters',
        'items',
        'panoplies',
        'capabilities',
        'spells',
        'conditions',
        'consumables',
    ];

    public function up(): void
    {
        foreach (self::LIBRARY_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if (! Schema::hasColumn($tableName, 'is_public')) {
                    $table->boolean('is_public')->default(true)->after('write_level');
                }
            });
        }

        Schema::create('entity_user_shares', function (Blueprint $table): void {
            $table->id();
            $table->string('shareable_type');
            $table->unsignedBigInteger('shareable_id');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('permission', 16);
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['shareable_type', 'shareable_id', 'user_id'], 'entity_user_shares_unique');
            $table->index(['user_id', 'shareable_type']);
        });

        $this->createPivot('capability_campaign', 'campaign_id', 'campaigns', 'capability_id', 'capabilities');
        $this->createPivot('capability_scenario', 'scenario_id', 'scenarios', 'capability_id', 'capabilities');
        $this->createPivot('condition_campaign', 'campaign_id', 'campaigns', 'condition_id', 'conditions');
        $this->createPivot('condition_scenario', 'scenario_id', 'scenarios', 'condition_id', 'conditions');
    }

    public function down(): void
    {
        Schema::dropIfExists('condition_scenario');
        Schema::dropIfExists('condition_campaign');
        Schema::dropIfExists('capability_scenario');
        Schema::dropIfExists('capability_campaign');
        Schema::dropIfExists('entity_user_shares');

        foreach (self::LIBRARY_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if (Schema::hasColumn($tableName, 'is_public')) {
                    $table->dropColumn('is_public');
                }
            });
        }
    }

    private function createPivot(
        string $table,
        string $left,
        string $leftTable,
        string $right,
        string $rightTable,
    ): void {
        Schema::create($table, function (Blueprint $blueprint) use ($left, $leftTable, $right, $rightTable): void {
            $blueprint->foreignId($left)->constrained($leftTable)->cascadeOnDelete();
            $blueprint->foreignId($right)->constrained($rightTable)->cascadeOnDelete();
            $blueprint->primary([$left, $right]);
        });
    }
};
