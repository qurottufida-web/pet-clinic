<?php
require_once __DIR__ . '/_layout.php';
admin_mulai();

$adminId = (int)$_SESSION['admin_id'];

// ------------------------------------------------------------ POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_post('pengaturan.php');
    $aksi = $_POST['aksi'] ?? '';
    $jangkar = '';

    if ($aksi === 'tes') {
        $jangkar = '#spreadsheet';
        if (!sheets_aktif()) flash_set('Alamat Apps Script belum diisi di config.php.', 'error');
        elseif (kirimKeSheets(['aksi' => 'ping'])) flash_set('Terhubung ke Google Spreadsheet.');
        else flash_set('Gagal terhubung. Periksa SHEETS_URL dan token, lalu pastikan Web App di-deploy ulang.', 'error');
    } elseif ($aksi === 'ulang') {
        $jangkar = '#spreadsheet';
        if (!sheets_aktif()) {
            flash_set('Alamat Apps Script belum diisi di config.php.', 'error');
        } else {
            $st = db()->query(SQL_JANJI . ' WHERE j.dikirim_sheets = 0 ORDER BY j.id LIMIT 15');
            $berhasil = 0;
            $gagal = false;
            foreach ($st->fetchAll() as $j) {
                if (kirimKeSheets(muatan_sheets($j))) {
                    db()->prepare('UPDATE janji SET dikirim_sheets = 1 WHERE id = ?')->execute([(int)$j['id']]);
                    $berhasil++;
                } else {
                    $gagal = true;
                    break;                         // berhenti di kegagalan pertama agar tidak menunggu lama
                }
            }
            if ($gagal) flash_set($berhasil . ' data terkirim, lalu terhenti karena Spreadsheet tidak merespons.', 'error');
            else flash_set($berhasil > 0 ? $berhasil . ' data terkirim ke Spreadsheet.' : 'Semua data sudah tersalin.');
        }
    } elseif ($aksi === 'nama') {
        $jangkar = '#akun';
        $nama = mb_substr(trim($_POST['nama'] ?? ''), 0, 50);
        if (mb_strlen($nama) < 2) {
            flash_set('Nama minimal 2 huruf.', 'error');
        } else {
            db()->prepare('UPDATE admin SET nama = ? WHERE id = ?')->execute([$nama, $adminId]);
            $_SESSION['admin_nama'] = $nama;
            flash_set('Nama tampilan diperbarui.');
        }
    } elseif ($aksi === 'sandi') {
        $jangkar = '#sandi';
        $st = db()->prepare('SELECT password_hash FROM admin WHERE id = ?');
        $st->execute([$adminId]);
        $hash = (string)$st->fetchColumn();
        $lama = (string)($_POST['lama'] ?? '');
        $baru = (string)($_POST['baru'] ?? '');
        $ulang = (string)($_POST['ulang'] ?? '');
        if (!password_verify($lama, $hash)) flash_set('Password saat ini salah.', 'error');
        elseif (mb_strlen($baru) < 8) flash_set('Password baru minimal 8 karakter.', 'error');
        elseif ($baru === 'admin123') flash_set('Pilih password selain yang bawaan.', 'error');
        elseif ($baru !== $ulang) flash_set('Pengulangan password tidak sama.', 'error');
        else {
            db()->prepare('UPDATE admin SET password_hash = ? WHERE id = ?')->execute([password_hash($baru, PASSWORD_DEFAULT), $adminId]);
            session_regenerate_id(true);
            flash_set('Password diganti.');
        }
    }
    ke('pengaturan.php' . $jangkar);
}

$st = db()->query('SELECT COUNT(*) AS semua, COALESCE(SUM(dikirim_sheets = 1), 0) AS tersalin FROM janji');
$hit = $st->fetch();
$semua = (int)$hit['semua'];
$tersalin = (int)$hit['tersalin'];
$belum = $semua - $tersalin;
$st = db()->prepare('SELECT username, nama FROM admin WHERE id = ?');
$st->execute([$adminId]);
$akun = $st->fetch();

