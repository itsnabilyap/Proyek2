<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class MidtransService
{
    private function api(): PendingRequest
    {
        $base = config('services.midtrans.is_production')
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';

        return Http::baseUrl($base)
            ->withBasicAuth(config('services.midtrans.server_key'), '')
            ->acceptJson()
            ->timeout(20);
    }

    /** Buat tagihan QRIS / BCA VA. */
    public function buatTagihan(Pesanan $pesanan): Pembayaran
    {
        $metode = $pesanan->metode_pembayaran;

        // Baris dibuat dulu (sebelum charge) supaya notifikasi Midtrans yang datang cepat tetap ketemu.
        // Kedaluwarsa diisi sejak awal: kalau penyimpanan hasil charge gagal, tagihan tetap punya
        // batas waktu sehingga bisa dibatalkan scheduler (tidak jadi tagihan "yatim" tanpa kedaluwarsa).
        $pembayaran = $pesanan->pembayaran()->create([
            'order_id_midtrans' => $pesanan->kode_pesanan . '-' . Str::upper(Str::random(5)),
            'metode' => $metode,
            'bank' => $metode === 'va' ? 'bca' : null,
            'jumlah' => $pesanan->total_harga,
            'status' => 'pending',
            'kedaluwarsa_pada' => now()->addDay(),
        ]);

        $body = [
            'transaction_details' => [
                'order_id' => $pembayaran->order_id_midtrans,
                'gross_amount' => $pembayaran->jumlah,
            ],
            'customer_details' => [
                'first_name' => $pesanan->nama_penerima,
                'email' => $pesanan->pelanggan->email,
                'phone' => $pesanan->no_whatsapp,
            ],
            'custom_expiry' => ['expiry_duration' => 24, 'unit' => 'hour'],
        ];

        $body += $metode === 'qris'
            ? ['payment_type' => 'qris', 'qris' => ['acquirer' => 'gopay']]
            : ['payment_type' => 'bank_transfer', 'bank_transfer' => ['bank' => 'bca']];

        try {
            $res = $this->api()->post('/v2/charge', $body);
        } catch (Throwable $e) {
            // Koneksi/timeout: hapus baris lagi, jangan tinggalkan tagihan setengah jadi
            // yang membuat halaman pembayaran pelanggan rusak dan stok terkunci.
            $pembayaran->delete();
            throw $e;
        }

        if (! in_array($res->json('status_code'), ['200', '201'], true)) {
            $pembayaran->delete();
            throw new RuntimeException('Midtrans: ' . ($res->json('status_message') ?? $res->body()));
        }

        $qr = collect($res->json('actions', []))->firstWhere('name', 'generate-qr-code');

        $pembayaran->update([
            'qr_url' => $qr['url'] ?? null,
            'nomor_va' => $res->json('va_numbers.0.va_number'),
            'kedaluwarsa_pada' => $res->json('expiry_time')
                ? Carbon::parse($res->json('expiry_time'), 'Asia/Jakarta')
                : now()->addDay(),
        ]);

        return $pembayaran;
    }

    /** Tanya status ke Midtrans lalu terapkan. Gagal menghubungi Midtrans diabaikan (fail soft). */
    public function sinkronkan(Pembayaran $pembayaran): void
    {
        try {
            $res = $this->api()->get('/v2/' . $pembayaran->order_id_midtrans . '/status');
        } catch (Throwable $e) {
            report($e); // Midtrans tidak bisa dihubungi: status dibiarkan, dicoba lagi lain waktu
            return;
        }

        if ($res->successful() && $res->json('transaction_status')) {
            $this->terapkanStatus($pembayaran, $res->json());
        }
    }

    /** Batalkan tagihan di Midtrans. @return bool true kalau Midtrans memastikan tagihan batal. */
    public function batalkanTagihan(Pembayaran $pembayaran): bool
    {
        try {
            $res = $this->api()->post('/v2/' . $pembayaran->order_id_midtrans . '/cancel');
        } catch (Throwable $e) {
            report($e);

            return false;
        }

        // Selain 2xx (mis. 412 "sudah dibayar / tidak bisa dibatalkan") dianggap gagal:
        // lebih aman tagihan tetap pending daripada ditandai batal padahal masih bisa dibayar.
        return $res->successful();
    }

    /** Satu-satunya tempat status bayar berubah (dipakai webhook + tombol Cek Status). */
    public function terapkanStatus(Pembayaran $pembayaran, array $data): void
    {
        $lunas = null; // pesanan yang baru lunas → dikirimi WA setelah transaksi selesai

        DB::transaction(function () use ($pembayaran, $data, &$lunas) {
            $pembayaran = Pembayaran::lockForUpdate()->findOrFail($pembayaran->id);

            $status = $data['transaction_status'] ?? null;
            $fraud = $data['fraud_status'] ?? 'accept';
            $settlement = in_array($status, ['settlement', 'capture'], true) && $fraud === 'accept';

            if ($pembayaran->status !== 'pending') {
                // Tagihan sudah final (mis. batal karena ganti metode) tetapi Midtrans bilang lunas.
                // Uang tetap masuk, jadi catat di log supaya admin bisa menindaklanjuti.
                if ($settlement) {
                    Log::warning('Pembayaran lunas untuk tagihan yang sudah final', [
                        'order_id' => $pembayaran->order_id_midtrans,
                        'status_tagihan' => $pembayaran->status,
                        'status_pesanan' => $pembayaran->pesanan?->status_pesanan,
                    ]);
                }

                return; // sudah final, notifikasi ulang diabaikan
            }

            if ((int) round((float) ($data['gross_amount'] ?? 0)) !== $pembayaran->jumlah) {
                return; // nominal tidak cocok
            }

            $pesanan = $pembayaran->pesanan()->with('detailPesanan')->first();

            if ($settlement) {
                $pembayaran->update(['status' => 'lunas', 'dibayar_pada' => now()]);
                $pesanan->update(['status_pesanan' => 'dirangkai']);
                $lunas = $pesanan;
            } elseif (in_array($status, ['expire', 'cancel', 'deny', 'failure'], true)) {
                $pembayaran->update(['status' => 'kedaluwarsa']);
                $pesanan->batalkan();
            }
        });

        if ($lunas) {
            app(\App\Services\NotifWa::class)->lunas($lunas->load('pelanggan'));
        }
    }

    /** signature_key = sha512(order_id + status_code + gross_amount + server_key) */
    public function signatureValid(array $data): bool
    {
        $hash = hash('sha512',
            ($data['order_id'] ?? '') . ($data['status_code'] ?? '') . ($data['gross_amount'] ?? '')
            . config('services.midtrans.server_key')
        );

        return hash_equals($hash, (string) ($data['signature_key'] ?? ''));
    }
}