<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** ukuran_produk.detail dihapus: tidak pernah tampil di web (sisa rencana tabel perbandingan). */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('ukuran_produk', 'detail')) {
            Schema::table('ukuran_produk', fn (Blueprint $t) => $t->dropColumn('detail'));
        }
    }

    public function down(): void
    {
        Schema::table('ukuran_produk', fn (Blueprint $t) => $t->json('detail')->nullable());
    }
};
