# Olshop POS

POS satu outlet untuk jaringan lokal satu PC. UI responsif tanpa CDN, kasir berbasis barcode/SKU, inventori, shift, struk, retur penuh, dan laporan per tanggal. Dibangun di atas CodeIgniter 3.1.13 yang sudah ada di repo. Pembayaran QRIS/kartu/transfer dicatat manual, bukan diproses lewat payment gateway.

## Pasang di Windows (VS Code / PowerShell)

**Kebutuhan:** PHP CLI 64-bit dengan `pdo_mysql` dan `mbstring`, MySQL 8 atau MariaDB 10.6+. Pakai `php --ini` dan `php -m` untuk cek konfigurasi dan ekstensi. Jika pakai XAMPP, jalankan MySQL dari panel XAMPP; bila `php` belum ada di PATH, gunakan `& C:\xampp\php\php.exe` sebagai ganti `php` (sesuaikan lokasi).

1. Di phpMyAdmin atau klien MySQL, buat database. Jalankan SQL berikut sebagai administrator, ganti placeholder password dengan password lokal yang kuat. Sesuaikan port jika bukan 3306.

   ```sql
   CREATE DATABASE olshop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'olshop_app'@'127.0.0.1' IDENTIFIED BY '<password-lokal-lo>';
   GRANT SELECT, INSERT, UPDATE ON olshop.* TO 'olshop_app'@'127.0.0.1';
   ```

2. Pilih database `olshop`, lalu import `application/sql/schema.sql` sebagai administrator (app user memang tidak punya izin DDL). Jika database `olshop` sudah berisi data, gunakan database baru untuk percobaan dan ubah DSN.
3. Di root repo:

   ```powershell
   Copy-Item application/config/pos.example.php application/config/pos.local.php
   ```

   Isi `password` dan sesuaikan `dsn` di `application/config/pos.local.php`. File ini diabaikan Git; jangan tempel password ke chat atau commit.

4. Buat akun. Nama tampilan dan password akan diminta di terminal; input password terlihat saat diketik dan tidak diteruskan sebagai argumen command line. Gunakan password berbeda, minimum 12 byte.

   ```powershell
   $env:CI_ENV = 'production'
   php index.php pos useradd admin admin
   php index.php pos useradd kasir1 cashier
   php -S 127.0.0.1:8080 dev-router.php
   ```

5. Buka <http://127.0.0.1:8080/>. Login admin, tambah produk dan catat stok awal. Buka shift, lalu gunakan menu Kasir. **F2** fokus ke pencarian; scanner mode keyboard dengan akhiran Enter mencari kecocokan barcode/SKU.

Jika muncul layar setup/503, cek file `pos.local.php`, service/port MySQL, izin pengguna, dan ekstensi PHP. Jika login gagal dengan error DB, pastikan schema diimpor ke database yang dirujuk DSN.

## Uji penerimaan lokal

| Skenario | Hasil yang diharapkan |
|---|---|
| Login kasir lalu buka URL `index.php/pos/products` | HTTP 403 |
| Produk Rp25.000, stok 5; jual 2, diskon Rp5.000 dan bayar tunai Rp50.000 | Total Rp45.000, kembalian Rp5.000, stok 3, satu struk dan satu mutasi |
| Kirim ulang payload dan kode checkout yang sama | Struk yang sama, stok tidak berkurang lagi |
| Dua akun membeli satu stok terakhir lewat server PHP multi-worker | Hanya satu checkout berhasil, stok 0. `php -S` biasa di Windows tidak memverifikasi konkurensi karena single worker. |
| Harga/stok berubah sebelum checkout | Checkout ditolak; tidak ada penjualan, pembayaran, atau mutasi parsial |
| Admin melakukan retur penuh pada transaksi tadi, dengan kas sistem mencukupi | Stok kembali 5; retur tercatat sekali dan kas sistem berkurang Rp45.000 |
| Tutup shift dengan uang aktual berbeda | Selisih tercatat di riwayat shift |
| Cetak struk di browser | Hanya struk tercetak; sesuaikan ukuran kertas di dialog printer |

## Batas versi pertama

Schema InnoDB; nominal rupiah integer, stok integer, perubahan stok tercatat, dan transaksi tersimpan tidak diedit dari UI. Akun dibuat via CLI. Retur parsial, integrasi payment gateway, multi-outlet, mode offline/sinkronisasi, dan ekspor belum tersedia. Backup database dengan alat MySQL/MariaDB; file Git bukan backup transaksi.

Server bawaan PHP hanya untuk uji lokal. Jangan bind ke `0.0.0.0` atau deploy ke internet dengan konfigurasi ini; CI3 adalah fondasi lama. Sebelum penggunaan produksi, verifikasi runtime dan konkurensi, gunakan server web yang didukung dengan document root terbatas, TLS, konfigurasi sesi yang sesuai dan backup teruji.
