<?php

namespace App\Http\Controllers;

use App\Models\Keranjang;
use App\Models\Produk;
use App\Models\UkuranProduk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KeranjangController extends Controller
{
    public function index(Request $request): View
    {
        $items = $request->user()->keranjang()
            ->with(['ukuran.produk.kategori', 'ukuran.produk.ukuran'])
            ->latest()
            ->get();

        return view('pelanggan.keranjang.index', compact('items'));
    }

    /** Dipakai nanti oleh tombol "Tambah ke Keranjang" di halaman detail produk. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ukuran_produk_id' => ['required', 'exists:ukuran_produk,id'],
            'jumlah'           => ['required', 'integer', 'min:1', 'max:20'],
            'kartu_ucapan'     => ['nullable', 'string', 'max:300'],
        ]);

        // Varian wajib dipilih kalau produknya punya varian, dan harus salah satu pilihannya.
        $produk = \App\Models\UkuranProduk::findOrFail($data['ukuran_produk_id'])->produk;

        if (! $produk || $produk->trashed()) {
            return back()->withInput()->withErrors(['jumlah' => 'Produk ini sudah tidak dijual.']);
        }

        $data += $request->validate([
            'varian' => $produk->punyaVarian()
                ? ['required', Rule::in($produk->varian_pilihan)]
                : ['exclude'],
        ], [
            'varian.required' => 'Pilih ' . strtolower((string) $produk->varian_judul) . ' dulu.',
            'varian.in'       => 'Pilihan ' . strtolower((string) $produk->varian_judul) . ' tidak tersedia.',
        ]);

        // Warna bunga & kertas: diketik bebas dalam satu kolom (bucket uang tidak memakai warna)
        if ($produk->pakaiWarna()) {
            $warna = $request->validate(
                ['warna' => ['nullable', 'string', 'max:100']],
                ['warna.max' => 'Warna bunga & kertas maksimal 100 karakter.'],
            )['warna'] ?? null;
            $data['warna'] = $warna ? trim(preg_replace('/\s+/', ' ', $warna)) : null;   // jadi satu baris
        }

        // Produk + ukuran + varian + warna + ucapan yang sama digabung, jumlahnya ditambah.
        $item = $request->user()->keranjang()
            ->where('ukuran_produk_id', $data['ukuran_produk_id'])
            ->where('varian', $data['varian'] ?? null)
            ->where('warna', $data['warna'] ?? null)
            ->where('kartu_ucapan', $data['kartu_ucapan'] ?? null)
            ->first();

        // Stok habis / tidak cukup: tolak (jumlah di keranjang ikut dihitung)
        $sudah = (int) $request->user()->keranjang()
            ->whereHas('ukuran', fn ($q) => $q->where('produk_id', $produk->id))->sum('jumlah');
        if ($produk->stok < 1) {
            return back()->withInput()->withErrors(['jumlah' => "Stok {$produk->nama_produk} sedang habis."]);
        }
        if ($sudah + $data['jumlah'] > $produk->stok) {
            $sisa = max(0, $produk->stok - $sudah);
            return back()->withInput()->withErrors(['jumlah' => match (true) {
                $sudah === 0 => "Stok tinggal {$produk->stok} buket.",
                $sisa > 0    => "Stok tinggal {$produk->stok} buket, di keranjangmu sudah {$sudah}. Maksimal tambah {$sisa} lagi.",
                default      => "Stok tinggal {$produk->stok} buket dan semuanya sudah ada di keranjangmu.",
            }]);
        }

        if ($item) {
            $item->increment('jumlah', $data['jumlah']);
        } else {
            $item = $request->user()->keranjang()->create($data);
        }

        // Tombol "Pesan Sekarang" → langsung checkout item ini saja
        if ($request->boolean('langsung')) {
            return redirect()->route('checkout.index', ['item' => [$item->id]]);
        }

        return back()->with('status', 'Buket ditambahkan ke keranjang.');
    }

    public function update(Request $request, Keranjang $keranjang): RedirectResponse
    {
        abort_unless($keranjang->user_id === $request->user()->id, 404);

        $keranjang->load('ukuran.produk');
        $produk = $keranjang->ukuran->produk;

        if (! $produk || $produk->trashed()) {
            return back()->withErrors(['jumlah' => 'Produk ini sudah tidak dijual. Hapus dari keranjang, ya.']);
        }

        $data = $request->validate([
            // Ukuran baru harus milik produk yang sama.
            'ukuran_produk_id' => ['sometimes', Rule::exists('ukuran_produk', 'id')->where('produk_id', $produk->id)],
            'aksi'             => ['sometimes', Rule::in(['tambah', 'kurang'])],
        ]);

        if (isset($data['ukuran_produk_id'])) {
            $keranjang->ukuran_produk_id = $data['ukuran_produk_id'];
        }

        // Jumlah produk ini di baris keranjang lain (ukuran lain), supaya totalnya tidak melebihi stok.
        $lain = $request->user()->keranjang()
            ->whereKeyNot($keranjang->id)
            ->whereHas('ukuran', fn ($q) => $q->where('produk_id', $produk->id))
            ->sum('jumlah');

        $jumlah = $keranjang->jumlah;

        if (($data['aksi'] ?? null) === 'tambah') {
            $jumlah++;
        }

        if (($data['aksi'] ?? null) === 'kurang' && $jumlah > 1) {
            $jumlah--;
        }

        if ($lain + $jumlah > $produk->stok) {
            return back()->with('status', "Stok {$produk->nama_produk} tinggal {$produk->stok} buket.");
        }

        $keranjang->jumlah = $jumlah;
        $keranjang->save();

        // Ganti ukuran bisa menghasilkan dua baris kembar → gabung supaya tidak tampil dobel.
        $kembar = $request->user()->keranjang()
            ->whereKeyNot($keranjang->id)
            ->where('ukuran_produk_id', $keranjang->ukuran_produk_id)
            ->where('varian', $keranjang->varian)
            ->where('warna', $keranjang->warna)
            ->where('kartu_ucapan', $keranjang->kartu_ucapan)
            ->first();

        if ($kembar && $kembar->jumlah + $keranjang->jumlah <= $produk->stok) {
            $kembar->increment('jumlah', $keranjang->jumlah);
            $keranjang->delete();
        }

        return back();
    }

    public function destroy(Request $request, Keranjang $keranjang): RedirectResponse
    {
        abort_unless($keranjang->user_id === $request->user()->id, 404);

        $keranjang->delete();

        return back()->with('status', 'Buket dihapus dari keranjang.');
    }
}