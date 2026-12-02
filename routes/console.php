<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


Artisan::command('lowongan:nonaktifkan-kedaluwarsa', function () {
    $jumlah = DB::table('job_listings')
        ->where('status', true)
        ->whereNotNull('deadline')
        ->whereDate('deadline', '<', now()->toDateString())
        ->update([
            'status' => false,
            'updated_at' => now(),
        ]);

    $this->info("Berhasil menonaktifkan {$jumlah} lowongan kedaluwarsa.");
})->purpose('Menonaktifkan lowongan yang melewati deadline');

Schedule::command('lowongan:nonaktifkan-kedaluwarsa')
    ->dailyAt('00:05');