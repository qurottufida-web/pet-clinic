# Pengujian

## Hasil pengujian otomatis (dijalankan saat pengembangan: PHP 8.3, MariaDB 10.11, Chromium 158)
| Skrip | Hasil | Cakupan |
|---|---|---|
| `tests/uji_validasi.js` | 34 lolos / 0 gagal | Semua aturan validasi klien, termasuk Minggu/Sabtu/jam lewat |
| `tests/uji_api.sh` | 61 lolos / 0 gagal | Endpoint JSON dengan server dan database sungguhan: 405, 403, 400, 422, 409, 401, 404; data benar-benar tersimpan, berubah, terhapus di MySQL; dashboard; CRUD layanan, harga, dan edit janji |
| `tests/uji_e2e.js` | 124 lolos / 0 gagal | JavaScript asli di jsdom: C1 sampai C4, dashboard, sidebar, login, WhatsApp website, offline, respons bukan JSON, klik ganda, sesi habis, XSS |
| `tests/uji_browser_form.py` | Lolos | Chromium sungguhan: formulir kosong tidak mengirim request, Minggu menonaktifkan jam, offline memunculkan banner, "Coba lagi" berhasil, kartu hasil tampil tanpa pindah halaman |
| `tests/uji_browser_keadaan.py` | Lolos | Chromium sungguhan: skeleton, empty state, error offline + coba lagi, ubah status tanpa reload |
| `tests/uji_browser_crud.py` | Lolos | Chromium sungguhan: tambah/edit/hapus layanan dan harga (termasuk validasi dan penolakan hapus layanan terpakai), tambah/edit janji oleh admin, tombol WhatsApp di desktop dan HP |
| `tests/uji_responsif.py` | Lolos | Website, login, dashboard, Janji temu, Layanan di lebar 390, 820, dan 1440 px: tidak ada konten meluber ke samping |
| Manual | Lolos | Jalur cadangan `simpan.php`; MySQL dimatikan → API membalas JSON 500 tanpa membocorkan detail |

Kegagalan selama pengembangan dicatat jujur. Contohnya: halaman layanan versi pertama hanya membaca data (diganti CRUD penuh); sebuah komentar PHP yang memuat `?>` menutup mode PHP lebih awal sehingga fungsi maskot tidak terdefinisi (diperbaiki); uji visual menemukan kolom cari tanpa gaya, tombol WhatsApp ungu, dan label "Aksi" ganda di tabel (diperbaiki). Tiga kali skrip tes sendiri yang salah (bukan aplikasi) dan sudah diperbaiki.

## Belum diuji (lakukan sendiri)
- Apache + XAMPP di Windows (pengujian memakai server bawaan PHP).
- Integrasi Google Apps Script dengan URL dan token aslimu.
- HP dan tablet fisik; Safari dan Firefox (Chromium sudah).
- Tampilan dengan Google Fonts asli (lingkungan uji tidak punya internet, sehingga memakai font cadangan).
- Network tab, screenshot, dan video bukti.

## Test case manual (isi kolom "Hasil" setelah kamu menjalankannya)
| ID | Langkah | Hasil yang diharapkan | Hasil |
|---|---|---|---|
| C1-1 | Pilih layanan "Penitipan" | Kolom "Tanggal dikembalikan" muncul, label berubah, tanpa reload | [ISI] |
| C1-2 | Pilih tanggal hari Minggu | Semua jam nonaktif, info "Klinik tutup hari Minggu" | [ISI] |
| C1-3 | Pilih tanggal Sabtu | Jam 14:00 ke atas nonaktif | [ISI] |
| C1-4 | Admin → Janji temu: klik chip "Baru" | Tabel berubah tanpa reload | [ISI] |
| C1-5 | HP: ketuk ikon menu admin | Sidebar bergeser masuk; Esc/ketuk latar menutup | [ISI] |
| C1-6 | Login: centang "Tampilkan password" | Isi password terlihat | [ISI] |
| C2-1 | Kirim formulir kosong | Pesan error per kolom; Network tab **tidak** ada request | [ISI] |
| C2-2 | WA `12345`, usia `1.5` | Pesan jelas muncul saat pindah kolom | [ISI] |
| C2-3 | WA `0812-3456-7890` | Diterima | [ISI] |
| C2-4 | Isian valid, kirim | Request ke `api/janji_buat.php`, balasan 201 | [ISI] |
| C2-5 | Console: `fetch` manual dengan data salah | Server membalas 422 (validasi server tetap jalan) | [ISI] |
| C3-1 | Kirim janji valid | Kartu hasil + kode muncul, URL tetap, baris baru di tabel `janji` | [ISI] |
| C3-2 | Admin: buka Janji temu | Request `janji_daftar.php` 200, tabel terisi | [ISI] |
| C3-3 | Ubah status lalu Simpan | Request `janji_status.php`, lencana berubah, status di DB berubah | [ISI] |
| C3-4 | Dashboard: klik Konfirmasi | Baris hilang, angka "Perlu konfirmasi" turun, DB berubah | [ISI] |
| C4-1 | Slow 3G, kirim formulir | Tombol "Mengirim…" berputar; admin: skeleton | [ISI] |
| C4-2 | Janji temu: cari "zzzzz" | Empty state + tombol "Hapus filter" | [ISI] |
| C4-3 | Network → Offline, kirim / segarkan | Banner atau error state + "Coba lagi"; setelah Online, berhasil | [ISI] |
| C4-4 | Stop MySQL, kirim | Pesan "kesalahan di server", bukan layar kosong | [ISI] |
| CRUD-1 | Layanan dan harga → Tambah layanan (isi kosong lalu valid) | Error per kolom; setelah valid kartu baru muncul tanpa reload | [ISI] |
| CRUD-2 | Tambah harga, edit harga, hapus harga | Daftar harga berubah; Network menunjukkan `harga_simpan.php` / `harga_hapus.php` | [ISI] |
| CRUD-3 | Edit nama layanan | Nama berubah di admin dan di website | [ISI] |
| CRUD-4 | Hapus layanan yang sudah dipakai janji | Ditolak dengan pesan jelas (409) | [ISI] |
| CRUD-5 | Hapus layanan baru (belum dipakai) | Kartu hilang, data hilang dari database | [ISI] |
| CRUD-6 | Janji temu → Tambah janji, lalu Edit | Baris muncul dan berubah tanpa reload | [ISI] |
| WA-1 | Website: klik tombol WhatsApp di pojok kanan bawah | WhatsApp terbuka ke 08157760686 dengan pesan pembuka | [ISI] |
