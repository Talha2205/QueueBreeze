<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Patient\HomeController;
use App\Http\Controllers\Patient\JoinController;
use App\Http\Controllers\Patient\TokenController;
use App\Http\Controllers\Staff\CheckInController;
use App\Http\Controllers\Staff\DoctorQueueController;
use App\Http\Controllers\Staff\PriorityController;
use App\Http\Controllers\Staff\QueueEntryActionController;
use App\Http\Controllers\Staff\TokenSlipController;
use App\Http\Controllers\Staff\WalkInController;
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
    Route::get('check-in', [CheckInController::class, 'index'])->name('check-in');
    Route::get('check-in/scan', [CheckInController::class, 'scan'])->name('check-in.scan');

    Route::get('doctors/{doctor}/queue', [DoctorQueueController::class, 'show'])->name('doctors.queue');
    Route::post('doctors/{doctor}/call-next', [DoctorQueueController::class, 'callNext'])->name('doctors.call-next');
    Route::get('doctors/{doctor}/walk-in', [WalkInController::class, 'create'])->name('doctors.walk-in');
    Route::post('doctors/{doctor}/walk-in', [WalkInController::class, 'store'])->name('doctors.walk-in.store');
    Route::get('entries/{entry}/priority', [PriorityController::class, 'create'])->name('entries.priority');
    Route::post('entries/{entry}/priority', [PriorityController::class, 'store'])->name('entries.priority.store');
    Route::get('entries/{entry}/slip', TokenSlipController::class)->name('entries.slip');
    Route::post('entries/{entry}/{action}', QueueEntryActionController::class)->where('action', QueueEntryActionController::ACTIONS)->name('entries.action');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications', [NotificationController::class, 'store'])->middleware('throttle:notifications')->name('notifications.store');
    Route::post('notifications/{log}/resend', [NotificationController::class, 'resend'])->middleware('throttle:notifications')->name('notifications.resend');

    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('doctors/{doctor}/availability', [DashboardController::class, 'toggleAvailability'])->name('doctors.availability');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
