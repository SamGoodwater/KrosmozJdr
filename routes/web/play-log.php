<?php

use App\Http\Controllers\PlayLogController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web — Journal de table
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->prefix('play-log')->name('play-log.')->group(function () {
    Route::get('/', [PlayLogController::class, 'index'])->name('index');
    Route::post('/', [PlayLogController::class, 'store'])->name('store');
    Route::post('/rolls', [PlayLogController::class, 'storeRoll'])->name('rolls');
    Route::patch('/{message}', [PlayLogController::class, 'update'])->name('update');
    Route::post('/{message}/reroll', [PlayLogController::class, 'reroll'])->name('reroll');
});
