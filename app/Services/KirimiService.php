<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Kirim pesan WhatsApp lewat kirimi.id (nomor toko yang sudah di-scan di dashboard Kirimi).
 * Kredensial di .env: KIRIMI_USER_CODE, KIRIMI_SECRET, KIRIMI_DEVICE_ID.
 *
 * Gagal kirim tidak pernah menggagalkan proses website (pesanan, pembayaran, dll):
 * error hanya dicatat di storage/logs/laravel.log.
 */
class KirimiService
{
    /** Kredensial sudah diisi semua? */
    public function aktif(): bool
    {
        $c = config('services.kirimi');

        return filled($c['user_code']) && filled($c['secret']) && filled($c['device_id']);
    }

    /** 08xx / +628xx / 8xx → 628xx */
    public static function nomor(?string $hp): ?string
    {
        $angka = preg_replace('/\D/', '', (string) $hp);

        return match (true) {
            $angka === ''                 => null,
            str_starts_with($angka, '62') => $angka,
            str_starts_with($angka, '0')  => '62' . substr($angka, 1),
            str_starts_with($angka, '8')  => '62' . $angka,
            default                       => $angka,
        };
    }

    /**
     * Kirim sekarang dan tunggu hasilnya.
     * @return array{0: bool, 1: string} [berhasil?, pesan dari Kirimi / alasan gagal]
     */
    public function kirim(?string $hp, string $pesan): array
    {
        if (! $this->aktif()) {
            return [false, 'Kirimi belum diatur (KIRIMI_* di .env masih kosong).'];
        }
        if (! $no = self::nomor($hp)) {
            return [false, 'Nomor WhatsApp kosong.'];
        }

        $c = config('services.kirimi');

        try {
            $res = Http::timeout(20)->acceptJson()->post(rtrim($c['base_url'], '/') . '/v1/send-message', [
                'user_code' => $c['user_code'],
                'secret'    => $c['secret'],
                'device_id' => $c['device_id'],
                'receiver'  => $no,
                'message'   => $pesan,
            ]);

            // Kirimi: cek field "success", bukan hanya kode HTTP
            if ($res->json('success') === true) {
                return [true, (string) ($res->json('message') ?? 'Terkirim')];
            }

            $alasan = (string) ($res->json('message') ?? "HTTP {$res->status()}");
            Log::warning('Kirimi gagal', ['ke' => $no, 'status' => $res->status(), 'alasan' => $alasan]);

            return [false, $alasan];
        } catch (Throwable $e) {
            Log::warning('Kirimi tidak bisa dihubungi', ['ke' => $no, 'error' => $e->getMessage()]);

            return [false, 'Kirimi tidak bisa dihubungi.'];
        }
    }

    /** Kirim setelah halaman selesai tampil (pelanggan/admin tidak ikut menunggu). */
    public function kirimNanti(?string $hp, string $pesan): void
    {
        if (! $this->aktif()) {
            return;
        }

        app()->terminating(fn () => $this->kirim($hp, $pesan));
    }
}
