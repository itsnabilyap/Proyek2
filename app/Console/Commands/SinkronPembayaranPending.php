<?php

namespace App\Console\Commands;

use App\Models\Pembayaran;
use App\Services\MidtransService;
use Illuminate\Console\Command;
use Throwable;

/**
 * Tanya ke Midtrans status tagihan yang masih pending (belum lewat batas).
 *
 * Pengganti notifikasi (webhook) Midtrans di hosting yang memblokirnya (InfinityFree):
 * pelanggan yang sudah bayar tetap tercatat lunas walau tidak membuka lagi halaman pembayaran.
 */
class SinkronPembayaranPending extends Command
{
    protected $signature = 'pembayaran:sinkron {--maks=10 : Jumlah tagihan per jalan}';

    protected $description = 'Cek status tagihan Midtrans yang masih pending';

    public function handle(MidtransService $midtrans): int
    {
        $tagihan = Pembayaran::where('status', 'pending')
            // Tagihan lama bisa saja belum punya kedaluwarsa_pada → tetap ikut dicek.
            ->where(fn ($q) => $q->where('kedaluwarsa_pada', '>=', now())->orWhereNull('kedaluwarsa_pada'))
            ->orderBy('updated_at')            // yang paling lama tidak dicek duluan
            ->limit((int) $this->option('maks'))
            ->get();

        foreach ($tagihan as $p) {
            try {
                $midtrans->sinkronkan($p);
                $p->touch();                   // tandai baru dicek
            } catch (Throwable $e) {
                report($e);
            }
        }

        $this->info("{$tagihan->count()} tagihan dicek.");

        return self::SUCCESS;
    }
}
