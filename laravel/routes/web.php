<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

// Replaced by the patient token page in the patient pages task; named now so notification links resolve.
Route::get('q/{publicId}', fn () => abort(404))->where('publicId', '[a-f0-9]{40}')->name('patient.token');

Route::middleware(['auth'])->group(function () {
    // Replaced by the staff check-in task; named now so QR links resolve.
    Route::get('check-in/scan', fn () => abort(404))->name('check-in.scan');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications', [NotificationController::class, 'store'])->middleware('throttle:notifications')->name('notifications.store');
    Route::post('notifications/{log}/resend', [NotificationController::class, 'resend'])->middleware('throttle:notifications')->name('notifications.resend');

    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('doctors/{doctor}/availability', [DashboardController::class, 'toggleAvailability'])->name('doctors.availability');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
