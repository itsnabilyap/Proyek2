@extends('layouts.checkout')

@section('title', 'Checkout')
@section('langkah', '2')

@php
    $rupiah = fn ($n) => 'Rp' . number_format((int) $n, 0, ',', '.');
    $metode = old('metode_pengiriman', 'kurir');
    $kurirDipilih = old('layanan_kurir', 'motor');
    $user = auth()->user();

    $kartu = 'flex flex-col gap-4.5 rounded-[22px] border border-line-soft bg-white p-5 shadow-[0_20px_44px_-34px_rgb(94_38_51/0.35)] sm:px-7 sm:py-6.5';
    $judulKartu = 'border-b border-line-soft pb-3.5 text-lg font-semibold';
    $label = 'flex flex-col gap-2 text-sm font-semibold';
    $input = 'field h-12 bg-white font-normal';
    $salah = fn ($kolom) => $errors->has($kolom) ? 'border-danger' : '';
    $toko = app(\App\Services\GeoapifyService::class)->toko();   // [lat, lng] atelier
@endphp

@section('content')
<form method="POST" action="{{ route('checkout.store') }}" id="checkoutForm" novalidate class="wrap pt-10 pb-20">
    @csrf
    @isset($custom)
        <input type="hidden" name="custom_id" value="{{ $custom->id }}">
    @else
        @foreach ($items as $item)
            <input type="hidden" name="item[]" value="{{ $item->id }}">
        @endforeach
    @endisset

    {{-- Tombol kembali: ke keranjang, atau ke riwayat request kalau ini pembayaran request custom --}}
    <a href="{{ isset($custom) ? route('custom.riwayat') : route('keranjang.index') }}"
       class="mb-3 inline-flex items-center gap-1.5 text-[13px] font-semibold text-maroon hover:underline">
        <i class="bi bi-arrow-left"></i> {{ isset($custom) ? 'Kembali ke Request Custom' : 'Kembali ke Keranjang' }}
    </a>

    <h1 class="mt-1 mb-2 font-serif text-[32px] font-medium sm:text-[42px]">Checkout Pesanan</h1>
    <p id="introKurir" class="mb-5 text-sm text-muted" @if ($metode === 'pickup') hidden @endif>
        Lengkapi detail penerima dan pilih kurir khusus agar buket tetap segar dan rapi sampai tujuan.
    </p>
    <p id="introPickup" class="mb-5 text-sm text-muted" @if ($metode !== 'pickup') hidden @endif>
        Lengkapi data pengambil dan tentukan jadwal penjemputan buket langsung di atelier kami, tanpa ongkos kirim.
    </p>

    @error('keranjang')
        <p role="alert" class="mb-4 rounded-[10px] bg-danger-soft px-3.5 py-2.5 text-sm font-semibold text-danger">{{ $message }}</p>
    @enderror

    {{-- Pilihan metode --}}
    {{-- HP: dua tombol sejajar sama lebar. Tablet ke atas: tombol pil seperti biasa --}}
    <fieldset class="mb-6 grid grid-cols-2 gap-2.5 sm:flex sm:flex-wrap">
        <legend class="sr-only">Metode pengiriman</legend>
        @foreach (['pickup' => ['bi-shop', 'Ambil di Toko', ' (Pick Up)'], 'kurir' => ['bi-truck', 'Kurir Pengiriman', '']] as $nilai => [$ikon, $teks, $tambahan])
            <label>
                <input type="radio" name="metode_pengiriman" value="{{ $nilai }}" @checked($metode === $nilai) class="peer sr-only">
                <span class="flex min-h-11.5 w-full items-center justify-center gap-2 rounded-full border border-line bg-white px-3 text-[13px] font-semibold whitespace-nowrap transition-colors sm:inline-flex sm:w-auto sm:px-5.5 sm:text-sm hover:border-maroon peer-checked:border-maroon peer-checked:bg-maroon peer-checked:text-white peer-focus-visible:ring-4 peer-focus-visible:ring-maroon/20">
                    <i class="bi {{ $ikon }}"></i> {{ $teks }}@if ($tambahan)<span class="hidden sm:inline">{{ $tambahan }}</span>@endif
                </span>
            </label>
        @endforeach
    </fieldset>

    <div class="grid grid-cols-1 items-start gap-7 md:grid-cols-[minmax(0,1fr)_360px]">
        {{-- ================= KIRI: FORM ================= --}}
        <section class="{{ $kartu }}">
            <h2 class="{{ $judulKartu }}" data-kurir>Informasi Alamat &amp; Jadwal Pengantaran</h2>
            <h2 class="{{ $judulKartu }}" data-pickup>Informasi Pengambil &amp; Jadwal Penjemputan</h2>

            <div class="grid gap-4.5 sm:grid-cols-2">
                <label class="{{ $label }}">
                    <span><span data-kurir>Nama Penerima</span><span data-pickup>Nama Pengambil</span></span>
                    <input type="text" name="nama_penerima" value="{{ old('nama_penerima', $user->name) }}" autocomplete="name" required
                           class="{{ $input }} {{ $salah('nama_penerima') }}">
                    @error('nama_penerima') <span class="field-error">{{ $message }}</span> @enderror
                </label>
                <label class="{{ $label }}">
                    <span><span data-kurir>Nomor WhatsApp Penerima</span><span data-pickup>Nomor WhatsApp</span></span>
                    <input type="tel" name="no_whatsapp" value="{{ old('no_whatsapp', $user->no_hp) }}" placeholder="081234567890" autocomplete="tel" required
                           class="{{ $input }} {{ $salah('no_whatsapp') }}">
                    @error('no_whatsapp') <span class="field-error">{{ $message }}</span> @enderror
                </label>
            </div>

            {{-- ---- Khusus KURIR ---- --}}
            <div class="flex flex-col gap-4.5" data-kurir>
                {{-- Titik antar di peta: dipakai menghitung jarak & ongkir --}}
                <div class="flex flex-col gap-2">
                    <label for="cariLokasi" class="text-sm font-semibold">Titik Lokasi Antar</label>
                    <div class="relative">
                        <i class="bi bi-search pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-muted"></i>
                        <input type="search" id="cariLokasi" autocomplete="off" placeholder="Cari nama jalan, perumahan, atau gedung"
                               role="combobox" aria-autocomplete="list" aria-controls="saranLokasi" aria-expanded="false"
                               class="{{ $input }} pl-10.5">
                        <ul id="saranLokasi" role="listbox" hidden
                            class="absolute inset-x-0 top-full z-[1000] mt-1.5 max-h-72 overflow-y-auto rounded-[14px] border border-line bg-white py-1.5 shadow-pop"></ul>
                    </div>
                    <div id="peta" class="relative z-0 h-64 overflow-hidden rounded-[14px] border border-line bg-blush-50 sm:h-72 {{ $salah('lat') }}"
                         data-toko="{{ $toko[0] }},{{ $toko[1] }}" data-kunci-peta="{{ config('services.geoapify.peta_key') }}" data-url-cari="{{ route('checkout.cari-alamat') }}" data-url-ongkir="{{ route('checkout.ongkir') }}"></div>
                    <div class="flex flex-wrap items-center justify-between gap-2 text-[12.5px]">
                        <span id="infoJarak" class="text-muted" aria-live="polite">Cari alamat, lalu geser pin ke titik yang tepat.</span>
                        <button type="button" id="lokasiSaya" class="font-semibold text-maroon hover:underline"><i class="bi bi-crosshair"></i> Pakai lokasi saya</button>
                    </div>
                    <input type="hidden" name="lat" id="lat" value="{{ old('lat') }}">
                    <input type="hidden" name="lng" id="lng" value="{{ old('lng') }}">
                    @error('lat') <span class="field-error">{{ $message }}</span> @enderror
                    @error('lng') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <label class="{{ $label }}">Alamat Lengkap Pengiriman
                    <textarea name="alamat" rows="3" placeholder="Nama jalan, nomor rumah, kecamatan" required
                              class="field bg-white font-normal {{ $salah('alamat') }}">{{ old('alamat') }}</textarea>
                    @error('alamat') <span class="field-error">{{ $message }}</span> @enderror
                </label>

                <label class="{{ $label }}">
                    <span>Catatan / Patokan Pengantaran <span class="font-normal text-muted">(opsional)</span></span>
                    <input type="text" name="patokan" value="{{ old('patokan') }}" placeholder="cth: Pintu masuk utara, dekat parkiran motor" class="{{ $input }}">
                </label>

                <fieldset class="flex flex-col gap-2.5">
                    <legend class="{{ $label }} mb-2.5">Pilih Layanan Kurir</legend>
                    @foreach ($kurir as $kode => $k)
                        <label class="relative">
                            <input type="radio" name="layanan_kurir" value="{{ $kode }}" data-ongkir=""
                                   data-nama="{{ $k['nama'] }}" @checked($kurirDipilih === $kode) required
                                   class="peer absolute top-5.5 left-4.5 size-4.5 accent-maroon">
                            <span class="flex flex-col gap-1 rounded-[14px] border border-line py-4 pr-4.5 pl-13 transition-colors hover:border-maroon peer-checked:border-maroon peer-checked:bg-blush-50 peer-checked:ring-1 peer-checked:ring-maroon">
                                <span class="flex justify-between gap-3 text-[15px]"><strong>{{ $k['nama'] }}</strong><b class="shrink-0 text-maroon" data-harga-kurir="{{ $kode }}">–</b></span>
                                <small class="text-[12.5px] text-muted">{{ $k['ket'] }}</small>
                                <small class="text-[12px] text-muted">Tarif: {{ $rupiah($k['dasar']) }} ({{ \App\Models\Pesanan::KM_DASAR }} km pertama) + {{ $rupiah($k['per_km']) }}/km berikutnya</small>
                            </span>
                        </label>
                    @endforeach
                    @error('layanan_kurir') <span class="field-error">{{ $message }}</span> @enderror
                </fieldset>
            </div>

            {{-- ---- Khusus PICKUP ---- --}}
            <div class="flex flex-col gap-4.5" data-pickup>
                <span class="{{ $label }}">Lokasi Toko</span>
                <div class="flex gap-3.5 rounded-[14px] border border-line bg-blush-50 p-4.5">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-[10px] bg-blush text-lg text-maroon"><i class="bi bi-geo-alt"></i></span>
                    <div class="text-[13.5px] text-ink-soft">
                        <strong class="text-sm text-maroon">Atelier @bucket.imy</strong>
                        <p class="mt-1.5">{{ \App\Models\Pengaturan::alamat() }}</p>
                        <p class="mt-1.5 flex flex-wrap items-center gap-2 text-[13px]"><i class="bi bi-clock"></i> Senin – Sabtu 08.00 – 19.00 WIB
                            <span class="rounded-full bg-ok-soft px-2.5 py-0.5 text-[11.5px] font-semibold text-ok">Bisa pesan dadakan</span></p>
                        <a href="{{ \App\Models\Pengaturan::alamatUrl() }}"
                           target="_blank" rel="noopener noreferrer" class="mt-2.5 inline-block text-[13px] font-semibold text-maroon hover:underline">Buka di Google Maps <i class="bi bi-arrow-up-right"></i></a>
                    </div>
                </div>
            </div>

            {{-- ---- Jadwal (dua mode) ---- --}}
            <div class="grid gap-4.5 sm:grid-cols-2">
                <label class="{{ $label }}">
                    <span><span data-kurir>Tanggal Diantar</span><span data-pickup>Tanggal Diambil</span></span>
                    <input type="date" name="tanggal" value="{{ old('tanggal', isset($custom) ? max($custom->tanggal_dibutuhkan->toDateString(), now()->toDateString()) : now()->toDateString()) }}" min="{{ now()->toDateString() }}" required
                           class="{{ $input }} {{ $salah('tanggal') }}">
                    @error('tanggal') <span class="field-error">{{ $message }}</span> @enderror
                </label>
                <label class="{{ $label }}">
                    <span><span data-kurir>Slot Waktu Tiba</span><span data-pickup>Slot Waktu Ambil</span></span>
                    <select name="slot_waktu" required class="{{ $input }} {{ $salah('slot_waktu') }}">
                        @foreach ($slot as $s)
                            <option value="{{ $s }}" @selected(old('slot_waktu') === $s)>{{ $s }}</option>
                        @endforeach
                    </select>
                    @error('slot_waktu') <span class="field-error">{{ $message }}</span> @enderror
                </label>
            </div>

            <label class="{{ $label }}">
                <span>Catatan untuk Florist <span class="font-normal text-muted">(opsional)</span></span>
                <input type="text" name="catatan_florist" value="{{ old('catatan_florist') }}" maxlength="300"
                       placeholder="Contoh: pita warna dusty rose, jangan pakai bunga lily" class="{{ $input }}">
                <span class="text-xs font-normal text-muted">{{ isset($custom) ? 'Detail desain sudah disepakati lewat WhatsApp. Tambahkan catatan lain bila perlu.' : 'Tulisan kartu ucapan sudah diambil dari keranjang. Lihat di ringkasan pesanan.' }}</span>
            </label>
        </section>

        {{-- ================= KANAN: RINGKASAN ================= --}}
        <aside class="{{ $kartu }} gap-4 md:sticky md:top-24">
            <h2 class="{{ $judulKartu }}">Ringkasan Pesanan</h2>

            <ul class="flex flex-col gap-4">
                @foreach ($items as $item)
                    @php
                        $produk = $item->ukuran->produk;
                        if (! $produk) { continue; }
                    @endphp
                    <li class="flex gap-3.5">
                        @if ($produk->gambar_url)
                            <img src="{{ $produk->gambar_url }}" alt="" class="h-19.5 w-16 shrink-0 rounded-[10px] object-cover">
                        @else
                            <span class="flex h-19.5 w-16 shrink-0 items-center justify-center rounded-[10px] bg-blush text-[22px] text-rose"><i class="bi bi-flower1"></i></span>
                        @endif
                        <div class="flex flex-col gap-0.5">
                            <strong class="text-[15px]">{{ $produk->nama_produk }}</strong>
                            @if ($produk->trashed())
                                <small class="text-xs font-semibold text-danger">Sudah tidak dijual — hapus dari keranjang.</small>
                            @endif
                            <small class="text-xs text-muted">Ukuran {{ $item->nama_ukuran ?? $item->ukuran->nama_ukuran }}{{ $item->varian ? ' · ' . $item->varian : '' }}{{ $item->warna ? ' · ' . $item->warna : '' }} · {{ $item->jumlah }} buket</small>
                            @if (! isset($custom))
                            <small class="text-xs text-muted">Kartu: {!! $item->kartu_ucapan ? '<em class="text-ink">' . e($item->kartu_ucapan) . '</em>' : '-' !!}</small>
                            @else
                            <small class="text-xs text-muted">Request custom #{{ $custom->id }} · harga final dari admin</small>
                            @endif
                            <b class="mt-1 text-sm text-maroon">{{ $rupiah($item->subtotal) }}</b>
                        </div>
                    </li>
                @endforeach
            </ul>

            <dl class="flex flex-col gap-3 border-y border-line-soft py-3.5 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-muted">Subtotal Produk</dt><dd class="font-semibold">{{ $rupiah($subtotal) }}</dd></div>
                <div class="flex justify-between gap-3" data-kurir><dt id="labelOngkir" class="text-muted">Ongkos Kurir</dt><dd id="nilaiOngkir" class="font-semibold">-</dd></div>
                <div class="flex justify-between gap-3" data-pickup><dt class="text-muted">Biaya Penjemputan (Pick Up)</dt><dd class="font-semibold text-ok">Gratis (Rp0)</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-muted">Kartu Ucapan &amp; Pita</dt><dd class="font-semibold text-ok">Gratis</dd></div>
            </dl>

            <div class="flex items-baseline justify-between gap-3">
                <span class="text-[15px] font-semibold text-maroon">Total Pembayaran</span>
                <strong id="nilaiTotal" data-subtotal="{{ $subtotal }}" class="text-[26px] font-bold text-maroon">{{ $rupiah($subtotal) }}</strong>
            </div>

            <fieldset class="flex flex-col gap-2.5">
                <legend class="{{ $label }} mb-2.5">Metode Pembayaran</legend>
                <div class="grid grid-cols-2 gap-2.5">
                    @foreach (['qris' => ['QRIS', 'Dana, GoPay, OVO, ShopeePay, m-banking'], 'va' => ['Virtual Account', 'BCA, BNI, BRI, Mandiri']] as $nilai => [$nama, $ket])
                        <label>
                            <input type="radio" name="metode_pembayaran" value="{{ $nilai }}" @checked(old('metode_pembayaran', 'qris') === $nilai) class="peer sr-only">
                            <span class="flex h-full min-h-20 flex-col items-center justify-center gap-1 rounded-[14px] border border-line p-3 text-center transition-colors hover:border-maroon peer-checked:border-maroon peer-checked:bg-blush-50 peer-checked:ring-1 peer-checked:ring-maroon peer-checked:[&>strong]:text-maroon peer-focus-visible:ring-4 peer-focus-visible:ring-maroon/20">
                                <strong class="text-[15px]">{{ $nama }}</strong>
                                <small class="text-[11px] leading-snug text-muted">{{ $ket }}</small>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('metode_pembayaran') <span class="field-error">{{ $message }}</span> @enderror
            </fieldset>

            <p class="flex gap-2.5 rounded-[14px] border border-line bg-blush-50 p-3.5 text-xs leading-relaxed text-ink-soft">
                <i class="bi bi-shield-check text-maroon"></i>
                Buket dirangkai sesaat sebelum jadwal agar tetap segar. Foto hasil rangkaian dikirim untuk Anda setujui terlebih dulu.
            </p>

            <button type="submit" class="btn btn-lg btn-primary shadow-btn">
                <span data-kurir>Konfirmasi &amp; Bayar Sekarang</span>
                <span data-pickup>Konfirmasi &amp; Bayar, Ambil di Toko</span>
                <i class="bi bi-arrow-right"></i>
            </button>
        </aside>
    </div>
