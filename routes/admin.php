<?php

use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\CampaignController;
use App\Http\Controllers\Admin\ChannelCategoryController;
use App\Http\Controllers\Admin\ChannelCategoryExportController;
use App\Http\Controllers\Admin\ChannelCategoryFlagController;
use App\Http\Controllers\Admin\ChannelCategoryImportController;
use App\Http\Controllers\Admin\ChannelController;
use App\Http\Controllers\Admin\ChannelExportController;
use App\Http\Controllers\Admin\ChannelFlagController;
use App\Http\Controllers\Admin\ChannelImportController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MailSettingController;
use App\Http\Controllers\Admin\PaymentGatewayController;
use App\Http\Controllers\Admin\SmsSettingController;
use App\Http\Controllers\Admin\SubscriberController;
use App\Http\Controllers\Admin\TestMailController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserExportController;
use App\Http\Controllers\Admin\UserStatusController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/users/export', UserExportController::class)->name('users.export');
    Route::patch('/users/{user}/status', UserStatusController::class)->name('users.status');
    Route::resource('users', UserController::class)->except('show');
    Route::patch('/channel-categories/{channel_category}/flags', ChannelCategoryFlagController::class)->name('channel-categories.flags');
    Route::get('/channel-categories/export', ChannelCategoryExportController::class)->name('channel-categories.export');
    Route::get('/channel-categories/import', [ChannelCategoryImportController::class, 'create'])->name('channel-categories.import.create');
    Route::get('/channel-categories/import/sample', [ChannelCategoryImportController::class, 'sample'])->name('channel-categories.import.sample');
    Route::resource('channel-categories', ChannelCategoryController::class)->except('show');
    Route::patch('/channels/{channel}/flags', ChannelFlagController::class)->name('channels.flags');
    Route::get('/channels/export', ChannelExportController::class)->name('channels.export');
    Route::get('/channels/import', [ChannelImportController::class, 'create'])->name('channels.import.create');
    Route::get('/channels/import/sample', [ChannelImportController::class, 'sample'])->name('channels.import.sample');
    Route::resource('channels', ChannelController::class)->except('show');
    Route::get('/mail-settings', [MailSettingController::class, 'edit'])->name('mail-settings.edit');
    Route::get('/sms-settings', [SmsSettingController::class, 'edit'])->name('sms-settings.edit');
    Route::get('/payment-gateway', [PaymentGatewayController::class, 'edit'])->name('payment-gateway.edit');
    Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
    Route::resource('subscribers', SubscriberController::class)->only(['index', 'destroy']);
    Route::get('/campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
    Route::middleware('throttle:account')->group(function (): void {
        Route::post('/channel-categories/import', [ChannelCategoryImportController::class, 'store'])->name('channel-categories.import.store');
        Route::post('/channels/import', [ChannelImportController::class, 'store'])->name('channels.import.store');
        Route::post('/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
        Route::post('/campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
        Route::post('/campaigns/preview', [CampaignController::class, 'preview'])->name('campaigns.preview');
        Route::put('/sms-settings', [SmsSettingController::class, 'update'])->name('sms-settings.update');
        Route::post('/sms-settings/balance', [SmsSettingController::class, 'balance'])->name('sms-settings.balance');
        Route::post('/sms-settings/test', [SmsSettingController::class, 'test'])->name('sms-settings.test');
        Route::put('/payment-gateway', [PaymentGatewayController::class, 'update'])->name('payment-gateway.update');
        Route::post('/payment-gateway/test', [PaymentGatewayController::class, 'test'])->name('payment-gateway.test');
        Route::put('/mail-settings', [MailSettingController::class, 'update'])->name('mail-settings.update');
        Route::post('/mail-settings/test', TestMailController::class)->name('mail-settings.test');
    });
});
