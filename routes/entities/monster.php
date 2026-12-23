<?php

use App\Http\Controllers\Entity\MonsterController;
use Illuminate\Support\Facades\Route;

// Routes publiques (accessibles sans authentification)
Route::prefix('entities/monsters')->name('entities.monsters.')->group(function () {
    Route::get('/', [MonsterController::class, 'index'])->name('index');
    Route::get('/{monster}', [MonsterController::class, 'show'])->name('show');
});

// Routes protégées (nécessitent une authentification)
Route::prefix('entities/monsters')->name('entities.monsters.')->middleware('auth')->group(function () {
    Route::get('/create', [MonsterController::class, 'create'])->name('create');
    Route::post('/', [MonsterController::class, 'store'])->name('store');
    Route::get('/{monster}/edit', [MonsterController::class, 'edit'])->name('edit');
    // Routes spécifiques pour les relations (doivent être avant la route update générique)
    Route::patch('/{monster}/scenarios', [MonsterController::class, 'updateScenarios'])->name('updateScenarios');
    Route::patch('/{monster}/campaigns', [MonsterController::class, 'updateCampaigns'])->name('updateCampaigns');
    Route::patch('/{monster}/spell-invocations', [MonsterController::class, 'updateSpellInvocations'])->name('updateSpellInvocations');
    Route::patch('/{monster}/languages', [MonsterController::class, 'updateLanguages'])->name('updateLanguages');
    Route::patch('/{monster}/creature-traits', [MonsterController::class, 'updateCreatureTraits'])->name('updateCreatureTraits');
    Route::patch('/{monster}/spells', [MonsterController::class, 'updateSpells'])->name('updateSpells');
    Route::patch('/{monster}/capabilities', [MonsterController::class, 'updateCapabilities'])->name('updateCapabilities');
    Route::patch('/{monster}/aptitudes', [MonsterController::class, 'updateAptitudes'])->name('updateAptitudes');
    Route::get('/{monster}/characteristic', [MonsterController::class, 'characteristic'])->name('characteristic');
    Route::patch('/{monster}/characteristic', [MonsterController::class, 'updateCharacteristic'])->name('updateCharacteristic');
    Route::patch('/{monster}/life-dice', [MonsterController::class, 'updateLifeDice'])->name('updateLifeDice');
    Route::patch('/{monster}/life-recalculate', [MonsterController::class, 'recalculateLife'])->name('recalculateLife');
    Route::patch('/{monster}/items', [MonsterController::class, 'updateItems'])->name('updateItems');
    Route::post('/{monster}/items', [MonsterController::class, 'possessItem'])->name('possessItem');
    Route::patch('/{monster}/items/{item}/equip', [MonsterController::class, 'equipItem'])->name('equipItem');
    Route::patch('/{monster}/items/{item}/unequip', [MonsterController::class, 'unequipItem'])->name('unequipItem');
    Route::patch('/{monster}/items/{item}/quantity', [MonsterController::class, 'updateItemQuantity'])->name('updateItemQuantity');
    Route::delete('/{monster}/items/{item}', [MonsterController::class, 'removeItem'])->name('removeItem');
    Route::patch('/{monster}/consumables', [MonsterController::class, 'updateConsumables'])->name('updateConsumables');
    Route::post('/{monster}/consumables/{consumable}/consume', [MonsterController::class, 'consumeConsumable'])->name('consumeConsumable');
    Route::post('/{monster}/temporary-effects', [MonsterController::class, 'applyTemporaryEffect'])->name('applyTemporaryEffect');
    Route::delete('/{monster}/temporary-effects/{temporaryEffect}', [MonsterController::class, 'removeTemporaryEffect'])->name('removeTemporaryEffect');
    Route::patch('/{monster}/resources', [MonsterController::class, 'updateResources'])->name('updateResources');
    Route::get('/{monster}/pdf', [MonsterController::class, 'downloadPdf'])->name('pdf');
    Route::patch('/{monster}', [MonsterController::class, 'update'])->name('update');
    Route::delete('/{monster}', [MonsterController::class, 'delete'])->name('delete');
});
