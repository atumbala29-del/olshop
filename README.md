# POS System

POS satu outlet untuk PC lokal. UI responsif tanpa CDN, barcode/SKU, inventori, shift, struk, retur penuh, dan laporan per tanggal. Dibangun di atas CodeIgniter 3.1.13. Pembayaran QRIS/kartu/transfer dicatat manual, bukan diproses lewat payment gateway.

## Setup Windows / XAMPP

**Kebutuhan:** PHP 64-bit dengan `pdo_mysql` dan `mbstring`, MySQL 8 atau MariaDB 10.6+. Model POS menggunakan PDO native dan mengambil pengaturan koneksi dari `application/config/database.php` (active group, host, port, database, username, password, charset; termasuk override environment CI jika tersedia). Tidak perlu `pos.local.php`.

1. Jalankan Apache dan MySQL di XAMPP. Buat database `olshop` di phpMyAdmin, lalu import `application/sql/schema.sql`. Jangan hapus schema/data yang sudah ada. Untuk akun DB yang baru, berikan SELECT, INSERT, UPDATE pada `olshop.*` (import schema sebagai administrator).
2. Sesuaikan koneksi di `application/config/database.php`. Default lokal mengikuti konfigurasi XAMPP: `localhost:3306`, `root`, password kosong, `olshop`. Untuk password sungguhan gunakan environment variable `POS_DB_PASSWORD` pada server atau override config lokal yang diabaikan Git; jangan commit password. Variabel opsional lain: `POS_DB_HOST`, `POS_DB_PORT`, `POS_DB_USER`, `POS_DB_NAME`. App memerlukan PDO MySQL walaupun konfigurasi CI `dbdriver` masih `mysqli`.
3. Di terminal VS Code, buat akun (cukup sekali per username):

   ```powershell
   $env:CI_ENV = 'production'
   & C:\xampp\php\php.exe index.php pos useradd admin admin
   & C:\xampp\php\php.exe index.php pos useradd kasir1 cashier
   ```

   Password diminta melalui terminal (input terlihat, 12–72 byte); tidak ada akun default. Jika PHP ada di PATH, gunakan `php`.
4. Buka aplikasi. Jika folder repo `C:\xampp\htdocs\pospro`, buka `http://localhost/pospro/`. Base URL origin-relative mengikuti subfolder, port dan protokol browser tanpa hardcode host. Jika Apache belum digunakan, server alternatif: `php -S 127.0.0.1:8080 dev-router.php` dan buka `http://127.0.0.1:8080/`. Jangan pakai Apache dengan AllowOverride yang menonaktifkan proteksi `.htaccess` untuk application/system.
5. Login admin, tambah produk dan catat stok awal. Buka shift, lalu gunakan menu Kasir. **F2** fokus ke pencarian; scanner mode keyboard dengan akhiran Enter mencari kecocokan barcode/SKU. **F8** membuka pembayaran. **Ctrl+K** mencari menu sesuai hak akses.

**Pesanan tertunda** disimpan di tab browser untuk akun yang aktif, bukan di database. Jangan menutup tab sebelum menyelesaikan pesanan. Stok tidak dicadangkan; saat dilanjutkan, periksa kembali harga dan jumlah barang.

**Laporan** menerima rentang 1–366 hari. CSV berisi ringkasan harian termasuk hari tanpa transaksi. Retur mengurangi penjualan bersih pada tanggal retur dan tetap dikaitkan dengan kasir penjualan awal. Kasir hanya melihat penjualan sendiri, admin melihat seluruh toko.

Jika muncul layar setup/503, cek service/port MySQL, izin akun, `database.php` dan ekstensi PHP. Jika login gagal dengan error DB, pastikan schema diimpor ke database yang dirujuk konfigurasi.

## Uji penerimaan lokal

| Skenario | Hasil yang diharapkan |
|---|---|
| Buka aplikasi di `/pospro/`, root port 8080, dan subfolder lain | Redirect login, CSS, JS, dan form tetap di origin/subfolder yang benar |
| Login kasir lalu buka URL `index.php/pos/products` | HTTP 403 |
| Produk Rp25.000, stok 5; jual 2, diskon Rp5.000 dan bayar tunai Rp50.000 | Total Rp45.000, kembalian Rp5.000, stok 3, satu struk dan satu mutasi |
| Kirim ulang payload dan kode checkout yang sama | Struk yang sama, stok tidak berkurang lagi |
| Dua akun membeli satu stok terakhir lewat server PHP multi-worker | Hanya satu checkout berhasil, stok 0. `php -S` di Windows tidak memverifikasi konkurensi karena single worker. |
| Harga/stok berubah sebelum checkout | Checkout ditolak; tidak ada penjualan, pembayaran, atau mutasi parsial |
| Admin melakukan retur penuh pada transaksi tadi, dengan kas sistem mencukupi | Stok kembali 5; retur tercatat sekali dan kas sistem berkurang Rp45.000 |
| Tutup shift dengan uang aktual berbeda | Selisih tercatat di riwayat shift |
| Cetak struk di browser | Hanya struk tercetak; sesuaikan ukuran kertas di dialog printer |

## Batas versi pertama

Schema InnoDB; nominal rupiah integer, stok integer, perubahan stok tercatat, dan transaksi tersimpan tidak diedit dari UI. Akun dibuat via CLI. Retur parsial, integrasi payment gateway, multi-outlet, dan mode offline/sinkronisasi belum tersedia. Backup database dengan alat MySQL/MariaDB; file Git bukan backup transaksi.

Server bawaan PHP hanya untuk uji lokal. Jangan bind ke `0.0.0.0` atau deploy ke internet dengan konfigurasi ini; CI3 adalah fondasi lama. Sebelum penggunaan produksi, verifikasi runtime dan konkurensi, gunakan server web yang didukung dengan document root terbatas, TLS, konfigurasi sesi yang sesuai dan backup teruji.
