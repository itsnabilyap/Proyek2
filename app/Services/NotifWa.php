<?php

namespace App\Services;

use App\Models\Custom;
use App\Models\Pengaturan;
use App\Models\Pesanan;
use Illuminate\Support\Carbon;

/**
 * Isi pesan WhatsApp otomatis ke pelanggan. Semua teks notifikasi ada di file ini,
 * jadi kalau mau mengubah kalimat cukup di sini.
 *
 * Dikirim ke nomor HP akun pelanggan (yang memesan). Kalau kosong, ke nomor di form checkout.
 */
class NotifWa
{
    /** Batas bayar pesanan tanpa tagihan = dibuat + 24 jam (sama dengan BatalkanPesananKedaluwarsa). */
    public const BATAS_JAM = 24;

    public function __construct(private KirimiService $kirimi) {}

    /** #2 Pesanan baru dibuat (menunggu pembayaran). */
    public function pesananDibuat(Pesanan $p): void
    {
        $this->kirimNanti($p, implode("\n", [
            "Halo {$this->nama($p)}, terima kasih sudah memesan di {$this->toko()} 💐",
            '',
            "No. pesanan: *{$p->kode_pesanan}*",
            $this->daftarItem($p),
            'Total: *' . $this->rp($p->total_harga) . '*',
            '',
            'Selesaikan pembayaran sebelum *' . $this->jam($this->batasBayar($p)) . '* supaya pesanan tidak batal otomatis:',
            route('pembayaran.show', $p),
        ]));
    }

    /** #3 Pembayaran lunas. */
    public function lunas(Pesanan $p): void
    {
        $this->kirimNanti($p, implode("\n", [
            "Pembayaran pesanan *{$p->kode_pesanan}* sudah kami terima ✅",
            'Total: ' . $this->rp($p->total_harga),
            '',
            'Buket kamu mulai dirangkai untuk ' . ($p->metode_pengiriman === 'pickup' ? 'diambil' : 'dikirim') . " {$this->jadwal($p)}.",
            'Pantau statusnya di: ' . route('pesanan.index'),
        ]));
    }

    /** #4 Status berubah oleh admin. Status lain (mis. dibatalkan) tidak dikirimi pesan. */
    public function statusBerubah(Pesanan $p): void
    {
        $isi = match ($p->status_pesanan) {
            'siap_diambil' => "Buket pesanan *{$p->kode_pesanan}* sudah *siap diambil* 🎉\n"
                            . "Jadwal ambil: {$this->jadwal($p)}."
                            . (($alamat = Pengaturan::ambil('alamat')) ? "\nAlamat: {$alamat}" : ''),
            'siap_dikirim' => "Buket pesanan *{$p->kode_pesanan}* sudah selesai dirangkai dan *siap dikirim* ke {$p->nama_penerima}.",
            'dikirim'      => "Pesanan *{$p->kode_pesanan}* sedang *dalam perjalanan* 🛵\nKurir menuju: {$p->alamat}",
            'selesai'      => "Pesanan *{$p->kode_pesanan}* sudah *selesai*. Terima kasih sudah memesan di {$this->toko()} 🌷\n"
                            . 'Kami senang sekali kalau kamu mau memberi ulasan: ' . route('pesanan.index', ['status' => 'selesai']),
            default        => null,
        };

        if ($isi) {
            $this->kirimNanti($p, "Halo {$this->nama($p)},\n{$isi}");
        }
    }

    /**
     * Request custom disetujui + harga final. Dikirim langsung supaya admin tahu hasilnya.
     * @return array{0: bool, 1: string}
     */
    public function customDisetujui(Custom $c): array
    {
        return $this->kirimi->kirim($c->no_whatsapp, implode("\n", [
            "Halo {$c->nama_pemesan}, kabar baik dari {$this->toko()} 💐",
            '',
            "Request custom *#{$c->id}* kamu *disetujui*.",
            "Jenis: {$c->jenis_bucket}",
            'Harga final: *' . $this->rp((int) $c->harga_final) . '*',
            'Dibutuhkan: ' . $c->tanggal_dibutuhkan->translatedFormat('l, j F Y'),
            '',
            'Lanjutkan pembayaran di sini (login dulu kalau diminta):',
            route('checkout.index', ['custom' => $c->id]),
            '',
            'Ada yang mau diubah? Balas saja pesan ini.',
        ]));
    }

    /** #5 Pengingat bayar (dikirim langsung, dipakai command scheduler). @return bool terkirim? */
    public function pengingatBayar(Pesanan $p, Carbon $batas): bool
    {
        [$ok] = $this->kirimi->kirim($this->nomor($p), implode("\n", [
            "Halo {$this->nama($p)}, pengingat dari {$this->toko()} ⏰",
            '',
            "Pesanan *{$p->kode_pesanan}* (" . $this->rp($p->total_harga) . ') belum dibayar.',
            'Batas bayar: *' . $this->jam($batas) . '* (sekitar ' . max(1, (int) ceil(now()->diffInMinutes($batas))) . ' menit lagi).',
            'Setelah itu pesanan batal otomatis dan stok dilepas.',
            '',
            'Bayar di sini: ' . route('pembayaran.show', $p),
        ]));

        return $ok;
    }

    /** Batas bayar: dari tagihan Midtrans yang masih pending, atau dibuat + 24 jam. */
    public function batasBayar(Pesanan $p): Carbon
    {
        $tagihan = $p->pembayaran()->where('status', 'pending')->latest('id')->value('kedaluwarsa_pada');

        return $tagihan ? Carbon::parse($tagihan) : $p->created_at->copy()->addHours(self::BATAS_JAM);
    }

    /* ---------- bantuan ---------- */

    private function kirimNanti(Pesanan $p, string $pesan): void
    {
        $this->kirimi->kirimNanti($this->nomor($p), $pesan);
    }

    private function nomor(Pesanan $p): ?string
    {
        return $p->pelanggan?->no_hp ?: $p->no_whatsapp;
    }

    private function nama(Pesanan $p): string
    {
        return $p->pelanggan?->name ?: $p->nama_penerima;
    }

    private function toko(): string
    {
        return Pengaturan::ambil('nama_toko', '@bucket.imy');
    }

    private function daftarItem(Pesanan $p): string
    {
        return $p->detailPesanan->map(fn ($d) => "• {$d->nama_produk} ({$d->nama_ukuran}) x{$d->jumlah}")->implode("\n");
    }

    private function jadwal(Pesanan $p): string
    {
        return $p->tanggal->translatedFormat('l, j F Y') . ", {$p->slot_waktu}";
    }

    private function jam(Carbon $w): string
    {
        return $w->translatedFormat('j F Y, H.i') . ' WIB';
    }

    private function rp(int $n): string
    {
        return 'Rp' . number_format($n, 0, ',', '.');
    }
}
