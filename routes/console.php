<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('cleanup:expired-otp')->daily();
Schedule::command('cleanup:orphan-images --min-age-hours=24')
    ->dailyAt('02:00')
    ->withoutOverlapping();

// Digest mingguan: setiap Senin pukul 08:00 WIB. Email diantrekan, jadi `queue:work` harus berjalan.
Schedule::command('digest:send-weekly')
    ->weeklyOn(1, '08:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
