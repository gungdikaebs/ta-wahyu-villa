<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('app:reconcile-payments')
    ->everyMinute()
    ->withoutOverlapping(10);

Schedule::command('app:invite-stay-reviews')
    ->hourly()
    ->timezone(config('app.villa_timezone'))
    ->withoutOverlapping(30);
