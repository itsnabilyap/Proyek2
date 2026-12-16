@extends('layouts.app')

@section('title', 'Request Custom')

@php
    $jenisDipilih = $jenisAwal;
    $budgetDipilih = old('budget');

    $judul = 'mb-3 text-[15px] font-bold';
    $label = 'flex flex-col gap-1.5 text-[13px] font-semibold';
    $isian = 'h-11 rounded-xl border border-line bg-white px-3 text-sm font-normal focus:border-maroon focus:ring-4 focus:ring-maroon/15 focus:outline-none';
    $salah = fn ($kolom) => $errors->has($kolom) ? 'border-danger' : '';
    $kotak = 'flex h-full min-h-11 flex-col items-start rounded-[14px] border border-line bg-white px-3.5 py-2.5 text-[13px] font-semibold transition-colors hover:border-maroon peer-checked:border-2 peer-checked:border-maroon peer-checked:bg-[#FFF7F8] peer-checked:px-[13px] peer-checked:py-[9px] peer-focus-visible:ring-4 peer-focus-visible:ring-maroon/20';
    $langkah = ['Isi nama, nomor WA, jenis, budget, dan referensi.', 'Admin membalas via WhatsApp dengan rancangan dan harga final.', 'Setuju, bayar, lalu buket dirangkai.'];
@endphp

@section('content')
<section class="px-4 pt-12 pb-7 text-center sm:px-6">
    <h1 class="mb-2.5 font-serif text-[34px] leading-tight font-medium md:text-[42px]">Request Buket Custom</h1>
    <p class="mx-auto max-w-[560px] text-[15px] leading-relaxed text-ink-soft">Untuk buket yang harganya menyesuaikan budget. Isi form, admin membalas via WhatsApp dengan harga final dalam ±15 menit.</p>
</section>

