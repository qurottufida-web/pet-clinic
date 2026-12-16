<?php
require_once __DIR__ . '/../includes/fungsi.php';
wajib_admin();

// Angka ringkasan awal dibaca PHP supaya langsung tampil. Setelah itu js/admin.js memperbaruinya
// dari JSON (api/janji_daftar.php) setiap data diambil atau status diubah.
$r = statistik_janji();

$notif = ambil_flash('notif');   // dipakai jalur cadangan ubah_status.php / hapus.php
$judul = 'Janji temu';
$halaman = 'janji';
include __DIR__ . '/_atas.php';
include __DIR__ . '/_header.php';
?>
        <section class="sapa-baris">
          <p class="sapaan">Kelola janji temu: tambah, cari, saring, ubah status, edit, atau hapus.</p>
          <div class="sapa-aksi"><a class="tombol tombol-garis" href="ekspor.php">Unduh CSV</a><?php if (SHEETS_URL !== ''): ?><form method="post" action="sheets_kirim.php"><?= csrf_field() ?><button type="submit" class="tombol tombol-garis">Kirim ke Sheets</button></form><?php endif; ?><button type="button" class="tombol" id="tambah-janji"><svg class="ikon"><use href="#i-tambah"/></svg> Tambah janji</button></div>
        </section>

        <?php if ($notif): ?><p class="notif" role="status"><svg class="ikon"><use href="#i-centang"/></svg><?= e($notif) ?></p><?php endif; ?>

        <section class="statistik" aria-label="Ringkasan">
          <div class="stat"><span class="ikon-bulat lilac"><svg class="ikon"><use href="#i-grid"/></svg></span><div><strong data-stat="total"><?= (int)$r['total'] ?></strong><span>Total janji</span></div></div>
          <div class="stat"><span class="ikon-bulat rose"><svg class="ikon"><use href="#i-jam"/></svg></span><div><strong data-stat="baru"><?= (int)$r['baru'] ?></strong><span>Perlu konfirmasi</span></div></div>
          <div class="stat"><span class="ikon-bulat lilac"><svg class="ikon"><use href="#i-centang"/></svg></span><div><strong data-stat="konfirmasi"><?= (int)$r['konfirmasi'] ?></strong><span>Dikonfirmasi</span></div></div>
          <div class="stat"><span class="ikon-bulat rose"><svg class="ikon"><use href="#i-kalender"/></svg></span><div><strong data-stat="hari_ini"><?= (int)$r['hari_ini'] ?></strong><span>Jadwal hari ini</span></div></div>
        </section>

        <!-- Filter instan: klik chip atau mengetik langsung meminta data baru ke server tanpa memuat ulang halaman -->
        <form class="filter" id="form-filter" aria-label="Cari dan filter" onsubmit="return false">
          <div class="kolom"><svg class="ikon"><use href="#i-cari"/></svg>
            <input type="search" id="cari" name="q" placeholder="Cari nama, hewan, nomor, kode" aria-label="Cari janji" autocomplete="off" maxlength="60"></div>
          <div class="chip-filter" role="group" aria-label="Filter status">
            <button type="button" class="chip aktif" data-status="" aria-pressed="true">Semua</button>
            <?php foreach (STATUS_JANJI as $s): ?>
            <button type="button" class="chip" data-status="<?= e($s) ?>" aria-pressed="false"><?= e(ucfirst($s)) ?></button>
            <?php endforeach; ?>
          </div>
          <button type="button" class="chip chip-segarkan" id="segarkan" aria-label="Segarkan daftar"><svg class="ikon"><use href="#i-ulang"/></svg> Segarkan</button>
        </form>

        <!-- Area ini berganti isi antara loading, kosong, error, dan tabel (dikelola js/admin.js) -->
        <div class="tabel-bungkus" id="daftar-janji" aria-live="polite" aria-busy="true">
          <noscript><p class="kosong">Panel ini memerlukan JavaScript agar daftar janji dapat dimuat. Aktifkan JavaScript lalu muat ulang halaman.</p></noscript>
        </div>

        <!-- Dialog konfirmasi hapus (menggantikan confirm() bawaan browser) -->
        <dialog id="dialog-hapus" class="dialog" aria-labelledby="judul-hapus">
          <form method="dialog">
            <span class="ikon-bulat rose"><svg class="ikon"><use href="#i-hapus"/></svg></span>
            <h2 id="judul-hapus">Hapus janji ini?</h2>
            <p id="teks-hapus">Data tidak bisa dikembalikan.</p>
            <div class="dialog-aksi">
              <button type="submit" value="batal" class="tombol tombol-garis">Batal</button>
              <button type="submit" value="hapus" class="tombol tombol-bahaya-besar" id="ya-hapus">Ya, hapus</button>
            </div>
          </form>
        </dialog>
<?php
$dataForm = [
    'layanan' => array_map(fn($l) => ['id' => (int)$l['id'], 'nama' => $l['nama'], 'perlu_ambil' => (bool)$l['perlu_ambil']], array_values(semua_layanan())),
    'sheets' => SHEETS_URL !== '', 'jam' => JAM_PRAKTIK, 'jenis' => JENIS_HEWAN, 'status' => STATUS_JANJI,
];
?>
        <script type="application/json" id="data-janji-form"><?= json_encode($dataForm, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php include __DIR__ . '/_bawah.php'; ?>
  <script src="../js/validasi.js"></script>
  <script src="../js/form-dialog.js"></script>
  <script src="../js/janji-form.js"></script>
  <script src="../js/admin.js"></script>
</body>
</html>
