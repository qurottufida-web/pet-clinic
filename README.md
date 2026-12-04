# Mochi Pet Clinic: Sistem Informasi Layanan dan Janji Temu

Antarmuka web untuk klinik hewan **Mochi Pet Clinic**. Pemilik hewan dapat melihat layanan dan estimasi harga, membuat janji temu secara daring, serta dilengkapi halaman admin untuk mengelola data janji temu pasien.

Dokumen ini merupakan artefak hasil dan bukti kompetensi **WEB-02 (Membangun Antarmuka Web)**, kemampuan **C1: Menyusun struktur halaman menggunakan markup semantik yang sesuai dengan makna konten**.

---

## Tangkapan Layar Aplikasi (Artefak Hasil)

### 1. Halaman Utama (Dashboard)
![Tampilan Dashboard](docs/screenshot/dashboard.png)
*Gambar 1. Bagian hero dan navigasi utama pada `index.php`.*

### 2. Daftar Layanan Klinik
![Tampilan Layanan Kami](docs/screenshot/layanan_kami.png)
*Gambar 2. Kartu layanan menggunakan daftar semantik dan elemen lipat (`details` & `summary`).*

### 3. Formulir Buat Janji Temu & Info Klinik
![Tampilan Buat Janji](docs/screenshot/buat_janji.png)
*Gambar 3. Formulir pendaftaran janji temu berdampingan dengan informasi jam buka dan alur janji (`aside`).*

### 4. Halaman Login & Dashboard Admin

| Halaman Login Admin | Dashboard Pengelolaan Janji |
| :---: | :---: |
| ![Tampilan Login](docs/screenshot/login.png) | ![Tampilan Dashboard Admin](docs/screenshot/dashboard_admin.png) |
| *Gambar 4. Halaman autentikasi staf (`admin/login.php`).* | *Gambar 5. Tabel pengelolaan status janji temu (`admin/index.php`).* |

---

## Struktur Proyek

```text
mochi-pet-php/
├── index.php               # Halaman utama dengan markup HTML semantik (fokus C1)
├── simpan.php              # Pemroses penyimpanan data janji temu
├── sukses.php              # Halaman konfirmasi setelah janji berhasil dibuat
├── database.sql            # Skema database MySQL
├── config.example.php      # Contoh konfigurasi koneksi database
├── admin/                  # Modul halaman pengelolaan admin (login, index, ubah_status, hapus)
├── includes/               # Komponen pendukung (koneksi db, fungsi, ikon, integrasi sheets)
├── css/
│   ├── style.css           # Tata letak responsif, warna, dan tipografi halaman utama
│   └── admin.css           # Gaya tampilan halaman admin
├── js/
│   ├── form.js             # Interaksi menu HP, kolom penitipan, dan validasi formulir
│   └── animasi.js          # Animasi tampilan elemen halaman
├── docs/
│   └── screenshot/         # Dokumentasi tangkapan layar aplikasi
├── BELAJAR.md              # Catatan pemahaman materi dan proses pengerjaan
└── README.md               # Dokumen bukti kompetensi ini
```

---

## Cara Menjalankan Proyek

1. Salin repositori ke folder `htdocs` pada XAMPP:
   ```bash
   git clone https://github.com mochi-pet-php
   ```
2. Jalankan **Apache** dan **MySQL** melalui XAMPP Control Panel.
3. Buat database baru di phpMyAdmin dan impor file `database.sql`.
4. Salin `config.example.php` menjadi `config.php`, lalu sesuaikan pengaturan database-nya.
5. Buka browser dan akses `http://localhost/mochi-pet-php`.

---

## Bukti Kompetensi C1 (Markup Semantik)

### 1. Penjelasan Singkat & Elemen Struktur Sesuai Fungsi Konten

Halaman utama (`index.php`) disusun menggunakan tag HTML5 semantik agar setiap bagian memiliki makna yang jelas bagi browser maupun teknologi bantu (*screen reader*):

| Elemen | Dipakai Untuk | Alasan Pemilihan Elemen |
|---|---|---|
| `<header>` | Logo klinik, nama Mochi Pet Clinic, tombol menu HP, dan navigasi | Menandai bagian kepala halaman secara semantik. |
| `<nav>` + `<ul>` | Tautan navigasi "Layanan" dan "Buat janji" | Mengelompokkan menu navigasi utama agar mudah dikenali pembaca layar. |
| `<main>` | Seluruh konten inti (hero, layanan, formulir janji, dan info samping) | Membungkus isi utama dokumen (hanya ada satu `<main>` per halaman). |
| `<section>` | Area Hero, Layanan Kami, dan Buat Janji Temu | Memisahkan setiap bagian bertema khusus yang memiliki heading tersendiri. |
| `<ul>` + `<li>` | Daftar empat kartu layanan klinik | Merepresentasikan daftar layanan yang kedudukannya setara. |
| `<details>` + `<summary>` | Rincian jenis layanan dan daftar harga di dalam kartu | Menyediakan interaksi buka-tutup rincian secara bawaan tanpa perlu banyak JavaScript. |
| `<form>`, `<fieldset>`, `<legend>`, `<label>` | Formulir pembuatan janji temu | Mengelompokkan isian form dan menghubungkan setiap label dengan input-nya. |
| `<aside>` | Informasi jam buka klinik dan langkah alur janji temu | Menandai konten pendamping yang berkaitan dengan formulir, bukan isi utama. |
| `<ol>` + `<li>` | Tiga tahapan alur janji temu | Menunjukkan urutan langkah yang harus dilakukan secara berurutan. |
| `<time>` | Penanda jam operasional klinik | Memberikan makna waktu yang terstruktur untuk mesin pencari dan browser. |
| `<footer>` + `<address>` | Bagian penutup halaman serta alamat dan kontak klinik | Menandai kaki halaman dan memisahkan informasi kontak resmi klinik. |

