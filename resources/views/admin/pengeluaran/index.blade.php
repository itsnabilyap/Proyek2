@extends('layouts.admin')

@section('title', 'Pengeluaran')
@section('judul', 'Pengeluaran')

@section('aksi')
    <button type="button" data-buka="modal-kategori" class="btn btn-outline min-h-10 rounded-xl text-[13px]"> Kelola Kategori</button>
    <button type="button" onclick="window.print()" class="btn btn-outline min-h-10 rounded-xl text-[13px]"><i class="bi bi-printer"></i> Cetak</button>
    <button type="button" data-tambah class="btn btn-primary min-h-10 rounded-xl text-[13px]"><i class="bi bi-plus-lg"></i> Catat Pengeluaran</button>
@endsection

@php
    use App\Models\KategoriPengeluaran;
    use App\Support\Periode;

    $rp = fn ($n) => 'Rp' . number_format((int) $n, 0, ',', '.');
    $hariIni = today();
    $cepat = collect(['7hari', '30hari', 'bulan_ini', 'bulan_lalu', 'tahun_ini'])
        ->mapWithKeys(fn ($k) => [$k => Periode::rentang($k)]);
    $labelPeriode = Periode::label($dari, $sampai);
    $terbesar = $perKategori->first();
    // Kembali ke form yang gagal validasi
    $bukaForm = $errors->pengeluaran->any();
    $bukaKategori = session('buka') === 'kategori' || $errors->kategori->any();
@endphp

@section('content')
{{-- ===== GAYA CETAK ===== --}}
{{-- Margin atas/bawah 0 supaya header bawaan browser (tanggal, judul, URL) tidak muncul.
     Penggantinya baris kop di <thead> yang ikut terulang di tiap halaman. --}}
