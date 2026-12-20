<?php

declare(strict_types=1);

use App\Http\Controllers\Api\Entity\ConditionDegreeController;
use App\Http\Controllers\Api\Entity\ConsumableDegreeController;
use App\Http\Controllers\Api\Entity\CreatureTraitDegreeController;
use App\Http\Controllers\Api\Entity\ItemDegreeController;
use App\Http\Controllers\Api\Spell\SpellDegreeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Spell degrees — progression native d’un sort
|--------------------------------------------------------------------------
*/
Route::prefix('spells')->group(function () {
    Route::middleware('web')->group(function () {
        Route::get('{spell}/degrees', [SpellDegreeController::class, 'index'])
            ->name('spells.degrees.index');
    });

    Route::middleware(['web', 'auth'])->group(function () {
        Route::post('{spell}/degrees', [SpellDegreeController::class, 'store'])
            ->name('spells.degrees.store');
        Route::put('{spell}/degrees', [SpellDegreeController::class, 'syncBulk'])
            ->name('spells.degrees.sync-bulk');
        Route::match(['put', 'patch'], '{spell}/degrees/{degree}', [SpellDegreeController::class, 'update'])
            ->name('spells.degrees.update');
        Route::delete('{spell}/degrees/{degree}', [SpellDegreeController::class, 'destroy'])
            ->name('spells.degrees.destroy');
        Route::post('{spell}/degrees/{degree}/materialize-effects', [SpellDegreeController::class, 'materializeEffects'])
            ->name('spells.degrees.materialize-effects');
        Route::put('{spell}/degrees/{degree}/effects', [SpellDegreeController::class, 'syncEffects'])
            ->name('spells.degrees.effects.sync');
    });
});

/*
|--------------------------------------------------------------------------
| API Item degrees — même moteur, porteur équipement
|--------------------------------------------------------------------------
*/
Route::prefix('items')->group(function () {
    Route::middleware('web')->group(function () {
        Route::get('{item}/degrees', [ItemDegreeController::class, 'index'])
            ->name('items.degrees.index');
    });

    Route::middleware(['web', 'auth'])->group(function () {
        Route::post('{item}/degrees', [ItemDegreeController::class, 'store'])
            ->name('items.degrees.store');
        Route::put('{item}/degrees', [ItemDegreeController::class, 'syncBulk'])
            ->name('items.degrees.sync-bulk');
        Route::match(['put', 'patch'], '{item}/degrees/{degree}', [ItemDegreeController::class, 'update'])
            ->name('items.degrees.update');
        Route::delete('{item}/degrees/{degree}', [ItemDegreeController::class, 'destroy'])
            ->name('items.degrees.destroy');
    });
});

/*
|--------------------------------------------------------------------------
| API Consumable degrees — même moteur, porteur consommable
|--------------------------------------------------------------------------
*/
Route::prefix('consumables')->group(function () {
    Route::middleware('web')->group(function () {
        Route::get('{consumable}/degrees', [ConsumableDegreeController::class, 'index'])
            ->name('consumables.degrees.index');
    });

    Route::middleware(['web', 'auth'])->group(function () {
        Route::post('{consumable}/degrees', [ConsumableDegreeController::class, 'store'])
            ->name('consumables.degrees.store');
        Route::put('{consumable}/degrees', [ConsumableDegreeController::class, 'syncBulk'])
            ->name('consumables.degrees.sync-bulk');
        Route::match(['put', 'patch'], '{consumable}/degrees/{degree}', [ConsumableDegreeController::class, 'update'])
            ->name('consumables.degrees.update');
        Route::delete('{consumable}/degrees/{degree}', [ConsumableDegreeController::class, 'destroy'])
            ->name('consumables.degrees.destroy');
    });
});

/*
|--------------------------------------------------------------------------
| API Trait degrees — même moteur, porteur trait
|--------------------------------------------------------------------------
*/
Route::prefix('creature-traits')->group(function () {
    Route::middleware('web')->group(function () {
        Route::get('{creatureTrait}/degrees', [CreatureTraitDegreeController::class, 'index'])
            ->name('creature-traits.degrees.index');
    });

    Route::middleware(['web', 'auth'])->group(function () {
        Route::post('{creatureTrait}/degrees', [CreatureTraitDegreeController::class, 'store'])
            ->name('creature-traits.degrees.store');
        Route::put('{creatureTrait}/degrees', [CreatureTraitDegreeController::class, 'syncBulk'])
            ->name('creature-traits.degrees.sync-bulk');
        Route::match(['put', 'patch'], '{creatureTrait}/degrees/{degree}', [CreatureTraitDegreeController::class, 'update'])
            ->name('creature-traits.degrees.update');
        Route::delete('{creatureTrait}/degrees/{degree}', [CreatureTraitDegreeController::class, 'destroy'])
            ->name('creature-traits.degrees.destroy');
    });
});

/*
|--------------------------------------------------------------------------
| API Condition degrees — même moteur, porteur état
|--------------------------------------------------------------------------
*/
Route::prefix('conditions')->group(function () {
    Route::middleware('web')->group(function () {
        Route::get('{condition}/degrees', [ConditionDegreeController::class, 'index'])
            ->name('conditions.degrees.index');
    });

    Route::middleware(['web', 'auth'])->group(function () {
        Route::post('{condition}/degrees', [ConditionDegreeController::class, 'store'])
            ->name('conditions.degrees.store');
        Route::put('{condition}/degrees', [ConditionDegreeController::class, 'syncBulk'])
            ->name('conditions.degrees.sync-bulk');
        Route::match(['put', 'patch'], '{condition}/degrees/{degree}', [ConditionDegreeController::class, 'update'])
            ->name('conditions.degrees.update');
        Route::delete('{condition}/degrees/{degree}', [ConditionDegreeController::class, 'destroy'])
            ->name('conditions.degrees.destroy');
    });
});
