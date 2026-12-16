# Panduan video dan screenshot bukti

Standar bukti BuktiKarya meminta **satu video 2 sampai 3 menit** yang memuat C1 sampai C4, termasuk ketiga keadaan (memuat, kosong, galat), bukan hanya kondisi berhasil. Awali tiap "keputusan teknis" dengan kata kunci `Interaksi:`, `Validasi:`, `Data:`, `Keadaan:` dan tunjuk lokasi source-nya.

## Persiapan
1. Impor `database.sql` dan `database_dummy.sql`; login admin; buka DevTools (F12) → tab **Network**.
2. Siapkan dua jendela: website (`/mochi-pet/`) dan admin (`/mochi-pet/admin/`).
3. Buka VS Code dengan `js/form.js`, `js/validasi.js`, `js/api.js`, `js/admin.js` agar mudah ditunjuk.

## Cara memicu setiap keadaan
| Keadaan | Cara |
|---|---|
| **Loading** | DevTools → Network → Throttling **Slow 3G**, lalu kirim formulir atau muat ulang halaman Janji temu / Dashboard (skeleton tampil) |
| **Kosong** | Halaman Janji temu: ketik kata acak (`zzzzz`) di kolom cari |
| **Gagal** | DevTools → Network → centang **Offline**, lalu kirim formulir / klik Segarkan. Atau Stop **MySQL** di XAMPP lalu kirim formulir (pesan "kesalahan di server") |
| **Coba lagi** | Hilangkan centang Offline, klik tombol **Coba lagi** |

## Naskah video (±2:40)
| Waktu | Layar | Ucapan |
|---|---|---|
| 0:00–0:15 | Beranda | "Ini Mochi Pet Clinic, pengembangan dari WEB-02. Saya menambahkan interaksi sisi klien, validasi, komunikasi Fetch API, serta penanganan loading, kosong, dan error." |
| 0:15–0:40 | Pilih Penitipan; pilih tanggal Minggu lalu Sabtu | "Saat saya memilih Penitipan, kolom baru muncul tanpa reload. Saat memilih Minggu, jam dinonaktifkan karena klinik tutup." Tunjuk `aturPenitipan()` dan `aturJam()`. (**Interaksi:**) |
| 0:40–1:10 | Kirim kosong, isi WA salah lalu benar, buka Network | "Isian salah ditahan di browser dan tidak ada request di Network. Setelah valid baru dikirim. Server tetap memvalidasi ulang karena JavaScript bisa dilewati." Tunjuk `js/validasi.js`. (**Validasi:**) |
| 1:10–1:40 | Kirim valid; Network → `janji_buat.php`; phpMyAdmin | "Formulir dikirim lewat Fetch API sebagai JSON. Balasan 201 tampil tanpa pindah halaman, dan datanya ada di tabel janji." Tunjuk `kirimJanji()`. (**Data:**) |
| 1:40–2:10 | Admin: Dashboard, klik Konfirmasi; Janji temu: skeleton (Slow 3G), filter, cari "zzzzz" | "Dashboard dan daftar diambil dari server. Saat menunggu tampil skeleton. Konfirmasi memperbarui angka tanpa reload. Pencarian tanpa hasil memunculkan empty state." |
| 2:10–2:35 | Offline → error state → Online → Coba lagi | "Saat offline muncul pesan jelas dengan tombol Coba lagi; setelah koneksi kembali, data dimuat." Tunjuk `tampilGalat()`. (**Keadaan:**) |
| 2:35–2:50 | Admin → Layanan dan harga: tambah layanan, tambah harga, edit, hapus. Lalu website: klik tombol WhatsApp | "Admin bisa menambah, mengedit, dan menghapus layanan dan harga lewat Fetch API. Di website, tombol WhatsApp membuka chat ke admin." |

## Daftar screenshot
- **C1:** formulir sebelum dan sesudah memilih Penitipan; dropdown jam pada hari Minggu dan Sabtu; sidebar admin terbuka di HP.
- **C2:** error di beberapa kolom; semua kolom valid.
- **C3:** Network tab (Headers, Payload, Response) untuk `janji_buat.php`, `janji_daftar.php`, `janji_status.php`, `dashboard.php`; phpMyAdmin menunjukkan baris baru.
- **C4:** skeleton, empty state, error state + "Coba lagi".
- **CRUD:** dialog Tambah layanan (dengan error validasi), kartu layanan setelah ditambah, dialog konfirmasi hapus, pesan layanan yang tidak bisa dihapus karena dipakai janji, dialog Edit janji.
- **WhatsApp:** tombol hijau di pojok kanan bawah website (desktop dan HP).
- **Responsif:** website, login, dashboard, dan Janji temu di lebar sekitar 390, 820, dan 1440 px (DevTools → ikon perangkat).
