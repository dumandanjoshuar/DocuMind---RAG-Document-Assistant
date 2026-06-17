<?php

use App\Http\Controllers\AskController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    Route::resource('documents', DocumentController::class)
        ->only(['index', 'store', 'show']);

    Route::get('search', SearchController::class)->name('search');

    Route::get('ask', [AskController::class, 'create'])->name('ask');
    Route::post('ask', [AskController::class, 'answer'])->name('ask.answer');
});

require __DIR__.'/settings.php';
