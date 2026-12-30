<?php

use App\Http\Controllers\User\DashboardController;
use App\Http\Controllers\User\FavoriteController;
use App\Http\Controllers\User\LiveController;
use App\Http\Controllers\User\OrderController;
use App\Http\Controllers\User\StreamController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:user'])->prefix('user')->name('user.')->group(function (): void {
    Route::get('/live/{channelId?}', LiveController::class)->whereNumber('channelId')->name('live');
    Route::get('/stream', StreamController::class)->middleware('throttle:stream')->name('stream');
    Route::get('/favorites', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::middleware('throttle:favorites')->whereNumber('channelId')->group(function (): void {
        Route::put('/favorites/{channelId}', [FavoriteController::class, 'store'])->name('favorites.store');
        Route::delete('/favorites/{channelId}', [FavoriteController::class, 'destroy'])->name('favorites.destroy');
    });
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/check', [OrderController::class, 'check'])->middleware('throttle:checkout')->name('orders.check');
});
