<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Tiap menit: cek tagihan Midtrans yang masih pending (cadangan kalau notifikasi Midtrans tidak sampai)
Schedule::command('pembayaran:sinkron')->everyMinute()->withoutOverlapping();

// Tiap menit: batalkan pesanan yang lewat batas bayar + kembalikan stok
Schedule::command('pesanan:batalkan-kedaluwarsa')->everyMinute()->withoutOverlapping();

// Tiap menit: WA pengingat bayar 30 menit sebelum batas (butuh KIRIMI_* di .env)
Schedule::command('pesanan:ingatkan-bayar')->everyMinute()->withoutOverlapping();
