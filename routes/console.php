<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('presensi:tandai-alpa')
    ->dailyAt('23:55')
    ->weekdays()
    ->withoutOverlapping();

Schedule::command('jadwal:kirim-pengingat')
    ->everyMinute()
    ->withoutOverlapping();
