# Mochi Pet Clinic: Halaman Layanan dan Janji Temu

Antarmuka web untuk klinik hewan. Pemilik hewan dapat melihat layanan dan harga,
lalu membuat janji temu dari HP maupun laptop.

Dokumen ini adalah bukti kompetensi **WEB-02 (Membangun Antarmuka Web)**,
kemampuan **C1: Menyusun struktur halaman menggunakan markup semantik yang
sesuai dengan makna konten**.

![Tampilan laptop](docs/tampilan-laptop.png)
*Gambar 1. Tampilan halaman di laptop (ganti dengan screenshot milikmu sendiri).*

## Panel admin versi 2 (baru)

Buka `/admin/login.php`. Fitur:

- **Dashboard**: jadwal hari ini, janji perlu konfirmasi, omset bulan ini beserta tren, grafik omset, layanan terlaris.
- **Lonceng notifikasi**: jadwal yang sudah dekat, pengingat besok yang belum dikirim, hewan titipan yang dijemput, janji lewat tanggal, janji baru. Dihitung dari data dan diperbarui tiap menit.
- **Janji temu**: cari dan filter, tambah janji manual (pelanggan datang langsung), detail, catatan admin, pesan WhatsApp siap kirim.
- **Jadwal** mingguan dan **Pengingat** H-1 lewat WhatsApp (otomatis ditandai terkirim).
- **Omset**: tagihan per janji (item harga, diskon, metode bayar), laporan per periode, unduh CSV, struk cetak.
- **Layanan dan harga**: ubah daftar harga, langsung tampil di website dan di tagihan.
- **Pengaturan**: status Spreadsheet, kirim ulang data, ganti password.

Database lama diperbarui otomatis saat admin login (kolom pembayaran dan tabel `janji_item`). Bila gagal, impor `migrasi_v2.sql`.
Bila memakai Apps Script, tempel ulang isi `apps-script/Code.gs` lalu Deploy > Kelola deployment > versi baru.

## Struktur proyek

```text
mochi-pet-clinic/
├── index.html      # Kerangka halaman dengan markup semantik (fokus C1)
├── css/
│   └── style.css   # Warna, tipografi, tata letak, dan tampilan responsif
├── js/
│   └── form.js     # Menu HP, kolom penitipan, dan validasi formulir
├── docs/           # Screenshot untuk dokumentasi
├── BELAJAR.md      # Catatan belajar
└── README.md       # Dokumen ini
```

## Cara menjalankan

1. Salin repositori ke komputer (ganti USERNAME dengan username GitHub-mu):
   ```bash
   git clone https://github.com
   cd mochi-pet-clinic
   ```
2. Buka `index.html` di browser, atau klik kanan lalu pilih **Open with Live Server** di VS Code.

Tidak perlu server atau database.

## Bukti C1

### 1. Elemen struktur dipilih sesuai fungsi konten

| Elemen | Dipakai untuk | Mengapa elemen ini |
|---|---|---|
| `header` | Logo, nama klinik, tombol menu, navigasi | Kepala halaman |
| `nav` + `ul` | Tautan "Layanan" dan "Buat janji" | Menandai kelompok menu utama |
| `main` | Seluruh isi utama (hero, layanan, formulir, info) | Isi inti halaman, hanya satu |
| `section` | Hero, Layanan kami, Buat janji temu | Bagian bertema sendiri, masing-masing berjudul |
| `ul` + `li` | Daftar empat layanan | Daftar item yang setara |
| `details` + `summary` | Kartu layanan yang bisa dibuka | Isi yang bisa dibuka-tutup (jenis dan harga) |
| `form`, `label`, `fieldset`, `legend` | Formulir janji temu | Mengelompokkan isian dan pilihan layanan |
| `aside` | Jam buka dan alur janji temu | Informasi pendamping, bukan isi utama |
| `ol` | Tiga langkah alur janji temu | Urutan langkah penting |
| `time` | Jam buka | Penanda waktu |
| `footer` + `address` | Penutup halaman dan kontak klinik | `address` khusus informasi kontak |

### 2. Hierarki heading logis

