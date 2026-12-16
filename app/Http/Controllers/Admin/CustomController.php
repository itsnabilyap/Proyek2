<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Custom;
use App\Services\KirimiService;
use App\Services\NotifWa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Tab "Request Custom" di Data Pesanan. Melihat: admin & owner. Mengubah status: admin saja. */
class CustomController extends Controller
{
    public function index(Request $request): View
    {
        $status = array_key_exists($request->query('status'), Custom::STATUS) ? $request->query('status') : 'semua';
        $q = trim((string) $request->query('q'));

        $jumlah = Custom::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $tabs = ['semua' => ['Semua', $jumlah->sum()]]
            + collect(Custom::STATUS)->map(fn ($s, $k) => [$s[0], $jumlah[$k] ?? 0])->all();

        $custom = Custom::with('pesanan')
            ->when($status !== 'semua', fn ($x) => $x->where('status', $status))
            ->when($request->filled('jenis'), fn ($x) => $x->where('jenis_bucket', $request->query('jenis')))
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w
                ->where('nama_pemesan', 'like', "%{$q}%")
                ->orWhere('no_whatsapp', 'like', "%{$q}%")
                ->orWhere('jenis_bucket', 'like', "%{$q}%")
                ->orWhere('id', ltrim($q, '#'))))
            // Yang baru di atas, lalu yang tanggal dibutuhkannya paling dekat
            ->orderByRaw("case when status = 'baru' then 0 else 1 end")
            ->orderBy('tanggal_dibutuhkan')
            ->paginate(10)->withQueryString();

        return view('admin.custom.index', compact('custom', 'tabs', 'status'));
    }

    public function show(Request $request, Custom $custom): View
    {
        return view($request->ajax() ? 'admin.custom._detail' : 'admin.custom.show', compact('custom'));
    }

    /**
     * Balas request custom dari dashboard lewat kirimi.id.
     * Status baru berubah ke "dihubungi" kalau Kirimi bilang pesan TERKIRIM.
     */
    public function balas(Request $request, Custom $custom, KirimiService $kirimi): RedirectResponse
    {
        $pesan = $request->validate(
            ['pesan' => ['required', 'string', 'max:2000']],
            ['pesan.required' => 'Tulis pesan balasan dulu.', 'pesan.max' => 'Pesan maksimal 2000 karakter.'],
        )['pesan'];

        [$ok, $alasan] = $kirimi->kirim($custom->no_whatsapp, $pesan);

        if (! $ok) {
            return back()->withInput()->with('error', "Balasan ke {$custom->nama_pemesan} gagal terkirim: {$alasan}");
        }

        if ($custom->status === 'baru') {
            $custom->update(['status' => 'dihubungi']);
        }

        return back()->with('success', "Balasan terkirim ke {$custom->nama_pemesan} ({$custom->no_whatsapp}).");
    }

    public function update(Request $request, Custom $custom): RedirectResponse
    {
        $data = $request->validate([
            'status'      => ['required', Rule::in(array_keys(Custom::STATUS))],
            'harga_final' => ['nullable', 'required_if:status,disetujui', 'integer', 'min:1000', 'max:100000000'],
        ], [
            'harga_final.required_if' => 'Isi harga final sebelum menandai request disetujui.',
            'harga_final.min'         => 'Harga final minimal Rp1.000.',
        ]);

        // WA ke pelanggan kalau baru disetujui, atau harganya diubah setelah disetujui
        $kabari = $data['status'] === 'disetujui'
            && ($custom->status !== 'disetujui' || (int) $custom->harga_final !== (int) $data['harga_final']);

        $custom->update($data);

        $pesan = "Request #{$custom->id} ditandai " . strtolower(Custom::STATUS[$data['status']][0]) . '.';

        if ($kabari && $custom->bisaDibayar()) {
            [$ok, $alasan] = app(NotifWa::class)->customDisetujui($custom);
            $pesan .= $ok ? " WA harga terkirim ke {$custom->nama_pemesan}." : '';
            if (! $ok) {
                return back()->with('success', $pesan)->with('error', "WA ke {$custom->nama_pemesan} gagal: {$alasan}");
            }
        }

        return back()->with('success', $pesan);
    }
}
