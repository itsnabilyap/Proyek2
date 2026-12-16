# Hosting @bucket.imy di InfinityFree

Panduan khusus proyek ini (Laravel 13, MySQL, Tailwind/Vite, Midtrans, Kirimi). Semua perintah dijalankan di laptop, dari folder project (`D:\laragon\www\bucket.imy`).

## Ringkasan proyek

| | |
|---|---|
| Laravel / PHP | Laravel 13, PHP minimal 8.3 |
| Database | MySQL `bucket_imy` |
| Frontend | Vite + Tailwind (`npm run build`) |
| Upload gambar | `public/images/produk`, `public/images/custom`, `public/images/toko`, `public/images/pengeluaran` (bukan storage) |
| API luar | Midtrans Core API (QRIS, VA), Kirimi (WhatsApp), Geoapify (cari alamat + jarak ongkir) |
| Webhook | Midtrans notification. Kemungkinan diblokir InfinityFree, ada cadangan (lihat bawah) |
| Tugas terjadwal | Cek tagihan, batalkan pesanan lewat batas, WA pengingat bayar. Diganti `TUGAS_SAAT_DIBUKA=true` |
| Polling | Tidak ada (hitung mundur di halaman bayar hanya di browser) |

## Yang beda dari laptop

- **Tidak ada cron.** Dengan `TUGAS_SAAT_DIBUKA=true`, tugas terjadwal jalan paling sering sekali per menit, setiap kali ada yang membuka website. Kalau tidak ada pengunjung, tugas menunggu pengunjung berikutnya.
- **Notifikasi Midtrans** kemungkinan tertahan halaman "checking browser" InfinityFree. Cadangannya: status dicek saat pelanggan membuka halaman bayar / klik "Cek Status", dan oleh tugas otomatis (`pembayaran:sinkron`) tiap ada pengunjung.
- **Kirimi** dipanggil dari server ke luar. Seharusnya jalan (Midtrans terbukti jalan), tapi wajib dites (langkah F).

## A. Panel InfinityFree

1. Daftar, buat hosting account + subdomain gratis.
2. Kalau ada peringatan merah soal email: buka Control Panel, jawab Approve/Deny dulu.
3. **MySQL Databases** → Create Database (nama misal `bucket`). Catat host `sqlXXX.infinityfree.com`, nama DB `if0_xxxxxxx_bucket`, username `if0_xxxxxxx`, password (ikon copy di panel).
4. **PHP version** (kalau ada menunya): pilih 8.3 atau lebih baru.
5. **SSL** → aktifkan untuk subdomain, tunggu sampai aktif.
6. **FTP Details**: host `ftpupload.net`, port 21, username & password sama dengan akun hosting.

## B. Database

1. Pastikan data di laptop sudah benar dan sudah `php artisan migrate`.
2. Ekspor:
   ```
   powershell -ExecutionPolicy Bypass -File deploy\infinityfree\ekspor-db.ps1
   ```
   Hasil: `D:\laragon\www\bucket.imy-export.zip` (nama mengikuti nama folder project).
3. phpMyAdmin InfinityFree → pilih database `if0_..._bucket` → **Import** → pilih zip → Go. Berhasil kalau muncul tulisan hijau.

## C. Folder upload

1. Pastikan semua perubahan kode sudah disimpan. Tidak perlu `git commit`: `siapkan.ps1` menyalin langsung isi folder project apa adanya (termasuk file yang belum di-commit, tanpa `.env` laptop).
2. Jalankan:
   ```
   powershell -ExecutionPolicy Bypass -File deploy\infinityfree\siapkan.ps1
   ```
   Hasil: folder `D:\laragon\www\bucket.imy-infinityfree` (nama mengikuti nama folder project).
3. Buka `.env` di folder hasil, isi `APP_URL` (pakai `https://`) dan semua `DB_*`. `APP_KEY`, Midtrans, Kirimi, dan Geoapify sudah disalin otomatis dari `.env` laptop, cek saja tidak kosong.

## D. Upload (FileZilla)

