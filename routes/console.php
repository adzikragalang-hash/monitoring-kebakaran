<?php

use Illuminate\Support\Facades\Schedule;

// Poll FIRMS frequently; detections are available after NASA publishes them.
Schedule::command('firms:fetch', ['--days' => 2])
    ->everyFiveMinutes()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping(15)
    ->appendOutputTo(storage_path('logs/firms-scheduler.log'));

Schedule::command('himawari:fetch')
    ->everyFiveMinutes()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping(15)
    ->appendOutputTo(storage_path('logs/himawari-scheduler.log'))
    ->when(fn () => filled(config('services.himawari.ftp_user'))
        && filled(config('services.himawari.ftp_password')));

Schedule::command('telegram:poll-commands')
    ->everyMinute()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping(2)
    ->appendOutputTo(storage_path('logs/telegram-scheduler.log'));

Schedule::command('queue:work database --stop-when-empty --queue=regions,default --tries=4 --timeout=55 --max-time=50')
    ->everyMinute()
    ->withoutOverlapping(2)
    ->appendOutputTo(storage_path('logs/area-classification-worker.log'));