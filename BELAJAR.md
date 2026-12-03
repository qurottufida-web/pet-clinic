# Mochi Pet Clinic (versi PHP + MySQL)

Upgrade dari versi HTML: sekarang data janji temu disimpan di database,
ada panel admin (login), dan salinan data bisa dikirim ke Google Spreadsheet.

## Struktur folder
mochi-pet-php/
  index.php            halaman publik: layanan dan harga dari database + formulir
  simpan.php           menerima formulir: validasi, cek duplikat, simpan, kirim ke Sheets
  sukses.php           ringkasan setelah mendaftar
  config.php           pengaturan database dan Apps Script
  database.sql         struktur tabel + data awal (import sekali)
  includes/
    db.php             koneksi MySQL (PDO)
    fungsi.php         fungsi bantu: e(), CSRF, validasi server, format tanggal/rupiah
    sheets.php         kirim data ke Google Apps Script (cURL)
    ikon.php           kumpulan ikon SVG
  admin/
    login.php, logout.php
    index.php          dashboard: statistik, cari, filter, daftar janji
    ubah_status.php    ubah status janji (baru, dikonfirmasi, selesai, batal)
    hapus.php          hapus janji
    _atas.php, _header.php   bagian halaman yang dipakai bersama
  css/style.css        tampilan publik + animasi
  css/admin.css        tampilan admin
  js/form.js           validasi di browser + menu HP + kolom penitipan
  js/animasi.js        animasi muncul saat di-scroll
  apps-script/Code.gs  kode untuk Google Apps Script (opsional)

## 1. Menjalankan di komputer sendiri (XAMPP)
Nama database: mochi_pet (dibuat otomatis oleh database.sql).
Bila baru clone dari GitHub: salin config.example.php menjadi config.php, lalu isi.
1. Pasang XAMPP, nyalakan Apache dan MySQL.
2. Salin folder mochi-pet-php ke C:\xampp\htdocs\
3. Buka http://localhost/phpmyadmin > Import > pilih database.sql > Go.
4. Cek config.php (bawaan XAMPP: user root, password kosong).
5. Buka http://localhost/mochi-pet-php/
6. Admin: http://localhost/mochi-pet-php/admin/login.php
   Username admin, password admin123. SEGERA GANTI (langkah 4 di bawah).

## 2. Tabel database
admin(id, username, password_hash, nama)
layanan(id, nama, deskripsi, ikon, warna, perlu_ambil)
harga_layanan(id, layanan_id -> layanan, nama_item, harga)
janji(id, kode, nama_pemilik, telepon, nama_hewan, jenis_hewan, usia_hewan,
      layanan_id -> layanan, tanggal, jam, tanggal_ambil, catatan,
      status, dikirim_sheets, dibuat_pada)
Hubungan: satu layanan punya banyak harga dan banyak janji (relasi 1-banyak).

## 3. Alur data
Pemilik hewan isi form (index.php) -> JavaScript periksa dulu (form.js)
-> kirim ke simpan.php -> PHP periksa lagi (fungsi.php) -> cek duplikat dan
kuota jam -> INSERT ke tabel janji -> kirim salinan ke Sheets -> sukses.php.
Admin: login -> dashboard membaca tabel janji -> ubah status / hapus.

## 4. Mengganti password admin
Jalankan di terminal (atau pakai situs generator bcrypt):
  php -r "echo password_hash('PasswordBaruKamu', PASSWORD_DEFAULT);"
Lalu di phpMyAdmin, tabel admin, ganti isi kolom password_hash dengan hasilnya.

## 5. Pertanyaan: perlu login atau tidak?
- Pemilik hewan: tidak perlu login. Tujuannya membuat janji secepat mungkin dari HP.
- Admin: wajib login, karena halamannya berisi nama dan nomor WhatsApp pelanggan.
  Ini sesuai catatan misi: data pendaftar disimpan di tempat yang hanya bisa
  dibuka pengelola, dan bisa dihapus setelah tidak diperlukan (tombol hapus).
- Role: cukup satu, yaitu admin. Role kasir baru berguna bila ada transaksi
  pembayaran, yang belum ada di proyek ini.

## 6. Keamanan yang sudah dipakai (bisa dijelaskan ke pembimbing)
- Prepared statement PDO: mencegah SQL injection.
- e() / htmlspecialchars: mencegah XSS saat menampilkan data.
- Token CSRF di semua form dan aksi admin (mirip error 419 di Laravel).
- password_hash dan password_verify: password tidak disimpan asli.
- session_regenerate_id setelah login, cookie sesi httponly.
- Validasi dua lapis: browser (nyaman) dan server (wajib, tidak bisa dilewati).
- Ringkasan sukses hanya tampil untuk pendaftar yang baru mengirim (kode ada di sesi).
- Daftar dua kali dicegah: nomor + tanggal + layanan yang sama ditolak.
- Kuota: maksimal MAKS_PER_JAM janji pada tanggal dan jam yang sama.

## 7. Hosting gratis untuk PHP
Bisa. Pilihan yang masih aktif di 2026: InfinityFree (PHP + MySQL, subdomain
gratis), ByetHost, x10Hosting. Hindari AwardSpace gratis (cURL dimatikan dan PHP lama).
Langkah di InfinityFree:
1. Daftar, buat akun hosting dan subdomain.
2. Buat database MySQL di panel. Catat nama database, user, password, dan HOST
   (bukan localhost; biasanya sqlXXX.infinityfree.com).
3. Buka phpMyAdmin dari panel, import database.sql (hapus baris CREATE DATABASE
   dan USE bila nama database dari hosting berbeda).
4. Upload isi folder ke htdocs lewat File Manager atau FTP.
5. Ubah config.php sesuai data database hosting.
Catatan: hosting gratis bisa memblokir koneksi keluar (cURL). Bila dikirim ke
Sheets selalu "Belum" di dashboard, itu penyebab yang paling mungkin. Pendaftaran
tetap tersimpan di database.

## 8. Menyambung ke Google Spreadsheet (opsional, bisa nanti)
Sambungan ini sudah disiapkan. Selama SHEETS_URL di config.php kosong, aplikasi
berjalan normal dan kolom Sheets di dashboard bertuliskan "Belum".
1. Buat Google Spreadsheet baru.
2. Ekstensi > Apps Script. Hapus isi bawaan, tempel isi apps-script/Code.gs.
3. Ubah TOKEN di Code.gs (samakan dengan SHEETS_TOKEN di config.php).
4. Deploy > Deployment baru > jenis Web app. Execute as: Me.
   Who has access: Anyone. Setujui izin yang diminta, lalu salin URL (/exec).
5. Tempel URL ke SHEETS_URL di config.php.
6. Tes: buka URL /exec di browser, harus tampil "Apps Script Mochi Pet Clinic aktif".
7. Kirim satu janji dari web: baris baru muncul di sheet "Janji".
Setiap mengubah Code.gs, buat Deployment baru agar perubahan berlaku.
Kendala umum di Windows/XAMPP: error SSL cURL 60. Solusi: unduh cacert.pem dan isi
curl.cainfo di php.ini, lalu restart Apache.

## 9. Latihan belajar
- Tambah jenis hewan baru: ubah JENIS_HEWAN di includes/fungsi.php.
- Ubah kuota per jam: MAKS_PER_JAM di config.php.
- Tambah layanan baru: INSERT ke tabel layanan dan harga_layanan (tanpa ubah PHP).
- Ubah warna: variabel di :root pada css/style.css.
- Tambah kolom "email" di tabel janji lalu di form (latihan alur data lengkap).
