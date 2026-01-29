<?php

use App\Jobs\SendLowStockAlerts;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Console Commands & Scheduled Tasks
|--------------------------------------------------------------------------
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Send low stock alerts daily at 7 AM
Schedule::job(new SendLowStockAlerts)->dailyAt('07:00');

// Optional: Send alerts twice daily (morning and afternoon)
// Schedule::job(new SendLowStockAlerts)->twiceDaily(7, 15);
