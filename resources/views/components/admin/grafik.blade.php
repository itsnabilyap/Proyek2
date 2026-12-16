{{--
    Grafik garis (1 atau lebih seri) untuk halaman Laporan.
    $grafik : collection berisi ['label', 'lengkap'] per titik sumbu X
    $seri   : [['nama' => 'Pendapatan', 'warna' => 'var(--color-maroon)', 'nilai' => [int, ...]], ...]
    $judul, $catatan : teks kepala kartu
--}}
@props(['grafik', 'seri', 'judul', 'catatan' => ''])

@php
    $rp = fn ($n) => 'Rp' . number_format((int) $n, 0, ',', '.');
    $rpRingkas = fn ($n) => $n >= 1_000_000
        ? 'Rp' . rtrim(rtrim(number_format($n / 1_000_000, 1, ',', '.'), '0'), ',') . 'jt'
        : ($n >= 1000 ? 'Rp' . number_format($n / 1000, 0, ',', '.') . 'rb' : 'Rp' . $n);

    $n = $grafik->count();
    $banyak = count($seri) > 1;
    $maks = max(array_map(fn ($s) => max($s['nilai'] ?: [0]), $seri));
    $kosong = $maks <= 0;

    // Sumbu Y: 4 jarak dengan angka bulat (1, 2, 2.5 atau 5 × 10^k). Kalau semua nol: 0 - 100rb.
    if ($kosong) {
        $step = 25000;
    } else {
        $kasar = $maks / 4;
        $pangkat = 10 ** floor(log10($kasar));
        $step = collect([1, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10])->map(fn ($k) => $k * $pangkat)->first(fn ($v) => $v >= $kasar);
    }
    $atas = $step * 4;
    $garisY = range(4, 0, -1); // 4 = paling atas

    // Kurva halus monotone (tidak pernah turun di bawah 0 atau melewati puncak data)
    $kurva = function (array $p) {
        $k = count($p);
        if ($k < 2) return $k ? "M{$p[0][0]},{$p[0][1]}" : '';
        $d = []; $m = [];
        for ($i = 0; $i < $k - 1; $i++) $d[$i] = ($p[$i + 1][1] - $p[$i][1]) / ($p[$i + 1][0] - $p[$i][0]);
        $m[0] = $d[0]; $m[$k - 1] = $d[$k - 2];
        for ($i = 1; $i < $k - 1; $i++) $m[$i] = $d[$i - 1] * $d[$i] <= 0 ? 0 : 2 / (1 / $d[$i - 1] + 1 / $d[$i]);
        $s = sprintf('M%.2f,%.2f', $p[0][0], $p[0][1]);
        for ($i = 0; $i < $k - 1; $i++) {
            $h = ($p[$i + 1][0] - $p[$i][0]) / 3;
            $s .= sprintf(' C%.2f,%.2f %.2f,%.2f %.2f,%.2f',
                $p[$i][0] + $h, $p[$i][1] + $m[$i] * $h,
                $p[$i + 1][0] - $h, $p[$i + 1][1] - $m[$i + 1] * $h,
                $p[$i + 1][0], $p[$i + 1][1]);
        }
        return $s;
    };

    // Titik tiap seri di ruang 0–1000 (x) × 0–100 (y). x di tengah kolom supaya sejajar label.
    $semuaTitik = [];
    foreach ($seri as $si => $s) {
        $semuaTitik[$si] = collect($s['nilai'])->map(fn ($v, $i) => [($i + 0.5) / max(1, $n) * 1000, 100 - $v / $atas * 100])->all();
    }

    $tiapLabel = max(1, (int) ceil($n / 8)); // ±8 label sumbu X
