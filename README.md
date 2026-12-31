# Mochi Pet Clinic — Sistem Reservasi Klinik Hewan (WEB-03)

Aplikasi web manajemen reservasi janji temu klinik hewan yang dikembangkan dari fondasi **WEB-02** (antarmuka dan alur dasar) menjadi **WEB-03: Membangun Interaksi Sisi Klien (C1–C4)** dengan pembaruan antarmuka tanpa memuat ulang halaman (*single-page interaction*), validasi di sisi browser, komunikasi asinkron menggunakan *Fetch API*, serta penanganan keadaan *loading*, kosong, dan galat jaringan.

---

## Tautan Publik & Bukti Karya
* **Profil Edusoft / BuktiKarya:** [https://buktikarya.id/contributors/fida-qurottu-aini](https://buktikarya.id/contributors/fida-qurottu-aini)
* **Demo Aplikasi (Live):** [https://ikikgrillsolo.com](https://ikikgrillsolo.com)
* **Video 1 — Demo & Tutorial Penggunaan (Etalase):** [https://youtu.be/vFlI6_rdC6E](https://youtu.be/vFlI6_rdC6E)
* **Video 2 — Pembuktian Teknis Kompetensi WEB-03 (C1–C4):** [https://youtu.be/0HOU81nwV3I](https://youtu.be/0HOU81nwV3I)

---

## Pratinjau Antarmuka & Bukti Keadaan (C1–C4)

### 1. Tampilan Utama (Publik & Panel Admin)

| Halaman Pelanggan | Dashboard Admin |
| :---: | :---: |
| ![Halaman Pelanggan](docs/pratinjau/desktop_publik_atas.png) | ![Dashboard Admin](docs/pratinjau/desktop_dashboard.png) |

| Manajemen Janji Temu (CRUD) | Tampilan Responsif (Mobile) |
| :---: | :---: |
| ![Manajemen Janji](docs/pratinjau/desktop_janji.png) | ![Tampilan HP](docs/pratinjau/hp_dashboard.png) |

### 2. Bukti Penanganan Keadaan Sisi Klien (C4)

| Keadaan Memuat (*Loading*) | Keadaan Data Kosong (*Empty*) | Keadaan Galat (*Error*) |
| :---: | :---: | :---: |
| ![State Loading](docs/pratinjau/state_loading.png) | ![State Kosong](docs/pratinjau/state_kosong.png) | ![State Error](docs/pratinjau/state_error.png) |

### 3. Evolusi dari Versi Sebelumnya (WEB-02)

| Antarmuka Awal WEB-02 | Dashboard Awal WEB-02 |
| :---: | :---: |
| ![Layanan WEB-02](docs/screenshot_web02/layanan_kami.png) | ![Dashboard WEB-02](docs/screenshot_web02/dashboard_admin.png) |

---

## Fitur Utama

### 1. Halaman Publik (Pelanggan)
* **Katalog Layanan & Harga Interaktif:** Pelanggan dapat melihat rincian layanan (*Periksa Kesehatan, Vaksinasi, Grooming, Penitipan*) beserta harganya dan memilih layanan langsung ke dalam formulir.
* **Formulir Janji Temu Dinamis:** Menyesuaikan kolom secara otomatis (memunculkan tanggal pengembalian khusus layanan penitipan dan mengunci jam operasional pada hari Minggu).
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

## Pembagian Peran dalam Pengembangan

Pengembangan aplikasi ini menerapkan kolaborasi antara pengembang (penulis) sebagai pengambil keputusan utama dan AI sebagai asisten teknis:

### 1. Peran Pengembang (Fida Qurottu Aini)
* **Perancangan Masalah & Alur Bisnis:** Menentukan kebutuhan fitur reservasi klinik hewan, alur pemesanan pelanggan hingga konfirmasi WhatsApp, serta pengelolaan jadwal dan omset di panel admin.
* **Keputusan Teknis & Arsitektur (WEB-02 $\rightarrow$ WEB-03):** Merancang struktur database MySQL, memisahkan modul JavaScript (`form.js`, `validasi.js`, `api.js`, `dashboard.js`) agar memenuhi standar interaksi sisi klien (C1–C4), dan menetapkan aturan validasi berlapis di browser maupun server.
* **Integrasi, Pengujian, & Debugging:** Menjalankan pengujian fungsional di lingkungan lokal (XAMPP), memantau respons jaringan (*DevTools Network*), menguji skenario *loading*, *empty state*, dan *offline error*, serta memperbaiki *bug* berdasarkan masukan *reviewer*.
* **Deployment & Dokumentasi Bukti:** Melakukan *deployment* aplikasi ke server *hosting* live (`https://ikikgrillsolo.com`), menyusun naskah, serta merekam video demo penggunaan dan video pembuktian kode.

### 2. Peran AI (Asisten Pengembangan)
* **Referensi & Penyusunan Pola Kode:** Membantu memberikan contoh struktur kode JavaScript modular (seperti pembungkus *Fetch API* dengan batas waktu dan penanganan *try-catch*) serta membantu merapikan sintaks PHP/CSS.
* **Penyusunan Skrip Pengujian & Dokumentasi:** Membantu menyusun kerangka awal kasus uji otomatis dan merapikan struktur dokumentasi proyek (`README.md` dan pemetaan C1–C4) berdasarkan kode yang telah dibangun dan diuji oleh pengembang.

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
4. Konfigurasi koneksi database dan nomor WhatsApp klinik diatur pada berkas `includes/config.php` (atau buat dari `includes/config.example.php` jika tersedia).
5. Akses aplikasi melalui browser:
   * **Halaman Pelanggan:** `http://localhost/mochi-pet/`
   * **Halaman Login Admin:** `http://localhost/mochi-pet/admin/login.php`
   * **Akun Demo Khusus Pengujian:** Gunakan kredensial demo yang tercantum pada halaman etalase BuktiKarya (bukan akun produksi).

---
## Masalah
Pemesanan janji temu di klinik hewan yang masih dilakukan secara manual lewat telepon atau pesan WhatsApp berulang sering menimbulkan beberapa kendala operasional:
* **Antrean dan jadwal bentrok:** Pelanggan sulit mengetahui jam kunjungan yang tersedia dan rincian tarif layanan sebelum datang ke klinik.
* **Pencatatan omset rawan selisih:** Staf klinik harus merekap riwayat layanan dan menghitung pendapatan harian/bulanan secara manual dari catatan pesan atau buku tulis.
* **Keterlambatan respons konfirmasi:** Saat klinik sedang ramai, telepon sering tidak terangkat dan pesan pelanggan tertumpuk.

---

## Tautan Publik & Bukti Karya
* **Profil Edusoft / BuktiKarya:** [https://buktikarya.id/contributors/fida-qurottu-aini](https://buktikarya.id/contributors/fida-qurottu-aini)
* **Demo Aplikasi (Live):** [https://petclinic.ikikgrillsolo.com/](https://petclinic.ikikgrillsolo.com/)
* **Video 1 — Demo & Tutorial Penggunaan (Etalase):** [https://youtu.be/vFlI6_rdC6E](https://youtu.be/vFlI6_rdC6E)
* **Video 2 — Pembuktian Teknis Kompetensi WEB-03 (C1–C4):** [https://youtu.be/0HOU81nwV3I](https://youtu.be/0HOU81nwV3I)

## Dokumentasi & Pengujian
* [`docs/PEMETAAN_BUKTI_C1-C4.md`](docs/PEMETAAN_BUKTI_C1-C4.md) — Rincian evolusi proyek dari WEB-02 ke WEB-03 dan keputusan teknis.
* [`docs/INSTALASI_XAMPP.md`](docs/INSTALASI_XAMPP.md) — Panduan instalasi lengkap dan pemecahan masalah.
* [`docs/PENGUJIAN.md`](docs/PENGUJIAN.md) — Skenario pengujian manual dan skrip pengujian otomatis (`tests/`).
