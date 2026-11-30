<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Guru\CatatanAnekdotController;
use App\Http\Controllers\Guru\DashboardController as GuruDashboardController;
use App\Http\Controllers\Kepsek\CatatanAnekdotController as KepsekCatatanAnekdotController;
use App\Http\Controllers\Kepsek\DashboardController as KepsekDashboardController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LoginController::class, 'create'])->name('home');
Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->middleware('guest')->name('login.store');
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('guest')->group(function (): void {
    Route::get('/lupa-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/lupa-password', [ForgotPasswordController::class, 'store'])->name('password.nuptk');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/pengaturan', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/pengaturan/password', [SettingsController::class, 'updatePassword'])->name('settings.password');

    Route::prefix('kepsek')
        ->name('kepsek.')
        ->middleware('role:kepsek')
        ->group(function (): void {
            Route::get('/dashboard', [KepsekDashboardController::class, 'index'])->name('dashboard');
            Route::get('/anekdot', [KepsekCatatanAnekdotController::class, 'index'])->name('anekdot.index');
            Route::get('/{module}', [KepsekDashboardController::class, 'module'])->name('module');
        });

    Route::prefix('guru')
        ->name('guru.')
        ->middleware('role:guru')
        ->group(function (): void {
            Route::get('/dashboard', [GuruDashboardController::class, 'index'])->name('dashboard');
            Route::get('/anekdot', [CatatanAnekdotController::class, 'index'])->name('anekdot.index');
            Route::post('/anekdot', [CatatanAnekdotController::class, 'store'])->name('anekdot.store');
            Route::delete('/anekdot/{catatanAnekdot}', [CatatanAnekdotController::class, 'destroy'])->name('anekdot.destroy');
            Route::get('/{module}', [GuruDashboardController::class, 'module'])->name('module');
        });

    Route::prefix('staff')
        ->name('staff.')
        ->middleware('role:staff')
        ->group(function (): void {
            Route::get('/dashboard', [StaffDashboardController::class, 'index'])->name('dashboard');
            Route::get('/{module}', [StaffDashboardController::class, 'module'])->name('module');
        });
});
