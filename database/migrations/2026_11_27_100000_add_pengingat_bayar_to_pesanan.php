<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Penanda pengingat bayar WhatsApp sudah dikirim (supaya tidak dikirim dua kali). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanan', function (Blueprint $t) {
            $t->timestamp('pengingat_bayar_at')->nullable()->after('status_pesanan');
        });
    }

    public function down(): void
    {
        Schema::table('pesanan', fn (Blueprint $t) => $t->dropColumn('pengingat_bayar_at'));
    }
};
