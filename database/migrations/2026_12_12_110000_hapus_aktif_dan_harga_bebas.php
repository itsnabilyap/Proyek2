<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - produk.aktif dihapus: status produk ditentukan stok (stok 0 = Habis).
 *   Produk yang tadinya disembunyikan (aktif = 0) dihapus-lunak (deleted_at) supaya
 *   tetap tidak tampil di katalog, dan riwayat pesanannya aman.
 * - produk.harga_bebas_min & keranjang.harga_bebas dihapus: harga lain lewat Request Custom.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('produk', 'aktif')) {
            DB::table('produk')->where('aktif', false)->whereNull('deleted_at')->update(['deleted_at' => now()]);
            Schema::table('produk', fn (Blueprint $t) => $t->dropColumn('aktif'));
        }
        if (Schema::hasColumn('produk', 'harga_bebas_min')) {
            Schema::table('produk', fn (Blueprint $t) => $t->dropColumn('harga_bebas_min'));
        }
        if (Schema::hasColumn('keranjang', 'harga_bebas')) {
            Schema::table('keranjang', fn (Blueprint $t) => $t->dropColumn('harga_bebas'));
        }
    }

    public function down(): void
    {
        Schema::table('produk', function (Blueprint $t) {
            $t->boolean('aktif')->default(true);
            $t->unsignedInteger('harga_bebas_min')->nullable();
        });
        Schema::table('keranjang', fn (Blueprint $t) => $t->unsignedInteger('harga_bebas')->nullable()->after('ukuran_produk_id'));
    }
};
