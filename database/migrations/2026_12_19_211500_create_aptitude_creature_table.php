<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aptitude_creature', function (Blueprint $table) {
            $table->foreignId('aptitude_id')->constrained('aptitudes')->cascadeOnDelete();
            $table->foreignId('creature_id')->constrained('creatures')->cascadeOnDelete();
            $table->primary(['aptitude_id', 'creature_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aptitude_creature');
    }
};
