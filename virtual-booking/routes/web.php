<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::post('/bookings/{booking}/decision', [DashboardController::class, 'decide'])->name('dashboard.decide');