<style>
    .cetak-bungkus { display: none; }
    @media print {
        @page { size: A4 portrait; margin: 0 12mm; }
        html, body { background: #fff !important; }
        main { padding: 0 !important; }
        .cetak-bungkus { display: table; width: 100%; border-collapse: collapse; }
        .cetak-bungkus > * > tr > th, .cetak-bungkus > * > tr > td { padding: 0; border: 0; text-align: left; font-weight: 400; }
        .cetak-bungkus .atas { display: flex; justify-content: space-between; padding: 10mm 0 4mm; font: 10.5px Arial, Helvetica, sans-serif; color: #000; }
        .cetak-bungkus .spasi { height: 10mm; }
        .cetak { width: 100%; border-collapse: collapse; font: 10.5px/1.35 Arial, Helvetica, sans-serif; color: #000; }
        .cetak th, .cetak td { border: 1px solid #d4d4d4; padding: 6px 8px; text-align: left; vertical-align: top; }
        .cetak th { font-weight: 700; }
        .cetak .kanan { text-align: right; white-space: nowrap; }
        .cetak .total td { font-weight: 700; }
        .cetak tr { break-inside: avoid; }
    }
</style>

{{-- ===== RINGKASAN ===== --}}
<div class="mb-5.5 grid gap-4 sm:grid-cols-2 xl:grid-cols-[1.4fr_1fr_1fr] print:hidden">
    <div class="flex flex-col gap-1.5 rounded-[18px] border border-line bg-white p-5">
        <span class="text-[13px] text-muted">Total pengeluaran</span>
        <strong class="text-[30px] leading-tight font-extrabold text-maroon print:text-xl">{{ $rp($total) }}</strong>
        <span class="text-xs text-muted">{{ $labelPeriode }}</span>
    </div>
    <div class="flex flex-col gap-1.5 rounded-[18px] border border-line bg-white p-5">
        <span class="text-[13px] text-muted">Jumlah catatan</span>
        <strong class="text-[30px] leading-tight font-extrabold print:text-xl">{{ $jumlah }}</strong>
        <span class="text-xs text-muted">Rata-rata {{ $rp($rataHarian) }} / hari</span>
    </div>
    <div class="flex flex-col gap-1.5 rounded-[18px] border border-line bg-white p-5 sm:col-span-2 xl:col-span-1 print:col-span-1">
        <span class="text-[13px] text-muted">Paling besar</span>
        @if ($terbesar)
            <strong class="text-xl leading-tight font-extrabold">{{ $terbesar['kategori']?->nama ?? '-' }}</strong>
            <span class="text-xs text-muted">{{ $rp($terbesar['total']) }} · {{ $total ? round($terbesar['total'] / $total * 100) : 0 }}% dari total</span>
        @else
            <strong class="text-xl leading-tight font-extrabold text-muted">-</strong>
            <span class="text-xs text-muted">Belum ada pengeluaran</span>
        @endif
    </div>
</div>

{{-- ===== FILTER: cari, kategori, periode ===== --}}
<div class="relative print:hidden" data-filter-periode>
    <x-admin.cari placeholder="Cari deskripsi pengeluaran">
        @foreach (['periode', 'dari', 'sampai'] as $k)
            @if (request()->filled($k)) <input type="hidden" name="{{ $k }}" value="{{ request($k) }}"> @endif
        @endforeach
        <select name="kategori" onchange="this.form.submit()">
            <option value="">Semua kategori</option>
            @foreach ($kategori as $kat)
                <option value="{{ $kat->id }}" @selected(request('kategori') == $kat->id)>{{ $kat->nama }}</option>
            @endforeach
        </select>
        <button type="button" id="tombolPeriode" aria-expanded="false" aria-controls="panelPeriode"
                class="flex h-11.5 items-center gap-2 rounded-xl border border-line bg-white px-3.5 text-sm font-semibold whitespace-nowrap hover:border-maroon aria-expanded:border-maroon">
            <i class="bi bi-calendar3 text-maroon"></i> {{ $periode === 'custom' ? $labelPeriode : Periode::PILIHAN[$periode] }}
        </button>
    </x-admin.cari>

    {{-- Panel periode --}}
    <form method="GET" id="panelPeriode" hidden
          class="absolute top-[calc(100%-14px)] right-0 z-40 flex w-[min(380px,calc(100vw-24px))] flex-col gap-4 rounded-2xl border border-line bg-white p-5 shadow-pop">
        <input type="hidden" name="periode" value="{{ $periode !== 'custom' ? $periode : '' }}" data-preset>
        @foreach (['kategori', 'q'] as $k)
            @if (request()->filled($k)) <input type="hidden" name="{{ $k }}" value="{{ request($k) }}"> @endif
        @endforeach
        <label class="flex flex-col gap-1.5 text-[13px]"><span class="text-muted">Dari tanggal</span>
            <input id="dari" type="date" name="dari" value="{{ $dari->toDateString() }}" max="{{ $hariIni->toDateString() }}" class="input h-11">
        </label>
        <label class="flex flex-col gap-1.5 text-[13px]"><span class="text-muted">Sampai tanggal</span>
            <input id="sampai" type="date" name="sampai" value="{{ $sampai->toDateString() }}" min="{{ $dari->toDateString() }}" max="{{ $hariIni->toDateString() }}" class="input h-11">
        </label>
        <div class="flex flex-wrap gap-2">
            @foreach ($cepat as $kunci => [$d, $s])
                <button type="button" data-cepat="{{ $kunci }}" data-dari="{{ $d->toDateString() }}" data-sampai="{{ $s->toDateString() }}"
                        aria-pressed="{{ $periode === $kunci ? 'true' : 'false' }}"
                        class="rounded-full bg-blush-50 px-3.5 py-1.5 text-[13px] font-semibold text-ink-soft hover:bg-blush aria-pressed:bg-maroon aria-pressed:text-white">{{ Periode::PILIHAN[$kunci] }}</button>
            @endforeach
        </div>
        <div class="grid grid-cols-2 gap-2.5">
            <a href="{{ route('admin.pengeluaran.index', request()->only('kategori', 'q')) }}" class="btn btn-outline justify-center rounded-xl">Reset</a>
            <button type="submit" class="btn btn-primary justify-center rounded-xl">Terapkan</button>
        </div>
    </form>
</div>

{{-- ===== TABEL ===== --}}
<section class="kartu overflow-hidden p-0! print:hidden">
    <div class="overflow-x-auto">
        <table class="tabel">
            <thead>
                <tr><th>Tanggal</th><th>Kategori</th><th>Deskripsi</th><th class="text-right!">Nominal</th><th>Dicatat oleh</th><th class="text-right! print:hidden">Aksi</th></tr>
            </thead>
            <tbody>
                {{-- Layar: 15 per halaman (isi baris diambil dari $cetak) --}}
                @forelse ($cetak->whereIn('id', $daftar->pluck('id')) as $p)
                    <tr>
                        <td class="whitespace-nowrap">{{ $p->tanggal->translatedFormat('j M Y') }}<small>{{ $p->tanggal->format('H.i') }}</small></td>
                        <td><span class="badge b-abu">{{ $p->kategori->nama }}</span></td>
                        <td class="max-w-[320px]">
                            {{ $p->deskripsi ?: '-' }}
                            @if ($p->lampiran_url)
                                <a href="{{ $p->lampiran_url }}" target="_blank" rel="noopener" class="ml-1 inline-flex items-center gap-1 text-xs font-semibold whitespace-nowrap text-maroon hover:underline print:hidden">
                                    <i class="bi {{ $p->lampiran_pdf ? 'bi-file-earmark-pdf' : 'bi-paperclip' }}"></i> Lampiran
                                </a>
                            @endif
                        </td>
                        <td class="text-right font-bold whitespace-nowrap text-maroon">{{ $rp($p->nominal) }}</td>
                        <td>{{ $p->pencatat?->name ?? '-' }}</td>
                        <td class="print:hidden">
                            <div class="flex justify-end gap-1">
                                <button type="button" class="ikon" title="Ubah" aria-label="Ubah pengeluaran"
                                        data-ubah="{{ route('admin.pengeluaran.update', $p) }}"
                                        data-isi="{{ json_encode(['tanggal' => $p->tanggal->format('Y-m-d\TH:i'), 'kategori_pengeluaran_id' => $p->kategori_pengeluaran_id, 'deskripsi' => $p->deskripsi, 'nominal' => $p->nominal, 'lampiran' => $p->lampiran_url, 'pdf' => $p->lampiran_pdf]) }}">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form method="POST" action="{{ route('admin.pengeluaran.destroy', $p) }}"
                                      onsubmit="return confirm('Hapus pengeluaran {{ $rp($p->nominal) }} ({{ addslashes($p->kategori->nama) }})?')">
                                    @csrf @method('DELETE')
                                    <button class="ikon ikon-hapus" title="Hapus" aria-label="Hapus pengeluaran"><i class="bi bi-trash3"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="kosong">Belum ada pengeluaran di periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="print:hidden"><x-admin.kaki :data="$daftar" nama="pengeluaran" /></div>
</section>

{{-- ===== TABEL CETAK (semua data periode & filter ini) ===== --}}
@php $rpCetak = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.'); @endphp
{{-- Bungkus: baris atas (tanggal kiri, judul kanan) & jarak bawah terulang di tiap halaman --}}
<table class="cetak-bungkus">
    <thead><tr><th><div class="atas"><span>{{ now()->format('d/m/Y, H:i') }}</span><span>Pengeluaran · @bucket.imy</span></div></th></tr></thead>
    <tfoot><tr><td><div class="spasi"></div></td></tr></tfoot>
    <tbody><tr><td>
        {{-- Kop (halaman pertama saja) --}}
        <div class="mb-4 flex items-end justify-between gap-4 border-b-2 border-maroon pb-3">
            <div>
                <p class="font-serif text-2xl leading-none text-maroon">@bucket.imy</p>
                <h2 class="mt-1.5 text-lg font-bold">Laporan Pengeluaran</h2>
            </div>
            <div class="text-right text-[11px] leading-relaxed text-muted">
                <p>Periode: <b class="text-ink">{{ $labelPeriode }}</b></p>
                <p>Dicetak: {{ now()->translatedFormat('j F Y, H.i') }} · {{ auth()->user()->name }}</p>
            </div>
        </div>

        <table class="cetak">
            <colgroup><col style="width:5%"><col style="width:13%"><col style="width:19%"><col style="width:32%"><col style="width:13%"><col style="width:18%"></colgroup>
            <thead>
                <tr><th>No</th><th>Tanggal</th><th>Kategori</th><th>Deskripsi</th><th>Pengguna</th><th class="kanan">Nominal</th></tr>
            </thead>
            <tbody>
                @forelse ($cetak->reverse() as $p)   {{-- urut dari yang paling lama --}}
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $p->tanggal->format('d/m/Y') }}<br>{{ $p->tanggal->format('H:i') }}</td>
                        <td>{{ $p->kategori->nama }}</td>
                        <td>{{ $p->deskripsi ?: '-' }}</td>
                        <td>{{ $p->pencatat?->name ?? '-' }}</td>
                        <td class="kanan">{{ $rpCetak($p->nominal) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada pengeluaran di periode ini.</td></tr>
                @endforelse
                @if ($cetak->isNotEmpty())
                    <tr class="total"><td colspan="5">Total ({{ $cetak->count() }} pengeluaran)</td><td class="kanan">{{ $rpCetak($total) }}</td></tr>
                @endif
            </tbody>
        </table>
    </td></tr></tbody>
</table>

{{-- ===== POPUP: CATAT / UBAH PENGELUARAN ===== --}}
@php $wajib = '<span class="text-danger">*</span>'; @endphp
<x-admin.modal id="modal-pengeluaran" judul="Catat Pengeluaran" class="w-[min(520px,calc(100%-32px))]">
    <form method="POST" action="{{ old('_aksi', route('admin.pengeluaran.store')) }}" id="formPengeluaran" enctype="multipart/form-data" novalidate>
        @csrf
        <input type="hidden" name="_method" value="{{ old('_method', 'POST') }}">
        <input type="hidden" name="_aksi" value="{{ old('_aksi', route('admin.pengeluaran.store')) }}">

        <div class="flex flex-col gap-4 px-4 py-5 sm:px-6">
            <p class="text-[13px] text-muted">Catat pengeluaran operasional toko.</p>

            <label class="flex flex-col gap-1.5 text-[13px]"><span class="font-semibold">Tanggal {!! $wajib !!}</span>
                <input type="datetime-local" name="tanggal" value="{{ old('tanggal', now()->format('Y-m-d\TH:i')) }}" max="{{ now()->format('Y-m-d\T23:59') }}" required class="input">
                @error('tanggal', 'pengeluaran') <span class="field-error">{{ $message }}</span> @enderror
            </label>

            <label class="flex flex-col gap-1.5 text-[13px]"><span class="font-semibold">Kategori {!! $wajib !!}</span>
                <select name="kategori_pengeluaran_id" required class="input">
                    <option value="" disabled @selected(! old('kategori_pengeluaran_id'))>Pilih kategori</option>
                    @foreach ($kategori as $kat)
                        <option value="{{ $kat->id }}" @selected(old('kategori_pengeluaran_id') == $kat->id)>{{ $kat->nama }}</option>
                    @endforeach
                </select>
                @error('kategori_pengeluaran_id', 'pengeluaran') <span class="field-error">{{ $message }}</span> @enderror
            </label>

            <label class="flex flex-col gap-1.5 text-[13px]"><span class="font-semibold">Deskripsi <span class="font-normal text-muted">(opsional)</span></span>
                <textarea name="deskripsi" rows="3" maxlength="255" placeholder="Contoh: mawar merah 2 ikat, kertas cellophane" class="input">{{ old('deskripsi') }}</textarea>
                @error('deskripsi', 'pengeluaran') <span class="field-error">{{ $message }}</span> @enderror
            </label>

            <label class="flex flex-col gap-1.5 text-[13px]"><span class="font-semibold">Nominal pengeluaran (Rp) {!! $wajib !!}</span>
                {{-- Tampil "Rp 150.000", yang dikirim angka saja (input tersembunyi) --}}
                <input type="text" id="nominalTampil" inputmode="numeric" autocomplete="off" placeholder="Rp 0" class="input">
                <input type="hidden" name="nominal" value="{{ old('nominal') }}">
                @error('nominal', 'pengeluaran') <span class="field-error">{{ $message }}</span> @enderror
            </label>

            <div class="flex flex-col gap-1.5 text-[13px]">
                <span class="font-semibold">Lampiran <span class="font-normal text-muted">(opsional)</span></span>
                <div class="flex items-center gap-4">
                    <label class="relative flex size-32 shrink-0 cursor-pointer flex-col items-center justify-center gap-1 overflow-hidden rounded-2xl border border-dashed border-line bg-white text-center text-xs text-muted hover:border-maroon hover:text-maroon">
                        <input type="file" name="lampiran" id="lampiran" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" class="absolute inset-0 cursor-pointer opacity-0">
                        <span id="lampiranKosong" class="flex flex-col items-center gap-1"><i class="bi bi-cloud-arrow-up text-2xl"></i> Klik untuk upload</span>
                        <img id="lampiranGambar" alt="Pratinjau lampiran" hidden class="absolute inset-0 size-full object-cover">
                        <span id="lampiranPdf" hidden class="flex flex-col items-center gap-1 px-2 text-maroon"><i class="bi bi-file-earmark-pdf text-3xl"></i><span class="w-24 truncate" data-nama></span></span>
                    </label>
                    <div class="flex flex-col gap-1.5 text-xs text-muted">
                        <span>Format: JPG, PNG, atau PDF</span>
                        <span>Ukuran maksimal: 2 MB</span>
                        <a id="lampiranLama" href="#" target="_blank" rel="noopener" hidden class="font-semibold text-maroon hover:underline"><i class="bi bi-box-arrow-up-right"></i> Lihat lampiran</a>
                        <button type="button" id="lampiranHapus" hidden class="w-fit font-semibold text-danger hover:underline"><i class="bi bi-x-circle"></i> Hapus lampiran</button>
                        <input type="hidden" name="hapus_lampiran" value="0">
                    </div>
                </div>
                @error('lampiran', 'pengeluaran') <span class="field-error">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3 border-t border-line bg-white px-4 py-4 sm:px-6">
            <button type="button" onclick="this.closest('dialog').close()" class="btn justify-center rounded-xl border border-maroon bg-white text-maroon hover:bg-blush">Batal</button>
            <button type="submit" class="btn btn-primary justify-center rounded-xl">Simpan</button>
        </div>
    </form>
</x-admin.modal>

{{-- ===== POPUP: KELOLA KATEGORI ===== --}}
<x-admin.modal id="modal-kategori" judul="Kelola Kategori Pengeluaran" class="w-[min(560px,calc(100%-32px))]">
    <div class="flex flex-col gap-4 px-4 py-5 sm:px-6">
        {{-- Tambah --}}
        <form method="POST" action="{{ route('admin.pengeluaran.kategori.store') }}" class="flex items-stretch gap-2">
            @csrf
            <input type="text" name="nama" maxlength="50" required placeholder="Nama kategori baru" value="{{ $errors->kategori->any() && ! old('_kat') ? old('nama') : '' }}" class="input min-w-0 flex-1">
            <button class="btn btn-primary shrink-0 rounded-xl px-5">+ Tambah</button>
        </form>
        @if ($errors->kategori->any()) <p class="field-error -mt-2">{{ $errors->kategori->first() }}</p> @endif

        {{-- Daftar --}}
        <ul class="flex flex-col divide-y divide-line rounded-2xl border border-line bg-white">
            @foreach ($kategori as $kat)
                @php $salahIni = $errors->kategori->any() && old('_kat') == $kat->id; @endphp
                <li class="flex items-center gap-3 px-4 py-3" data-kat>
                    <div class="min-w-0 flex-1" data-lihat @if ($salahIni) hidden @endif>
                        <p class="truncate text-[15px] font-semibold">{{ $kat->nama }}</p>
                        <p class="text-xs text-muted">{{ $kat->pengeluaran_count }} pengeluaran</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2" data-lihat @if ($salahIni) hidden @endif>
                        <button type="button" data-ubah-kat class="btn btn-outline min-h-8 rounded-lg px-3 py-1 text-xs">Ubah</button>
                        <form method="POST" action="{{ route('admin.pengeluaran.kategori.destroy', $kat) }}" onsubmit="return confirm('Hapus kategori {{ addslashes($kat->nama) }}?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-outline min-h-8 rounded-lg px-3 py-1 text-xs text-danger disabled:cursor-not-allowed disabled:opacity-40" title="{{ $kat->pengeluaran_count ? 'Masih dipakai, tidak bisa dihapus' : 'Hapus' }}" @disabled($kat->pengeluaran_count)>Hapus</button>
                        </form>
                    </div>
                    <form method="POST" action="{{ route('admin.pengeluaran.kategori.update', $kat) }}" data-edit class="flex min-w-0 flex-1 items-center gap-2" @unless ($salahIni) hidden @endunless>
                        @csrf @method('PUT')
                        <input type="hidden" name="_kat" value="{{ $kat->id }}">
                        <input type="text" name="nama" value="{{ $salahIni ? old('nama') : $kat->nama }}" data-asli="{{ $kat->nama }}" maxlength="50" required aria-label="Nama kategori" class="input min-w-0 flex-1 py-2">
                        <button class="btn btn-primary min-h-8 shrink-0 rounded-lg px-3 py-1 text-xs">Simpan</button>
                        <button type="button" data-batal class="btn btn-outline min-h-8 shrink-0 rounded-lg px-3 py-1 text-xs">Batal</button>
                    </form>
                </li>
            @endforeach
        </ul>
    </div>
</x-admin.modal>

<script>
    (() => {
        /* ---- Popup catat / ubah ---- */
        const modal = document.getElementById('modal-pengeluaran');
        const form = document.getElementById('formPengeluaran');
        const judul = modal.querySelector('[data-modal-judul]');
        const tampil = document.getElementById('nominalTampil');
        const rupiah = n => n ? 'Rp ' + Number(n).toLocaleString('id-ID') : '';
        tampil.addEventListener('input', () => {
            const angka = tampil.value.replace(/\D/g, '').replace(/^0+/, '').slice(0, 9);
            form.nominal.value = angka;
            tampil.value = rupiah(angka);
        });

        // Lampiran: pratinjau gambar / nama PDF
        const berkas = document.getElementById('lampiran');
        const kosong = document.getElementById('lampiranKosong'), gambar = document.getElementById('lampiranGambar'),
              pdf = document.getElementById('lampiranPdf'), lama = document.getElementById('lampiranLama'),
              hapus = document.getElementById('lampiranHapus');
        const pratinjau = (url, adalahPdf, nama) => {
            kosong.hidden = !!url; gambar.hidden = !url || adalahPdf; pdf.hidden = !url || !adalahPdf;
            if (url && !adalahPdf) gambar.src = url;
            pdf.querySelector('[data-nama]').textContent = nama || 'PDF';
        };
        berkas.addEventListener('change', () => {
            const f = berkas.files[0];
            if (!f) return;
            if (f.size > 2 * 1024 * 1024) { alert('Ukuran lampiran maksimal 2 MB.'); berkas.value = ''; return; }
            pratinjau(f.type === 'application/pdf' ? '#' : URL.createObjectURL(f), f.type === 'application/pdf', f.name);
            form.hapus_lampiran.value = '0';
            hapus.hidden = false;
        });
        hapus.addEventListener('click', () => {
            berkas.value = ''; pratinjau(null); lama.hidden = true; hapus.hidden = true;
            form.hapus_lampiran.value = '1';
        });

        const isi = (data, aksi, metode, teks) => {
            form.action = aksi;
            form._method.value = metode;
            form._aksi.value = aksi;
            judul.textContent = teks;
            ['tanggal', 'kategori_pengeluaran_id', 'deskripsi'].forEach(k => form[k].value = data[k] ?? '');
            form.nominal.value = data.nominal ?? '';
            tampil.value = rupiah(data.nominal);
            berkas.value = ''; form.hapus_lampiran.value = '0';
            pratinjau(data.lampiran, data.pdf, 'Lampiran PDF');
            lama.hidden = !data.lampiran; if (data.lampiran) lama.href = data.lampiran;
            hapus.hidden = !data.lampiran;
            form.querySelectorAll('.field-error').forEach(e => e.remove());
            modal.showModal();
        };
        const sekarang = () => { const d = new Date(); d.setMinutes(d.getMinutes() - d.getTimezoneOffset()); return d.toISOString().slice(0, 16); };
        document.querySelector('[data-tambah]').addEventListener('click', () =>
            isi({ tanggal: sekarang() }, '{{ route('admin.pengeluaran.store') }}', 'POST', 'Tambah Pengeluaran Baru'));
        document.querySelectorAll('[data-ubah]').forEach(b => b.addEventListener('click', () =>
            isi(JSON.parse(b.dataset.isi), b.dataset.ubah, 'PUT', 'Ubah Pengeluaran')));
        tampil.value = rupiah(form.nominal.value);   // setelah gagal validasi

        /* ---- Popup kategori ---- */
        const modalKat = document.getElementById('modal-kategori');
        document.querySelector('[data-buka="modal-kategori"]').addEventListener('click', () => modalKat.showModal());
        [modal, modalKat].forEach(m => m.addEventListener('click', e => { if (e.target === m) m.close(); }));
        modalKat.querySelectorAll('[data-kat]').forEach(li => {
            const edit = li.querySelector('[data-edit]'), nama = edit.querySelector('[name=nama]');
            const ubah = b => {
                li.querySelectorAll('[data-lihat]').forEach(x => x.hidden = b);
                edit.hidden = !b;
                if (b) nama.focus(); else nama.value = nama.dataset.asli;
            };
            li.querySelector('[data-ubah-kat]').addEventListener('click', () => ubah(true));
            li.querySelector('[data-batal]').addEventListener('click', () => ubah(false));
        });

        @if ($bukaForm)
            judul.textContent = form._method.value === 'PUT' ? 'Ubah Pengeluaran' : 'Tambah Pengeluaran Baru';
            modal.showModal();
        @elseif ($bukaKategori)
            modalKat.showModal();
        @endif

        /* ---- Panel periode ---- */
        const tombol = document.getElementById('tombolPeriode');
        const panel = document.getElementById('panelPeriode');
        const dari = document.getElementById('dari'), sampai = document.getElementById('sampai');
        const preset = panel.querySelector('[data-preset]');
        const chip = [...panel.querySelectorAll('[data-cepat]')];
        const buka = b => { panel.hidden = !b; tombol.setAttribute('aria-expanded', String(b)); };
        tombol.addEventListener('click', () => buka(panel.hidden));
        document.addEventListener('click', e => { if (!panel.hidden && !e.target.closest('[data-filter-periode]')) buka(false); });
        document.addEventListener('keydown', e => { if (e.key === 'Escape' && !panel.hidden) { buka(false); tombol.focus(); } });
        chip.forEach(c => c.addEventListener('click', () => {
            dari.value = c.dataset.dari; sampai.value = c.dataset.sampai; sampai.min = c.dataset.dari;
            preset.value = c.dataset.cepat;
            chip.forEach(x => x.setAttribute('aria-pressed', String(x === c)));
        }));
        [dari, sampai].forEach(i => i.addEventListener('input', () => {
            sampai.min = dari.value; preset.value = '';
            chip.forEach(x => x.setAttribute('aria-pressed', 'false'));
        }));
        panel.addEventListener('submit', () => {
            if (preset.value) { dari.disabled = sampai.disabled = true; } else { preset.disabled = true; }
        });
    })();
</script>
@endsection
