<?php

namespace App\Console\Commands;

use App\Models\Pesanan;
use App\Services\KirimiService;
use App\Services\NotifWa;
use Illuminate\Console\Command;

/**
 * Kirim WA pengingat ke pelanggan 30 menit sebelum batas bayar habis.
 * Dijalankan tiap menit lewat scheduler (lihat routes/console.php). Satu pesanan cuma diingatkan sekali.
 */
class IngatkanPembayaran extends Command
{
    protected $signature = 'pesanan:ingatkan-bayar';

    protected $description = 'Kirim pengingat WhatsApp untuk pesanan yang batas bayarnya tinggal 30 menit';

    private const MENIT_SEBELUM = 30;

    public function handle(KirimiService $kirimi, NotifWa $notif): int
    {
        if (! $kirimi->aktif()) {
            return self::SUCCESS; // Kirimi belum diatur: diam saja
        }

        // Batas bayar paling cepat = dibuat + 24 jam, jadi pesanan yang lebih muda dari 23,5 jam pasti belum waktunya.
        $calon = Pesanan::where('status_pesanan', 'menunggu_pembayaran')
            ->whereNull('pengingat_bayar_at')
            ->where('created_at', '<=', now()->subHours(NotifWa::BATAS_JAM)->addMinutes(self::MENIT_SEBELUM))
            ->with('pelanggan')
            ->get();

        $terkirim = 0;
        foreach ($calon as $p) {
            $batas = $notif->batasBayar($p);

            if ($batas->isPast() || $batas->gt(now()->addMinutes(self::MENIT_SEBELUM))) {
                continue; // sudah lewat (akan dibatalkan command lain) atau belum waktunya
            }

            // Ditandai walau gagal kirim, supaya nomor yang salah tidak dicoba terus tiap menit
            $terkirim += (int) $notif->pengingatBayar($p, $batas);
            $p->forceFill(['pengingat_bayar_at' => now()])->saveQuietly();
        }

        $this->info("Pengingat terkirim: {$terkirim}");

        return self::SUCCESS;
    }
}
