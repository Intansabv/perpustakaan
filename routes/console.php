<?php

use App\Http\Controllers\Api\ReturnController;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('borrowings:mark-overdue', function () {
    $count = ReturnController::markOverdue();
    $this->info("{$count} peminjaman ditandai terlambat.");
})->purpose('Tandai peminjaman yang lewat jatuh tempo sebagai terlambat');

// Jalankan tiap hari jam 00:05 (aktifkan scheduler di server dgn cron: php artisan schedule:run)
Schedule::command('borrowings:mark-overdue')->dailyAt('00:05');
