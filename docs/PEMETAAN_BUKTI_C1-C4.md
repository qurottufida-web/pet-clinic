# Pemetaan bukti C1 sampai C4

Bagian bertanda **[ISI SENDIRI]** harus kamu isi dengan pengalamanmu yang sebenarnya. Screenshot dan video harus kamu rekam sendiri dari aplikasi yang berjalan; gambar di `docs/pratinjau/` hanyalah pratinjau, bukan bukti.

## 1. Perubahan WEB-02 → WEB-03
| Area | WEB-02 | WEB-03 |
|---|---|---|
| Kirim formulir | `form.submit()` → `simpan.php` → redirect (halaman dimuat ulang) | `fetch` POST JSON → `api/janji_buat.php` → kartu hasil tampil di halaman yang sama |
| Validasi klien | Hanya saat tombol kirim | Saat pindah kolom, saat mengetik ulang, dan saat kirim (`js/validasi.js`) |
| Aturan jadwal | Tidak ada cek Minggu/Sabtu/jam lewat | Minggu tutup, Sabtu sampai 13:00, jam yang lewat ditolak (klien **dan** server) |
| Nomor WhatsApp | `0812-3456-7890` ditolak | Dinormalisasi (`+62…`, spasi, tanda hubung) |
| Usia hewan | `1.5` lolos di browser, ditolak server | Ditolak di keduanya |
| Admin | Bilah atas, tabel dirender PHP, filter/ubah status memuat ulang halaman | Sidebar, dashboard, daftar janji lewat `fetch`, filter instan, ubah status dan hapus tanpa reload |
| CRUD admin | Hanya baca, ubah status, hapus | **Janji:** tambah, edit, hapus. **Layanan dan harga:** tambah, edit, hapus (layanan dan item harga) |
| WhatsApp | Tidak ada | Tombol mengambang di pojok kanan bawah website, langsung membuka chat ke admin dengan pesan pembuka |
| Loading/kosong/error | Tidak ada | Skeleton, empty state, error state + "Coba lagi", toast, timeout |
| Login | Kartu di tengah | Dua kolom + "Tampilkan password" |
| Tampilan | Pastel lilac/rose/aqua/peach | Palet asli dipertahankan; panel admin dibatasi ke ungu, lilac, rose |
| Database | `database.sql` | **Struktur tidak berubah** (ditambah `database_dummy.sql`) |

Fitur lama yang dipertahankan: `simpan.php`, `sukses.php`, `admin/ubah_status.php`, `admin/hapus.php` (jalur cadangan tanpa JavaScript), integrasi Google Sheets, login admin, CSRF, prepared statements.

## 2. Palet warna
Warna **tidak diubah** dari kode WEB-02 (`:root` di `css/style.css`: `--tinta`, `--ametis`, `--rose`, `--lilac`, dan seterusnya). Tidak ada warna emas, burgundy, atau ivory.

| Peran | Warna | Dipakai untuk |
|---|---|---|
| Utama | Ungu `--ametis` `#6b4bc4` (dan `--tinta` `#3a2a54` untuk teks/sidebar) | Tombol, menu aktif, tautan, lencana "selesai" |
| Lembut | Lilac `--lilac` `#e6defa` | Ikon bulat, chip, lencana "dikonfirmasi", tombol sekunder |
| Aksen | Rose `--rose` `#f8d9e4` | Lencana "baru", ikon bulat kedua, penanda menu aktif |
| Fungsional | Merah `--error` | Hanya pesan galat dan tombol hapus |
| Pengecualian | Hijau `#25d366` | Hanya tombol WhatsApp mengambang di website (warna khas WhatsApp agar langsung dikenali) |

Garis fokus keyboard (`--sorot`) diubah dari kuning menjadi ungu supaya tidak ada warna emas. Halaman publik tetap memakai pastel asli (termasuk warna ikon layanan dari database).

## 3. Alur komunikasi (C3)
**Kirim janji:** klik "Kirim" → `periksaForm()` → `MochiAPI.minta()` (`js/api.js`) → `POST api/janji_buat.php` (header `X-CSRF-Token`, body JSON) → `csrf_api()` → `simpan_janji()` (`includes/fungsi.php`: validasi ulang, cek duplikat/kuota, `INSERT`, kirim ke Sheets) → `201 { ok:true, data:{kode, ringkasan} }` → `tampilSukses()`.

**Daftar janji:** halaman termuat → `muat()` (`js/admin.js`) → `GET api/janji_daftar.php?status=&q=` → `wajib_admin_api()` → `daftar_janji()` → JSON → tabel / kosong / error.