<div class="wrap pb-20">
    <div class="flex flex-wrap items-start gap-7">
        {{-- ===== FORM ===== --}}
        <form method="POST" action="{{ route('custom.store') }}" id="customForm" enctype="multipart/form-data" novalidate
              class="min-w-0 flex-[999_1_560px] rounded-[20px] border border-line-soft bg-white p-5 sm:p-7">
            @csrf

            {{-- 1. Data pemesan --}}
            <fieldset class="mb-5.5">
            <legend class="{{ $judul }}">1. Data pemesan</legend>
            <div class="grid gap-3.5 sm:grid-cols-2">
                <label class="{{ $label }}"><span>Nama Pemesan</span>
                    <input type="text" name="nama_pemesan" value="{{ old('nama_pemesan', auth()->user()?->name) }}" maxlength="100" placeholder="Nama lengkap pemesan" autocomplete="name" required
                           class="{{ $isian }} {{ $salah('nama_pemesan') }}">
                    @error('nama_pemesan') <span class="field-error">{{ $message }}</span> @enderror
                </label>
                <label class="{{ $label }}"><span>Nomor WhatsApp</span>
                    <input type="tel" name="no_whatsapp" value="{{ old('no_whatsapp', auth()->user()?->no_hp) }}" placeholder="cth: 081234567890" autocomplete="tel" required
                           class="{{ $isian }} {{ $salah('no_whatsapp') }}">
                    @error('no_whatsapp') <span class="field-error">{{ $message }}</span> @enderror
                </label>
            </div>
            </fieldset>

            {{-- 2. Jenis & budget --}}
            <fieldset class="mb-5.5">
            <legend class="{{ $judul }}">2. Jenis &amp; budget</legend>
            <label class="{{ $label }} mb-3.5"><span>Pilih Jenis Bucket</span>
                <select name="jenis_bucket" id="jenisBucket" required class="{{ $isian }} {{ $salah('jenis_bucket') }}">
                    <option value="" disabled @selected(! $jenisDipilih)>Pilih jenis buket bunga / hadiah</option>
                    @foreach ($jenisList as $jenis => $j)
                        <option value="{{ $jenis }}" @selected($jenisDipilih === $jenis)>{{ $jenis }}</option>
                    @endforeach
                </select>
                @error('jenis_bucket') <span class="field-error">{{ $message }}</span> @enderror
                <span id="infoJenis" class="text-[12.5px] font-normal text-muted" @if (! $jenisDipilih) hidden @endif>{{ $jenisDipilih ? $jenisList[$jenisDipilih]['info'] : '' }}</span>
            </label>

            {{-- Budget: 3 pilihan sama untuk semua jenis --}}
            <div role="radiogroup" aria-labelledby="judulBudget">
                <p id="judulBudget" class="mb-1.5 text-[13px] font-semibold">Pilih Budget (Rp)</p>
                <div class="grid grid-cols-3 gap-2.5">
                    @foreach ($budgetList as $kunci => $teks)
                        <label class="relative block">
                            <input type="radio" name="budget" value="{{ $kunci }}" @checked($budgetDipilih === $kunci) required class="peer sr-only">
                            <span class="{{ $kotak }} items-center! justify-center text-center">{{ $teks }}</span>
                        </label>
                    @endforeach
                </div>
                @error('budget') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            </fieldset>

            {{-- 3. Detail --}}
            <fieldset class="flex flex-col gap-3.5">
                <legend class="{{ $judul }}">3. Detail pesanan</legend>

                <div class="grid gap-3.5 sm:grid-cols-2">
                    <label class="{{ $label }}">Dibutuhkan tanggal
                        <input type="date" name="tanggal_dibutuhkan" value="{{ old('tanggal_dibutuhkan') }}" min="{{ now()->toDateString() }}" required
                               class="{{ $isian }} {{ $salah('tanggal_dibutuhkan') }}">
                        @error('tanggal_dibutuhkan') <span class="field-error">{{ $message }}</span> @enderror
                    </label>
                    <label class="{{ $label }}">Warna &amp; tema
                        <input type="text" name="tema" id="tema" value="{{ old('tema') }}" maxlength="150" placeholder="{{ $jenisDipilih ? $jenisList[$jenisDipilih]['contoh'] : 'Contoh: mawar merah, kertas hitam' }}"
                               class="{{ $isian }} {{ $salah('tema') }}">
                        @error('tema') <span class="field-error">{{ $message }}</span> @enderror
                    </label>
                </div>

                <div class="{{ $label }}">
                    <span>Foto referensi <span class="font-normal text-muted">(opsional)</span></span>
                    <label class="relative flex min-h-21 w-full min-w-0 cursor-pointer items-center justify-center gap-2 overflow-hidden rounded-[14px] border-2 border-dashed border-[#E2C3CA] bg-cream px-4 text-center font-medium text-muted transition-colors hover:border-maroon focus-within:border-maroon">
                        <i class="bi bi-upload shrink-0 text-lg text-maroon"></i>
                        {{-- Nama file panjang dipotong "…" supaya halaman tidak melebar di HP --}}
                        <span id="namaFoto" class="min-w-0 truncate">Pilih foto (maks. 2 MB)</span>
                        <input type="file" name="foto_referensi" id="fotoReferensi" accept="image/*" class="absolute inset-0 cursor-pointer opacity-0">
                    </label>
                    @error('foto_referensi') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <label class="{{ $label }}">Catatan
                    <textarea name="catatan" rows="3" maxlength="1000" placeholder="Contoh: snack kesukaan, isi kartu ucapan, atau detail lain"
                              class="field font-normal {{ $salah('catatan') }}">{{ old('catatan') }}</textarea>
                    @error('catatan') <span class="field-error">{{ $message }}</span> @enderror
                </label>
            </fieldset>

            @guest
                <p class="mt-6 mb-2.5 flex items-start gap-2 rounded-xl bg-blush-50 px-3.5 py-2.5 text-[13px] leading-relaxed text-ink-soft">
                    <i class="bi bi-info-circle mt-px text-maroon"></i>
                    <span>Kamu perlu masuk untuk mengirim request. Isian akan disimpan, jadi tidak perlu mengetik ulang (kecuali foto referensi).</span>
                </p>
            @endguest
            <button type="submit" class="btn btn-primary @auth mt-6 @endauth h-12 w-full rounded-full text-[15px] font-bold">
                @auth Kirim Request Custom @else Masuk &amp; Kirim Request @endauth
            </button>
        </form>

        {{-- ===== SAMPING ===== --}}
        <aside class="flex min-w-0 flex-[1_1_300px] flex-col gap-4" aria-live="polite">
            @if (session('custom_terkirim'))
                <section class="flex flex-col items-center gap-3 rounded-[20px] border border-line-soft bg-white p-6 text-center">
                    <span class="flex size-16 items-center justify-center rounded-full bg-ok-soft text-2xl text-ok"><i class="bi bi-check-lg"></i></span>
                    <h2 class="text-lg font-bold">Request terkirim!</h2>
                    <p class="text-[13px] leading-relaxed text-muted">Kami hubungi via WhatsApp. Biar lebih cepat, kirim ringkasannya sekarang.</p>
                    <a href="{{ session('custom_terkirim') }}" target="_blank" rel="noopener noreferrer" class="btn btn-primary min-h-11 rounded-full px-5 text-[13px]">
                        <i class="bi bi-whatsapp"></i> Lanjut Chat WhatsApp
                    </a>
                </section>
            @endif

            <section class="rounded-[20px] border border-line-soft bg-white p-5.5">
                <h2 class="mb-3.5 text-[15px] font-bold">Cara kerjanya</h2>
                <ol class="flex flex-col gap-3.5">
                    @foreach ($langkah as $i => $teks)
                        <li class="flex gap-3 text-[13px] leading-relaxed">
                            <span class="flex size-6.5 shrink-0 items-center justify-center rounded-full bg-blush font-extrabold text-maroon">{{ $i + 1 }}</span>{{ $teks }}
                        </li>
                    @endforeach
                </ol>
            </section>

            <section class="rounded-[20px] bg-blush-100 p-5.5">
                <h2 class="mb-2 text-[15px] font-bold">Harga sudah pasti?</h2>
                <p class="mb-3.5 text-[13px] leading-relaxed text-ink-soft">Bucket bunga Small–Large, coklat 1–3, bucket uang 10–50 lembar, snack, dan Thumbelina bisa langsung dipesan dari katalog.</p>
                <a href="{{ route('katalog.index') }}" class="text-[13px] font-bold text-maroon hover:underline">Lihat katalog</a>
            </section>
        </aside>
    </div>
</div>

<script>
    // Ganti info dan contoh "warna & tema" sesuai jenis yang dipilih
    (() => {
        const form = document.getElementById('customForm');
        const data = @json($jenisList);

        form.addEventListener('change', e => {
            if (e.target.name === 'jenis_bucket') {
                const j = e.target.value;
                const info = document.getElementById('infoJenis');
                info.textContent = data[j].info;
                info.hidden = false;
                document.getElementById('tema').placeholder = data[j].contoh;
            }
            if (e.target.id === 'fotoReferensi') {
                document.getElementById('namaFoto').textContent = e.target.files[0]?.name || 'Pilih foto (maks. 2 MB)';
            }
        });
    })();
</script>
@endsection
