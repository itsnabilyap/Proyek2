<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';
    protected $primaryKey = 'kunci';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['kunci', 'nilai'];

    /** Nilai awal kalau belum pernah disimpan. */
    public const BAWAAN = [
        'nama_toko' => '@bucket.imy',
        'telepon'   => '0815-1387-1179',
        'wa_admin'  => '',
        'alamat'    => 'Jl. Tridaya Barat, Karanganyar, Kec. Indramayu, Kabupaten Indramayu, Jawa Barat 45213',
        'logo'      => null,
        'toko_lat'  => null,
        'toko_lng'  => null,
    ];

    /** Semua pengaturan, disimpan di cache supaya tidak query terus. */
    public static function semua(): array
    {
        return Cache::rememberForever('pengaturan', fn () => array_merge(
            self::BAWAAN,
            static::pluck('nilai', 'kunci')->all()
        ));
    }

    /** Contoh: Pengaturan::ambil('alamat') */
    public static function ambil(string $kunci, mixed $default = null): mixed
    {
        return self::semua()[$kunci] ?? $default;
    }

    public static function simpan(array $data): void
    {
        foreach ($data as $kunci => $nilai) {
            static::updateOrCreate(['kunci' => $kunci], ['nilai' => $nilai]);
        }
        Cache::forget('pengaturan');
    }

    public static function logoUrl(): ?string
    {
        $logo = self::ambil('logo');

        return $logo ? asset('images/toko/' . $logo) : null;
    }

    /** Nomor telepon toko (dari Profil toko). */
    public static function telepon(): string
    {
        return trim((string) self::ambil('telepon')) ?: self::BAWAAN['telepon'];
    }

    /** Nomor format 62... untuk link wa.me. */
    public static function teleponWa(): string
    {
        $angka = preg_replace('/\D+/', '', self::telepon());

        return match (true) {
            str_starts_with($angka, '62') => $angka,
            str_starts_with($angka, '0')  => '62' . substr($angka, 1),
            str_starts_with($angka, '8')  => '62' . $angka,
            default                       => $angka,
        };
    }

    /** Tampilan nomor: +62 815-1387-1179 */
    public static function teleponTampil(): string
    {
        $wa = self::teleponWa();

        if (! str_starts_with($wa, '62')) {
            return self::telepon();
        }

        $nasional = substr($wa, 2);
        $potong = array_filter([
            substr($nasional, 0, 3),
            substr($nasional, 3, 4),
            substr($nasional, 7),
        ], fn ($p) => $p !== '');

        return '+62 ' . implode('-', $potong);
    }

    /**
     * Nomor WhatsApp admin untuk notifikasi pesanan baru.
     * Kalau "No. WhatsApp admin" dikosongkan, notifikasi dikirim ke No. telepon toko.
     */
    public static function waAdmin(): ?string
    {
        $nomor = trim((string) self::ambil('wa_admin'));

        if ($nomor !== '') {
            return $nomor;
        }

        $telepon = trim((string) self::ambil('telepon'));

        return $telepon !== '' ? $telepon : null;
    }

    /** Link chat WhatsApp toko, opsional dengan pesan awal. */
    public static function waLink(?string $pesan = null): string
    {
        $link = 'https://wa.me/' . self::teleponWa();

        return filled($pesan) ? $link . '?text=' . urlencode($pesan) : $link;
    }

    /** Alamat toko (dari Profil toko). */
    public static function alamat(): string
    {
        return trim((string) self::ambil('alamat')) ?: self::BAWAAN['alamat'];
    }

    /** Link Google Maps untuk alamat toko. */
    public static function alamatUrl(): string
    {
        return 'https://www.google.com/maps/search/?api=1&query=' . urlencode(self::alamat());
    }

    /** Titik peta toko [lat, lng]: hasil geocode alamat di Profil toko, atau TOKO_LAT/LNG di .env. */
    public static function toko(): array
    {
        $lat = self::ambil('toko_lat');
        $lng = self::ambil('toko_lng');

        if (is_numeric($lat) && is_numeric($lng)) {
            return [(float) $lat, (float) $lng];
        }

        return [(float) config('services.geoapify.toko_lat'), (float) config('services.geoapify.toko_lng')];
    }
}