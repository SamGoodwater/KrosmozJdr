<?php

use App\Http\Controllers\Entity\LanguageController;
use Illuminate\Support\Facades\Route;

Route::prefix('entities/languages')->name('entities.languages.')->group(function () {
    Route::get('/', [LanguageController::class, 'index'])->name('index');
    Route::get('/{language}', [LanguageController::class, 'show'])->whereNumber('language')->name('show');
});

Route::prefix('entities/languages')->name('entities.languages.')->middleware('auth')->group(function () {
    Route::post('/', [LanguageController::class, 'store'])->name('store');
    Route::get('/{language}/edit', [LanguageController::class, 'edit'])->whereNumber('language')->name('edit');
    Route::patch('/{language}', [LanguageController::class, 'update'])->whereNumber('language')->name('update');
    Route::delete('/{language}', [LanguageController::class, 'delete'])->whereNumber('language')->name('delete');
});
