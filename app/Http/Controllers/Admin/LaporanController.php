<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailPesanan;
use App\Models\Pengeluaran;
use App\Models\Pesanan;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan penjualan.
 * Periode: ?periode=7hari|bulan_ini|... atau ?dari=YYYY-MM-DD&sampai=YYYY-MM-DD
 */
class LaporanController extends Controller
{
    /** Pesanan yang dihitung sebagai penjualan (sudah dibayar, tidak batal). */
    public const LUNAS = ['dirangkai', 'siap_diambil', 'siap_dikirim', 'dikirim', 'selesai'];

    public const PERIODE = \App\Support\Periode::PILIHAN;

    public function index(Request $request): View
    {
        [$dari, $sampai, $periode] = $this->periode($request);

        return view('admin.laporan.index', array_merge($this->penjualan($dari, $sampai), compact('dari', 'sampai', 'periode')));
    }

    public function ekspor(Request $request): StreamedResponse
    {
        [$dari, $sampai] = $this->periode($request);
        $nama = "laporan-penjualan-{$dari->format('Y-m-d')}_{$sampai->format('Y-m-d')}.csv";

        return response()->streamDownload(function () use ($dari, $sampai) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF"); // BOM supaya Excel membaca UTF-8
            $tulis = fn (array $baris) => fputcsv($f, $baris, ';');

            $tulis(['Laporan Penjualan', $dari->format('d/m/Y') . ' - ' . $sampai->format('d/m/Y')]);
            $tulis([]);

            $pendapatan = (int) Pesanan::whereIn('status_pesanan', self::LUNAS)->whereBetween('created_at', [$dari, $sampai])->sum('total_harga');
            $pengeluaran = (int) Pengeluaran::whereBetween('tanggal', [$dari->toDateTimeString(), $sampai->toDateTimeString()])->sum('nominal');
            $tulis(['Pendapatan', $pendapatan]);
            $tulis(['Pengeluaran', $pengeluaran]);
            $tulis(['Laba bersih', $pendapatan - $pengeluaran]);
            $tulis([]);

            $tulis(['No. Pesanan', 'Tanggal', 'Pelanggan', 'Produk', 'Cara Terima', 'Pembayaran', 'Subtotal', 'Ongkir', 'Total', 'Status']);
            foreach ($this->transaksi($dari, $sampai)->with(['pelanggan', 'detailPesanan'])->get() as $p) {
                $tulis([
                    $p->kode_pesanan,
                    $p->created_at->format('d/m/Y H:i'),
                    $p->pelanggan?->name ?? $p->nama_penerima,
                    $p->detailPesanan->map(fn ($d) => "{$d->nama_produk} ({$d->ukuran_lengkap}) x{$d->jumlah}")->implode(', '),
                    $p->metode_pengiriman === 'pickup' ? 'Pick up' : 'Kurir',
                    $p->metode_pembayaran === 'qris' ? 'QRIS' : 'VA BCA',
                    $p->subtotal, $p->ongkir, $p->total_harga,
                    PesananController::STATUS[$p->status_pesanan][0] ?? $p->status_pesanan,
                ]);
            }
            fclose($f);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /* ================================================================
       PENJUALAN
       ================================================================ */
    private function penjualan(Carbon $dari, Carbon $sampai): array
    {
        $lunas = Pesanan::whereIn('status_pesanan', self::LUNAS)->whereBetween('created_at', [$dari, $sampai]);

        // Periode sebelumnya dengan panjang yang sama, untuk perbandingan naik/turun
        $hari = $dari->diffInDays($sampai) + 1;
        $pendapatanLalu = (int) Pesanan::whereIn('status_pesanan', self::LUNAS)
            ->whereBetween('created_at', [$dari->copy()->subDays($hari), $dari->copy()->subSecond()])
            ->sum('total_harga');

        $pendapatan = (int) (clone $lunas)->sum('total_harga');
        $jumlahPesanan = (clone $lunas)->count();
        $buket = (int) DetailPesanan::whereIn('pesanan_id', (clone $lunas)->select('id'))->sum('jumlah');

        $ringkas = [
            'pendapatan' => $pendapatan,
            'pesanan'    => $jumlahPesanan,
            'buket'      => $buket,
            'rata'       => $jumlahPesanan ? intdiv($pendapatan, $jumlahPesanan) : 0,
            'batal'      => Pesanan::where('status_pesanan', 'dibatalkan')->whereBetween('created_at', [$dari, $sampai])->count(),
            'perubahan'  => $pendapatanLalu ? round(($pendapatan - $pendapatanLalu) / $pendapatanLalu * 100) : null,
        ];

        // Pengeluaran toko di periode yang sama (jam ikut, aman untuk MySQL & SQLite)
        $keluar = Pengeluaran::whereBetween('tanggal', [$dari->toDateTimeString(), $sampai->toDateTimeString()]);
        $ringkas['pengeluaran'] = (int) (clone $keluar)->sum('nominal');
        $ringkas['catatan']     = (clone $keluar)->count();
        $ringkas['laba']        = $pendapatan - $ringkas['pengeluaran'];

        // Grafik: per hari (≤ 62 hari) atau per bulan (lebih panjang)
        $perBulan = $hari > 62;
        $format = $perBulan ? 'Y-m' : 'Y-m-d';
        $harian = (clone $lunas)->get(['created_at', 'total_harga'])
            ->groupBy(fn ($p) => $p->created_at->format($format))
            ->map->sum('total_harga');

        $transaksiHarian = (clone $lunas)->get(['created_at'])
            ->groupBy(fn ($p) => $p->created_at->format($format))
            ->map->count();

        $keluarPer = (clone $keluar)->get(['tanggal', 'nominal'])
            ->groupBy(fn ($p) => $p->tanggal->format($format))
            ->map->sum('nominal');

        $grafik = collect(CarbonPeriod::create($perBulan ? $dari->copy()->startOfMonth() : $dari->copy(), $perBulan ? '1 month' : '1 day', $sampai))
            ->map(fn ($t) => [
                'label'     => $perBulan ? $t->translatedFormat('M y') : $t->translatedFormat('j M'),
                'lengkap'   => $perBulan ? $t->translatedFormat('F Y') : $t->translatedFormat('j F Y'),
                'nilai'     => (int) ($harian[$t->format($format)] ?? 0),
                'keluar'    => (int) ($keluarPer[$t->format($format)] ?? 0),
                'transaksi' => (int) ($transaksiHarian[$t->format($format)] ?? 0),
            ])
            ->unique('label')->values();

        $terlaris = DetailPesanan::whereIn('pesanan_id', (clone $lunas)->select('id'))
            ->selectRaw('nama_produk, sum(jumlah) as buket, sum(harga * jumlah) as pendapatan')
            ->groupBy('nama_produk')->orderByDesc('buket')->take(5)->get();

        $bayar = (clone $lunas)->selectRaw('metode_pembayaran as kunci, count(*) as jumlah, sum(total_harga) as total')
            ->groupBy('metode_pembayaran')->get()->keyBy('kunci');
        $terima = (clone $lunas)->selectRaw('metode_pengiriman as kunci, count(*) as jumlah')
            ->groupBy('metode_pengiriman')->pluck('jumlah', 'kunci');

        $transaksi = $this->transaksi($dari, $sampai)->paginate(10)->withQueryString();       // layar
        $cetak = $this->transaksi($dari, $sampai)->with(['pelanggan', 'detailPesanan'])->get(); // cetak: semua

        return compact('ringkas', 'grafik', 'perBulan', 'terlaris', 'bayar', 'terima', 'transaksi', 'cetak');
    }

    /** Semua pesanan di periode (termasuk belum bayar & batal), terbaru dulu. */
    private function transaksi(Carbon $dari, Carbon $sampai)
    {
        return Pesanan::whereBetween('created_at', [$dari, $sampai])->latest();
    }

    /* ================================================================
       PERIODE
       ================================================================ */
    /** @return array{Carbon, Carbon, string} [dari 00:00, sampai 23:59, kunci periode atau 'custom'] */
    private function periode(Request $r): array
    {
        return \App\Support\Periode::dari($r);   // dipakai bersama halaman Pengeluaran
    }
}
