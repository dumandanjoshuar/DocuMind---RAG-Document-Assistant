<?php

use App\Http\Controllers\DocumentController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    Route::resource('documents', DocumentController::class)
        ->only(['index', 'store', 'show']);

    Route::get('search', SearchController::class)->name('search');
});

require __DIR__.'/settings.php';
