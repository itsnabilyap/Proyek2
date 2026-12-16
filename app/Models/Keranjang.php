<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Keranjang extends Model
{
    protected $table = 'keranjang';

    protected $fillable = ['user_id', 'ukuran_produk_id', 'jumlah', 'varian', 'warna', 'kartu_ucapan'];

    public function ukuran(): BelongsTo
    {
        return $this->belongsTo(UkuranProduk::class, 'ukuran_produk_id');
    }

    public function getSubtotalAttribute(): int
    {
        return $this->harga_satuan * $this->jumlah;
    }

    /** Harga 1 buket = harga ukuran yang dipilih. */
    public function getHargaSatuanAttribute(): int
    {
        return $this->ukuran->harga;
    }

    /** Nama ukuran untuk tampilan & detail pesanan. */
    public function getNamaUkuranAttribute(): string
    {
        return $this->ukuran->nama_ukuran;
    }
}
