# Mochi Pet Clinic — Sistem Reservasi Klinik Hewan (WEB-03)

Aplikasi web manajemen reservasi janji temu klinik hewan yang dikembangkan dari fondasi **WEB-02** (antarmuka dan alur dasar) menjadi **WEB-03: Membangun Interaksi Sisi Klien (C1–C4)** dengan pembaruan antarmuka tanpa memuat ulang halaman (*single-page interaction*), validasi di sisi browser, komunikasi asinkron menggunakan *Fetch API*, serta penanganan keadaan *loading*, kosong, dan galat jaringan.

---

## Tautan Publik & Bukti Karya
* **Demo Aplikasi (Live):** [https://sistemsppgketanggi.site](https://sistemsppgketanggi.site)
* **Video 1 — Demo & Tutorial Penggunaan (Etalase):** [Tonton di YouTube](https://youtu.be)
* **Video 2 — Pembuktian Teknis Kompetensi WEB-03 (C1–C4):** [Tonton di YouTube](https://youtu.be)

---

## Fitur Utama

### 1. Halaman Publik (Pelanggan)
* **Katalog Layanan & Harga Interaktif:** Pelanggan dapat melihat rincian layanan (*Periksa Kesehatan, Vaksinasi, Grooming, Penitipan*) beserta harganya dan memilih layanan langsung ke dalam formulir.
* **Formulir Janji Temu Dinamis:** Menyesuaikan kolom secara otomatis (misalnya memunculkan tanggal pengembalian khusus layanan penitipan dan mengunci jam operasional pada hari Minggu).
* **Validasi Real-Time & Konfirmasi Instan:** Mengecek format nama, nomor WhatsApp, dan tanggal sebelum dikirim ke server, lalu menghasilkan kode janji temu secara langsung tanpa *reload* halaman.

### 2. Panel Admin & Karyawan
* **Dashboard & Grafik Omset Otomatis:** Menampilkan ringkasan jadwal hari ini, janji yang perlu dikonfirmasi, hewan titipan, serta grafik pendapatan 6 bulan terakhir yang terhitung otomatis saat status janji diubah menjadi *Selesai*.
* **Manajemen Janji Temu (CRUD):** Tambah, ubah, hapus, cari, filter berdasarkan status, ubah status penanganan, dan ekspor data ke format **CSV** atau **Google Sheets** (opsional).
* **Manajemen Layanan & Harga (CRUD):** Pengaturan kategori layanan dan daftar harga yang langsung tersinkronisasi dengan halaman depan.
* **Manajemen Akun Karyawan:** Pengaturan tambah akun, ganti kata sandi, dan pembatasan hak akses antara peran *Admin* dan *Karyawan*.

---

## Pemetaan Bukti Kompetensi WEB-03 (C1–C4)

| Kode | Kemampuan | Implementasi & Lokasi Kode |
|---|---|---|
| **C1** | **Interaksi Sisi Klien** | Perubahan komponen UI dan status elemen form secara dinamis menggunakan `addEventListener('change')` tanpa *reload* halaman (`js/form.js`, `js/layanan.js`, `js/shell.js`). |
| **C2** | **Validasi Sisi Klien** | Validasi aturan per kolom di browser dengan pesan kesalahan spesifik dan pencegahan pengiriman request ke jaringan (`js/validasi.js`), disertai validasi ulang di server (`includes/fungsi.php`). |
| **C3** | **Komunikasi Asinkron** | Pengiriman dan pengambilan data JSON melalui fungsi pembungkus `minta()` berbasis **Fetch API** lengkap dengan batas waktu (*timeout*) dan status HTTP `201`/`200` (`js/api.js` $\rightarrow$ `api/*.php`). |
| **C4** | **Penanganan Keadaan** | Pemisahan tampilan keadaan **memuat** (*skeleton loading*), **data kosong** (*empty state*), dan **galat jaringan** (*error state* dengan tombol *Coba lagi*) menggunakan blok `try-catch` (`js/dashboard.js`, `js/admin.js`). |

---

## Teknologi yang Digunakan
* **Frontend:** HTML5, CSS3 (`css/style.css`, `css/admin.css`), Vanilla JavaScript ES6+ (`js/*.js`)
* **Backend:** PHP Native (`api/*.php`, `includes/*.php`)
* **Database:** MySQL / MariaDB (`database.sql`, `database_dummy.sql`)
* **Integrasi Opsional:** Google Apps Script (`apps-script/Code.gs`) untuk sinkronisasi Google Sheets

---

## Panduan Instalasi Lokal (XAMPP)
1. Salin folder proyek ke dalam direktori `C:\xampp\htdocs\mochi-pet`.
2. Jalankan layanan **Apache** dan **MySQL** melalui XAMPP Control Panel.
3. Buka **phpMyAdmin**, buat database baru (misalnya `mochi_pet`), lalu **Import** berkas `database.sql` (dan `database_dummy.sql` jika ingin menggunakan data contoh).
4. Sesuaikan konfigurasi koneksi database dan nomor WhatsApp klinik pada berkas `config.php`.
5. Akses aplikasi melalui browser:
   * **Halaman Pelanggan:** `http://localhost/mochi-pet/`
   * **Halaman Login Admin:** `http://localhost/mochi-pet/admin/login.php`
   * **Akun Default:** Username `admin` | Password `admin123` *(segera ganti setelah masuk)*.

---

## Dokumentasi & Pengujian
* [`docs/PEMETAAN_BUKTI_C1-C4.md`](docs/PEMETAAN_BUKTI_C1-C4.md) — Rincian evolusi proyek dari WEB-02 ke WEB-03 dan keputusan teknis.
* [`docs/INSTALASI_XAMPP.md`](docs/INSTALASI_XAMPP.md) — Panduan instalasi lengkap dan pemecahan masalah.
* [`docs/PENGUJIAN.md`](docs/PENGUJIAN.md) — Skenario pengujian manual dan skrip pengujian otomatis (`tests/`).
