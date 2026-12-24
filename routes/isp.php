<?php

use App\Http\Controllers\Isp\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:isp'])->prefix('isp')->name('isp.')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
});
