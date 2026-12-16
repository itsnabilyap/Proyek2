<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KategoriPengeluaran;
use App\Models\Pengeluaran;
use App\Support\Periode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Pengeluaran toko. Khusus owner (lihat routes/web.php). */
class PengeluaranController extends Controller
{
    public function index(Request $r): View
    {
        [$dari, $sampai, $periode] = Periode::dari($r);

        $dasar = Pengeluaran::query()
            ->whereBetween('tanggal', [$dari->toDateTimeString(), $sampai->toDateTimeString()])   // jam ikut, aman untuk MySQL & SQLite
            ->when($r->filled('kategori'), fn ($q) => $q->where('kategori_pengeluaran_id', $r->query('kategori')))
            ->when($r->filled('q'), fn ($q) => $q->where('deskripsi', 'like', '%' . trim($r->query('q')) . '%'));

        $daftar = (clone $dasar)->orderByDesc('tanggal')->orderByDesc('id')
            ->paginate(15, ['id'])->withQueryString();   // layar: 15 per halaman (isi baris diambil dari $cetak)

        // Ringkasan periode (ikut filter kategori & cari)
        $total = (int) (clone $dasar)->sum('nominal');
        $jumlah = (clone $dasar)->count();
        $perKategori = (clone $dasar)->selectRaw('kategori_pengeluaran_id, SUM(nominal) as total')
            ->groupBy('kategori_pengeluaran_id')->orderByDesc('total')->get()
            ->map(fn ($x) => ['kategori' => KategoriPengeluaran::find($x->kategori_pengeluaran_id), 'total' => (int) $x->total]);

        $hari = max(1, $dari->diffInDays(min($sampai, now()->endOfDay())) + 1);

        return view('admin.pengeluaran.index', [
            'daftar'      => $daftar,
            'cetak'       => (clone $dasar)->with(['kategori', 'pencatat'])->orderByDesc('tanggal')->orderByDesc('id')->get(),
            'kategori'    => KategoriPengeluaran::withCount('pengeluaran')->orderBy('nama')->get(),
            'total'       => $total,
            'jumlah'      => $jumlah,
            'rataHarian'  => (int) round($total / $hari),
            'perKategori' => $perKategori,
            'dari'        => $dari,
            'sampai'      => $sampai,
            'periode'     => $periode,
        ]);
    }

    public function store(Request $r): RedirectResponse
    {
        $data = $this->validasi($r);
        $data['user_id'] = $r->user()->id;
        $data['lampiran'] = $this->simpanLampiran($r);
        Pengeluaran::create($data);

        return back()->with('success', 'Pengeluaran dicatat.');
    }

    public function update(Request $r, Pengeluaran $pengeluaran): RedirectResponse
    {
        $data = $this->validasi($r);
        unset($data['lampiran']);

        // Lampiran: diganti file baru, dihapus, atau dibiarkan
        if ($r->hasFile('lampiran') || $r->boolean('hapus_lampiran')) {
            $pengeluaran->hapusLampiran();
            $data['lampiran'] = $this->simpanLampiran($r);
        }

        $pengeluaran->update($data);

        return back()->with('success', 'Pengeluaran diperbarui.');
    }

    public function destroy(Pengeluaran $pengeluaran): RedirectResponse
    {
        $pengeluaran->hapusLampiran();
        $pengeluaran->delete();

        return back()->with('success', 'Pengeluaran dihapus.');
    }

    /** Simpan file nota ke public/images/pengeluaran dengan nama acak. */
    private function simpanLampiran(Request $r): ?string
    {
        if (! $r->hasFile('lampiran')) {
            return null;
        }

        $file = $r->file('lampiran');
        $nama = now()->format('Ymd-His') . '-' . Str::random(8) . '.' . strtolower($file->extension());
        $file->move(public_path(Pengeluaran::FOLDER), $nama);

        return $nama;
    }

    /* ===== Kategori ===== */

    public function kategoriStore(Request $r): RedirectResponse
    {
        KategoriPengeluaran::create($this->validasiKategori($r));

        return back()->with('success', 'Kategori ditambahkan.')->with('buka', 'kategori');
    }

    public function kategoriUpdate(Request $r, KategoriPengeluaran $kategori): RedirectResponse
    {
        $kategori->update($this->validasiKategori($r, $kategori));

        return back()->with('success', 'Kategori diperbarui.')->with('buka', 'kategori');
    }

    public function kategoriDestroy(KategoriPengeluaran $kategori): RedirectResponse
    {
        if ($n = $kategori->pengeluaran()->count()) {
            return back()->with('error', "Kategori \"{$kategori->nama}\" masih dipakai {$n} pengeluaran. Pindahkan dulu pengeluarannya ke kategori lain.")
                ->with('buka', 'kategori');
        }

        $kategori->delete();

        return back()->with('success', 'Kategori dihapus.')->with('buka', 'kategori');
    }

    /* ===== Validasi ===== */

    private function validasi(Request $r): array
    {
        return $r->validateWithBag('pengeluaran', [
            'tanggal'                 => ['required', 'date', 'before_or_equal:' . now()->addMinutes(5)->toDateTimeString()],
            'kategori_pengeluaran_id' => ['required', 'exists:kategori_pengeluaran,id'],
            'deskripsi'               => ['nullable', 'string', 'max:255'],
            'nominal'                 => ['required', 'integer', 'min:100', 'max:999999999'],
            'lampiran'                => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ], [
            'tanggal.required'                 => 'Tanggal wajib diisi.',
            'tanggal.before_or_equal'          => 'Tanggal tidak boleh di masa depan.',
            'kategori_pengeluaran_id.required' => 'Pilih kategori.',
            'deskripsi.max'                    => 'Deskripsi maksimal 255 karakter.',
            'lampiran.mimes'                   => 'Lampiran harus JPG, PNG, atau PDF.',
            'lampiran.max'                     => 'Ukuran lampiran maksimal 2 MB.',
            'lampiran.uploaded'                => 'Lampiran gagal diunggah (maksimal 2 MB).',
            'nominal.required'                 => 'Nominal wajib diisi.',
            'nominal.integer'                  => 'Nominal harus angka.',
            'nominal.min'                      => 'Nominal minimal Rp100.',
        ]) + ['deskripsi' => null];   // kosong tetap tersimpan sebagai null
    }

    private function validasiKategori(Request $r, ?KategoriPengeluaran $k = null): array
    {
        return $r->validateWithBag('kategori', [
            'nama' => ['required', 'string', 'max:50', Rule::unique('kategori_pengeluaran', 'nama')->ignore($k?->id)],
        ], [
            'nama.required' => 'Nama kategori wajib diisi.',
            'nama.unique'   => 'Nama kategori sudah ada.',
        ]);
    }
}
