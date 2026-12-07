# Mochi Pet Clinic: Halaman Layanan dan Janji Temu

Antarmuka web untuk klinik hewan yang memungkinkan pemilik hewan melihat daftar layanan beserta harga dan membuat janji temu dari HP maupun laptop. Data janji temu disimpan ke database MySQL dan dikelola oleh admin melalui halaman login.

Dokumen ini disusun sebagai bukti kompetensi **WEB-02 (Membangun Antarmuka Web)** khusus untuk kemampuan **C1: Menyusun struktur halaman menggunakan markup semantik yang sesuai dengan makna konten**.

| Layanan dan harga | Formulir janji temu |
|---|---|
| ![Bagian Layanan kami di layar laptop](docs/screenshot/layanan_kami.png) | ![Formulir Buat janji temu](docs/screenshot/buat_janji.png) |

*Gambar 1 dan 2. Tampilan halaman publik `index.php`.*

---

## Struktur Proyek (`mochi-pet-php`)

```text
mochi-pet-php/
├── index.php                # Halaman publik: kerangka semantik, layanan, formulir (Fokus Utama C1)
├── simpan.php               # Pemrosesan formulir dan penyimpanan ke database
├── sukses.php               # Halaman konfirmasi setelah janji temu terkirim
├── config.example.php       # Contoh konfigurasi database (salin menjadi config.php)
├── database.sql             # Struktur tabel dan data awal layanan
├── includes/                # Koneksi database, fungsi bantu, dan ikon SVG
├── admin/                   # Halaman login dan panel pengelolaan admin
├── css/
│   ├── style.css            # Pengaturan tampilan halaman publik
│   └── admin.css            # Pengaturan tampilan halaman admin
├── js/
│   ├── form.js              # Interaktivitas menu HP dan validasi formulir
│   └── animasi.js           # Animasi elemen saat halaman digulir
├── docs/
│   ├── screenshot/          # Tangkapan layar aplikasi
│   ├── hasil-pemeriksaan/   # Bukti pemeriksaan C1 (Chrome DevTools, W3C Validator)
│   ├── riwayat-proses.md    # Catatan tahapan pengerjaan dan commit
│   ├── uji-pengguna.md      # Catatan pengujian dengan 3 penguji
│   └── CEKLIS-WEB02.md      # Ceklis mandiri standar bukti C1
├── BELAJAR.md               # Catatan pembelajaran struktur semantik dan kode
└── README.md                # Dokumen bukti karya C1 ini
```

---

## Cara Menjalankan

1. Pasang **XAMPP**, lalu nyalakan modul **Apache** dan **MySQL**.
2. Salin folder `mochi-pet-php` ke direktori `C:\xampp\htdocs\`.
3. Buka `http://localhost/phpmyadmin`, pilih menu **Import**, unggah `database.sql`, lalu klik **Go**.
4. Salin `config.example.php` menjadi `config.php` (pengaturan bawaan XAMPP: user `root`, password kosong).
5. Buka `http://localhost/mochi-pet-php/` di browser.

*(Untuk memeriksa kode markup secara langsung tanpa menjalankan PHP, buka file `index.php` dan periksa nomor baris yang tercantum pada tabel bukti di bawah ini).*

---

## Bukti C1: Menyusun Struktur Halaman dengan Markup Semantik

Seluruh penunjukan lokasi baris kode di bawah ini mengacu pada file `index.php`.

### 1. Elemen Struktur Dipilih Sesuai Fungsi Konten

