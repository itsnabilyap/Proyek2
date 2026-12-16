<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Pengganti cron untuk hosting tanpa cron (InfinityFree).
 *
 * Paling cepat sekali per menit, setelah halaman selesai dikirim ke pengunjung, jalankan:
 * cek tagihan pending ke Midtrans, batalkan pesanan lewat batas, dan WA pengingat bayar.
 * Jadi tugas berjalan selama ada yang membuka website (pelanggan atau admin).
 *
 * Aktif hanya kalau .env berisi TUGAS_SAAT_DIBUKA=true. Di laptop pakai "php artisan schedule:work".
 */
class JalankanTugasOtomatis
{
    private const PERINTAH = [
        'pembayaran:sinkron',
        'pesanan:batalkan-kedaluwarsa',
        'pesanan:ingatkan-bayar',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    /** Dipanggil Laravel setelah respons terkirim, jadi pengunjung tidak ikut menunggu. */
    public function terminate(Request $request, Response $response): void
    {
        if (! config('app.tugas_saat_dibuka') || ! Cache::add('tugas-otomatis', now()->timestamp, 60)) {
            return;
        }

        foreach (self::PERINTAH as $perintah) {
            try {
                Artisan::call($perintah);
            } catch (Throwable $e) {
                report($e);
            }
        }
    }
}
