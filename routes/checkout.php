<?php

use App\Http\Controllers\Checkout\CheckoutController;
use App\Http\Controllers\Checkout\PaymentReturnController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'customer', 'throttle:checkout'])->group(function (): void {
    Route::get('/checkout/{package:slug}', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout/{package:slug}', [CheckoutController::class, 'store'])->name('checkout.store');
});

// The session may have ended while the customer was paying, so this works without signing in.
Route::get('/payments/return/{order}', PaymentReturnController::class)->middleware('throttle:30,1')->name('payments.return');
