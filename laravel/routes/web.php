<?php

use App\Http\Controllers\Admin\DoctorController;
use App\Http\Controllers\Admin\NotificationSettingsController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\CronController;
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
use App\Http\Controllers\Staff\WhatsAppController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::view('sms', 'sms-link')->name('sms-link');
Route::get('join', [JoinController::class, 'chooseDoctor'])->name('join');
Route::get('join/details', [JoinController::class, 'details'])->name('join.details');
Route::post('join', [JoinController::class, 'submit'])->middleware('throttle:join')->name('join.submit');
Route::get('cron/close-day', [CronController::class, 'closeDay'])->name('cron.close-day');
Route::post('cron/migrate', [CronController::class, 'migrate'])->name('cron.migrate');
Route::get('firebase-messaging-sw.js', [TokenController::class, 'serviceWorker'])->name('firebase.sw');

Route::prefix('q/{publicId}')->where(['publicId' => '[a-f0-9]{40}'])->group(function () {
    Route::get('/', [TokenController::class, 'show'])->name('patient.token');
    Route::get('qr.png', [TokenController::class, 'qr'])->name('patient.token.qr');
    Route::post('cancel', [TokenController::class, 'cancel'])->name('patient.token.cancel');
    Route::post('push-token', [TokenController::class, 'storePushToken'])->middleware('throttle:10,1')->name('patient.token.push');
});

Route::middleware(['auth'])->group(function () {
    Route::get('check-in', [CheckInController::class, 'index'])->name('check-in');
    Route::post('check-in', [CheckInController::class, 'store'])->name('check-in.store');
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
    Route::post('notifications/{log}/mark-sent', [WhatsAppController::class, 'markSent'])->name('notifications.mark-sent');
    Route::post('notifications/{log}/dismiss', [WhatsAppController::class, 'dismiss'])->name('notifications.dismiss');
    Route::get('entries/{entry}/whatsapp', [WhatsAppController::class, 'links'])->name('entries.whatsapp');
    Route::get('entries/{entry}/messages', [WhatsAppController::class, 'messages'])->name('entries.messages');
    Route::post('entries/{entry}/whatsapp', [WhatsAppController::class, 'logManual'])->name('entries.whatsapp.log');

    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('doctors/{doctor}/availability', [DashboardController::class, 'toggleAvailability'])->name('doctors.availability');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('doctors', [DoctorController::class, 'index'])->name('doctors.index');
        Route::get('doctors/create', [DoctorController::class, 'create'])->name('doctors.create');
        Route::post('doctors', [DoctorController::class, 'store'])->name('doctors.store');
        Route::get('doctors/{doctor}/edit', [DoctorController::class, 'edit'])->name('doctors.edit');
        Route::put('doctors/{doctor}', [DoctorController::class, 'update'])->name('doctors.update');

        Route::get('staff', [StaffController::class, 'index'])->name('staff.index');
        Route::get('staff/create', [StaffController::class, 'create'])->name('staff.create');
        Route::post('staff', [StaffController::class, 'store'])->name('staff.store');
        Route::get('staff/{member}/edit', [StaffController::class, 'edit'])->name('staff.edit');
        Route::put('staff/{member}', [StaffController::class, 'update'])->name('staff.update');

        Route::get('settings', [SettingsController::class, 'edit'])->name('settings');
        Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');

        Route::get('reports', ReportController::class)->name('reports');

        Route::get('notifications', [NotificationSettingsController::class, 'edit'])->name('notifications');
        Route::put('notifications', [NotificationSettingsController::class, 'update'])->name('notifications.update');
        Route::put('notifications/templates/{template}', [NotificationSettingsController::class, 'updateTemplate'])->name('notifications.template');
        Route::post('notifications/templates/{template}/reset', [NotificationSettingsController::class, 'resetTemplate'])->name('notifications.template.reset');
        Route::post('notifications/test-sms', [NotificationSettingsController::class, 'testSms'])->middleware('throttle:notifications')->name('notifications.test-sms');
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
