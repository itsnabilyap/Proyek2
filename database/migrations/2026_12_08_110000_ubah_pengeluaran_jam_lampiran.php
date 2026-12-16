<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Pengeluaran: tanggal + jam, deskripsi opsional, lampiran (foto/PDF nota). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengeluaran', function (Blueprint $t) {
            $t->dateTime('tanggal')->change();
            $t->string('deskripsi', 255)->nullable()->change();
            $t->string('lampiran')->nullable()->after('nominal');   // nama file di public/images/pengeluaran
        });
    }

    public function down(): void
    {
        Schema::table('pengeluaran', function (Blueprint $t) {
            $t->dropColumn('lampiran');
        });
    }
};