<?php

use App\Http\Controllers\Support\TicketController;
use App\Http\Controllers\Support\TicketImageController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:reseller,isp,user'])->prefix('support')->name('support.')->controller(TicketController::class)->group(function (): void {
    Route::get('/', 'index')->name('index');
    Route::get('/create', 'create')->name('create');
    Route::get('/{ticket}', 'show')->whereNumber('ticket')->name('show');

    Route::middleware('throttle:support')->group(function (): void {
        Route::post('/', 'store')->name('store');
        Route::post('/{ticket}/replies', 'reply')->whereNumber('ticket')->name('reply');
    });
});

Route::get('/support-images/{image}', TicketImageController::class)->middleware('auth')->whereNumber('image')->name('support-images.show');
