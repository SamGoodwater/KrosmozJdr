<?php

declare(strict_types=1);

use App\Support\Creature\CreatureSize;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fiche PNJ : taille et poids en texte, histoire fusionnée, caractère, écarts de stats.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('npcs', function (Blueprint $table) {
            $table->string('size_text')->nullable()->after('age');
            $table->string('weight')->nullable()->after('size_text');
            $table->text('temperament')->nullable()->after('story');
            $table->json('stat_overrides')->nullable()->after('career');
        });

        $rows = DB::table('npcs')->select('id', 'size', 'story', 'historical')->get();
        foreach ($rows as $row) {
            $sizeLabel = is_numeric($row->size)
                ? CreatureSize::label((int) $row->size)
                : (is_string($row->size) && trim($row->size) !== '' ? trim((string) $row->size) : null);
            $story = $this->mergeStory($row->story, $row->historical);
            DB::table('npcs')->where('id', $row->id)->update([
                'size_text' => $sizeLabel,
                'story' => $story,
            ]);
        }

        Schema::table('npcs', function (Blueprint $table) {
            $table->dropColumn(['size', 'historical']);
        });

        Schema::table('npcs', function (Blueprint $table) {
            $table->renameColumn('size_text', 'size');
        });

        DB::statement('ALTER TABLE npcs MODIFY story TEXT NULL');
        DB::statement('ALTER TABLE creatures MODIFY description TEXT NULL');
    }

    public function down(): void
    {
        Schema::table('npcs', function (Blueprint $table) {
            $table->unsignedTinyInteger('size_int')->nullable()->after('age');
            $table->string('historical')->nullable()->after('story');
        });

        $rows = DB::table('npcs')->select('id', 'size')->get();
        foreach ($rows as $row) {
            DB::table('npcs')->where('id', $row->id)->update([
                'size_int' => CreatureSize::fromLegacy($row->size),
            ]);
        }

        Schema::table('npcs', function (Blueprint $table) {
            $table->dropColumn(['size', 'weight', 'temperament', 'stat_overrides']);
        });

        Schema::table('npcs', function (Blueprint $table) {
            $table->renameColumn('size_int', 'size');
        });
    }

    private function mergeStory(mixed $story, mixed $historical): ?string
    {
        $left = is_string($story) ? trim($story) : '';
        $right = is_string($historical) ? trim($historical) : '';
        if ($left === '' && $right === '') {
            return null;
        }
        if ($right === '') {
            return $left;
        }
        if ($left === '') {
            return $right;
        }

        return $left."\n\n".$right;
    }
};