**Ubah status:** klik "Simpan" → `POST api/janji_status.php {id,status}` → `UPDATE` + sinkron Sheets → JSON berisi status dan statistik baru → lencana dan angka diperbarui.

**Dashboard:** `muat()` (`js/dashboard.js`) → `GET api/dashboard.php` → `data_dashboard()` → kartu, agenda, perlu tindakan, layanan terlaris. Tombol "Konfirmasi" memakai `api/janji_status.php`.

Format balasan semua endpoint:
```json
{ "ok": true,  "data": { ... } }
{ "ok": false, "error": { "pesan": "…", "fields": { "telepon": "…" } } }
```
Kode HTTP: 200/201 sukses, 400 JSON rusak, 401 belum login, 403 CSRF salah, 404 tidak ditemukan, 405 metode salah, 409 duplikat/jam penuh, 422 validasi gagal, 500 error server (detail hanya di log, tidak dikirim ke pengguna).

## 4. Peta bukti di source code
| Kompetensi | Berkas | Yang ditunjuk |
|---|---|---|
| **C1** | `js/form.js` | `aturPenitipan()` (kolom dikembalikan muncul/hilang), `aturJam()` (opsi jam mengikuti tanggal), pendengar `change` pada radio layanan dan tanggal, `aturMenu()` |
| **C1** | `js/admin.js` | Pendengar klik `.chip`, `input` pencarian (debounce), `ubahStatus()` memperbarui lencana setelah server sukses |
| **C1** | `js/shell.js`, `js/login.js` | Laci sidebar (`aria-expanded`), jam berjalan, "Tampilkan password" |
| **C2** | `js/validasi.js` | Objek `aturan` (satu fungsi per kolom), `jamUntukTanggal()`, `normalisasiTelepon()` |
| **C2** | `js/form.js` | `periksaSatu()`, `periksaForm()`, pendengar `blur`/`input` |
| **C2 (server)** | `includes/fungsi.php` | `validasi_janji()`, `jam_untuk_tanggal()`, `normalisasi_telepon()` |
| **C3** | `js/api.js` | `minta()` membungkus `fetch` (timeout, pembatalan, pengelompokan error) |
| **C3** | `js/form.js`, `js/admin.js`, `js/dashboard.js` | `kirimJanji()`, `muat()`, `ubahStatus()`, `lakukanHapus()`, `konfirmasi()` |
| **C3 (server)** | `api/*.php`, `includes/api.php` | `json_ok()`, `json_gagal()`, `csrf_api()`, `wajib_admin_api()`, `api_jalankan()` |
| **C4** | `js/form.js` | `aturMemuat()`, `tampilBanner()`, `tanganiGagal()`, `tampilSukses()` |
| **C4** | `js/admin.js`, `js/dashboard.js`, `js/layanan.js` | `tampilLoading()` (skeleton), `tampilKosong()`, `tampilGalat()`, `toast()` |
| **CRUD** | `js/layanan.js`, `js/janji-form.js`, `js/form-dialog.js` | `tambahLayanan/ubahLayanan/aksiHapus`, `MochiJanjiForm.tambah/ubah`, dialog formulir dengan validasi dan state loading/error |
| **CRUD (server)** | `api/layanan_*.php`, `api/harga_*.php`, `api/janji_ubah.php`, `includes/fungsi.php` | `simpan_layanan()`, `hapus_layanan()`, `simpan_harga()`, `hapus_harga()`, `ubah_janji()`, `validasi_layanan()`, `validasi_harga()` |

Komentar `Interaksi:`, `Validasi:`, `Data:`, `Keadaan:` di source menandai lokasi keputusan teknis yang diminta standar bukti.

## 5. Keputusan teknis (satu per kompetensi)
**Interaksi:** Keadaan kolom "tanggal dikembalikan" tidak disimpan di variabel terpisah, melainkan di DOM sendiri (radio yang `checked`). `aturPenitipan()` hanya membaca radio itu lalu mengatur atribut `hidden`, sehingga tampilan tidak mungkin berbeda dari pilihan pengguna. Cara memastikannya: pilih layanan lalu amati Elements panel; kolom muncul tanpa reload. Lokasi: `js/form.js`, `aturPenitipan()`.

