<?php

use App\Http\Controllers\DeployWebhookController;
use App\Http\Controllers\Site\ChannelController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\PackageController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/channels', ChannelController::class)->name('channels');
Route::get('/packages', PackageController::class)->name('packages');

// GitHub has no session or CSRF token. It signs its requests instead.
Route::post('/deploy', DeployWebhookController::class)->withoutMiddleware('web')->middleware('throttle:30,1')->name('deploy');
