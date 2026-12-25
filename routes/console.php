<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

$backupTime = (string) config('backup.schedule_time', '03:20');
if (preg_match('/^\d{1,2}:\d{2}$/', $backupTime) !== 1) {
    $backupTime = '03:20';
}

Schedule::command('baharfc:backup --type=all')
    ->dailyAt($backupTime)
    ->withoutOverlapping();
