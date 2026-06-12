<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Console\Commands\AutoAlpaCommand;

// Command bawaan Laravel (sudah ada, biarkan)
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// 🔥 TAMBAHAN: Schedule Auto Alpa setiap menit
Schedule::command(AutoAlpaCommand::class)->everyMinute();