admin_awal('Pengaturan', 'pengaturan');
?>
    <div class="grid-2k setara">
      <div class="tumpuk">
        <section class="panel" id="spreadsheet" aria-labelledby="j-sheet">
          <div class="panel-kepala">
            <h2 id="j-sheet">Salinan ke Google Spreadsheet</h2>
            <?= sheets_aktif() ? '<span class="chip chip-ok">Terhubung</span>' : '<span class="chip">Belum diatur</span>' ?>
          </div>
          <div class="panel-isi">
            <p>Setiap janji baru, perubahan status, dan pembayaran disalin ke satu Google Spreadsheet. Fungsinya sebagai cadangan dan bahan rekap di luar panel ini, misalnya untuk dibagikan ke pemilik klinik. <strong>Data utama tetap di database</strong>, jadi panel tetap berjalan walau Spreadsheet belum dipasang.</p>
            <dl class="info-daftar" style="margin-top:14px">
              <dt>Tersalin</dt><dd><?= $tersalin ?> dari <?= $semua ?> janji</dd>
              <dt>Belum tersalin</dt><dd><?= $belum ?><?= !sheets_aktif() && $belum > 0 ? ' (karena belum diatur)' : '' ?></dd>
            </dl>
            <?php if (!sheets_aktif()): ?>
              <p class="fld-bantu" style="margin-top:12px">Untuk mengaktifkan: ikuti langkah di README bagian Apps Script, lalu isi SHEETS_URL dan SHEETS_TOKEN di config.php.</p>
            <?php else: ?>
            <div class="form-aksi">
              <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="tes"><button type="submit" class="btn btn-garis"><?= ikon('i-awan') ?><span>Tes koneksi</span></button></form>
              <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="ulang"><button type="submit" class="btn"<?= $belum === 0 ? ' disabled' : '' ?>><?= ikon('i-segar') ?><span>Kirim ulang yang belum (maks. 15)</span></button></form>
            </div>
            <?php endif; ?>
          </div>
        </section>

        <section class="panel" id="akun" aria-labelledby="j-akun">
          <div class="panel-kepala"><h2 id="j-akun">Akun</h2></div>
          <div class="panel-isi">
            <form method="post">
              <?= csrf_field() ?><input type="hidden" name="aksi" value="nama">
              <div class="grid-form">
                <div class="fld"><label for="username-tampil">Username</label><input type="text" id="username-tampil" value="<?= e($akun['username']) ?>" disabled></div>
                <div class="fld"><label for="nama">Nama tampilan</label><input type="text" id="nama" name="nama" value="<?= e($akun['nama']) ?>" maxlength="50" required></div>
              </div>
              <div class="form-aksi"><button type="submit" class="btn btn-garis">Simpan nama</button></div>
            </form>
          </div>
        </section>
      </div>

      <div class="tumpuk">
        <section class="panel" id="sandi" aria-labelledby="j-sandi">
          <div class="panel-kepala"><h2 id="j-sandi">Ganti password</h2></div>
          <div class="panel-isi">
            <form method="post">
              <?= csrf_field() ?><input type="hidden" name="aksi" value="sandi">
              <div class="tumpuk" style="gap:14px">
                <div class="fld"><label for="lama">Password saat ini</label><input type="password" id="lama" name="lama" autocomplete="current-password" required></div>
                <div class="fld"><label for="baru">Password baru</label><input type="password" id="baru" name="baru" autocomplete="new-password" minlength="8" required><span class="fld-bantu">Minimal 8 karakter.</span></div>
                <div class="fld"><label for="ulang">Ulangi password baru</label><input type="password" id="ulang" name="ulang" autocomplete="new-password" minlength="8" required></div>
              </div>
              <div class="form-aksi"><button type="submit" class="btn"><?= ikon('i-kunci') ?><span>Ganti password</span></button></div>
            </form>
          </div>
        </section>

        <section class="panel" aria-labelledby="j-cara">
          <div class="panel-kepala"><h2 id="j-cara">Cara kerja notifikasi</h2></div>
          <div class="panel-isi">
            <p>Lonceng di pojok kanan atas dihitung langsung dari data: janji baru, jadwal yang sudah dekat, pengingat besok yang belum dikirim, penjemputan hewan, dan janji yang lewat tanggal. Begitu sebuah janji ditindak, notifikasinya hilang sendiri. Halaman memeriksa data baru setiap menit selama terbuka.</p>
          </div>
        </section>
      </div>
    </div>
<?php admin_akhir(); ?>