| Elemen | Dipakai untuk | Alasan Pemilihan Elemen | Lokasi (`index.php`) |
|---|---|---|---|
| `header` | Logo, nama klinik, tombol menu HP, dan navigasi | Menandai bagian kepala halaman secara semantik | baris 34 sampai 44 |
| `nav` + `ul` | Tautan menu *Layanan*, *Buat janji*, dan *Admin* | Menandai kelompok tautan navigasi utama halaman | baris 37 sampai 43 |
| `main` | Seluruh konten inti (hero, layanan, formulir, info jam buka) | Membungkus isi utama halaman (hanya ada satu `main`) | baris 46 sampai 225 |
| `section` | Bagian Hero, *Layanan kami*, dan *Buat janji temu* | Membagi halaman menjadi bagian-bagian bertema spesifik | baris 47, 80, 106 |
| `ul` + `li` | Daftar layanan klinik dari database | Menampilkan daftar item layanan yang kedudukannya setara | baris 84 sampai 101 |
| `details` + `summary` | Kartu layanan interaktif yang dapat dibuka-tutup | Menyajikan rincian jenis dan harga layanan secara ringkas | baris 87 sampai 98 |
| `form`, `label`, `fieldset`, `legend` | Formulir pemesanan janji temu | Mengelompokkan kolom isian dan pilihan layanan dengan label jelas | baris 109, 154 sampai 162 |
| `aside` | Informasi jam buka klinik dan alur janji temu | Menyajikan informasi pendamping di luar alur formulir utama | baris 210 sampai 223 |
| `ol` | Tiga langkah urutan alur janji temu | Menunjukkan tahapan proses yang harus dilakukan berurutan | baris 218 sampai 222 |
| `time` | Keterangan jam operasional klinik | Memberikan penanda semantik khusus untuk informasi waktu | baris 213, 214 |
| `footer` + `address` | Penutup halaman dan informasi kontak klinik | `address` digunakan khusus untuk menandai kontak pemilik situs | baris 227 sampai 230 |

*Catatan: Elemen `div` hanya dipakai sebagai pembungkus tata letak visual CSS tanpa makna semantik tersendiri, seperti `.konten` (baris 104) dan `.grid-2`.*

### 2. Hierarki Heading Logis

| Level | Teks Heading | Lokasi (`index.php`) |
|---|---|---|
| `h1` | Sahabat berbulu kamu, kami jaga dengan sepenuh hati | baris 54 (judul utama, hanya satu) |
| `h2` | Layanan kami | baris 81 |
| `h3` | Nama tiap layanan (diambil dinamis dari database) | baris 88 (di dalam `summary`) |
| `h2` | Buat janji temu | baris 107 |
| `h2` | Jam buka | baris 211 |
| `h3` | Alur janji temu | baris 217 |

Susunan heading berjalan runtut dari `h1` ke `h2` hingga `h3` tanpa ada tingkat yang dilompati.

### 3. Satu Keputusan Teknis

```html
<nav id="menu-utama" aria-label="Navigasi utama">
  <ul>
    <li><a href="#layanan">Layanan</a></li>
    <li><a href="#janji">Buat janji</a></li>
  </ul>
</nav>
```

Struktur: Menu utama saya letakkan di `<nav aria-label="Navigasi utama">` yang berisi `<ul>` dan `<li>` (`index.php` baris 37 sampai 43), bukan menggunakan `<div>`, karena pembaca layar (*screen reader*) dapat langsung mengenali area tersebut sebagai navigasi utama sehingga pengguna bisa melompat ke menu tanpa menelusuri halaman dari awal. Daftar `<ul>` dipakai karena tautan menu di dalamnya merupakan kelompok item navigasi yang setara tanpa urutan prioritas. Saya memastikannya dengan membuka panel Accessibility di Chrome DevTools serta menekan tombol Tab di keyboard, dan hasilnya elemen tersebut terbaca memiliki *role* `navigation` dengan fokus urutan tautan yang sesuai.

Lokasi bukti: `index.php` baris 37 sampai 43.

### 4. Cara Saya Memastikan Hasilnya

Tangkapan layar hasil pemeriksaan berikut tersimpan di folder `docs/hasil-pemeriksaan/`:

