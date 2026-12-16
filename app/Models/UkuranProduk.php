<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UkuranProduk extends Model
{
    protected $table = 'ukuran_produk';

    protected $fillable = ['produk_id', 'nama_ukuran', 'harga', 'keterangan'];

    protected function casts(): array
    {
        return ['harga' => 'integer'];
    }

    public function produk(): BelongsTo
    {
        // withTrashed: produk yang dihapus admin tetap ketemu, supaya keranjang bisa menampilkan
        // "sudah tidak dijual" dan pelanggan bisa menghapusnya (bukan error 500).
        return $this->belongsTo(Produk::class)->withTrashed();
    }

}
