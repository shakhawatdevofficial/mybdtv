<?php

use App\Http\Controllers\User\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:user'])->prefix('user')->name('user.')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
});
