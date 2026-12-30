<?php

use App\Http\Controllers\UserLibraryController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web — Mon grimoire
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/mon-grimoire', [UserLibraryController::class, 'index'])->name('user-library.index');
});