1. Server → **Force showing hidden files**.
2. Panel kanan: masuk ke `/htdocs`, hapus file bawaan (`index2.html` dll).
3. Panel kiri: masuk KE DALAM `bucket.imy-infinityfree`, Ctrl+A, klik kanan → Upload. Jangan upload foldernya.
4. Tunggu antrean habis (30–90 menit). Tab Failed transfers → Reset and requeue all.

## E. Midtrans

Dashboard Midtrans (sandbox) → Settings → Payment → Notification URL:
`https://ISI-SUBDOMAIN.infinityfreeapp.com/midtrans/notification`
Kalau ternyata diblokir InfinityFree, tidak apa-apa: cadangan di atas tetap jalan.

## F. Cek di website online

- [ ] Beranda, katalog, foto produk muncul.
- [ ] Login pelanggan, tambah keranjang, checkout, halaman bayar muncul (QRIS / nomor VA).
- [ ] Bayar di simulator Midtrans sandbox, klik "Cek Status" → jadi lunas.
- [ ] WA dari Kirimi masuk (pesanan dibuat, lunas). Kalau tidak masuk: lihat `storage/logs/laravel.log`, cari `Kirimi`.
- [ ] Admin: dashboard, balas request custom (Kirimi), ubah status pesanan, upload foto produk baru.
- [ ] Laporan + ekspor Excel.
- [ ] Tampilan HP.

## Update setelah online

- **Kode berubah:** upload file yang berubah saja ke path yang sama (View → Synchronized browsing), Overwrite. Lalu hapus isi `/htdocs/storage/framework/views/`.
- **CSS/JS berubah:** `npm run build`, upload ulang `public/build`.
- **Migration baru:** `php artisan migrate` di laptop → ekspor → phpMyAdmin: Check all → Drop → import.
- Pesanan/akun yang dibuat langsung di website ikut tertimpa saat import ulang. Ekspor dulu dari phpMyAdmin kalau perlu disimpan.
- Foto produk yang diupload admin di website hanya ada di server. Kalau upload ulang folder hasil `siapkan.ps1`, jangan timpa/hapus `public/images` di server.

## Troubleshooting

Baca error: FileZilla → `/htdocs/storage/logs/laravel.log` → download → cari `production.ERROR` paling bawah.

| Gejala | Solusi |
|---|---|
| `database.sqlite does not exist` | `.env` server salah/lama. Pastikan `DB_CONNECTION=mysql`, upload ulang `.env`. |
| `Access denied for user` | `DB_PASSWORD` salah. Salin dari panel, pakai tanda kutip. |
| `No application encryption key` | `APP_KEY` kosong. Salin dari `.env` laptop. |
| Tanpa CSS | `public/build` belum ter-upload, atau SSL belum aktif. |
| Jam pesanan bergeser | Ekspor ulang pakai `ekspor-db.ps1` (sudah `--skip-tz-utc`). |
| Foto tidak muncul | Folder `public/images/produk` belum ter-upload. |
| `requires php >= 8.4` | Paket Symfony 8. Di `composer.json` tambahkan `"config": {"platform": {"php": "8.3.0"}}`, jalankan `composer update`, ulangi langkah C. |
| WA tidak terkirim | Cek log `Kirimi`. Kalau "tidak bisa dihubungi", InfinityFree memblokir request ke Kirimi: pakai hosting lain untuk fitur WA. |
| Status bayar tidak berubah | Klik "Cek Status" di halaman bayar, atau buka website sekali lagi (tugas otomatis). |
| Web tidak bisa dibuka beberapa jam | Batas hits harian InfinityFree. Tunggu besok. |

## Sebelum dinilai / dipakai publik

- [ ] `APP_DEBUG=false`, `APP_ENV=production`.
- [ ] Password akun seeder (admin `Nitsi` / `admin1`, owner `Nabil` / `owner1`) sudah diganti.
- [ ] File `.env` tidak ikut ter-upload/ter-bagikan; key Midtrans/Kirimi tidak ada di screenshot/grup.
- [ ] Website dibuka lewat `https://`.
- [ ] Simpan file ekspor database sebagai cadangan.
