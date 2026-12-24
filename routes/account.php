<?php

use App\Http\Controllers\Account\NotificationController;
use App\Http\Controllers\Account\PasswordController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Account\ProfilePhotoController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('account')->name('account.')->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');

    Route::middleware('throttle:account')->group(function (): void {
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::post('/photo', [ProfilePhotoController::class, 'store'])->name('photo.store');
        Route::delete('/photo', [ProfilePhotoController::class, 'destroy'])->name('photo.destroy');
        Route::put('/password', [PasswordController::class, 'update'])->name('password.update');
    });
});

Route::middleware('auth')->prefix('notifications')->name('notifications.')->controller(NotificationController::class)->group(function (): void {
    Route::get('/', 'index')->name('index');
    Route::get('/recent', 'recent')->name('recent');
    Route::post('/read-all', 'readAll')->name('read-all');
    Route::delete('/', 'clear')->name('clear');
    Route::post('/{notification}/read', 'read')->whereUuid('notification')->name('read');
    Route::delete('/{notification}', 'destroy')->whereUuid('notification')->name('destroy');
});
