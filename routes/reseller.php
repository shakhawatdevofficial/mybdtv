<?php

use App\Http\Controllers\Reseller\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:reseller'])->prefix('reseller')->name('reseller.')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
});
