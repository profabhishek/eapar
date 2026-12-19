<?php

use App\Http\Controllers\Admin\AparAdminController;
use App\Http\Controllers\Admin\CycleController;
use App\Http\Controllers\Admin\FormTemplateController;
use App\Http\Controllers\Admin\GradeBandController;
use App\Http\Controllers\Admin\ImportController;
use App\Http\Controllers\AparController;
use App\Http\Controllers\Auth\CaptchaController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\OtpController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Super\AuditController;
use App\Http\Controllers\Super\DesignationController;
use App\Http\Controllers\Super\OfficeController;
use App\Http\Controllers\Super\ReassignController;
use App\Http\Controllers\Super\UserController;
use Illuminate\Support\Facades\Route;

// Absolute URL so it also works when the app lives in a sub-folder (e.g. XAMPP: /eapar/public).
Route::get('/', fn () => redirect()->route('dashboard'));

/* ---------------------------------------------------------------- guests */
Route::middleware('guest')->group(function () {
    Route::get('captcha', CaptchaController::class)->middleware('throttle:30,1')->name('captcha');
    Route::get('login', [LoginController::class, 'show'])->name('login');
    Route::post('login', [LoginController::class, 'login'])->middleware('throttle:20,1');
    Route::get('login/code', [OtpController::class, 'show'])->name('otp.show');
    Route::post('login/code', [OtpController::class, 'verify'])->middleware('throttle:20,1')->name('otp.verify');
    Route::post('login/code/resend', [OtpController::class, 'resend'])->middleware('throttle:5,1')->name('otp.resend');
    Route::get('forgot-password', [PasswordController::class, 'forgotForm'])->name('password.request');
    Route::post('forgot-password', [PasswordController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('reset-password/{token}', [PasswordController::class, 'resetForm'])->name('password.reset');
    Route::post('reset-password', [PasswordController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');
});

/* ---------------------------------------------------------------- every logged-in user */
Route::middleware('auth')->group(function () {
    Route::post('logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('password', [PasswordController::class, 'editForm'])->name('password.edit');
    Route::put('password', [PasswordController::class, 'update'])->middleware('throttle:10,1')->name('password.change');

    Route::middleware('throttle:60,1')->group(function () {
        Route::get('apars/{apar}', [AparController::class, 'show'])->name('apars.show');
        Route::post('apars/{apar}/self', [AparController::class, 'saveSelf'])->name('apars.self');
        Route::post('apars/{apar}/reporting', [AparController::class, 'saveReporting'])->name('apars.reporting');
        Route::post('apars/{apar}/reviewing', [AparController::class, 'saveReviewing'])->name('apars.reviewing');
        Route::post('apars/{apar}/return', [AparController::class, 'returnBack'])->name('apars.return');
        Route::post('apars/{apar}/transfer', [AparController::class, 'requestTransfer'])->name('apars.transfer');
        Route::post('apars/{apar}/accept', [AparController::class, 'acceptDisclosed'])->name('apars.accept');
        Route::post('apars/{apar}/representation', [AparController::class, 'representation'])->name('apars.representation');
        Route::get('apars/{apar}/pdf', [AparController::class, 'pdf'])->name('apars.pdf');
        Route::post('transfers/{transfer}/respond', [AparController::class, 'respondTransfer'])->name('transfers.respond');
        Route::post('transfers/{transfer}/cancel', [AparController::class, 'cancelTransfer'])->name('transfers.cancel');
    });
});

/* ---------------------------------------------------------------- Administration Section (and Super Admin) */
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('monitor', [AparAdminController::class, 'monitor'])->name('monitor');
    Route::post('apars/{apar}/accept', [AparAdminController::class, 'accept'])->name('apars.accept');
    Route::post('apars/{apar}/return', [AparAdminController::class, 'returnBack'])->name('apars.return');
    Route::post('apars/{apar}/decide', [AparAdminController::class, 'decide'])->name('apars.decide');
    Route::post('reminders', [AparAdminController::class, 'remind'])->middleware('throttle:3,10')->name('reminders');
    Route::get('archive', [AparAdminController::class, 'archive'])->name('archive');

    Route::resource('cycles', CycleController::class)->except(['show', 'destroy']);
    Route::post('cycles/{cycle}/initiate', [CycleController::class, 'initiate'])->name('cycles.initiate');

    Route::resource('forms', FormTemplateController::class)->except(['show', 'destroy']);

    Route::get('grade-bands', [GradeBandController::class, 'edit'])->name('grade-bands.edit');
    Route::put('grade-bands', [GradeBandController::class, 'update'])->name('grade-bands.update');

    Route::get('import', [ImportController::class, 'show'])->name('import.show');
    Route::get('import/template', [ImportController::class, 'template'])->name('import.template');
    Route::post('import', [ImportController::class, 'upload'])->middleware('throttle:10,1')->name('import.upload');
});

/* ---------------------------------------------------------------- Super Admin */
Route::middleware(['auth', 'role:super_admin'])->prefix('super')->name('super.')->group(function () {
    Route::resource('users', UserController::class)->except(['show', 'destroy']);
    Route::post('users/{user}/invite', [UserController::class, 'invite'])->middleware('throttle:10,1')->name('users.invite');
    Route::resource('designations', DesignationController::class)->except(['show', 'destroy']);
    Route::resource('offices', OfficeController::class)->except(['show', 'destroy']);

    Route::get('reassign', [ReassignController::class, 'index'])->name('reassign.index');
    Route::get('reassign/{apar}', [ReassignController::class, 'edit'])->name('reassign.edit');
    Route::put('reassign/{apar}', [ReassignController::class, 'update'])->name('reassign.update');

    Route::get('audit', [AuditController::class, 'index'])->name('audit');
    Route::get('verify', [AuditController::class, 'verifyForm'])->name('verify');
    Route::post('verify', [AuditController::class, 'verify'])->middleware('throttle:20,1')->name('verify.check');
});