| Level | Teks | Letak |
|---|---|---|
| `h1` | Sahabat berbulu kamu, kami jaga dengan sepenuh hati | Hero (hanya satu) |
| `h2` | Layanan kami | Section layanan |
| `h3` | Periksa kesehatan, Vaksinasi, Grooming, Penitipan | Setiap kartu layanan |
| `h2` | Buat janji temu | Section formulir |
| `h2` | Jam buka | Aside |
| `h3` | Alur janji temu | Aside |

Tidak ada level heading yang dilompati (h1 ke h2 ke h3).

### 3. Alasan memilih satu elemen: `<nav>`

```html
<nav id="menu-utama" aria-label="Navigasi utama">
  <ul>
    <li><a href="#layanan">Layanan</a></li>
    <li><a href="#janji">Buat janji</a></li>
  </ul>
</nav>
```

**Mengapa `<nav>`, bukan `<div>`?**
- Tag `<nav>` memberi tahu browser dan pembaca layar (*screen reader*) bahwa bagian di dalamnya adalah menu navigasi utama, sehingga pengguna pembaca layar bisa langsung melompat ke bagian menu tanpa harus menelusuri seluruh halaman dari awal. Jika hanya memakai `<div>`, fungsi penanda navigasi ini tidak akan dikenali secara otomatis.
- Tautan menu di dalamnya dibungkus menggunakan `<ul>` dan `<li>` agar terbaca sebagai satu kelompok daftar menu yang berurutan.
- Atribut `aria-label="Navigasi utama"` ditambahkan untuk memberikan identitas yang jelas pada area navigasi ini.

**Cara saya memastikannya:**
- Membuka halaman di browser, lalu mengecek melalui **DevTools > Inspect** untuk memastikan elemen `<nav>` dan urutan tag semantik lainnya terpasang dengan benar.
- Menekan tombol **Tab** pada keyboard secara berurutan untuk memastikan tautan menu (*Layanan* dan *Buat janji*) dapat dijangkau dan difokuskan dengan baik.
- Menguji klik pada setiap tautan navigasi untuk memastikan halaman berpindah tepat ke bagian tujuan.

## Transparansi pengerjaan dan penggunaan AI

### Bagian yang saya kerjakan sendiri
- Menentukan tema Mochi Pet Clinic serta menyusun teks konten halaman (judul, deskripsi layanan, jam buka, dan label formulir) dalam bahasa Indonesia.
- Menyesuaikan warna latar, ukuran huruf, dan jarak antar-elemen (*padding* serta *margin*) di `css/style.css` agar tampilan kartu layanan dan formulir lebih nyaman dibaca.
- Menguji tampilan antarmuka (UI) secara langsung di browser pada ukuran layar sempit (HP) maupun layar lebar (laptop).
- Membuat repositori GitHub, mendokumentasikan catatan belajar di `BELAJAR.md`, dan mengunggah seluruh file proyek ke GitHub.

### Bagian yang dibantu AI
- Kerangka awal struktur HTML semantik pada `index.html` dan tata letak dasar di `css/style.css`.
- Kode interaktivitas menu HP, tampilan kolom penitipan, dan validasi formulir di `js/form.js`.
- Saran penjelasan elemen semantik dan perapian struktur dokumentasi README ini.

Saya mempelajari susunan tag semantik dan cara kerja kode tersebut melalui rangkuman di `BELAJAR.md`, lalu melakukan pengecekan ulang pada tampilan browser serta menyesuaikan gaya tampilannya sebelum diunggah ke GitHub.

## Riwayat proses

| Tahap | Yang dikerjakan | Status |
|---|---|---|
| 1 | Menyusun konten dan kerangka tag semantik HTML (`header`, `nav`, `main`, `section`, `aside`, `footer`) serta urutan `h1`–`h3` | Selesai |
| 2 | Menyesuaikan warna, ukuran huruf, dan jarak antar-elemen di `css/style.css` | Selesai |
| 3 | Menghubungkan JavaScript (`js/form.js`), mencatat pemahaman di `BELAJAR.md`, dan mengunggah proyek ke GitHub | Selesai |

## Teknologi

HTML5 (struktur semantik), CSS3 (tata letak dan responsif), JavaScript (interaksi dan validasi formulir).