---

### 2. Hierarki Heading yang Logis

Susunan heading pada `index.php` mengikuti urutan berjenjang tanpa melompati tingkatan (`h1` $\rightarrow$ `h2` $\rightarrow$ `h3`):

| Level | Teks Heading | Letak di Halaman |
|---|---|---|
| `<h1>` | Sahabat berbulu kamu, kami jaga dengan sepenuh hati | Bagian Hero (hanya satu `<h1>` di seluruh halaman) |
| `<h2>` | Layanan kami | Bagian (`<section>`) daftar layanan |
| `<h3>` | Periksa kesehatan, Vaksinasi, Grooming, Penitipan | Judul masing-masing kartu layanan |
| `<h2>` | Buat janji temu | Bagian (`<section>`) formulir pendaftaran |
| `<h2>` | Jam buka | Bagian pendamping (`<aside>`) |
| `<h3>` | Alur janji temu | Sub-bagian di dalam `<aside>` |

---

### 3. Potongan Kode & Satu Keputusan Teknis

Berikut adalah potongan kode struktur navigasi dan kerangka utama pada `index.php`:

```html
<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="index.php">Mochi Pet Clinic</a>
    <nav id="menu-utama" aria-label="Navigasi utama">
      <ul>
        <li><a href="#layanan">Layanan</a></li>
        <li><a href="#janji">Buat janji</a></li>
      </ul>
    </nav>
  </div>
</header>

<main id="konten-utama">
  <section id="layanan" aria-labelledby="judul-layanan">
    <h2 id="judul-layanan">Layanan kami</h2>
    <!-- Daftar layanan menggunakan <ul>, <li>, <details>, dan <summary> -->
  </section>

  <section id="janji" aria-labelledby="judul-janji">
    <h2 id="judul-janji">Buat janji temu</h2>
    <!-- Formulir janji temu dan <aside> informasi jam buka -->
  </section>
</main>
```

**Satu keputusan teknis (Struktur):**
> **Struktur:** Saya memilih elemen semantik `<nav>` yang membungkus `<ul>` dan `<li>` untuk menu utama di dalam `<header>`, bukan elemen umum seperti `<div>`. Tag `<nav>` memberikan penandaan eksplisit bagi browser dan pembaca layar (*screen reader*) bahwa area tersebut berisi tautan navigasi utama sehingga pengguna dapat langsung melompat ke menu. Penggunaan `<ul>` di dalamnya memastikan daftar tautan terbaca sebagai satu kelompok item navigasi yang terstruktur, sementara atribut `aria-label="Navigasi utama"` memperjelas fungsi area tersebut.

---

## Riwayat Proses Pengerjaan

| Tahap | Kegiatan yang Dilakukan | Status |
|---|---|---|
| 1 | Merancang kerangka struktur halaman menggunakan tag HTML semantik (`header`, `nav`, `main`, `section`, `aside`, `footer`) dan urutan heading `h1`–`h3` di `index.php`. | Selesai |
| 2 | Mengatur tata letak responsif, warna, dan tipografi pada `css/style.css` serta `css/admin.css`. | Selesai |
| 3 | Menambahkan interaksi validasi formulir di `js/form.js` dan menghubungkan alur penyimpanan data PHP (`simpan.php`, `database.sql`, dan modul `admin/`). | Selesai |
| 4 | Menguji struktur tag melalui **DevTools > Inspect**, menguji navigasi keyboard (`Tab`), mengambil screenshot dokumentasi, dan mengunggah proyek ke GitHub. | Selesai |

---

## Transparansi Pengerjaan dan Penggunaan AI

### Bagian yang Dikerjakan Sendiri
- Menentukan konsep klinik hewan **Mochi Pet Clinic** serta menyusun seluruh konten bahasa Indonesia (judul, deskripsi layanan, daftar harga, jam operasional, dan label formulir).
- Menyesuaikan tampilan visual (warna, ukuran huruf, jarak antar-elemen) di `css/style.css` dan `css/admin.css` agar nyaman dilihat di layar HP maupun laptop.
- Melakukan pengujian langsung pada browser, mengecek hierarki elemen HTML di DevTools, mengambil tangkapan layar aplikasi, serta mengelola repositori GitHub.

### Bagian yang Dibantu AI
- Pembuatan kerangka awal struktur HTML semantik pada `index.php` dan struktur dasar CSS.
- Pembuatan logika interaktivitas menu mobile, tampilan kolom penitipan dinamis, dan validasi input pada `js/form.js`.
- Penyusunan draf penjelasan alasan pemilihan elemen semantik dan perapian dokumentasi `README.md` serta `BELAJAR.md`.

Seluruh kode yang dibantu AI telah dipelajari cara kerjanya, dicatat dalam `BELAJAR.md`, dan diuji ulang sebelum diunggah ke repositori ini.
