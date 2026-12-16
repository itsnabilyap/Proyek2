<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Pengeluaran toko (khusus owner) + kategorinya. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori_pengeluaran', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 50)->unique();
            $t->string('warna', 10)->default('abu');   // kunci warna label: merah, kuning, hijau, biru, ungu, abu
            $t->timestamps();
        });

        Schema::create('pengeluaran', function (Blueprint $t) {
            $t->id();
            $t->date('tanggal')->index();
            $t->foreignId('kategori_pengeluaran_id')->constrained('kategori_pengeluaran')->restrictOnDelete();
            $t->string('deskripsi', 150);
            $t->unsignedInteger('nominal');
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();   // yang mencatat
            $t->timestamps();
        });

        // Kategori awal
        $now = now();
        DB::table('kategori_pengeluaran')->insert(collect([
            ['Bunga & Bahan', 'merah'],
            ['Kemasan & Pita', 'ungu'],
            ['Transportasi', 'biru'],
            ['Operasional', 'kuning'],
            ['Gaji', 'hijau'],
            ['Lainnya', 'abu'],
        ])->map(fn ($k) => ['nama' => $k[0], 'warna' => $k[1], 'created_at' => $now, 'updated_at' => $now])->all());
    }

    public function down(): void
    {
        Schema::dropIfExists('pengeluaran');
        Schema::dropIfExists('kategori_pengeluaran');
    }
};