@endphp
<section class="kartu break-inside-avoid print:mb-4">
    <div class="mb-5 flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="text-[17px] font-bold">{{ $judul }}</h2>
        @if ($catatan)<small class="text-xs text-muted">{{ $catatan }}<span class="print:hidden">. Arahkan kursor ke grafik untuk detail</span>.</small>@endif
    </div>

    @if ($banyak)
        <div class="mb-3 flex flex-wrap gap-4 text-xs text-muted">
            @foreach ($seri as $s)
                <span class="inline-flex items-center gap-1.5"><span class="inline-block size-2.5 rounded-full" style="background: {{ $s['warna'] }}"></span>{{ $s['nama'] }}</span>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-[auto_minmax(0,1fr)] gap-x-3">
        {{-- Sumbu Y --}}
        <div class="relative h-60 print:h-40 text-right text-[11px] text-muted tabular-nums">
            @foreach ($garisY as $j)
                <span class="absolute right-0 -translate-y-1/2 whitespace-nowrap" style="top: {{ 100 - $j * 25 }}%">{{ $rpRingkas($step * $j) }}</span>
            @endforeach
            <span class="invisible">{{ $rpRingkas($atas) }}</span>
        </div>

        {{-- Area plot --}}
        <div class="relative h-60 print:h-40">
            @foreach ($garisY as $j)
                <div @class(['pointer-events-none absolute inset-x-0 border-t', 'border-line' => $j === 0, 'border-dashed border-line-soft' => $j > 0]) style="top: {{ 100 - $j * 25 }}%"></div>
            @endforeach

            {{-- Garis (+ area kalau seri tunggal) --}}
            <svg viewBox="0 0 1000 100" preserveAspectRatio="none" class="absolute inset-0 size-full overflow-visible" aria-hidden="true">
                @foreach ($seri as $si => $s)
                    @php
                        $garis = $kurva($semuaTitik[$si]);
                        $t = $semuaTitik[$si];
                        $area = (! $banyak && $n) ? $garis . sprintf(' L%.2f,100 L%.2f,100 Z', end($t)[0], $t[0][0]) : '';
                    @endphp
                    @if ($area)<path d="{{ $area }}" fill="{{ $s['warna'] }}" fill-opacity="0.08"/>@endif
                    <path d="{{ $garis }}" fill="none" stroke="{{ $s['warna'] }}" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
                @endforeach
            </svg>

            @if ($kosong)
                <div class="pointer-events-none absolute inset-0 flex items-center justify-center text-[13px] text-muted">Belum ada data pada periode ini</div>
            @endif

            {{-- Kolom hover: garis vertikal + titik + tooltip --}}
            <div class="absolute inset-0 flex">
                @foreach ($grafik as $i => $g)
                    @php
                        $yAtas = min(array_map(fn ($t) => $t[$i][1], $semuaTitik));
                        $label = $g['lengkap'] . ': ' . collect($seri)->map(fn ($s) => $s['nama'] . ' ' . $rp($s['nilai'][$i]))->implode(', ');
                    @endphp
                    <div class="group relative h-full flex-1 outline-none" tabindex="0" aria-label="{{ $label }}">
                        <div class="pointer-events-none absolute inset-y-0 left-1/2 hidden border-l border-dashed border-maroon/40 group-hover:block group-focus:block"></div>
                        @foreach ($seri as $si => $s)
                            {{-- Lebih dari 31 titik: titik disembunyikan, muncul saat disorot --}}
                            <span @class(['pointer-events-none absolute left-1/2 size-2 -translate-1/2 rounded-full border-2 bg-white transition-transform group-hover:scale-150 group-focus:scale-150', 'opacity-0 group-hover:opacity-100 group-focus:opacity-100' => $n > 31])
                                  style="top: {{ $semuaTitik[$si][$i][1] }}%; border-color: {{ $s['warna'] }}"></span>
                        @endforeach
                        <div @class([
                                'pointer-events-none absolute z-10 mb-2.5 hidden -translate-y-full rounded-lg bg-ink px-2.5 py-1.5 text-[11px] whitespace-nowrap text-white shadow-pop group-hover:block group-focus:block',
                                'left-1/2 -translate-x-1/2' => $i > 0 && $i < $n - 1,
                                'left-0' => $i === 0,
                                'right-0' => $i === $n - 1 && $n > 1,
                             ]) style="top: calc({{ $yAtas }}% - 8px)">
                            <span class="text-white/70">{{ $g['lengkap'] }}</span>
                            @foreach ($seri as $s)
                                <br>
                                @if ($banyak)<span class="mr-1 inline-block size-2 rounded-full" style="background: {{ $s['warna'] }}"></span><span class="text-white/70">{{ $s['nama'] }}:</span> @endif<b class="tabular-nums">{{ $rp($s['nilai'][$i]) }}</b>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Sumbu X --}}
        <div></div>
        <div class="mt-2 flex text-[11px] text-muted">
            @foreach ($grafik as $i => $g)
                {{-- Di HP label dijarangkan 2× supaya tidak bertumpuk --}}
                <span @class(['min-w-0 flex-1 text-center whitespace-nowrap', 'max-sm:invisible' => ($i / $tiapLabel) % 2 === 1])>{{ $i % $tiapLabel === 0 ? $g['label'] : '' }}</span>
            @endforeach
        </div>
    </div>
</section>