</form>
@endsection

@push('scripts')
{{-- Leaflet (peta) --}}
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
    (() => {
        const form = document.getElementById('checkoutForm');
        const rupiah = n => 'Rp' + n.toLocaleString('id-ID');
        const total = document.getElementById('nilaiTotal');
        const subtotal = Number(total.dataset.subtotal);

        const update = () => {
            const pickup = form.metode_pengiriman.value === 'pickup';

            // Tampilkan bagian sesuai mode. Input di bagian yang tersembunyi dimatikan
            // supaya "required"-nya tidak menahan form dan nilainya tidak ikut terkirim.
            form.querySelectorAll('[data-kurir]').forEach(el => {
                el.hidden = pickup;
                el.querySelectorAll('input, textarea, select').forEach(i => i.disabled = pickup);
            });
            form.querySelectorAll('[data-pickup]').forEach(el => el.hidden = !pickup);

            document.getElementById('introPickup').hidden = !pickup;
            document.getElementById('introKurir').hidden = pickup;

            // Hitung ulang ringkasan (hanya tampilan; harga final tetap dihitung server).
            // Ongkir kurir baru ada setelah titik antar dipilih di peta.
            const kurir = form.querySelector('input[name="layanan_kurir"]:checked');
            const adaOngkir = kurir && kurir.dataset.ongkir !== '';
            const ongkir = pickup || !adaOngkir ? 0 : Number(kurir.dataset.ongkir);
            document.getElementById('labelOngkir').textContent =
                kurir ? 'Ongkos Kurir (' + (kurir.value === 'motor' ? 'Motor' : 'Mobil') + ')' : 'Ongkos Kurir';
            document.getElementById('nilaiOngkir').textContent = pickup || adaOngkir ? rupiah(ongkir) : 'Pilih titik di peta';
            total.textContent = rupiah(subtotal + ongkir);

            if (!pickup) peta.tampil();
        };

        /* ---------- Peta: cari alamat, pin, jarak → ongkir ---------- */
        const peta = (() => {
            const el = document.getElementById('peta');
            const [tLat, tLng] = el.dataset.toko.split(',').map(Number);
            const inLat = document.getElementById('lat'), inLng = document.getElementById('lng');
            const info = document.getElementById('infoJarak');
            const cari = document.getElementById('cariLokasi'), saran = document.getElementById('saranLokasi');
            const token = form.querySelector('input[name="_token"]').value;
            let map, pin, garis, siap = false;

            // Rute toko → pelanggan (garis maroon bergaris tepi putih, seperti Google Maps)
            // pusat = true hanya setelah cari alamat / lokasi saya. Saat pin digeser, peta tidak dipindah-pindah.
            const gambarRute = (titik, pusat) => {
                garis?.remove(); garis = null;
                if (!titik || titik.length < 2) return;
                garis = L.layerGroup([
                    L.polyline(titik, { color: '#fff', weight: 9, opacity: 0.9 }),
                    L.polyline(titik, { color: '#8e3b4f', weight: 5, opacity: 0.95 }),
                ]).addTo(map);
                const batas = L.latLngBounds(titik);
                if (pusat && !map.getBounds().contains(batas)) map.fitBounds(batas, { padding: [36, 36], maxZoom: 17 });
            };

            const setOngkir = data => {
                form.querySelectorAll('input[name="layanan_kurir"]').forEach(r => {
                    r.dataset.ongkir = data ? data.ongkir[r.value] : '';
                    form.querySelector(`[data-harga-kurir="${r.value}"]`).textContent = data ? rupiah(data.ongkir[r.value]) : '–';
                });
                update();
            };

            let urutan = 0;
            const hitung = async (lat, lng, pusat = false) => {
                inLat.value = lat.toFixed(7); inLng.value = lng.toFixed(7);
                const ke = ++urutan;
                info.textContent = 'Menghitung jarak…'; info.className = 'text-muted';
                try {
                    const res = await fetch(el.dataset.urlOngkir, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                        body: JSON.stringify({ lat, lng }),
                    });
                    const data = await res.json();
                    if (ke !== urutan) return;                       // pin sudah digeser lagi
                    if (!res.ok) throw new Error(data.pesan || 'Gagal');
                    info.textContent = 'Jarak dari atelier ± ' + data.jarak_km.toLocaleString('id-ID') + ' km'
                        + (data.perkiraan ? ' (perkiraan)' : '');
                    info.className = 'font-semibold text-ink';
                    gambarRute(data.rute, pusat);
                    setOngkir(data);
                } catch (e) {
                    if (ke !== urutan) return;
                    info.textContent = 'Jarak belum bisa dihitung. Geser pin lagi atau coba sebentar lagi.';
                    info.className = 'text-danger';
                    gambarRute(null);
                    setOngkir(null);
                }
            };

            // pusat = true: geser peta ke titik (hasil cari / lokasi saya). Klik di peta: pin pindah, peta diam.
            const taruhPin = (lat, lng, zoom, pusat = false) => {
                if (!pin) {
                    pin = L.marker([lat, lng], {
                        draggable: true, title: 'Titik antar (geser untuk mengubah)', alt: 'Titik antar',
                        icon: L.divIcon({ className: '', iconSize: [34, 42], iconAnchor: [17, 40],
                            html: '<i class="bi bi-geo-alt-fill" style="font-size:38px;line-height:1;color:#c0392b;filter:drop-shadow(0 2px 2px rgb(0 0 0/.35))"></i>' }),
                    }).addTo(map);
                    pin.on('dragend', () => { const p = pin.getLatLng(); hitung(p.lat, p.lng); });
                } else pin.setLatLng([lat, lng]);
                if (pusat) map.setView([lat, lng], zoom ?? Math.max(map.getZoom(), 16));
                hitung(lat, lng, pusat);
            };

            const buat = () => {
                map = L.map(el, { scrollWheelZoom: true, touchZoom: true, wheelPxPerZoomLevel: 90 }).setView([tLat, tLng], 16);
                // Peta Geoapify gaya "OSM Bright" (mirip Google Maps: nama jalan & tempat jelas).
                // Hanya kunci khusus peta (GEOAPIFY_PETA_KEY) yang boleh terlihat di browser;
                // kalau kosong pakai tile OpenStreetMap supaya kunci server tidak bocor.
                const retina = L.Browser.retina ? '@2x' : '';
                const kunciPeta = el.dataset.kunciPeta;

                L.tileLayer(kunciPeta
                    ? `https://maps.geoapify.com/v1/tile/osm-bright/{z}/{x}/{y}${retina}.png?apiKey=${kunciPeta}`
                    : 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: kunciPeta ? 20 : 19,
                    attribution: (kunciPeta ? 'Powered by <a href="https://www.geoapify.com/" target="_blank">Geoapify</a> | ' : '')
                        + '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank">OpenStreetMap</a> contributors',
                }).addTo(map);
                L.marker([tLat, tLng], {
                    title: 'Atelier @bucket.imy', alt: 'Atelier @bucket.imy', keyboard: false,
                    icon: L.divIcon({ className: '', iconSize: [30, 30], iconAnchor: [15, 15],
                        html: '<span style="display:grid;place-items:center;width:30px;height:30px;border-radius:50%;background:#8e3b4f;color:#fff;border:3px solid #fff;box-shadow:0 2px 6px rgb(0 0 0/.3);font-size:13px"><i class="bi bi-shop"></i></span>' }),
                }).addTo(map).bindTooltip('Atelier @bucket.imy');
                map.on('click', e => taruhPin(e.latlng.lat, e.latlng.lng));

                // Kembali dari error validasi: pin di titik sebelumnya
                if (inLat.value && inLng.value) taruhPin(Number(inLat.value), Number(inLng.value), 16, true);
            };

            // Saran alamat (lewat server, kunci Geoapify tidak terlihat di browser)
            let jeda, hasil = [];
            const tutupSaran = () => { saran.hidden = true; cari.setAttribute('aria-expanded', 'false'); };
            const pilih = a => {
                cari.value = a.label;
                tutupSaran();
                const alamat = form.querySelector('textarea[name="alamat"]');
                if (!alamat.value.trim()) alamat.value = a.alamat;
                taruhPin(a.lat, a.lng, 17, true);
            };
            cari.addEventListener('input', () => {
                clearTimeout(jeda);
                const q = cari.value.trim();
                if (q.length < 3) return tutupSaran();
                jeda = setTimeout(async () => {
                    try {
                        hasil = await (await fetch(el.dataset.urlCari + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })).json();
                    } catch { hasil = []; }
                    saran.innerHTML = '';
                    if (!hasil.length) {
                        saran.innerHTML = '<li class="px-4 py-2.5 text-[13px] text-muted">Tidak ditemukan. Coba kata lain, atau klik langsung di peta.</li>';
                    }
                    hasil.forEach((a, i) => {
                        const li = document.createElement('li');
                        li.role = 'option'; li.tabIndex = -1; li.dataset.i = i;
                        li.className = 'cursor-pointer px-4 py-2.5 text-[13px] hover:bg-blush-50 focus:bg-blush-50 focus:outline-none';
                        li.innerHTML = '<strong class="block text-ink"></strong><span class="text-muted"></span>';
                        li.querySelector('strong').textContent = a.label;
                        li.querySelector('span').textContent = a.alamat;
                        li.addEventListener('mousedown', ev => { ev.preventDefault(); pilih(a); });
                        li.addEventListener('keydown', ev => { if (ev.key === 'Enter') { ev.preventDefault(); pilih(a); } });
                        saran.append(li);
                    });
                    saran.hidden = false; cari.setAttribute('aria-expanded', 'true');
                }, 400);
            });
            cari.addEventListener('keydown', e => {
                if (e.key === 'Enter') { e.preventDefault(); if (hasil[0] && !saran.hidden) pilih(hasil[0]); }   // jangan kirim form
                if (e.key === 'ArrowDown' && !saran.hidden) { e.preventDefault(); saran.querySelector('[role=option]')?.focus(); }
                if (e.key === 'Escape') tutupSaran();
            });
            saran.addEventListener('keydown', e => {
                const li = document.activeElement;
                if (e.key === 'ArrowDown') { e.preventDefault(); li.nextElementSibling?.focus(); }
                if (e.key === 'ArrowUp') { e.preventDefault(); (li.previousElementSibling || cari).focus(); }
                if (e.key === 'Escape') { tutupSaran(); cari.focus(); }
            });
            cari.addEventListener('blur', () => setTimeout(() => { if (!saran.contains(document.activeElement)) tutupSaran(); }, 150));

            document.getElementById('lokasiSaya').addEventListener('click', () => {
                if (!navigator.geolocation) return (info.textContent = 'Browser tidak mendukung lokasi.');
                info.textContent = 'Mencari lokasi kamu…';
                navigator.geolocation.getCurrentPosition(
                    p => { peta.tampil(); taruhPin(p.coords.latitude, p.coords.longitude, 17, true); },
                    () => { info.textContent = 'Izin lokasi ditolak. Cari alamat atau klik di peta.'; info.className = 'text-danger'; },
                    { enableHighAccuracy: true, timeout: 10000 },
                );
            });

            return {
                // Leaflet butuh kotak yang terlihat: dibuat saat bagian kurir tampil
                tampil() {
                    if (typeof L === 'undefined') { info.textContent = 'Peta gagal dimuat. Muat ulang halaman.'; return; }
                    if (!siap) { buat(); siap = true; }
                    setTimeout(() => map.invalidateSize(), 0);
                },
            };
        })();

        form.addEventListener('change', e => { if (e.target !== document.getElementById('cariLokasi')) update(); });
        update();
    })();
</script>
@endpush