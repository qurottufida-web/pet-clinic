<?php
require_once __DIR__ . '/includes/fungsi.php';

// Data dari database
$layanan = semua_layanan();
$harga = [];
foreach (db()->query('SELECT layanan_id, nama_item, harga FROM harga_layanan ORDER BY id') as $h) {
    $harga[(int)$h['layanan_id']][] = $h;
}

// Error dan isian lama (dikirim simpan.php bila validasi server gagal)
$errors = ambil_flash('errors') ?: [];
$old = ambil_flash('old') ?: [];
function err(string $k): string { global $errors; return e($errors[$k] ?? ''); }
function old(string $k): string { global $old; return e($old[$k] ?? ''); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <!-- Meta viewport agar HP memakai lebar layarnya sendiri (responsif) -->
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mochi Pet Clinic | Buat Janji Temu</title>
  <script>document.documentElement.classList.add("js")</script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <?php include __DIR__ . '/includes/ikon.php'; ?>

  <!-- Header dan navigasi -->
  <header class="kepala">
    <a class="merek" href="#atas"><span class="logo"><svg class="ikon"><use href="#i-paw"/></svg></span>Mochi Pet Clinic</a>
    <button type="button" class="menu-tombol" id="menu-tombol" aria-expanded="false" aria-controls="menu-utama" aria-label="Buka menu"><svg class="ikon"><use href="#i-menu"/></svg></button>
    <nav id="menu-utama" aria-label="Navigasi utama">
      <ul>
        <li><a href="#layanan">Layanan</a></li>
        <li><a href="#janji">Buat janji</a></li>
        <li><a href="admin/login.php">Admin</a></li>
      </ul>
    </nav>
  </header>

  <main>
    <section class="hero" id="atas">
      <!-- Hiasan dekoratif (disembunyikan dari pembaca layar) -->
      <span class="hias hias-1" aria-hidden="true"><svg class="ikon"><use href="#i-paw"/></svg></span>
      <span class="hias hias-2" aria-hidden="true"><svg class="ikon"><use href="#i-heart"/></svg></span>
      <span class="hias hias-3" aria-hidden="true"><svg class="ikon"><use href="#i-paw"/></svg></span>
      <div class="hero-isi">
        <div class="hero-teks">
          <h1>Sahabat berbulu kamu, kami jaga dengan sepenuh hati</h1>
          <p>Buat janji temu dari HP dalam satu menit, tanpa antre dan tanpa chat panjang.</p>
          <a class="tombol" href="#janji"><svg class="ikon"><use href="#i-kalender"/></svg> Buat janji sekarang</a>
          <ul class="chip-hero">
            <li><svg class="ikon"><use href="#i-jam"/></svg> Janji online kapan saja</li>
            <li><svg class="ikon"><use href="#i-hp"/></svg> Konfirmasi lewat WhatsApp</li>
            <li><svg class="ikon"><use href="#i-vaksin"/></svg> Data aman</li>
          </ul>
        </div>
        <!-- Maskot kucing (SVG buatan sendiri) -->
        <svg class="maskot" viewBox="0 0 200 200" aria-hidden="true">
          <ellipse cx="100" cy="182" rx="60" ry="9" fill="#3a2a54" opacity="0.12"/>
          <path d="M42 90 L54 26 L94 58 Z" fill="#f8d9e4" stroke="#3a2a54" stroke-width="4" stroke-linejoin="round"/>
          <path d="M158 90 L146 26 L106 58 Z" fill="#f8d9e4" stroke="#3a2a54" stroke-width="4" stroke-linejoin="round"/>
          <circle cx="100" cy="116" r="64" fill="#ffffff" stroke="#3a2a54" stroke-width="4"/>
          <ellipse cx="62" cy="134" rx="11" ry="7" fill="#f8d9e4"/>
          <ellipse cx="138" cy="134" rx="11" ry="7" fill="#f8d9e4"/>
          <g class="mata"><circle cx="76" cy="112" r="7.5" fill="#3a2a54"/><circle cx="78.5" cy="109" r="2.6" fill="#fff"/></g>
          <g class="mata"><circle cx="124" cy="112" r="7.5" fill="#3a2a54"/><circle cx="126.5" cy="109" r="2.6" fill="#fff"/></g>
          <path d="M93 126 h14 l-7 8 z" fill="#e0789c" stroke="#3a2a54" stroke-width="2.5" stroke-linejoin="round"/>
          <path d="M100 134 q-5 9 -13 5 M100 134 q5 9 13 5" fill="none" stroke="#3a2a54" stroke-width="3" stroke-linecap="round"/>
          <path d="M38 124 l-20 -4 M38 134 l-20 5 M162 124 l20 -4 M162 134 l20 5" stroke="#3a2a54" stroke-width="3" stroke-linecap="round"/>
        </svg>
      </div>
    </section>

    <section class="bagian" id="layanan" aria-labelledby="judul-layanan">
      <h2 id="judul-layanan" class="reveal">Layanan kami</h2>
      <p class="catatan-tengah">Klik layanan untuk melihat jenis dan harga.</p>
      <!-- Daftar layanan dibaca dari tabel layanan dan harga_layanan -->
      <ul class="layanan">
        <?php foreach ($layanan as $l): ?>
        <li class="reveal">
          <details class="layanan-item">
            <summary><span class="ikon-bulat <?= e($l['warna']) ?>"><svg class="ikon"><use href="#<?= e($l['ikon']) ?>"/></svg></span><h3><?= e($l['nama']) ?></h3><svg class="ikon panah"><use href="#i-panah"/></svg></summary>
            <div class="detail">
              <p><?= e($l['deskripsi']) ?></p>
              <ul class="harga">
                <?php foreach ($harga[(int)$l['id']] ?? [] as $h): ?>
                <li><span><?= e($h['nama_item']) ?></span><strong><?= rupiah((int)$h['harga']) ?></strong></li>
                <?php endforeach; ?>
              </ul>
              <a class="pilih" href="#janji" data-layanan-id="<?= (int)$l['id'] ?>">Pilih layanan ini</a>
            </div>
          </details>
        </li>
        <?php endforeach; ?>
      </ul>
    </section>

    <div class="konten">
      <!-- ====== FORMULIR: dikirim lewat Fetch API (js/form.js). Tanpa JavaScript tetap bisa lewat simpan.php ====== -->
      <section class="kartu reveal" id="janji" aria-labelledby="judul-janji">
        <h2 id="judul-janji">Buat janji temu</h2>

        <!-- Keadaan gagal (jaringan/server): diisi dan ditampilkan js/form.js -->
        <div class="banner-galat" id="banner-form" role="alert" hidden>
          <svg class="ikon"><use href="#i-awas"/></svg>
          <p id="teks-banner"></p>
          <button type="button" class="tombol-kecil" id="coba-lagi">Coba lagi</button>
        </div>

        <form id="form-janji" action="simpan.php" method="post" novalidate>
          <?= csrf_field() ?>
          <p class="catatan">Kami hanya meminta data seperlunya: nama dan kontak.</p>
          <div class="grid-2">
            <div class="baris">
              <label for="nama">Nama pemilik</label>
              <div class="kolom"><svg class="ikon"><use href="#i-user"/></svg>
                <input type="text" id="nama" name="nama" value="<?= old('nama') ?>" autocomplete="name" placeholder="Contoh: Siti Aminah" aria-describedby="err-nama"></div>
              <p class="error" id="err-nama"><?= err('nama') ?></p>
            </div>

            <div class="baris">
              <label for="telepon">Nomor WhatsApp</label>
              <div class="kolom"><svg class="ikon"><use href="#i-hp"/></svg>
                <input type="tel" id="telepon" name="telepon" value="<?= old('telepon') ?>" inputmode="numeric" autocomplete="tel" placeholder="08123456789" aria-describedby="err-telepon"></div>
              <p class="error" id="err-telepon"><?= err('telepon') ?></p>
            </div>

            <div class="baris">
              <label for="hewan">Nama hewan</label>
              <div class="kolom"><svg class="ikon"><use href="#i-heart"/></svg>
                <input type="text" id="hewan" name="hewan" value="<?= old('hewan') ?>" placeholder="Contoh: Mochi" aria-describedby="err-hewan"></div>
              <p class="error" id="err-hewan"><?= err('hewan') ?></p>
            </div>

            <div class="baris">
              <label for="jenis">Jenis hewan</label>
              <div class="kolom"><svg class="ikon"><use href="#i-paw"/></svg>
                <select id="jenis" name="jenis" aria-describedby="err-jenis">
                  <option value="">Pilih jenis hewan</option>
                  <?php foreach (JENIS_HEWAN as $j): ?>
                  <option <?= old('jenis') === $j ? 'selected' : '' ?>><?= e($j) ?></option>
                  <?php endforeach; ?>
                </select></div>
              <p class="error" id="err-jenis"><?= err('jenis') ?></p>
            </div>

            <div class="baris">
              <label for="usia">Usia hewan</label>
              <div class="kolom"><svg class="ikon"><use href="#i-heart"/></svg>
                <input type="number" id="usia" name="usia" value="<?= old('usia') ?>" min="0" max="360" step="1" inputmode="numeric" placeholder="Contoh: 8" aria-describedby="err-usia">
                <select id="usia-satuan" name="usia_satuan" class="satuan-usia" aria-label="Satuan usia"><option value="bulan" <?= old('usia_satuan') === 'bulan' ? 'selected' : '' ?>>bulan</option><option value="tahun" <?= old('usia_satuan') !== 'bulan' ? 'selected' : '' ?>>tahun</option></select></div>
              <p class="error" id="err-usia"><?= err('usia') ?></p>
            </div>
          </div>

          <fieldset class="baris" id="layanan-pilih" aria-describedby="err-layanan-pilih">
            <legend>Layanan yang dipilih</legend>
            <div class="grid-opsi">
              <?php foreach ($layanan as $l): ?>
              <label class="opsi"><input type="radio" name="layanan" value="<?= (int)$l['id'] ?>" data-titip="<?= (int)$l['perlu_ambil'] ?>" <?= (int)old('layanan') === (int)$l['id'] ? 'checked' : '' ?>><span><svg class="ikon"><use href="#<?= e($l['ikon']) ?>"/></svg><?= e($l['nama']) ?></span></label>
              <?php endforeach; ?>
            </div>
            <p class="error" id="err-layanan-pilih"><?= err('layanan') ?></p>
          </fieldset>

          <div class="grid-2">
            <div class="baris">
              <label for="tanggal">Tanggal kunjungan</label>
              <div class="kolom"><svg class="ikon"><use href="#i-kalender"/></svg>
                <input type="date" id="tanggal" name="tanggal" value="<?= old('tanggal') ?>" aria-describedby="err-tanggal"></div>
              <p class="error" id="err-tanggal"><?= err('tanggal') ?></p>
            </div>

            <div class="baris">
              <label for="jam">Jam kunjungan</label>
              <div class="kolom"><svg class="ikon"><use href="#i-jam"/></svg>
                <select id="jam" name="jam" aria-describedby="err-jam">
                  <option value="">Pilih jam</option>
                  <?php foreach (JAM_PRAKTIK as $j): ?>
                  <option <?= old('jam') === $j ? 'selected' : '' ?>><?= e($j) ?></option>
                  <?php endforeach; ?>
                </select></div>
              <p class="petunjuk" id="info-jam" aria-live="polite"></p>
              <p class="error" id="err-jam"><?= err('jam') ?></p>
            </div>

            <!-- Hanya tampil bila layanan Penitipan dipilih (diatur js/form.js) -->
            <div class="baris" id="grup-ambil" hidden>
              <label for="ambil">Tanggal dikembalikan</label>
              <div class="kolom"><svg class="ikon"><use href="#i-kalender"/></svg>
                <input type="date" id="ambil" name="ambil" value="<?= old('ambil') ?>" aria-describedby="err-ambil"></div>
              <p class="error" id="err-ambil"><?= err('ambil') ?></p>
            </div>
          </div>

          <div class="baris">
            <label for="keluhan">Catatan atau keluhan (boleh dikosongkan)</label>
            <div class="kolom kolom-atas"><svg class="ikon"><use href="#i-pesan"/></svg>
              <textarea id="keluhan" name="keluhan" rows="3" maxlength="200" placeholder="Contoh: nafsu makan menurun sejak 2 hari" aria-describedby="err-keluhan"><?= old('keluhan') ?></textarea></div>
            <p class="hitung"><span id="jumlah">0</span>/200 karakter</p>
            <p class="error" id="err-keluhan"></p>
          </div>

          <div class="baris">
            <label class="centang"><input type="checkbox" id="setuju" name="setuju" value="1" aria-describedby="err-setuju" <?= old('setuju') ? 'checked' : '' ?>> Data yang saya isi sudah benar</label>
            <p class="error" id="err-setuju"><?= err('setuju') ?></p>
          </div>

          <button type="submit" class="tombol" id="tombol-kirim"><svg class="ikon ikon-kirim"><use href="#i-kirim"/></svg><span class="putar" aria-hidden="true"></span><span class="teks-tombol">Kirim janji temu</span></button>
        </form>

        <!-- Hasil: tampil menggantikan formulir setelah server membalas sukses (diisi js/form.js) -->
        <div class="hasil" id="hasil" hidden>
          <svg class="ikon ikon-besar"><use href="#i-centang"/></svg>
          <h2 tabindex="-1">Janji temu terkirim</h2>
          <p>Kami akan mengonfirmasi lewat WhatsApp. Simpan kode ini:</p>
          <p class="kode-janji" id="hasil-kode"></p>
          <dl class="ringkasan" id="hasil-ringkasan"></dl>
          <button type="button" class="tombol tombol-garis" id="janji-lagi">Buat janji lain</button>
        </div>
      </section>

      <aside class="kartu reveal" aria-labelledby="judul-info">
        <h2 id="judul-info">Jam buka</h2>
        <ul class="info-jam">
          <li><span>Senin sampai Jumat</span><strong><time>09:00</time> - <time>17:00</time></strong></li>
          <li><span>Sabtu</span><strong><time>09:00</time> - <time>14:00</time></strong></li>
          <li><span>Minggu</span><strong>Tutup</strong></li>
        </ul>
        <h3>Alur janji temu</h3>
        <ol class="langkah">
          <li>Isi formulir di samping.</li>
          <li>Tunggu konfirmasi WhatsApp.</li>
          <li>Datang sesuai jam yang dipilih.</li>
        </ol>
      </aside>
    </div>
  </main>

  <footer class="kaki">
    <address>Jl. Contoh No. 12, Surakarta | WhatsApp 0812-0000-0000</address>
    <p>&copy; 2026 Mochi Pet Clinic. Data contoh untuk latihan.</p>
  </footer>

  <script src="js/api.js"></script>
  <script src="js/validasi.js"></script>
  <script src="js/form.js"></script>
  <script src="js/animasi.js"></script>

  <!-- Tombol WhatsApp mengambang: pengunjung bisa chat admin lebih dulu (nomor diatur di config.php: ADMIN_WA) -->
  <div class="wa-mengambang">
    <a class="wa-tombol" href="<?= e(tautan_wa_admin('Halo Admin Mochi Pet Clinic, saya ingin bertanya tentang layanan dan janji temu.')) ?>" target="_blank" rel="noopener" aria-label="Chat admin lewat WhatsApp"><svg class="ikon"><use href="#i-whatsapp"/></svg></a>
    <span class="wa-label" aria-hidden="true">Chat admin</span>
  </div>
</body>
</html>
