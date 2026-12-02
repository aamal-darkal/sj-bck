<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProviderPageController;
use App\Http\Controllers\ProviderSessionController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::post('/bookings/{booking}/decision', [DashboardController::class, 'decide'])->name('dashboard.decide');

Route::prefix('p/{provider:slug}')->group(function (): void {
    Route::get('/', [ProviderPageController::class, 'show'])->name('provider.show');
    Route::post('login', [ProviderSessionController::class, 'store'])->name('provider.login');
    Route::post('logout', [ProviderSessionController::class, 'destroy'])->name('provider.logout');
});
