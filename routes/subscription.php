<?php

use App\Http\Controllers\Subscription\SubscriptionController;
use Illuminate\Support\Facades\Route;

Route::name('subscription.')->controller(SubscriptionController::class)->group(function (): void {
    Route::post('/subscribe', 'store')->middleware('throttle:subscribe')->name('store');

    Route::middleware('signed')->group(function (): void {
        Route::get('/subscribe/confirm', 'showConfirm')->name('confirm');
        Route::post('/subscribe/confirm', 'confirm')->name('confirm.store');
        Route::get('/unsubscribe', 'showUnsubscribe')->name('unsubscribe');
        Route::post('/unsubscribe', 'unsubscribe')->name('unsubscribe.store');
    });
});
