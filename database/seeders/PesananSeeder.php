<?php

namespace Database\Seeders;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Data dummy pelanggan + pesanan lunas (Desember 2026) untuk menguji halaman
 * Data Pelanggan, Data Pesanan, dan Laporan (laba bersih tidak minus).
 */
class PesananSeeder extends Seeder
{
    public function run(): void
    {
        $pelanggan = [
            'Hafidz Setiawan' => '081234567801',
            'Indra Wijaya' => '081234567802',
            'M.Daffa Prasetya' => '081234567803',
            'Farhan kamal' => '081234567804',
            'Ahqmad' => '081234567805',
            'Muhammad Ridho Adisaputra' => '081234567806',
            'Widhi Saputra' => '081234567807',
            'Enza Sabri Sabilillah' => '081234567808',
            'Muhammad fakhri yasin' => '081234567809',
            'Muhammad Rayes Al-Ghifari' => '081234567810',
            'Ahmad Fadli Rizqullah' => '081234567811',
        ];

        $users = [];
        foreach ($pelanggan as $nama => $noHp) {
            $username = preg_replace('/[^a-z0-9]/', '', strtolower($nama));

            $users[$nama] = User::updateOrCreate(
                ['username' => $username],
                [
                    'name' => $nama,
                    'email' => $username.'@gmail.com',
                    'no_hp' => $noHp,
                    'password' => 'dummy1234',
                    'role' => 'pelanggan',
                ],
            );
        }

        $alamatKurir = [
            'Indra Wijaya' => [
                'alamat' => 'Jl. Kaliurang No. 12, Sumbersari',
                'patokan' => 'Depan minimarket',
                'lat' => -8.1652, 'lng' => 113.7221, 'km' => 5.0,
            ],
            'Farhan kamal' => [
                'alamat' => 'Jl. Mastrip No. 45, Krajan',
                'patokan' => 'Samping masjid',
                'lat' => -8.1803, 'lng' => 113.7350, 'km' => 7.0,
            ],
            'Widhi Saputra' => [
                'alamat' => 'Perumahan Bumi Mangli Blok C2',
                'patokan' => 'Pos satpam',
                'lat' => -8.1702, 'lng' => 113.7105, 'km' => 4.0,
            ],
            'Muhammad Rayes Al-Ghifari' => [
                'alamat' => 'Jl. Raya Jember No. 88, Kaliwates',
                'patokan' => 'Depan toko buku',
                'lat' => -8.1901, 'lng' => 113.7452, 'km' => 6.0,
            ],
        ];

        $pesanan = [
            [
                'nama' => 'Hafidz Setiawan', 'waktu' => [1, 10, 15],
                'kirim' => 'pickup', 'bayar' => 'qris', 'status' => 'selesai',
                'items' => [
                    ['slug' => 'bucket-tangkai-mawar-merah', 'ukuran' => 'Large', 'jumlah' => 1,
                        'warna' => 'Bunga merah · kertas hitam', 'kartu' => 'Selamat anniversary, semoga selalu bahagia!'],
                    ['slug' => 'bucket-coklat', 'ukuran' => '2 coklat', 'varian' => 'Silverqueen', 'jumlah' => 1],
                ],
            ],
            [
                'nama' => 'Indra Wijaya', 'waktu' => [2, 13, 40],
                'kirim' => 'kurir', 'layanan' => 'motor', 'bayar' => 'va', 'status' => 'selesai',
                'items' => [
                    ['slug' => 'bucket-wisuda', 'ukuran' => 'Medium', 'jumlah' => 1,
                        'warna' => 'Bunga putih · kertas krem', 'kartu' => 'Selamat wisuda, sukses selalu!'],
                    ['slug' => 'bucket-snack', 'ukuran' => 'Paket 100rb', 'jumlah' => 1],
                ],
            ],
            [
                'nama' => 'M.Daffa Prasetya', 'waktu' => [3, 9, 30],
                'kirim' => 'pickup', 'bayar' => 'qris', 'status' => 'selesai',
                'items' => [
                    ['slug' => 'bucket-uang-kipas', 'ukuran' => '20 lembar', 'varian' => '20rb', 'jumlah' => 1],
                    ['slug' => 'bucket-bunga', 'ukuran' => 'Large', 'jumlah' => 1,
                        'warna' => 'Bunga putih · kertas krem'],
                ],
            ],
            [
                'nama' => 'Farhan kamal', 'waktu' => [4, 15, 20],
                'kirim' => 'kurir', 'layanan' => 'mobil', 'bayar' => 'va', 'status' => 'selesai',
                'items' => [
                    ['slug' => 'bucket-satin-premium', 'ukuran' => 'Large', 'jumlah' => 1,
                        'warna' => 'Pita satin champagne'],
                    ['slug' => 'bucket-thumbelina', 'ukuran' => 'Paket 150rb', 'jumlah' => 1,
                        'warna' => 'Bunga pink pastel · kertas putih susu', 'kartu' => 'Happy birthday, semoga panjang umur!'],
                ],
            ],
            [
                'nama' => 'Ahqmad', 'waktu' => [5, 11, 5],
                'kirim' => 'pickup', 'bayar' => 'qris', 'status' => 'selesai',
                'items' => [
                    ['slug' => 'bucket-coklat', 'ukuran' => '3 coklat', 'varian' => 'Dairy Milk', 'jumlah' => 2],
                ],
            ],
            [
                'nama' => 'Muhammad Ridho Adisaputra', 'waktu' => [6, 14, 0],
                'kirim' => 'pickup', 'bayar' => 'qris', 'status' => 'selesai',
                'items' => [
                    ['slug' => 'bucket-thumbelina', 'ukuran' => 'Paket 250rb', 'jumlah' => 1,
                        'warna' => 'Bunga putih · kertas krem'],
                    ['slug' => 'bucket-snack', 'ukuran' => 'Paket 150rb', 'jumlah' => 1],
                ],
            ],
            [
                'nama' => 'Widhi Saputra', 'waktu' => [7, 16, 10],
                'kirim' => 'kurir', 'layanan' => 'motor', 'bayar' => 'qris', 'status' => 'selesai',
                'items' => [
                    ['slug' => 'bucket-tangkai-mawar-merah', 'ukuran' => 'Medium', 'jumlah' => 1,
                        'warna' => 'Bunga merah · kertas putih'],
                    ['slug' => 'bucket-coklat', 'ukuran' => '1 coklat', 'varian' => 'Silverqueen', 'jumlah' => 2],
                ],
            ],
            [
                'nama' => 'Enza Sabri Sabilillah', 'waktu' => [8, 10, 45],
                'kirim' => 'pickup', 'bayar' => 'va', 'status' => 'selesai',
                'items' => [
                    ['slug' => 'bucket-uang-bulat', 'ukuran' => '30 lembar', 'varian' => '20rb', 'jumlah' => 1],
                    ['slug' => 'bucket-bunga', 'ukuran' => 'Medium', 'jumlah' => 1,
                        'warna' => 'Bunga kuning · kertas coklat'],
                ],
            ],
            [
                'nama' => 'Muhammad fakhri yasin', 'waktu' => [9, 13, 15],
                'kirim' => 'pickup', 'bayar' => 'qris', 'status' => 'selesai',
                'items' => [
                    ['slug' => 'bucket-wisuda', 'ukuran' => 'Large', 'jumlah' => 1,
                        'warna' => 'Bunga putih · kertas krem', 'kartu' => 'Congrats on your graduation!'],
                    ['slug' => 'bucket-coklat', 'ukuran' => '3 coklat', 'varian' => 'Dairy Milk', 'jumlah' => 1],
                ],
            ],
            [
                'nama' => 'Muhammad Rayes Al-Ghifari', 'waktu' => [10, 9, 50],
                'kirim' => 'kurir', 'layanan' => 'mobil', 'bayar' => 'va', 'status' => 'selesai',
                'items' => [
                    ['slug' => 'bucket-uang-kuncup', 'ukuran' => '50 lembar', 'varian' => '50rb', 'jumlah' => 1],
                    ['slug' => 'bucket-satin-premium', 'ukuran' => 'Medium', 'jumlah' => 1,
                        'warna' => 'Pita satin putih', 'kartu' => 'Terima kasih sudah selalu ada.'],
                ],
            ],
            [
                'nama' => 'Ahmad Fadli Rizqullah', 'waktu' => [11, 14, 35],
                'kirim' => 'pickup', 'bayar' => 'qris', 'status' => 'selesai',
                'items' => [
                    ['slug' => 'bucket-thumbelina', 'ukuran' => 'Paket 300rb', 'jumlah' => 1,
                        'warna' => 'Bunga pink pastel · kertas putih susu'],
                    ['slug' => 'bucket-snack', 'ukuran' => 'Paket 50rb', 'jumlah' => 1],
                ],
            ],
            [
                'nama' => 'Hafidz Setiawan', 'waktu' => [12, 11, 20],
                'kirim' => 'pickup', 'bayar' => 'qris', 'status' => 'selesai',
                'items' => [
                    ['slug' => 'bucket-uang-kipas', 'ukuran' => '30 lembar', 'varian' => '10rb', 'jumlah' => 1],
                    ['slug' => 'bucket-bunga', 'ukuran' => 'Large', 'jumlah' => 1,
                        'warna' => 'Bunga merah muda · kertas putih'],
                ],
            ],
            [
                'nama' => 'Indra Wijaya', 'waktu' => [14, 10, 5],
                'kirim' => 'kurir', 'layanan' => 'motor', 'bayar' => 'qris', 'status' => 'siap_dikirim',
                'items' => [
                    ['slug' => 'bucket-thumbelina', 'ukuran' => 'Paket 200rb', 'jumlah' => 1,
                        'warna' => 'Bunga putih · kertas krem'],
                    ['slug' => 'bucket-coklat', 'ukuran' => '2 coklat', 'varian' => 'Dairy Milk', 'jumlah' => 1],
                ],
            ],
            [
                'nama' => 'M.Daffa Prasetya', 'waktu' => [15, 9, 0],
                'kirim' => 'pickup', 'bayar' => 'qris', 'status' => 'dirangkai',
                'items' => [
                    ['slug' => 'bucket-satin-premium', 'ukuran' => 'Large', 'jumlah' => 1,
                        'warna' => 'Pita satin merah maroon'],
                    ['slug' => 'bucket-bunga', 'ukuran' => 'Medium', 'jumlah' => 1,
                        'warna' => 'Bunga pink pastel · kertas putih'],
                ],
            ],
        ];

        $awalBulan = now()->startOfMonth();
        $hariMaks = now()->day;

        foreach ($pesanan as $i => $data) {
            $user = $users[$data['nama']] ?? null;
            if (! $user) {
                continue;
            }

            [$hari, $jam, $menit] = $data['waktu'];
            $dibuat = $awalBulan->copy()->addDays(min($hari, $hariMaks) - 1)->setTime($jam, $menit);

            if (Pesanan::where('user_id', $user->id)->where('created_at', $dibuat)->exists()) {
                continue;
            }

            $pickup = $data['kirim'] === 'pickup';
            $kirim = $pickup ? null : ($alamatKurir[$data['nama']] ?? null);
            $layanan = $pickup ? null : $data['layanan'];
            $km = $kirim['km'] ?? null;
            $ongkir = $pickup ? 0 : Pesanan::hitungOngkir($layanan, $km);

            $items = [];
            $subtotal = 0;

            foreach ($data['items'] as $item) {
                $produk = Produk::with('ukuran')->where('slug', $item['slug'])->first();
                $ukuran = $produk?->ukuran->firstWhere('nama_ukuran', $item['ukuran']);

                if (! $produk || ! $ukuran) {
                    continue;
                }

                $baris = [
                    'produk_id' => $produk->id,
                    'ukuran_produk_id' => $ukuran->id,
                    'nama_produk' => $produk->nama_produk,
                    'nama_ukuran' => $ukuran->nama_ukuran,
                    'varian' => $item['varian'] ?? null,
                    'warna' => $item['warna'] ?? null,
                    'harga' => $ukuran->harga,
                    'jumlah' => $item['jumlah'],
                    'kartu_ucapan' => $item['kartu'] ?? null,
                ];

                $subtotal += $ukuran->harga * $item['jumlah'];
                $items[] = $baris;
            }

            if (! $items) {
                continue;
            }

            $tanggalAntar = $dibuat->copy()->addDay();

            $order = $user->pesanan()->create([
                'metode_pengiriman' => $data['kirim'],
                'layanan_kurir' => $layanan,
                'nama_penerima' => $user->name,
                'no_whatsapp' => $user->no_hp,
                'alamat' => $kirim['alamat'] ?? null,
                'patokan' => $kirim['patokan'] ?? null,
                'lat' => $kirim['lat'] ?? null,
                'lng' => $kirim['lng'] ?? null,
                'jarak_km' => $km,
                'tanggal' => $tanggalAntar->toDateString(),
                'slot_waktu' => Pesanan::SLOT[$i % count(Pesanan::SLOT)],
                'subtotal' => $subtotal,
                'ongkir' => $ongkir,
                'total_harga' => $subtotal + $ongkir,
                'metode_pembayaran' => $data['bayar'],
                'status_pesanan' => $data['status'],
            ]);

            $order->timestamps = false;
            $order->created_at = $dibuat;
            $order->updated_at = $dibuat->copy()->addMinutes(10);
            $order->saveQuietly();

            foreach ($items as $baris) {
                $order->detailPesanan()->create($baris);
            }

            $dibayar = $dibuat->copy()->addMinutes(5 + ($i % 7));
            $bayar = Pembayaran::create([
                'pesanan_id' => $order->id,
                'order_id_midtrans' => $order->kode_pesanan.'-'.strtoupper(Str::random(5)),
                'qr_url' => null,
                'metode' => $data['bayar'],
                'bank' => $data['bayar'] === 'va' ? 'bca' : null,
                'nomor_va' => $data['bayar'] === 'va'
                    ? '8808'.str_pad((string) $order->id, 10, '0', STR_PAD_LEFT).str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT)
                    : null,
                'jumlah' => $subtotal + $ongkir,
                'status' => 'lunas',
                'kedaluwarsa_pada' => $dibuat->copy()->addDay(),
                'dibayar_pada' => $dibayar,
            ]);

            $bayar->timestamps = false;
            $bayar->created_at = $dibuat;
            $bayar->updated_at = $dibayar;
            $bayar->saveQuietly();
        }
    }
}
