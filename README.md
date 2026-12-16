# Mochi Pet Clinic (WEB-03)

Pengembangan aplikasi WEB-02 untuk kompetensi **WEB-03: Membangun Interaksi Sisi Klien (C1 sampai C4)**.
Teknologi: PHP native, MySQL, HTML, CSS, JavaScript vanilla, Google Apps Script (opsional). Berjalan di XAMPP.

## Mulai cepat
1. Salin folder ini ke `C:\xampp\htdocs\mochi-pet`, lalu Start **Apache** dan **MySQL** di XAMPP.
2. phpMyAdmin → **Import** `database.sql`, lalu `database_dummy.sql` (data contoh).
3. Buka `http://localhost/mochi-pet/` (website) dan `http://localhost/mochi-pet/admin/login.php` (admin).
4. Login: `admin` / `admin123` (**ganti sebelum dipublikasikan**).
5. Website punya tombol WhatsApp mengambang di pojok kanan bawah (ke 08157760686; ubah di `config.php`).

Panduan lengkap: [`docs/INSTALASI_XAMPP.md`](docs/INSTALASI_XAMPP.md)

## Dokumentasi
| Dokumen | Isi |
|---|---|
| [`docs/INSTALASI_XAMPP.md`](docs/INSTALASI_XAMPP.md) | Pemasangan, data contoh, ganti password, nomor WhatsApp, pemecahan masalah |
| [`docs/PEMETAAN_BUKTI_C1-C4.md`](docs/PEMETAAN_BUKTI_C1-C4.md) | Perubahan WEB-02 ke WEB-03, lokasi kode untuk tiap kompetensi, keputusan teknis, draf laporan |
| [`docs/PANDUAN_VIDEO_BUKTI.md`](docs/PANDUAN_VIDEO_BUKTI.md) | Cara memicu loading/kosong/error, naskah video 2 sampai 3 menit, daftar screenshot |
| [`docs/PENGUJIAN.md`](docs/PENGUJIAN.md) | Hasil pengujian otomatis, test case manual, yang belum diuji |

## Struktur
| Berkas | Fungsi |
|---|---|
| `index.php`, `sukses.php`, `simpan.php` | Website publik. `simpan.php` + `sukses.php` jadi jalur cadangan bila JavaScript mati |
| `admin/index.php` | Dashboard (sidebar, kartu ringkasan, agenda, perlu tindakan, layanan terlaris) |
| `admin/janji.php` | **CRUD** janji temu: tambah, cari, filter, ubah status, edit, hapus |
| `admin/layanan.php` | **CRUD** layanan dan harga: tambah, edit, hapus |
| `admin/login.php` | Login dua kolom |
| `api/*.php` | Endpoint JSON: `janji_buat`, `janji_daftar`, `janji_ubah`, `janji_status`, `janji_hapus`, `dashboard`, `layanan_daftar`, `layanan_simpan`, `layanan_hapus`, `harga_simpan`, `harga_hapus` |
| `includes/` | `fungsi.php` (aturan bersama), `api.php` (pembantu JSON), `ikon.php`, `maskot.php`, `db.php`, `sheets.php` |
| `js/` | `api.js` (Fetch), `validasi.js` (C2), `form.js`, `admin.js`, `dashboard.js`, `layanan.js`, `janji-form.js`, `form-dialog.js`, `shell.js`, `login.js`, `animasi.js` |
| `css/` | `style.css` (publik), `admin.css` (panel admin) |
| `database.sql`, `database_dummy.sql`, `hapus_dummy.sql` | Struktur (tidak berubah dari WEB-02), data contoh, penghapus data contoh |
| `tests/` | Skrip pengujian otomatis |

## Perubahan terbaru
- Database lama di-upgrade otomatis saat aplikasi dibuka. Database baru: cukup `database.sql` (lalu `database_dummy.sql` bila perlu).
- Menu **Akun karyawan** (khusus peran admin): tambah, ganti password, hapus.
- Usia hewan bisa diisi dalam bulan atau tahun.
- Dashboard admin punya grafik garis omset (dari biaya janji yang Selesai); halaman Janji temu punya **Unduh CSV**.
- Kolom Sheets hanya muncul setelah `SHEETS_URL` diisi di `config.php`.
