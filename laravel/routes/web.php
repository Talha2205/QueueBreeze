<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Patient\HomeController;
use App\Http\Controllers\Patient\JoinController;
use App\Http\Controllers\Patient\TokenController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('join', [JoinController::class, 'chooseDoctor'])->name('join');
Route::get('join/details', [JoinController::class, 'details'])->name('join.details');
Route::post('join', [JoinController::class, 'submit'])->middleware('throttle:join')->name('join.submit');
Route::get('firebase-messaging-sw.js', [TokenController::class, 'serviceWorker'])->name('firebase.sw');

Route::prefix('q/{publicId}')->where(['publicId' => '[a-f0-9]{40}'])->group(function () {
    Route::get('/', [TokenController::class, 'show'])->name('patient.token');
    Route::get('qr.png', [TokenController::class, 'qr'])->name('patient.token.qr');
    Route::post('cancel', [TokenController::class, 'cancel'])->name('patient.token.cancel');
    Route::post('push-token', [TokenController::class, 'storePushToken'])->middleware('throttle:10,1')->name('patient.token.push');
});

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
