<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hapus kolom yang tidak dipakai lagi:
 *  - kategori_pengeluaran.warna  (semua label kategori satu warna)
 *  - ukuran_produk.label         (lencana "Paling laris" dll. di kartu ukuran)
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('kategori_pengeluaran', 'warna')) {
            Schema::table('kategori_pengeluaran', fn (Blueprint $t) => $t->dropColumn('warna'));
        }
        if (Schema::hasColumn('ukuran_produk', 'label')) {
            Schema::table('ukuran_produk', fn (Blueprint $t) => $t->dropColumn('label'));
        }
    }

    public function down(): void
    {
        Schema::table('kategori_pengeluaran', fn (Blueprint $t) => $t->string('warna', 10)->default('abu')->after('nama'));
        Schema::table('ukuran_produk', fn (Blueprint $t) => $t->string('label', 30)->nullable()->after('nama_ukuran'));
    }
};
