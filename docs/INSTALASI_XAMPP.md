# Instalasi di XAMPP (Windows)

## 1. Pasang proyek
1. Pasang XAMPP (PHP 7.4 atau lebih baru; PHP 8.x direkomendasikan).
2. Ekstrak ZIP, ganti nama folder menjadi `mochi-pet`, lalu salin ke `C:\xampp\htdocs\`.
   Hasilnya: `C:\xampp\htdocs\mochi-pet\index.php`.
3. Buka **XAMPP Control Panel**, klik **Start** pada **Apache** dan **MySQL**.

## 2. Siapkan database
1. Buka `http://localhost/phpmyadmin`.
2. Klik **Import** → pilih `database.sql` → **Import**. Database `mochi_pet` muncul di kiri.
3. Klik **Import** lagi → pilih `database_dummy.sql` → **Import**. Ini menambah 20 janji contoh (kode berawalan `DEMO-`).

Data contoh memakai tanggal **relatif terhadap hari ini**, jadi "Jadwal hari ini", "Sedang dititipkan", dan filter status langsung terisi.
Bisa diimpor ulang kapan saja (data `DEMO-` lama otomatis diganti). Untuk menghapusnya: impor `hapus_dummy.sql`.

## 3. Konfigurasi
`config.php` sudah berisi pengaturan bawaan XAMPP (`localhost`, database `mochi_pet`, user `root`, tanpa password). Ubah hanya bila MySQL-mu memakai password.

| Pengaturan | Fungsi |
|---|---|
| `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` | Koneksi MySQL |
| `ADMIN_WA` | Nomor WhatsApp admin untuk tombol WhatsApp mengambang di website (pojok kanan bawah). Format internasional tanpa `+` dan tanpa 0 di depan (`08157760686` ditulis `628157760686`) |
| `SHEETS_URL`, `SHEETS_TOKEN` | Opsional: integrasi Google Spreadsheet (lihat `apps-script/Code.gs`). Kosongkan bila tidak dipakai |
| `MAKS_PER_JAM` | Maksimal janji pada tanggal dan jam yang sama |

## 4. Buka aplikasi
| Halaman | Alamat |
|---|---|
| Website | `http://localhost/mochi-pet/` |
| Login admin | `http://localhost/mochi-pet/admin/login.php` |

Akun awal: **admin** / **admin123**.

### Alternatif tanpa Apache
Di terminal VS Code, dari folder proyek:
```powershell
C:\xampp\php\php.exe -S localhost:8000
```
lalu buka `http://localhost:8000/`. (`php artisan serve` hanya untuk Laravel dan tidak berlaku di proyek ini.)

## 5. Ganti password admin
```powershell
C:\xampp\php\php.exe -r "echo password_hash('PasswordBaruKamu', PASSWORD_DEFAULT);"
```
Salin hasilnya, lalu jalankan di phpMyAdmin (tab SQL):
```sql
UPDATE admin SET password_hash = 'HASIL_DI_ATAS' WHERE username = 'admin';
```

## 6. Pemecahan masalah
| Gejala | Penyebab dan solusi |
|---|---|
| Halaman putih atau "Connection refused" | MySQL belum Start di XAMPP |
| "Unknown database 'mochi_pet'" | `database.sql` belum diimpor |
| "Failed opening required config.php" | Pastikan `config.php` ada di folder utama (salin dari `config.example.php`) |
| Dashboard/daftar janji menampilkan error | Tekan F12 → tab **Console** dan **Network**, klik request yang merah, lihat Response |
| Pesan "Sesi keamanan tidak cocok" | Muat ulang halaman (token CSRF diperbarui) |
| Font terlihat berbeda | Font diambil dari Google Fonts; perlu koneksi internet |
| Tombol WhatsApp membuka nomor yang salah | Ubah `ADMIN_WA` di `config.php` |
