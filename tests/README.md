# Skrip pengujian (opsional, untuk bukti WEB-03)

Semua skrip dijalankan terhadap server PHP + MySQL sungguhan.
**Peringatan:** skrip ini menghapus isi tabel `janji` (`DELETE FROM janji`). Jalankan hanya pada database latihan,
lalu impor `database_dummy.sql` lagi bila perlu. Akun yang dipakai: `admin` / `admin123`.

| Berkas | Isi | Cara menjalankan |
|---|---|---|
| `uji_validasi.js` | 34 uji unit aturan validasi klien | `node uji_validasi.js` |
| `uji_api.sh` | 61 uji endpoint JSON (curl): 405, 403, 400, 422, 409, 401, 404, ubah status, hapus, dashboard, CRUD layanan/harga, edit janji | jalankan server (`php -S 127.0.0.1:8002` di folder proyek), lalu `bash uji_api.sh` |
| `uji_e2e.js` | 124 uji alur halaman (jsdom): C1, C2, C3, C4, dashboard, sidebar, login, WhatsApp website | `npm install` lalu `node uji_e2e.js` |
| `uji_browser_form.py` | Formulir publik di Chromium sungguhan: validasi, aturan Minggu, offline, sukses | `pip install playwright` + `playwright install chromium`, lalu `python uji_browser_form.py` |
| `uji_browser_keadaan.py` | Loading, kosong, error + coba lagi, ubah status di Chromium sungguhan | `python uji_browser_keadaan.py` |
| `uji_browser_crud.py` | CRUD layanan/harga, tambah/edit janji, tombol WhatsApp di Chromium sungguhan | `python uji_browser_crud.py` |
| `uji_responsif.py` | Screenshot semua halaman di 3 ukuran layar + pemeriksaan konten meluber | `python uji_responsif.py` (hasil di `hasil_uji/`) |

Variabel `BASE` mengubah alamat server (bawaan `http://127.0.0.1:8002`).
Skrip tidak menggantikan pengujian manual dan video buktimu sendiri.
