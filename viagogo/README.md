# Viagogo - Platform Penjualan Tiket Online

Website penjualan tiket online seperti Viagogo yang dibangun menggunakan PHP native dan MySQL.

## Fitur

### Frontend User
- ✅ List Event dengan filter kategori dan pencarian
- ✅ Detail Event dengan pilihan tiket
- ✅ Keranjang Belanja (Cart)
- ✅ Checkout dan pembayaran
- ✅ Halaman "Tiket Saya" untuk melihat transaksi
- ✅ Detail transaksi
- ✅ Login dan Registrasi User

### Backend Admin Panel
- ✅ Dashboard dengan statistik
- ✅ CRUD Event (Create, Read, Update, Delete)
- ✅ CRUD Tiket (Create, Read, Update, Delete)
- ✅ Manajemen Transaksi
- ✅ Update status transaksi
- ✅ Login Admin

## Persyaratan Sistem

- PHP 7.4 atau lebih tinggi
- MySQL 5.7 atau lebih tinggi (atau MariaDB)
- Apache Web Server (XAMPP/WAMP/LAMP)
- Extension PHP: mysqli, mbstring, gd (untuk upload gambar)

## Instalasi

### 1. Clone atau Download Project

Letakkan folder project di direktori web server Anda:
- **XAMPP**: `C:\xampp\htdocs\viagogo`
- **WAMP**: `C:\wamp\www\viagogo`
- **LAMP**: `/var/www/html/viagogo`

### 2. Buat Database

