@php
    $rpL = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
    $labelPeriode = $dari->translatedFormat('j F Y') . ($dari->isSameDay($sampai) ? '' : ' - ' . $sampai->translatedFormat('j F Y'));
    $namaToko = \App\Models\Pengaturan::ambil('nama_toko') ?: '@bucket.imy';
@endphp

<style>
    @media print {
        @page { size: A4 portrait; margin: 12mm; }
        html, body { background: #fff !important; }
        main { padding: 0 !important; }

        .lk-wrap { font-family: Arial, Helvetica, sans-serif; color: #1f1f1f; font-size: 10px; line-height: 1.35; }
        .lk-wrap h1 { margin: 0; color: #9B4555; font-size: 19px; font-weight: 700; }
        .lk-wrap h2 { margin: 2px 0 0; font-size: 14px; font-weight: 700; }
        .lk-wrap .lk-sub { margin: 2px 0 0; color: #666; font-size: 9.5px; }

        .lk-kotak { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin: 12px 0; }
        .lk-kotak > div { border: 1px solid #d9d9d9; border-radius: 7px; padding: 8px 10px; break-inside: avoid; }
        .lk-kotak span { display: block; color: #555; font-size: 9px; }
        .lk-kotak strong { display: block; margin-top: 3px; font-size: 13px; font-weight: 700; }

        .lk-tabel { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .lk-tabel th, .lk-tabel td { border: 1px solid #d9d9d9; padding: 5px 8px; text-align: left; vertical-align: top; }
        .lk-tabel th { font-weight: 700; }
        .lk-tabel .kanan { text-align: right; white-space: nowrap; }
        .lk-tabel .total td { font-weight: 700; }
        .lk-tabel tr { break-inside: avoid; }
        .lk-tabel thead { display: table-header-group; }

        .lk-wrap .lk-catatan { margin: 0 0 10px; font-size: 9.5px; }
        .lk-wrap .lk-kaki { margin: 8px 0 0; color: #555; font-size: 9px; }
    }
</style>

<div class="lk-wrap">
    <h1>{{ $namaToko }}</h1>
    <h2>Laporan Keuangan</h2>
    <p class="lk-sub">Laporan Keuangan · {{ $labelPeriode }}</p>

    <div class="lk-kotak">
        <div>
            <span>Total transaksi</span>
            <strong>{{ $ringkas['pesanan'] }}</strong>
        </div>
        <div>
            <span>Total pendapatan</span>
            <strong>{{ $rpL($ringkas['pendapatan']) }}</strong>
        </div>
        <div>
            <span>Total pengeluaran</span>
            <strong>{{ $rpL($ringkas['pengeluaran']) }}</strong>
        </div>
        <div>
            <span>Laba bersih</span>
            <strong>{{ $ringkas['laba'] < 0 ? '-' : '' }}{{ $rpL(abs($ringkas['laba'])) }}</strong>
        </div>
    </div>

    <table class="lk-tabel">
        <colgroup>
            <col style="width: 56%">
            <col style="width: 16%">
            <col style="width: 28%">
        </colgroup>
        <thead>
            <tr>
                <th>Metode bayar</th>
                <th class="kanan">Transaksi</th>
                <th class="kanan">Pendapatan</th>
            </tr>
        </thead>
        <tbody>
            @foreach (['qris' => 'QRIS', 'va' => 'VA BCA'] as $k => $label)
                <tr>
                    <td>{{ $label }}</td>
                    <td class="kanan">{{ $bayar[$k]->jumlah ?? 0 }}</td>
                    <td class="kanan">{{ $rpL($bayar[$k]->total ?? 0) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p class="lk-catatan">Pesanan pick up: {{ $terima['pickup'] ?? 0 }} dari {{ $ringkas['pesanan'] }} transaksi.</p>

    <table class="lk-tabel">
        <colgroup>
            <col style="width: 30%">
            <col style="width: 12%">
            <col style="width: 20%">
            <col style="width: 19%">
            <col style="width: 19%">
        </colgroup>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th class="kanan">Transaksi</th>
                <th class="kanan">Pendapatan</th>
                <th class="kanan">Pengeluaran</th>
                <th class="kanan">Selisih</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($grafik as $g)
                <tr>
                    <td>{{ $g['lengkap'] }}</td>
                    <td class="kanan">{{ $g['transaksi'] ?? 0 }}</td>
                    <td class="kanan">{{ $rpL($g['nilai']) }}</td>
                    <td class="kanan">{{ $rpL($g['keluar']) }}</td>
                    <td class="kanan">{{ $rpL($g['nilai'] - $g['keluar']) }}</td>
                </tr>
            @endforeach
            <tr class="total">
                <td>Total</td>
                <td class="kanan">{{ $ringkas['pesanan'] }}</td>
                <td class="kanan">{{ $rpL($ringkas['pendapatan']) }}</td>
                <td class="kanan">{{ $rpL($ringkas['pengeluaran']) }}</td>
                <td class="kanan">{{ $rpL($ringkas['laba']) }}</td>
            </tr>
        </tbody>
    </table>

    <p class="lk-kaki">Dicetak {{ now()->format('d/m/Y H.i') }} oleh {{ auth()->user()->name }}</p>
</div>
