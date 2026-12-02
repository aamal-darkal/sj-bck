<?php

use App\Http\Controllers\ProviderBookingController;
use App\Http\Controllers\ProviderIndexController;
use App\Http\Controllers\ProviderPageController;
use App\Http\Controllers\ProviderSessionController;
use App\Http\Middleware\EnsureProviderLoggedIn;
use Illuminate\Support\Facades\Route;

Route::get('/', ProviderIndexController::class)->name('index');

Route::prefix('p/{provider:slug}')->group(function (): void {
    Route::get('/', [ProviderPageController::class, 'show'])->name('provider.show');
    Route::post('login', [ProviderSessionController::class, 'store'])->name('provider.login');
    Route::post('logout', [ProviderSessionController::class, 'destroy'])->name('provider.logout');

    Route::post('bookings/{reference}/decision', [ProviderBookingController::class, 'decide'])
        ->middleware(EnsureProviderLoggedIn::class)
        ->name('provider.decide');
});
