<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;

Schedule::command('app:process-scheduled-journals')->daily();

// Tutup Buku Bulanan Otomatis: Menutup periode bulan sebelumnya ke Laba Tahun Berjalan (311301001) setiap tanggal 1 pukul 00:05
Schedule::command('app:monthly-closing')
    ->monthlyOn(1, '00:05')
    ->name('monthly-closing-auto-first-of-month');

// Tutup Buku Akhir Tahun: Pemindahan Laba Tahun Berjalan ke Laba Ditahan setiap 31 Desember 23:59
Schedule::command('app:year-end-closing')
    ->yearlyOn(12, 31, '23:59')
    ->name('year-end-closing-31-dec');

// Otomasi Produk Fokus: Cek kadaluarsa setiap jam & evaluasi rule setiap malam
Schedule::command('focus-products:expire')->hourly();
Schedule::command('focus-products:evaluate')->dailyAt('01:00');

