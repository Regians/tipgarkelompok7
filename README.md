# TitipGarasi

Website jual beli kendaraan bekas (mobil & motor) yang mempertemukan penjual (sales) dan pembeli.
Dibuat oleh **Kelompok 7**: Carlita Intan Jaya Kusuma, Dhimas Regiansyah, Mochamad Reza Handayani.

## Fitur utama
- Katalog kendaraan, pencarian, filter, wishlist, komparasi unit, dan simulasi kredit
- Chat pembeli dengan sales, proses pembelian, verifikasi KYC
- Dashboard per peran: **admin**, **owner**, **sales**, **pembeli**
- **Laporan owner** (`owner/`):
  - Penjualan terbanyak (default 3 bulan terakhir) - `laporan_penjualan.php`
  - Merek mobil terlaris (1 tahun terakhir) - `merek_terlaris.php`
  - Marketing/sales terbaik (1 tahun terakhir) - `marketing_terbaik.php`
  - Reward marketing berdasarkan **penjualan, presensi, dan review customer** (bobot dapat diatur) - `reward_marketing.php`
- **Halaman depan customer** menampilkan mobil terlaris, merek terlaris, dan sales terbaik
- Presensi harian sales (`seller/presensi.php`) dan review customer (`profile/transaksi_saya.php`)

## Teknologi
PHP 8 (mysqli), MySQL/MariaDB, Tailwind CSS (CDN), JavaScript.

## Menjalankan di komputer sendiri (XAMPP)
1. Salin folder proyek ke `htdocs/titipgarasi`.
2. Buka phpMyAdmin, buat database **`titipgarasi_db`**.
3. Impor berurutan: `database/schema.sql`, lalu `database/akun_demo.sql`.
4. (Opsional) impor `database/laporan_demo_lengkap.sql` untuk data contoh laporan.
5. Buka `http://localhost/titipgarasi/`.

Pengaturan database lokal ada di `config/database.php` (user `root`, tanpa password). Ubah bila berbeda.

### Akun contoh (kata sandi semua akun: `demo123`)
| Peran | Email |
|---|---|
| Admin | admin@titipgarasi.com |
| Owner | owner@titipgarasi.com |
| Sales | sales@titipgarasi.com |
| Pembeli | pembeli@titipgarasi.com |

Ganti atau hapus akun ini sebelum dipakai di server publik.

## Memasang di hosting
1. Buat database MySQL di hosting, lalu impor `database/schema.sql` dan `database/akun_demo.sql` lewat phpMyAdmin.
2. Salin `config/credentials.example.php` menjadi `config/credentials.php`, lalu isi host, username, password, dan nama database dari panel hosting.
3. Unggah semua file ke folder `htdocs` (atau folder web hosting Anda).

`config/credentials.php` berisi password dan **tidak ikut ke GitHub** (sudah ada di `.gitignore`).

## Catatan
- Definisi "terjual" pada laporan: transaksi berstatus `paid` atau `completed`. Tombol "Tandai terjual" di dashboard admin menyelesaikan transaksi berjalan unit tersebut.
- Hari kerja untuk presensi: Senin-Jumat.
