<?php

namespace App\Services;

use App\Models\Pengaturan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Peta & jarak lewat Geoapify (geoapify.com). Kunci di .env: GEOAPIFY_KEY.
 * Kunci hanya dipakai di server, tidak pernah dikirim ke browser.
 */
class GeoapifyService
{

    private function url(): string
    {
        return rtrim(config('services.geoapify.base_url'), '/');
    }

    public function aktif(): bool
    {
        return filled(config('services.geoapify.key'));
    }

    /** Titik toko [lat, lng]: dari Profil toko (hasil geocode alamat) atau .env (TOKO_LAT, TOKO_LNG). */
    public function toko(): array
    {
        return Pengaturan::toko();
    }

    /**
     * Cari titik [lat, lng] dari alamat teks (dipakai saat alamat toko diubah di Profil toko).
     * @return array{0: float, 1: float}|null
     */
    public function geocode(string $alamat): ?array
    {
        if (! $this->aktif() || trim($alamat) === '') {
            return null;
        }

        try {
            $res = Http::timeout(8)->get($this->url() . '/v1/geocode/search', [
                'text'   => $alamat,
                'filter' => 'countrycode:id',
                'format' => 'json',
                'limit'  => 1,
                'lang'   => 'id',
                'apiKey' => config('services.geoapify.key'),
            ]);

            $titik = $res->json('results.0');
            if (! $titik || ! isset($titik['lat'], $titik['lon'])) {
                Log::warning('Geoapify geocode tanpa hasil', ['status' => $res->status(), 'alamat' => $alamat]);

                return null;
            }

            return [(float) $titik['lat'], (float) $titik['lon']];
        } catch (Throwable $e) {
            Log::warning('Geoapify geocode gagal', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Saran alamat untuk kotak pencarian di checkout (Indonesia, diutamakan yang dekat toko).
     * @return array<int, array{label: string, alamat: string, lat: float, lng: float}>
     */
    public function cariAlamat(string $teks): array
    {
        if (! $this->aktif()) {
            return [];
        }

        [$lat, $lng] = $this->toko();

        return Cache::remember('geo-cari:' . md5(mb_strtolower($teks)), now()->addDay(), function () use ($teks, $lat, $lng) {
            try {
                $res = Http::timeout(8)->get($this->url() . '/v1/geocode/autocomplete', [
                    'text'   => $teks,
                    'filter' => 'countrycode:id',
                    'bias'   => "proximity:{$lng},{$lat}",
                    'lang'   => 'id',
                    'limit'  => 5,
                    'apiKey' => config('services.geoapify.key'),
                ]);

                return collect($res->json('features', []))->map(fn ($f) => [
                    'label'  => $f['properties']['address_line1'] ?? $f['properties']['formatted'] ?? '',
                    'alamat' => $f['properties']['formatted'] ?? '',
                    'lat'    => (float) $f['geometry']['coordinates'][1],
                    'lng'    => (float) $f['geometry']['coordinates'][0],
                ])->filter(fn ($a) => $a['alamat'] !== '')->values()->all();
            } catch (Throwable $e) {
                Log::warning('Geoapify autocomplete gagal', ['error' => $e->getMessage()]);

                return [];
            }
        });
    }

    /** Jarak jalan (km) dari toko ke titik tujuan. null kalau Geoapify gagal. */
    public function jarakDariToko(float $lat, float $lng): ?float
    {
        return $this->rute($lat, $lng)['km'] ?? null;
    }

    /** Jarak garis lurus (km) toko → titik (haversine). Tidak butuh API. */
    public function jarakGarisLurus(float $lat, float $lng): float
    {
        [$tLat, $tLng] = $this->toko();
        $r = 6371; // jari-jari bumi (km)

        $dLat = deg2rad($lat - $tLat);
        $dLng = deg2rad($lng - $tLng);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($tLat)) * cos(deg2rad($lat)) * sin($dLng / 2) ** 2;

        return round($r * 2 * atan2(sqrt($a), sqrt(1 - $a)), 2);
    }

    /**
     * Perkiraan jarak tempuh kalau rute Geoapify gagal: garis lurus + 30% (belokan jalan).
     * Dipakai supaya checkout kurir tetap bisa diselesaikan saat API mati / pin di area tanpa jalan.
     */
    public function perkiraanKm(float $lat, float $lng): float
    {
        return round($this->jarakGarisLurus($lat, $lng) * 1.3, 2);
    }

    /**
     * Rute jalan dari toko ke titik tujuan: jarak (km) + garis rute [[lat, lng], ...] untuk digambar di peta.
     * Disimpan di cache supaya titik yang sama tidak dihitung ulang (hemat kredit).
     * @return array{km: float, garis: array<int, array{0: float, 1: float}>}|null
     */
    public function rute(float $lat, float $lng): ?array
    {
        if (! $this->aktif()) {
            return null;
        }

        [$tLat, $tLng] = $this->toko();
        $kunci = sprintf('geo-rute:%.5f,%.5f:%.5f,%.5f', $tLat, $tLng, $lat, $lng);

        if ($ada = Cache::get($kunci)) {
            return $ada;
        }

        try {
            $res = Http::timeout(10)->get($this->url() . '/v1/routing', [
                'waypoints' => "{$tLat},{$tLng}|{$lat},{$lng}",
                'mode'      => 'drive',
                'apiKey'    => config('services.geoapify.key'),
            ]);

            $meter = $res->json('features.0.properties.distance');
            if (! is_numeric($meter)) {
                Log::warning('Geoapify routing tanpa hasil', ['status' => $res->status(), 'isi' => $res->json('message')]);

                return null;
            }

            // Geometri: LineString / MultiLineString berisi [lng, lat] → dibalik jadi [lat, lng]
            $geo = $res->json('features.0.geometry', []);
            $bagian = ($geo['type'] ?? '') === 'LineString' ? [$geo['coordinates'] ?? []] : ($geo['coordinates'] ?? []);
            $garis = [];
            foreach ($bagian as $potong) {
                foreach ($potong as $t) {
                    $garis[] = [round($t[1], 6), round($t[0], 6)];
                }
            }
            // Rute panjang: cukup ±400 titik supaya ringan
            if (($n = count($garis)) > 400) {
                $lompat = (int) ceil($n / 400);
                $garis = array_values(array_filter($garis, fn ($_, $i) => $i % $lompat === 0 || $i === $n - 1, ARRAY_FILTER_USE_BOTH));
            }

            $hasil = ['km' => round($meter / 1000, 2), 'garis' => $garis];
            Cache::put($kunci, $hasil, now()->addDays(30));

            return $hasil;
        } catch (Throwable $e) {
            Log::warning('Geoapify routing gagal', ['error' => $e->getMessage()]);

            return null;
        }
    }
}
