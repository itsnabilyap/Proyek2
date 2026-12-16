<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Titik antar (dari peta di checkout) + jarak dari toko, dipakai untuk menghitung ongkir per km. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanan', function (Blueprint $t) {
            $t->decimal('lat', 10, 7)->nullable()->after('patokan');
            $t->decimal('lng', 10, 7)->nullable()->after('lat');
            $t->decimal('jarak_km', 6, 2)->nullable()->after('lng');
        });
    }

    public function down(): void
    {
        Schema::table('pesanan', fn (Blueprint $t) => $t->dropColumn(['lat', 'lng', 'jarak_km']));
    }
};
