<?php

declare(strict_types=1);

use App\Http\Controllers\Api\Capability\CapabilityDegreeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Capability degrees — paliers d’une capacité
|--------------------------------------------------------------------------
*/
Route::prefix('capabilities')->group(function () {
    Route::middleware('web')->group(function () {
        Route::get('{capability}/degrees', [CapabilityDegreeController::class, 'index'])
            ->name('capabilities.degrees.index');
    });

    Route::middleware(['web', 'auth'])->group(function () {
        Route::put('{capability}/degrees', [CapabilityDegreeController::class, 'sync'])
            ->name('capabilities.degrees.sync');
    });
});
