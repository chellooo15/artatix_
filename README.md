# Artatix

**Artatix** adalah aplikasi web untuk pengelolaan acara dan pemesanan
tiket. Aplikasi menyediakan halaman publik untuk melihat acara dan
memesan tiket, serta halaman admin untuk mengelola acara, venue, kelas
tiket, dan kode Flash Sale.

**Repository:** https://github.com/chellooo15/artatix\_

## Fitur Utama

### Pengguna

-   Registrasi akun, login, dan logout.
-   Melihat daftar acara dan detail acara.
-   Melihat informasi venue dan kelas tiket.
-   Melakukan checkout/pemesanan tiket.
-   Melihat riwayat pesanan dan detail tiket.
-   Mengelola informasi akun.

### Pengelolaan Acara

-   Membuat, melihat, dan mengubah data acara.
-   Menampilkan tanggal, waktu, venue, banner, dan informasi acara.
-   Mencari dan memfilter acara berdasarkan status.
-   Mendukung empat status acara:
    -   `draft` --- acara masih dalam tahap persiapan.
    -   `po_open` --- periode Flash Sale.
    -   `public` --- tiket tersedia untuk penjualan umum (*For Sale*).
    -   `cancelled` --- acara dibatalkan.

### Pengelolaan Tiket

-   Membuat dan mengelola kelas tiket.
-   Mengatur informasi dan harga kelas tiket.
-   Menampilkan kelas tiket pada detail acara.
-   Mengelola pemesanan dan riwayat tiket pengguna.

### Flash Sale

-   Membuat dan mengelola kode Flash Sale.
-   Menghubungkan kode Flash Sale dengan acara.
-   Mengelola informasi kuota dan periode Flash Sale.
-   Menampilkan status Flash Sale berdasarkan data acara di database.

### Pengelolaan Venue

-   Menambahkan, melihat, mengubah, dan menghapus venue.
-   Menampilkan alamat, kota, kapasitas, dan gambar venue.
-   Mencari venue.
-   Mempertimbangkan relasi acara sebelum venue dihapus.

### Dashboard Admin

-   Melihat ringkasan data aplikasi.
-   Mengakses pengelolaan acara, kelas tiket, kode Flash Sale, dan
    venue.
-   Mengelola data melalui halaman admin.

## Teknologi

-   PHP
-   MySQL/MariaDB
-   PDO (PHP Data Objects)
-   HTML
-   CSS
-   JavaScript

## Struktur Folder

``` text
artatix/
├── actions/          # Proses form dan aksi POST
├── components/       # Komponen tampilan yang digunakan ulang
├── config/           # Konfigurasi aplikasi, database, dan helper
├── middleware/       # Pemeriksaan autentikasi dan hak akses
├── pages/            # Halaman pengguna dan admin
├── public/           # CSS, JavaScript, gambar, dan file upload
├── repositories/     # Query dan akses data database
├── styles/           # Stylesheet aplikasi
├── validations/      # Validasi input
├── .htaccess
└── index.php
```

## Persyaratan Sistem

-   PHP 8.0 atau lebih baru.
-   MySQL atau MariaDB.
-   Apache/Nginx atau PHP Development Server.
-   Ekstensi PHP `pdo` dan `pdo_mysql`.
-   Browser modern.

## Instalasi

1.  Clone repository:

    ``` bash
    git clone https://github.com/chellooo15/artatix_.git
    cd artatix_
    ```

2.  Buat database MySQL/MariaDB untuk aplikasi Artatix.

3.  Import file export database SQL dari repository. Gunakan nama file
    SQL dan lokasi yang tersedia pada repository.

4.  Sesuaikan konfigurasi koneksi database di `config/database.php`
    dengan host, nama database, username, dan password MySQL/MariaDB
    lokal.

5.  Pastikan folder `public/uploads/` tersedia dan dapat ditulis oleh
    web server jika fitur upload gambar digunakan.

6.  Jalankan aplikasi dari direktori utama project:

    ``` bash
    php -S 0.0.0.0:5000
    ```

7.  Buka aplikasi:

    ``` text
    http://localhost:5000
    ```

> Pastikan database sudah diimpor dan konfigurasi `config/database.php`
> sudah sesuai sebelum menjalankan aplikasi.

## Halaman Aplikasi

  Halaman                           Keterangan
  --------------------------------- ------------------------
  `/`                               Beranda
  `/pages/events/list.php`          Daftar acara
  `/pages/auth/login.php`           Login
  `/pages/auth/register.php`        Registrasi
  `/pages/admin/dashboard.php`      Dashboard admin
  `/pages/admin/events.php`         Kelola acara
  `/pages/admin/venues.php`         Kelola venue
  `/pages/admin/po-codes.php`       Kelola kode Flash Sale
  `/pages/admin/event-create.php`   Buat acara
  `/pages/admin/venue-create.php`   Tambah venue

Halaman admin hanya dapat digunakan oleh akun yang memiliki hak akses
admin.

## Keamanan dan Validasi

-   Query database menggunakan prepared statement PDO.
-   Password pengguna disimpan menggunakan password hashing PHP.
-   Form yang memerlukan perlindungan menggunakan token CSRF.
-   Halaman admin dilindungi pemeriksaan hak akses.
-   Input pengguna divalidasi sebelum diproses.

## Pengembang

**GitHub:** [@chellooo15](https://github.com/chellooo15)

**Repository:** [artatix\_](https://github.com/chellooo15/artatix_)
