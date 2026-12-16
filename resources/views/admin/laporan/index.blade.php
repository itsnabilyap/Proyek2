@extends('layouts.admin')

@section('title', 'Laporan')
@section('judul', 'Laporan')

@php
    $L = \App\Http\Controllers\Admin\LaporanController::class;
    $S = \App\Http\Controllers\Admin\PesananController::STATUS;
    $rp = fn ($n) => 'Rp' . number_format((int) $n, 0, ',', '.');
    $rpRingkas = fn ($n) => $n >= 1_000_000
        ? 'Rp' . rtrim(rtrim(number_format($n / 1_000_000, 1, ',', '.'), '0'), ',') . 'jt'
        : ($n >= 1000 ? 'Rp' . number_format($n / 1000, 0, ',', '.') . 'rb' : 'Rp' . $n);

    // Query periode yang sedang aktif (dibawa saat ekspor)
    $qPeriode = $periode === 'custom'
        ? ['dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString()]
        : ['periode' => $periode];

    $angka = 'flex flex-col gap-2 rounded-[18px] border border-line bg-white p-5';
    $judul = 'text-[17px] font-bold';
@endphp

@section('aksi')
    <div class="flex gap-2">
        <button type="button" onclick="window.print()" class="btn btn-outline rounded-xl"><i class="bi bi-printer"></i> Cetak</button>
        <a href="{{ route('admin.laporan.ekspor', $qPeriode) }}" class="btn btn-primary rounded-xl">
            <i class="bi bi-download"></i> Ekspor Excel
        </a>
    </div>
@endsection

@section('content')
<div class="print:hidden">
{{-- ===== PERIODE: tombol + panel melayang di bawahnya ===== --}}
@php
    $hariIni = today();
    // Pilih cepat: isi tanggal di panel (dihitung di sini supaya sama dengan server)
    $cepat = [
        '7hari'      => [$hariIni->copy()->subDays(6), $hariIni],
        '30hari'     => [$hariIni->copy()->subDays(29), $hariIni],
        'bulan_ini'  => [$hariIni->copy()->startOfMonth(), $hariIni],
        'bulan_lalu' => [$hariIni->copy()->subMonthNoOverflow()->startOfMonth(), $hariIni->copy()->subMonthNoOverflow()->endOfMonth()],
        'tahun_ini'  => [$hariIni->copy()->startOfYear(), $hariIni],
    ];
@endphp
<div class="relative mb-5.5 flex flex-col items-start gap-2 print:hidden" data-filter-periode>
    <button type="button" id="tombolPeriode" aria-expanded="false" aria-controls="panelPeriode"
            class="btn btn-outline min-h-10 rounded-xl bg-white text-[13px] aria-expanded:border-maroon">
        <i class="bi bi-calendar3 text-maroon"></i> Filter periode
    </button>
    <p class="text-xs text-muted">
        Periode: <b class="text-ink">{{ $dari->translatedFormat('j F Y') }}{{ $dari->isSameDay($sampai) ? '' : ' - ' . $sampai->translatedFormat('j F Y') }}</b>
        @if ($periode !== 'custom') <span>({{ $L::PERIODE[$periode] ?? '' }})</span> @endif
    </p>

    <form method="GET" action="{{ route('admin.laporan.index') }}" id="panelPeriode" hidden
          class="absolute top-12 left-0 z-40 flex w-[min(400px,calc(100vw-24px))] flex-col gap-4 rounded-2xl border border-line bg-white p-5 shadow-pop">
        <input type="hidden" name="periode" value="{{ $periode !== 'custom' ? $periode : '' }}" data-preset>

        <label class="flex flex-col gap-1.5 text-[13px]">
            <span class="text-muted">Dari tanggal</span>
            <input id="dari" type="date" name="dari" value="{{ $dari->toDateString() }}" max="{{ $hariIni->toDateString() }}" required
                   class="h-11 rounded-xl border border-line px-3.5 text-sm focus:border-maroon focus:outline-none">
        </label>
        <label class="flex flex-col gap-1.5 text-[13px]">
            <span class="text-muted">Sampai tanggal</span>
            <input id="sampai" type="date" name="sampai" value="{{ $sampai->toDateString() }}" min="{{ $dari->toDateString() }}" max="{{ $hariIni->toDateString() }}" required
                   class="h-11 rounded-xl border border-line px-3.5 text-sm focus:border-maroon focus:outline-none">
        </label>

        <div class="flex flex-wrap gap-2">
            @foreach ($cepat as $kunci => [$d, $s])
                <button type="button" data-cepat="{{ $kunci }}" data-dari="{{ $d->toDateString() }}" data-sampai="{{ $s->toDateString() }}"
                        aria-pressed="{{ $periode === $kunci ? 'true' : 'false' }}"
                        class="rounded-full bg-blush-50 px-3.5 py-1.5 text-[13px] font-semibold text-ink-soft transition-colors hover:bg-blush aria-pressed:bg-maroon aria-pressed:text-white">{{ $L::PERIODE[$kunci] }}</button>
            @endforeach
        </div>

        <div class="grid grid-cols-2 gap-2.5">
            <a href="{{ route('admin.laporan.index') }}" class="btn btn-outline justify-center rounded-xl">Reset</a>
            <button type="submit" class="btn btn-primary justify-center rounded-xl">Terapkan</button>
        </div>
    </form>
</div>
@error('sampai') <div class="mb-5 rounded-xl bg-danger-soft px-4 py-3 text-sm text-danger">{{ $message }}</div> @enderror

{{-- ===== KOP SAAT DICETAK ===== --}}
<div class="mb-4 hidden items-end justify-between gap-4 border-b-2 border-maroon pb-3 print:flex">
    <div>
        <p class="font-serif text-2xl leading-none text-maroon">@bucket.imy</p>
        <h2 class="mt-1.5 text-lg font-bold">Laporan Penjualan</h2>
    </div>
    <div class="text-right text-[11px] leading-relaxed text-muted">
        <p>Periode: <b class="text-ink">{{ $dari->translatedFormat('j F Y') }}{{ $dari->isSameDay($sampai) ? '' : ' – ' . $sampai->translatedFormat('j F Y') }}</b></p>
        <p>Dicetak: {{ now()->translatedFormat('j F Y, H.i') }} · {{ auth()->user()->name }}</p>
    </div>
</div>

{{-- =============================================================
     LAPORAN PENJUALAN
     ============================================================= --}}
<div data-cetak-angka class="mb-5.5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4 print:mb-4 print:grid-cols-4 print:gap-2.5">
    <div class="{{ $angka }}">
        <span class="text-[13px] text-muted">Total transaksi</span>
        <strong class="text-[34px] leading-none font-extrabold">{{ $ringkas['pesanan'] }}</strong>
        <small class="text-xs text-muted">{{ $ringkas['batal'] }} pesanan dibatalkan</small>
    </div>
    <div class="{{ $angka }}">
        <span class="text-[13px] text-muted">Pendapatan toko</span>
        <strong class="text-[28px] leading-none font-extrabold text-maroon">{{ $rp($ringkas['pendapatan']) }}</strong>
        @if (! is_null($ringkas['perubahan']))
            <small @class(['text-xs', 'text-ok' => $ringkas['perubahan'] >= 0, 'text-danger' => $ringkas['perubahan'] < 0])>
                <i class="bi {{ $ringkas['perubahan'] >= 0 ? 'bi-arrow-up-right' : 'bi-arrow-down-right' }}"></i>
                {{ abs($ringkas['perubahan']) }}% dibanding periode sebelumnya
            </small>
        @else
            <small class="text-xs text-muted">Belum ada data periode sebelumnya</small>
        @endif
    </div>
    <div class="{{ $angka }}">
        <span class="text-[13px] text-muted">Pengeluaran toko</span>
        <strong class="text-[28px] leading-none font-extrabold" style="color: #2563EB">{{ $rp($ringkas['pengeluaran']) }}</strong>
        <small class="text-xs text-muted">{{ $ringkas['catatan'] }} catatan pengeluaran</small>
    </div>
    <div class="{{ $angka }}">
        <span class="text-[13px] text-muted">Laba bersih</span>
        <strong @class(['text-[28px] leading-none font-extrabold', 'text-ok' => $ringkas['laba'] >= 0, 'text-danger' => $ringkas['laba'] < 0])>{{ $ringkas['laba'] < 0 ? '-' : '' }}{{ $rp(abs($ringkas['laba'])) }}</strong>
        <small class="text-xs text-muted">pendapatan − pengeluaran</small>
    </div>
</div>

{{-- ===== GRAFIK: tab Perbandingan / Pendapatan / Pengeluaran ===== --}}
@php
    $merah = 'var(--color-maroon)';
    $biru = '#2563EB';
    $nilaiMasuk = $grafik->pluck('nilai')->all();
    $nilaiKeluar = $grafik->pluck('keluar')->all();
    $per = $perBulan ? 'per Bulan' : 'Harian';
    $tab = ['banding' => 'Perbandingan', 'masuk' => 'Pendapatan', 'keluar' => 'Pengeluaran'];
@endphp
<div class="mb-3 flex flex-wrap gap-2 print:hidden" data-tab-grafik>
    @foreach ($tab as $kunci => $nama)
        <button type="button" data-tab="{{ $kunci }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                class="rounded-xl border border-line bg-white px-4 py-2 text-[13px] font-semibold text-ink-soft transition-colors hover:bg-blush-50 aria-pressed:border-maroon aria-pressed:bg-maroon aria-pressed:text-white">{{ $nama }}</button>
    @endforeach
</div>

<div class="mb-5.5 print:mb-4" data-panel-grafik="banding">
    <x-admin.grafik :grafik="$grafik" judul="Pendapatan vs Pengeluaran {{ $per }}" catatan="Pendapatan hanya dari pesanan lunas"
        :seri="[['nama' => 'Pendapatan', 'warna' => $merah, 'nilai' => $nilaiMasuk], ['nama' => 'Pengeluaran', 'warna' => $biru, 'nilai' => $nilaiKeluar]]" />
</div>
<div class="mb-5.5 print:mb-4" data-panel-grafik="masuk" hidden>
    <x-admin.grafik :grafik="$grafik" judul="Pendapatan {{ $per }}" catatan="Hanya pesanan lunas"
        :seri="[['nama' => 'Pendapatan', 'warna' => $merah, 'nilai' => $nilaiMasuk]]" />
</div>
<div class="mb-5.5 print:mb-4" data-panel-grafik="keluar" hidden>
    <x-admin.grafik :grafik="$grafik" judul="Pengeluaran {{ $per }}" catatan="Dari catatan pengeluaran toko"
        :seri="[['nama' => 'Pengeluaran', 'warna' => $biru, 'nilai' => $nilaiKeluar]]" />
</div>

<div class="mb-5.5 grid gap-5.5 xl:grid-cols-2 print:mb-4 print:grid-cols-2 print:gap-2.5">
    {{-- ===== PRODUK TERLARIS ===== --}}
    <section class="kartu break-inside-avoid">
        <h2 class="{{ $judul }} mb-4">Produk Terlaris</h2>
        @php $maksBuket = max(1, $terlaris->max('buket')); @endphp
        @forelse ($terlaris as $i => $t)
            <div class="mb-3.5 grid grid-cols-[22px_1fr_auto] items-center gap-x-3">
                <span class="text-sm font-bold text-muted">{{ $i + 1 }}</span>
                <div>
                    <div class="flex justify-between gap-2 text-[13px]"><strong>{{ $t->nama_produk }}</strong><span class="text-muted">{{ $t->buket }} buket</span></div>
                    <span class="mt-1 block h-2 overflow-hidden rounded-full bg-[#F7E6EA]"><span class="block h-full rounded-full bg-maroon" style="width: {{ $t->buket / $maksBuket * 100 }}%"></span></span>
                </div>
                <strong class="min-w-24 text-right text-[13px] print:min-w-0">{{ $rp($t->pendapatan) }}</strong>
            </div>
        @empty
            <p class="kosong">Belum ada penjualan di periode ini.</p>
        @endforelse
    </section>

    {{-- ===== METODE ===== --}}
    <section class="kartu break-inside-avoid">
        <h2 class="{{ $judul }} mb-4">Pembayaran &amp; Pengiriman</h2>
        @php $totalPesanan = max(1, $ringkas['pesanan']); @endphp
        <dl class="text-sm [&>div]:flex [&>div]:justify-between [&>div]:gap-3 [&>div]:border-b [&>div]:border-line [&>div]:py-2.75 [&>div:last-child]:border-0 [&_dt]:text-muted [&_dd]:text-right [&_dd]:font-semibold">
            @foreach (['qris' => 'QRIS', 'va' => 'Virtual Account BCA'] as $k => $label)
                <div><dt>{{ $label }}</dt><dd>{{ $bayar[$k]->jumlah ?? 0 }} pesanan · {{ $rp($bayar[$k]->total ?? 0) }}</dd></div>
            @endforeach
            @foreach (['kurir' => 'Diantar kurir', 'pickup' => 'Pick up di atelier'] as $k => $label)
                <div><dt>{{ $label }}</dt><dd>{{ $terima[$k] ?? 0 }} pesanan ({{ round(($terima[$k] ?? 0) / $totalPesanan * 100) }}%)</dd></div>
            @endforeach
        </dl>
    </section>
</div>

{{-- ===== DAFTAR TRANSAKSI ===== --}}
<section class="kartu mb-5.5 overflow-hidden p-0! print:mb-0 print:break-inside-auto print:overflow-visible">
    <div class="flex flex-wrap items-baseline justify-between gap-2 border-b border-line px-5 py-4.5">
        <h2 class="{{ $judul }}">Daftar Transaksi</h2>
        <small class="text-xs text-muted">Semua pesanan di periode ini, termasuk yang belum bayar & batal<span class="hidden print:inline"> · {{ $cetak->count() }} transaksi</span></small>
    </div>
    <div class="overflow-x-auto">
        <table class="tabel">
            <thead>
                <tr><th>No. Pesanan</th><th>Tanggal</th><th>Pelanggan</th><th>Produk</th><th>Pembayaran</th><th class="text-right!">Total</th><th>Status</th></tr>
            </thead>
            <tbody>
                {{-- Layar: 10 per halaman. Cetak: semua transaksi di periode. --}}
                @php $diHalaman = $transaksi->pluck('id')->flip(); @endphp
                @forelse ($cetak as $p)
                    @php
                        [$label, $kelas] = $S[$p->status_pesanan] ?? [$p->status_pesanan, 'b-abu'];
                        $d = $p->detailPesanan->first();
                        $lain = $p->detailPesanan->count() - 1;
                    @endphp
                    <tr @class(['hidden print:table-row' => ! isset($diHalaman[$p->id])])>
                        <td><strong>{{ $p->kode_pesanan }}</strong></td>
                        <td>{{ $p->created_at->translatedFormat('j M Y, H.i') }}</td>
                        <td>{{ $p->pelanggan?->name ?? $p->nama_penerima }}</td>
                        <td>{{ $d?->nama_produk ?? '-' }}{{ $lain > 0 ? " + {$lain}" : '' }}</td>
                        <td>{{ $p->metode_pembayaran === 'qris' ? 'QRIS' : 'VA BCA' }}</td>
                        <td @class(['text-right font-semibold', 'text-muted line-through' => $p->status_pesanan === 'dibatalkan'])>
                            {{ $rp($p->total_harga) }}
                           
                        </td>
                        <td><span class="badge {{ $kelas }}">{{ $label }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="kosong">Tidak ada transaksi di periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="print:hidden"><x-admin.kaki :data="$transaksi" nama="transaksi" /></div>
</section>
</div>

{{-- ===== CETAK: laporan keuangan ringkas ===== --}}
<div class="hidden print:block">
    @include('admin.laporan._cetak')
</div>

<script>
    // Tab grafik: tampilkan satu panel
    (() => {
        const tab = [...document.querySelectorAll('[data-tab-grafik] [data-tab]')];
        const panel = [...document.querySelectorAll('[data-panel-grafik]')];
        tab.forEach(t => t.addEventListener('click', () => {
            tab.forEach(x => x.setAttribute('aria-pressed', String(x === t)));
            panel.forEach(p => p.hidden = p.dataset.panelGrafik !== t.dataset.tab);
        }));
    })();

    // Filter periode: panel melayang di bawah tombol
    (() => {
        const tombol = document.getElementById('tombolPeriode');
        const panel = document.getElementById('panelPeriode');
        const dari = document.getElementById('dari'), sampai = document.getElementById('sampai');
        const preset = panel.querySelector('[data-preset]');
        const chip = [...panel.querySelectorAll('[data-cepat]')];

        const buka = b => { panel.hidden = !b; tombol.setAttribute('aria-expanded', String(b)); };
        tombol.addEventListener('click', () => buka(panel.hidden));
        document.addEventListener('click', e => { if (!panel.hidden && !e.target.closest('[data-filter-periode]')) buka(false); });
        document.addEventListener('keydown', e => { if (e.key === 'Escape' && !panel.hidden) { buka(false); tombol.focus(); } });

        // Pilih cepat → isi tanggal (tetap perlu klik Terapkan)
        chip.forEach(c => c.addEventListener('click', () => {
            dari.value = c.dataset.dari; sampai.value = c.dataset.sampai; sampai.min = c.dataset.dari;
            preset.value = c.dataset.cepat;
            chip.forEach(x => x.setAttribute('aria-pressed', String(x === c)));
        }));

        // Ubah tanggal manual → bukan pilihan cepat lagi
        [dari, sampai].forEach(i => i.addEventListener('input', () => {
            sampai.min = dari.value;
            preset.value = '';
            chip.forEach(x => x.setAttribute('aria-pressed', 'false'));
        }));

        // Pilihan cepat dikirim sebagai ?periode=... (label "Bulan ini" dll tetap tampil)
        panel.addEventListener('submit', () => {
            if (preset.value) { dari.disabled = sampai.disabled = true; } else { preset.disabled = true; }
        });

        @if ($errors->has('sampai')) buka(true); @endif
    })();
</script>
@endsection
