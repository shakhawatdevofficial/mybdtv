<?php

use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\CampaignController;
use App\Http\Controllers\Admin\ChannelCategoryController;
use App\Http\Controllers\Admin\ChannelCategoryFlagController;
use App\Http\Controllers\Admin\ChannelController;
use App\Http\Controllers\Admin\ChannelFlagController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MailSettingController;
use App\Http\Controllers\Admin\SubscriberController;
use App\Http\Controllers\Admin\TestMailController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserStatusController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::patch('/users/{user}/status', UserStatusController::class)->name('users.status');
    Route::resource('users', UserController::class)->except('show');
    Route::patch('/channel-categories/{channel_category}/flags', ChannelCategoryFlagController::class)->name('channel-categories.flags');
    Route::resource('channel-categories', ChannelCategoryController::class)->except('show');
    Route::patch('/channels/{channel}/flags', ChannelFlagController::class)->name('channels.flags');
    Route::resource('channels', ChannelController::class)->except('show');
    Route::get('/mail-settings', [MailSettingController::class, 'edit'])->name('mail-settings.edit');
    Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
    Route::resource('subscribers', SubscriberController::class)->only(['index', 'destroy']);
    Route::get('/campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
    Route::middleware('throttle:account')->group(function (): void {
        Route::post('/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
        Route::post('/campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
        Route::post('/campaigns/preview', [CampaignController::class, 'preview'])->name('campaigns.preview');
        Route::put('/mail-settings', [MailSettingController::class, 'update'])->name('mail-settings.update');
        Route::post('/mail-settings/test', TestMailController::class)->name('mail-settings.test');
    });
});
