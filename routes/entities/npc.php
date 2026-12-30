<?php

use App\Http\Controllers\Entity\NpcController;
use Illuminate\Support\Facades\Route;

Route::prefix('entities/npcs')->name('entities.npcs.')->group(function () {
    Route::middleware('auth')->get('/create-options', [NpcController::class, 'createOptions'])->name('create-options');
    Route::get('/', [NpcController::class, 'index'])->name('index');
    Route::get('/{npc}', [NpcController::class, 'show'])->name('show');
});

Route::prefix('entities/npcs')->name('entities.npcs.')->middleware('auth')->group(function () {
    Route::get('/create', [NpcController::class, 'create'])->name('create');
    Route::post('/', [NpcController::class, 'store'])->name('store');
    Route::get('/{npc}/edit', [NpcController::class, 'edit'])->name('edit');
    Route::get('/{npc}/career-progression', [NpcController::class, 'careerProgression'])->name('career-progression');
    Route::patch('/{npc}/panoplies', [NpcController::class, 'updatePanoplies'])->name('updatePanoplies');
    Route::post('/{npc}/panoplies/{panoply}/equip', [NpcController::class, 'equipPanoply'])->name('equipPanoply');
    Route::patch('/{npc}/scenarios', [NpcController::class, 'updateScenarios'])->name('updateScenarios');
    Route::patch('/{npc}/campaigns', [NpcController::class, 'updateCampaigns'])->name('updateCampaigns');
    Route::patch('/{npc}/languages', [NpcController::class, 'updateLanguages'])->name('updateLanguages');
    Route::patch('/{npc}/creature-traits', [NpcController::class, 'updateCreatureTraits'])->name('updateCreatureTraits');
    Route::patch('/{npc}/spells', [NpcController::class, 'updateSpells'])->name('updateSpells');
    Route::patch('/{npc}/grimoire', [NpcController::class, 'updateGrimoire'])->name('updateGrimoire');
    Route::get('/{npc}/career-abilities', [NpcController::class, 'careerAbilities'])->name('careerAbilities');
    Route::patch('/{npc}/career-abilities', [NpcController::class, 'updateCareerAbilities'])->name('updateCareerAbilities');
    Route::get('/{npc}/characteristic', [NpcController::class, 'characteristic'])->name('characteristic');
    Route::patch('/{npc}/characteristic', [NpcController::class, 'updateCharacteristic'])->name('updateCharacteristic');
    Route::patch('/{npc}/life-dice', [NpcController::class, 'updateLifeDice'])->name('updateLifeDice');
    Route::patch('/{npc}/life-recalculate', [NpcController::class, 'recalculateLife'])->name('recalculateLife');
    Route::patch('/{npc}/masteries', [NpcController::class, 'updateMasteries'])->name('updateMasteries');
    Route::patch('/{npc}/items', [NpcController::class, 'updateItems'])->name('updateItems');
    Route::post('/{npc}/items', [NpcController::class, 'possessItem'])->name('possessItem');
    Route::patch('/{npc}/items/{item}/equip', [NpcController::class, 'equipItem'])->name('equipItem');
    Route::patch('/{npc}/items/{item}/unequip', [NpcController::class, 'unequipItem'])->name('unequipItem');
    Route::patch('/{npc}/items/{item}/quantity', [NpcController::class, 'updateItemQuantity'])->name('updateItemQuantity');
    Route::delete('/{npc}/items/{item}', [NpcController::class, 'removeItem'])->name('removeItem');
    Route::patch('/{npc}/consumables', [NpcController::class, 'updateConsumables'])->name('updateConsumables');
    Route::post('/{npc}/consumables/{consumable}/consume', [NpcController::class, 'consumeConsumable'])->name('consumeConsumable');
    Route::get('/{npc}/rest', [NpcController::class, 'restOptions'])->name('restOptions');
    Route::post('/{npc}/rest', [NpcController::class, 'rest'])->name('rest');
    Route::post('/{npc}/temporary-effects', [NpcController::class, 'applyTemporaryEffect'])->name('applyTemporaryEffect');
    Route::delete('/{npc}/temporary-effects/{temporaryEffect}', [NpcController::class, 'removeTemporaryEffect'])->name('removeTemporaryEffect');
    Route::patch('/{npc}/resources', [NpcController::class, 'updateResources'])->name('updateResources');
    Route::get('/{npc}/pdf', [NpcController::class, 'downloadPdf'])->name('pdf');
    Route::patch('/{npc}', [NpcController::class, 'update'])->name('update');
    Route::delete('/{npc}', [NpcController::class, 'delete'])->name('delete');
});
