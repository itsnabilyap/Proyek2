<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Filter periode yang dipakai bersama (Laporan, Pengeluaran):
 * ?periode=7hari|30hari|bulan_ini|... atau ?dari=YYYY-MM-DD&sampai=YYYY-MM-DD.
 */
class Periode
{
    public const PILIHAN = [
        'hari_ini'   => 'Hari ini',
        '7hari'      => '7 hari',
        '30hari'     => '30 hari',
        'bulan_ini'  => 'Bulan ini',
        'bulan_lalu' => 'Bulan lalu',
        'tahun_ini'  => 'Tahun ini',
    ];

    /** @return array{0: Carbon, 1: Carbon, 2: string} [dari, sampai, kunci ('custom' kalau tanggal manual)] */
    public static function dari(Request $r): array
    {
        if (! $r->filled('periode') && ($r->filled('dari') || $r->filled('sampai'))) {
            $r->validate([
                'dari'   => ['required', 'date'],
                'sampai' => ['required', 'date', 'after_or_equal:dari'],
            ], [
                'sampai.after_or_equal' => 'Tanggal "sampai" tidak boleh sebelum tanggal "dari".',
            ]);

            return [Carbon::parse($r->query('dari'))->startOfDay(), Carbon::parse($r->query('sampai'))->endOfDay(), 'custom'];
        }

        $kunci = array_key_exists($r->query('periode'), self::PILIHAN) ? $r->query('periode') : 'bulan_ini';

        [$dari, $sampai] = self::rentang($kunci);

        return [$dari->startOfDay(), $sampai->endOfDay(), $kunci];
    }

    /** Tanggal awal & akhir untuk satu pilihan cepat. */
    public static function rentang(string $kunci): array
    {
        $hariIni = today();

        return match ($kunci) {
            'hari_ini'   => [$hariIni->copy(), $hariIni->copy()],
            '7hari'      => [$hariIni->copy()->subDays(6), $hariIni->copy()],
            '30hari'     => [$hariIni->copy()->subDays(29), $hariIni->copy()],
            'bulan_lalu' => [$hariIni->copy()->subMonthNoOverflow()->startOfMonth(), $hariIni->copy()->subMonthNoOverflow()->endOfMonth()],
            'tahun_ini'  => [$hariIni->copy()->startOfYear(), $hariIni->copy()],
            default      => [$hariIni->copy()->startOfMonth(), $hariIni->copy()],
        };
    }

    /** Label periode, mis. "1 Desember 2026 - 8 Desember 2026". */
    public static function label(Carbon $dari, Carbon $sampai): string
    {
        return $dari->translatedFormat('j F Y') . ($dari->isSameDay($sampai) ? '' : ' - ' . $sampai->translatedFormat('j F Y'));
    }
}