**Validasi:** Aturan ditulis sekali di `js/validasi.js` dan dipakai untuk tiga pemicu (blur, mengetik ulang, submit) agar pesan konsisten. Validasi browser hanya untuk kenyamanan karena bisa dilewati lewat DevTools atau curl, sehingga aturan yang sama diulang di PHP (`validasi_janji()`) sebagai lapisan keamanan. Lokasi: `js/validasi.js` dan `includes/fungsi.php`.

**Data:** Filter admin selalu meminta data baru ke server, bukan menyaring baris di browser, karena database adalah sumber kebenaran dan datanya bisa berubah. Konsekuensinya permintaan lama harus dibatalkan (`AbortController`) dan pencarian diberi jeda 350 ms (debounce) supaya balasan terlambat tidak menimpa hasil terbaru. Lokasi: `js/admin.js`, `muat()`.

**Keadaan:** Loading, kosong, dan error muncul dari hasil `fetch` itu sendiri, bukan elemen dekoratif. `js/api.js` mengelompokkan kegagalan (offline, timeout, JSON tidak valid, 5xx, sesi habis); tiap jenis punya pesan dan tombol "Coba lagi". Cara memicu: mode Offline atau Slow 3G di DevTools. Lokasi: `js/api.js`, `tampilLoading/tampilKosong/tampilGalat` di `js/admin.js`.

## 6. Draf untuk laporan (edit sesuai kenyataanmu)
**Riwayat proses.** Saran: satu commit per tahap, misalnya `feat: endpoint JSON simpan janji`, `feat: validasi live`, `feat: dashboard via fetch`, `feat: state loading/kosong/error`, `style: sidebar dan tema`. [ISI SENDIRI: tanggal, kendala yang benar-benar kamu temui, dan cara mengatasinya.]

**Yang saya bangun/amati.** Saya mengembangkan aplikasi WEB-02 menjadi WEB-03 dengan menambah lapisan JSON API di PHP serta JavaScript Fetch di halaman publik dan admin. [ISI SENDIRI]

**Kontribusi saya.** [ISI SENDIRI: bagian yang kamu tulis, ubah, uji, atau putuskan sendiri. Jangan mengklaim bagian yang tidak kamu pahami.]

**Penggunaan AI (tulis jujur).** Saya memakai asisten AI (Claude) untuk membaca dan mengaudit kode WEB-02, merancang endpoint dan struktur JavaScript, serta menghasilkan draf kode, data contoh, dan skrip pengujian. [ISI SENDIRI: bagian yang kamu baca ulang, ubah, jalankan, atau pelajari; hal yang AI salah dan kamu koreksi; bagian yang kamu tulis tanpa AI.] Saya menjalankan dan memeriksa hasilnya sendiri di browser dan tab Network. [Tulis kalimat ini hanya jika benar.]

**Kesimpulan.** Aplikasi memberi respons pada tindakan pengguna tanpa reload (C1), memvalidasi masukan di browser dengan server sebagai lapisan keamanan (C2), berkomunikasi dengan backend lewat Fetch API dan JSON (C3), serta menampilkan keadaan memuat, kosong, dan gagal yang terhubung ke request nyata (C4). Pemeriksaan akhir kompetensi dilakukan pembimbing berdasarkan bukti yang kamu ajukan.

## 7. Keamanan dan batasan
- **Ganti password admin** sebelum dipublikasikan (lihat `docs/INSTALASI_XAMPP.md`, bagian 5).
- Jangan commit `config.php` bila berisi token asli; token di `config.php` dan `apps-script/Code.gs` harus sama dan bukan nilai contoh.
- Di HTTPS aktifkan flag `secure` pada cookie sesi.
- Disengaja tetap seperti WEB-02: menghapus janji tidak menghapus baris di Google Sheets.
- Daftar janji dibatasi 200 terbaru (belum ada pagination). Menu admin hanya memuat halaman yang didukung data: Dashboard, Janji temu, Layanan dan harga.
- Layanan yang sudah dipakai janji temu **tidak bisa dihapus** (server membalas 409 dengan penjelasan), supaya data janji tidak rusak. Menghapus layanan ikut menghapus semua harganya.
- Mengedit janji tidak disinkronkan ke Google Sheets (hanya penambahan janji dan perubahan status yang disinkronkan).
- Pencatatan ke Google Sheets berjalan sinkron (maks. 15 detik); tombol "Mengirim…" menutupi hal ini.
- Halaman admin memerlukan JavaScript.
- Kartu "Omset" dan halaman Jadwal/Pengingat/Pengaturan yang ada di screenshot referensi **tidak dibuat**, karena skema database tidak punya harga per janji dan kodenya tidak ada di ZIP yang diberikan.
