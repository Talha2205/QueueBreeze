<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

// Replaced by the patient token page in the patient pages task; named now so notification links resolve.
Route::get('q/{publicId}', fn () => abort(404))->where('publicId', '[a-f0-9]{40}')->name('patient.token');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', function () {
        return Inertia::render('dashboard');
    })->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
