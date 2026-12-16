<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pesanan extends Model
{
    protected $table = 'pesanan';

    protected $fillable = [
        'user_id', 'metode_pengiriman', 'layanan_kurir', 'nama_penerima', 'no_whatsapp',
        'alamat', 'patokan', 'lat', 'lng', 'jarak_km', 'tanggal', 'slot_waktu', 'catatan_florist',
        'subtotal', 'ongkir', 'total_harga', 'metode_pembayaran', 'status_pesanan',
    ];

    /**
     * Tarif kurir toko. Ongkir = dasar (sudah termasuk KM_DASAR km pertama) + per_km x sisa jarak.
     * Ubah angkanya di sini. Jarak dihitung server dari titik peta di checkout (Geoapify).
     */
    public const KM_DASAR = 3;

    public const KURIR = [
        'motor' => ['nama' => 'Kurir Instan Motor', 'dasar' => 10000, 'per_km' => 2000,
                    'ket' => 'Cocok untuk buket ukuran Small sampai Medium. Lebih cepat dan ekonomis.'],
        'mobil' => ['nama' => 'Kurir Mobil AC (Buket Besar / Premium)', 'dasar' => 30000, 'per_km' => 3000,
                    'ket' => 'Untuk buket Large, giant bouquet, rangkaian papan, atau pengiriman jarak jauh.'],
    ];

    /** Ongkir untuk jarak tertentu. Sisa km dibulatkan ke atas (sisa 3,2 km dihitung 4 km). */
    public static function hitungOngkir(string $kurir, float $km): int
    {
        $t = self::KURIR[$kurir];

        return $t['dasar'] + (int) ceil(max(0, $km - self::KM_DASAR)) * $t['per_km'];
    }

    public const SLOT = ['09.00 – 11.00 WIB', '11.00 – 13.00 WIB', '13.00 – 15.00 WIB', '15.00 – 17.00 WIB', '17.00 – 19.00 WIB'];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'subtotal' => 'integer', 'ongkir' => 'integer', 'total_harga' => 'integer',
                'lat' => 'float', 'lng' => 'float', 'jarak_km' => 'float'];
    }

    protected static function booted(): void
    {
        // Kode dibuat dari id, jadi diisi setelah baris tersimpan.
        static::created(function (Pesanan $pesanan) {
            $pesanan->kode_pesanan = 'BKT-' . str_pad((string) $pesanan->id, 4, '0', STR_PAD_LEFT);
            $pesanan->saveQuietly();
        });
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function detailPesanan(): HasMany
    {
        return $this->hasMany(DetailPesanan::class);
    }

    public function pembayaran(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Pembayaran::class);
    }
    
    /** Batalkan pesanan + kembalikan stok. */
    public function batalkan(): void
    {
        if ($this->status_pesanan !== 'menunggu_pembayaran') {
            return;
        }
    
        foreach ($this->detailPesanan as $item) {
            if ($item->produk_id) {
                Produk::whereKey($item->produk_id)->increment('stok', $item->jumlah);
            }
        }
    
        $this->update(['status_pesanan' => 'dibatalkan']);

        // Tagihan request custom batal → lepaskan, supaya pelanggan bisa bayar ulang
        Custom::where('pesanan_id', $this->id)->update(['pesanan_id' => null]);
    }

        /** Label dan warna setiap status. */
    public const STATUS = [
        'menunggu_pembayaran' => ['Menunggu Pembayaran', 'st-tunggu'],
        'dirangkai'           => ['Diproses', 'st-proses'],
        'siap_dikirim'        => ['Siap Dikirim', 'st-siap'],
        'siap_diambil'        => ['Siap Diambil', 'st-siap'],
        'dikirim'             => ['Dikirim', 'st-kirim'],
        'selesai'             => ['Selesai', 'st-selesai'],
        'dibatalkan'          => ['Dibatalkan', 'st-batal'],
    ];
    
    public function testimoni(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Testimoni::class);
    }

    /** Request custom asal pesanan ini (kalau pesanan dibuat dari request custom). */
    public function custom(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Custom::class);
    }
    
    public function statusLabel(): string
    {
        return self::STATUS[$this->status_pesanan][0] ?? $this->status_pesanan;
    }
    
    public function statusClass(): string
    {
        return self::STATUS[$this->status_pesanan][1] ?? '';
    }
    
    /**
     * Langkah progres: [label, keterangan, sudah lewat?]
     */
    public function langkahProgres(): array
    {
        $urutan = $this->metode_pengiriman === 'pickup'
            ? ['dirangkai' => 'Dirangkai', 'siap_diambil' => 'Siap Diambil', 'selesai' => 'Selesai']
            : ['dirangkai' => 'Dirangkai', 'siap_dikirim' => 'Siap Dikirim', 'dikirim' => 'Dikirim', 'selesai' => 'Selesai'];
    
        $posisi = array_search($this->status_pesanan, array_keys($urutan), true);
    
        $langkah = [['Dibayar', true]];
        $i = 0;
        foreach ($urutan as $label) {
            $langkah[] = [$label, $posisi !== false && $i <= $posisi];
            $i++;
        }
    
        return $langkah;
    }
}
