<?php

use App\Http\Controllers\BookingController;
use App\Http\Middleware\AuthenticateProvider;
use Illuminate\Support\Facades\Route;

Route::prefix('providers/{provider}')->middleware(AuthenticateProvider::class)->group(function (): void {
    Route::post('services/{service}/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('bookings/{reference}', [BookingController::class, 'show'])->name('bookings.show');
    Route::post('bookings/{reference}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
});
