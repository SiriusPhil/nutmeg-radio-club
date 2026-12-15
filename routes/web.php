<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\CallsignController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware(['auth', 'active'])->group(function () {
    // Account & security (reachable before 2FA is set up)
    Route::get('/account', [ProfileController::class, 'show'])->name('profile.security');
    Route::get('/account/recovery-codes', [ProfileController::class, 'recoveryCodes'])
        ->middleware('password.confirm')->name('profile.recovery-codes');

    Route::middleware('2fa')->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');

        Route::get('/callsigns/{callsign}', [CallsignController::class, 'show'])
            ->middleware('throttle:120,1')
            ->where('callsign', '[A-Za-z0-9/]{3,16}')
            ->name('callsigns.show');

        Route::middleware('can:manage-users')->prefix('admin')->name('admin.')->group(function () {
            Route::resource('users', UserController::class)->except('show');
            Route::post('users/{user}/reset-two-factor', [UserController::class, 'resetTwoFactor'])->name('users.reset-two-factor');
        });

        Route::get('/admin/audit-log', AuditLogController::class)
            ->middleware('can:view-audit-log')->name('admin.audit-log');
    });
});
