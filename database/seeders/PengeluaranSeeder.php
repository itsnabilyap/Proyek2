<?php

namespace Database\Seeders;

use App\Models\KategoriPengeluaran;
use App\Models\Pengeluaran;
use App\Models\User;
use Illuminate\Database\Seeder;

/** 15 catatan pengeluaran dummy dengan kategori bervariasi (untuk uji tampilan laporan). */
class PengeluaranSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['Bunga & Bahan', 'Beli mawar segar 5 ikat', 375000],
            ['Kemasan & Pita', 'Kertas buket dan pita satin', 185000],
            ['Operasional', 'Token listrik atelier', 200000],
            ['Bunga & Bahan', 'Baby breath dan daun eucalyptus', 240000],
            ['Gaji', 'Upah harian florist', 350000],
            ['Kemasan & Pita', 'Box buket premium 20 pcs', 260000],
            ['Operasional', 'Isi ulang air galon', 25000],
            ['Lainnya', 'Gunting dan kawat florist', 95000],
            ['Bunga & Bahan', 'Bunga kering dan filler', 310000],
            ['Lainnya', 'Biaya kebersihan atelier', 150000],
            ['Kemasan & Pita', 'Plastik wrapping dan kartu ucapan', 145000],
            ['Gaji', 'Komisi admin pesanan mingguan', 275000],
            ['Operasional', 'Paket internet atelier', 300000],
            ['Gaji', 'Upah lembur florist', 175000],
            ['Lainnya', 'Peralatan kebersihan', 80000],
        ];

        $kategori = KategoriPengeluaran::pluck('id', 'nama');
        $pencatat = User::where('role', 'owner')->value('id') ?? User::value('id');

        $awal = today()->startOfMonth();
        $selisih = (int) $awal->diffInDays(today());
        $jam = ['09:15', '10:40', '13:20', '15:05', '16:30'];

        foreach ($data as $i => [$namaKategori, $deskripsi, $nominal]) {
            if (! isset($kategori[$namaKategori])) {
                continue;
            }

            [$h, $m] = explode(':', $jam[$i % count($jam)]);
            $tanggal = $awal->copy()->addDays(min($i, $selisih))->setTime((int) $h, (int) $m);

            Pengeluaran::updateOrCreate(
                ['tanggal' => $tanggal->toDateTimeString(), 'deskripsi' => $deskripsi],
                [
                    'kategori_pengeluaran_id' => $kategori[$namaKategori],
                    'nominal' => $nominal,
                    'user_id' => $pencatat,
                ],
            );
        }
    }
}
