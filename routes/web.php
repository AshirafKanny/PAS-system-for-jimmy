<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Patient;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\Staff;
use App\Support\Abilities;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public pages
Route::get('/', [PublicPageController::class, 'home'])->name('home');
Route::get('/services', [PublicPageController::class, 'services'])->name('services');
Route::view('/how-it-works', 'public.how-it-works')->name('how-it-works');
Route::view('/about', 'public.about')->name('about');
Route::view('/contact', 'public.contact')->name('contact');
Route::view('/privacy', 'public.privacy')->name('privacy');
Route::view('/terms', 'public.terms')->name('terms');

// Any signed-in user
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', fn (Request $request) => redirect()->route($request->user()->homeRoute()))->name('dashboard');
    Route::get('/account', [AccountController::class, 'edit'])->name('account');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
});

// Patients
Route::middleware(['auth', 'verified', 'role:patient'])->name('patient.')->group(function () {
    Route::get('/my', Patient\DashboardController::class)->name('dashboard');

    Route::controller(Patient\BookingController::class)->group(function () {
        Route::get('/book', 'services')->name('book');
        Route::get('/book/{service}', 'slots')->name('book.slots');
        Route::get('/book/{service}/review', 'review')->name('book.review');
        Route::post('/book/{service}', 'store')->name('book.store');
    });

    Route::controller(Patient\AppointmentController::class)->prefix('my/appointments')->name('appointments.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{appointment}', 'show')->name('show');
        Route::post('/{appointment}/cancel', 'cancel')->name('cancel');
        Route::get('/{appointment}/reschedule', 'editTime')->name('reschedule');
        Route::put('/{appointment}/reschedule', 'reschedule')->name('reschedule.update');
    });
});

// Scheduling staff (and administrators)
Route::middleware(['auth', 'permission:'.Abilities::APPOINTMENTS_VIEW_ALL])->prefix('staff')->name('staff.')->group(function () {
    Route::get('/', Staff\DashboardController::class)->name('dashboard');
    Route::get('/schedule', Staff\ScheduleController::class)->name('schedule');

    Route::controller(Staff\AppointmentController::class)->prefix('appointments')->name('appointments.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{appointment}', 'show')->name('show');
        Route::post('/{appointment}/confirm', 'confirm')->name('confirm');
        Route::post('/{appointment}/decline', 'decline')->name('decline');
        Route::post('/{appointment}/cancel', 'cancel')->name('cancel');
        Route::post('/{appointment}/attendance', 'attendance')->name('attendance');
        Route::get('/{appointment}/reschedule', 'editTime')->name('reschedule');
        Route::put('/{appointment}/reschedule', 'reschedule')->name('reschedule.update');
    });

    Route::get('/reports', [Staff\ReportController::class, 'index'])
        ->middleware('permission:'.Abilities::REPORTS_VIEW)->name('reports.index');
    Route::get('/reports/export', [Staff\ReportController::class, 'export'])
        ->middleware('permission:'.Abilities::REPORTS_EXPORT)->name('reports.export');
});

// Administration
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->middleware('role:admin')->name('dashboard');

    Route::middleware('permission:'.Abilities::SERVICES_MANAGE)->group(function () {
        Route::resource('services', Admin\ServiceController::class)->except(['show', 'destroy']);
    });

    Route::middleware('permission:'.Abilities::AVAILABILITY_MANAGE)->group(function () {
        Route::get('/services/{service}/hours', [Admin\AvailabilityController::class, 'edit'])->name('services.hours');
        Route::post('/services/{service}/hours', [Admin\AvailabilityController::class, 'store'])->name('services.hours.store');
        Route::delete('/services/{service}/hours/{window}', [Admin\AvailabilityController::class, 'destroy'])
            ->scopeBindings()->name('services.hours.destroy');

        Route::resource('closures', Admin\ClosureController::class)->only(['index', 'create', 'store', 'destroy']);
    });

    Route::middleware('permission:'.Abilities::SETTINGS_MANAGE)->group(function () {
        Route::get('/settings', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
        Route::get('/facility', [Admin\FacilityController::class, 'edit'])->name('facility.edit');
        Route::put('/facility', [Admin\FacilityController::class, 'update'])->name('facility.update');
    });

    Route::middleware('permission:'.Abilities::USERS_MANAGE)->group(function () {
        Route::resource('staff', Admin\StaffController::class)->except(['show', 'destroy'])->parameters(['staff' => 'user']);
        Route::get('/patients', [Admin\PatientController::class, 'index'])->name('patients.index');
        Route::patch('/patients/{user}/status', [Admin\PatientController::class, 'updateStatus'])->name('patients.status');
    });

    Route::get('/audit', [Admin\AuditLogController::class, 'index'])
        ->middleware('permission:'.Abilities::AUDIT_VIEW)->name('audit.index');
});