1. Buka phpMyAdmin (http://localhost/phpmyadmin)
2. Import file `database.sql` yang ada di root folder project
3. Atau jalankan perintah SQL berikut di phpMyAdmin:

```sql
-- Jalankan seluruh isi file database.sql
```

### 3. Konfigurasi Database

Edit file `config/database.php` dan sesuaikan dengan konfigurasi database Anda:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // Sesuaikan dengan username MySQL Anda
define('DB_PASS', '');             // Sesuaikan dengan password MySQL Anda
define('DB_NAME', 'viagogo_ticket_sales');
```

### 4. Buat Folder Uploads

Buat folder `uploads` di root project untuk menyimpan gambar event:

```bash
mkdir uploads
```

Pastikan folder `uploads` memiliki permission write (chmod 755 atau 777).

### 5. Konfigurasi Base URL (Opsional)

Jika project tidak berada di root web server, sesuaikan path di file-file berikut:
- `includes/header.php`
- `includes/footer.php`
- `admin/includes/header.php`
- `admin/includes/sidebar.php`

Ganti `/viagogo/` dengan path sesuai instalasi Anda, atau gunakan path relatif.

### 6. Akses Website

- **Frontend User**: http://localhost/viagogo/
- **Admin Panel**: http://localhost/viagogo/admin/login.php

## Akun Default

### Admin
- **Username**: `admin`
- **Password**: `admin123`
- **Email**: `admin@viagogo.com`

### User (Sample)
- **Username**: `user1`
- **Password**: `admin123`
- **Email**: `user1@example.com`

> **PENTING**: Ganti password default setelah instalasi pertama kali!

## Struktur Folder

```
viagogo/
├── admin/                 # Admin panel
│   ├── includes/          # Header, sidebar, footer admin
│   ├── events.php         # List event
│   ├── event_form.php     # Form tambah/edit event
│   ├── tickets.php        # List tiket
│   ├── ticket_form.php    # Form tambah/edit tiket
│   ├── transactions.php   # List transaksi
│   ├── transaction_detail.php
│   ├── login.php
│   └── index.php          # Dashboard admin
├── assets/
│   ├── css/
│   │   └── style.css      # Custom CSS
│   └── js/
│       └── script.js      # Custom JavaScript
├── config/
│   ├── database.php       # Konfigurasi database
│   └── session.php        # Session management
├── includes/
│   ├── header.php         # Header frontend
│   └── footer.php         # Footer frontend
├── uploads/               # Folder untuk gambar event
├── index.php              # Halaman beranda
├── events.php             # List event
├── event_detail.php       # Detail event
├── cart.php               # Keranjang belanja
├── checkout.php           # Checkout
├── my_tickets.php         # Tiket saya
├── transaction_detail.php # Detail transaksi
├── login.php              # Login user
├── register.php           # Registrasi user
├── logout.php             # Logout
├── add_to_cart.php        # Tambah ke keranjang
├── database.sql           # File SQL database
└── README.md              # File ini
```

## Cara Menggunakan

### Untuk User

1. **Registrasi/Login**
   - Daftar akun baru atau login dengan akun yang sudah ada
   - Setelah login, Anda dapat membeli tiket

2. **Mencari Event**
   - Lihat daftar event di halaman "Event"
   - Gunakan filter kategori atau pencarian untuk menemukan event tertentu
   - Klik "Lihat Detail" untuk melihat informasi lengkap

3. **Membeli Tiket**
   - Pilih event yang diinginkan
   - Pilih tipe tiket dan jumlah
   - Klik "Tambah ke Keranjang"
   - Review keranjang belanja
   - Klik "Checkout" dan isi informasi pembayaran
   - Konfirmasi pesanan

4. **Melihat Tiket**
   - Klik menu "Tiket Saya" untuk melihat semua transaksi
   - Klik "Detail" untuk melihat informasi lengkap tiket

### Untuk Admin

1. **Login Admin**
   - Akses http://localhost/viagogo/admin/login.php
   - Login dengan kredensial admin

2. **Kelola Event**
   - Klik "Kelola Event" di sidebar
   - Klik "Tambah Event" untuk membuat event baru
   - Isi informasi event (judul, deskripsi, lokasi, tanggal, dll)
   - Upload gambar event (opsional)
   - Klik "Simpan"

3. **Kelola Tiket**
   - Klik "Kelola Tiket" di sidebar
   - Klik "Tambah Tiket" untuk membuat tiket baru
   - Pilih event, isi tipe tiket, harga, dan stok
   - Klik "Simpan"

4. **Kelola Transaksi**
   - Klik "Transaksi" di sidebar
   - Lihat semua transaksi
   - Update status transaksi sesuai kebutuhan
   - Klik "Detail" untuk melihat informasi lengkap

## Troubleshooting

### Error: "Connection failed"
- Pastikan MySQL service berjalan
- Periksa konfigurasi database di `config/database.php`
- Pastikan database sudah dibuat dan diimport

### Error: "Permission denied" saat upload gambar
- Pastikan folder `uploads` memiliki permission write
- Di Linux: `chmod 755 uploads` atau `chmod 777 uploads`

### Halaman tidak muncul atau error 404
- Pastikan mod_rewrite aktif di Apache
- Periksa path URL di file konfigurasi
- Pastikan file `.htaccess` ada (jika diperlukan)

### Session tidak berfungsi
- Pastikan folder session writable
- Periksa setting `session.save_path` di php.ini

## Keamanan

1. **Ganti Password Default**
   - Segera ganti password admin dan user default setelah instalasi

2. **Konfigurasi Database**
   - Jangan gunakan user `root` untuk production
   - Buat user database khusus dengan privilege terbatas

3. **File Upload**
   - Validasi tipe file yang diupload
   - Batasi ukuran file
   - Rename file untuk menghindari konflik

4. **SQL Injection**
   - Semua query menggunakan prepared statements
   - Input user selalu di-escape

5. **XSS Protection**
   - Semua output menggunakan `htmlspecialchars()`

## Teknologi yang Digunakan

- **Backend**: PHP 7.4+ (Native, tanpa framework)
- **Database**: MySQL 5.7+
- **Frontend**: HTML5, CSS3, JavaScript
- **Framework CSS**: Bootstrap 5.3
- **Icons**: Bootstrap Icons

## Lisensi

Project ini dibuat untuk keperluan edukasi dan dapat digunakan secara bebas.

## Support

Jika ada pertanyaan atau masalah, silakan buat issue di repository ini.

---

**Selamat menggunakan Viagogo! 🎫**