| Alat Pemeriksaan | Langkah yang Dilakukan | Hasil yang Diamati |
|---|---|---|
| **Chrome DevTools** (Elements > Accessibility) | Memilih elemen `<nav>` dan memeriksa pohon aksesibilitas | Elemen terbaca memiliki *role* `navigation` dengan label `"Navigasi utama"` dan daftar item yang rapi. |
| **Ekstensi HeadingsMap / WAVE** | Memeriksa struktur dan urutan heading halaman | Hierarki heading tersusun logis dari `h1` ke `h2` dan `h3` tanpa level yang terlewat. |
| **W3C Markup Validator** (`validator.w3.org`) | Menempelkan kode hasil *View Source* halaman dari localhost | Struktur dokumen HTML valid tanpa *error* pada susunan tag semantik maupun atribut form. |
| **Navigasi Keyboard (`Tab`)** | Menekan tombol `Tab` secara berurutan dari atas halaman | Fokus berpindah secara runtut dari tautan navigasi ke setiap kolom input formulir hingga tombol kirim. |

---

## Bagian Penjelasan

### Yang Saya Bangun dan Amati
Saya membangun antarmuka web layanan klinik hewan **Mochi Pet Clinic** yang menampilkan daftar layanan beserta harga dari database MySQL, formulir janji temu, serta halaman panel admin. Pada tahap C1 ini, saya merancang dan memeriksa struktur markup semantik pada `index.php` menggunakan alat pemeriksaan aksesibilitas dan validator HTML.

### Kontribusi Saya
Saya menyusun dan merapikan struktur markup semantik pada `index.php` (memastikan pembagian `header`, `nav`, `main`, `section`, `aside`, dan `footer` sesuai fungsi konten, menjaga urutan heading `h1`–`h3`, serta menghubungkan setiap `label` dengan `id` input pada formulir). Selain itu, saya menyesuaikan gaya visual pada `css/style.css`, menyusun data layanan klinik di `database.sql`, serta menguji struktur halaman melalui DevTools dan W3C Validator.

### Satu Keputusan Teknis
Lihat rincian penjelasan pada bagian **Bukti C1 poin 3** di atas.

---

## Transparansi Pengerjaan & Penggunaan AI

**Peran Saya (Saya kerjakan sendiri):**
- Menentukan tema **Mochi Pet Clinic**, alur pemesanan layanan, serta menulis seluruh teks konten berbahasa Indonesia (judul, deskripsi layanan, jam buka, dan label formulir).
- Memeriksa dan merapikan susunan tag semantik di `index.php` serta menyesuaikan warna, ukuran huruf, dan jarak elemen di `css/style.css`.
- Melakukan pengujian struktur halaman menggunakan Chrome DevTools (panel Accessibility), W3C Validator, navigasi keyboard, serta uji pengguna (`docs/uji-pengguna.md`).
- Membuat repositori GitHub, mencatat rangkuman pemahaman struktur semantik di `BELAJAR.md`, dan mengunggah seluruh proyek ke GitHub.

**Peran AI (Dibantu AI):**
- Menyusun kerangka awal struktur HTML semantik dan tata letak dasar CSS.
- Membantu menulis kode interaktivitas menu HP dan validasi formulir di `js/form.js`.
- Membantu pengembangan integrasi PHP dan MySQL (`index.php`, `simpan.php`, `includes/`, `database.sql`) serta panel admin.
- Memberikan saran penjelasan teknis elemen semantik dan membantu merapikan dokumentasi `README.md` ini.

Saya mempelajari susunan tag semantik dan cara kerja kode tersebut melalui rangkuman di `BELAJAR.md`, lalu memeriksa ulang hasilnya di browser sebelum mengunggahnya ke repositori.

---

## Riwayat Proses

| Tahap | Kegiatan yang Dikerjakan | Status |
|---|---|---|
| 1 | Menyusun konten dan kerangka tag semantik HTML (`header`, `nav`, `main`, `section`, `aside`, `footer`) serta hierarki `h1`–`h3` | Selesai |
| 2 | Menyesuaikan warna, ukuran huruf, dan jarak antar-elemen di `css/style.css` | Selesai |
