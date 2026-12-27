<?php

use App\Support\DeployRequest;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('app:deploy')->everyMinute()->when(fn (): bool => DeployRequest::isWaiting())->evenInMaintenanceMode();
