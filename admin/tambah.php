<?php
require_once __DIR__ . '/_layout.php';
admin_mulai();

$layanan = semua_layanan();
$err = [];
$in = ['status' => 'dikonfirmasi', 'tanggal' => hari_ini()];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_post('tambah.php');
    $in = $_POST;
    $in['setuju'] = 1;                         // janji dicatat sendiri oleh admin
    $in['keluhan'] = $_POST['keluhan'] ?? '';
    [$err, $d] = validasi_janji($in, $layanan);

    $statusAwal = in_array($_POST['status'] ?? '', ['baru', 'dikonfirmasi'], true) ? $_POST['status'] : 'dikonfirmasi';
    if (!$err) {
        $st = db()->prepare("SELECT COUNT(*) FROM janji WHERE tanggal = ? AND jam = ? AND status <> 'batal'");
        $st->execute([$d['tanggal'], $d['jam']]);
        if ((int)$st->fetchColumn() >= MAKS_PER_JAM) {
            $err['jam'] = 'Jam ini sudah penuh (maksimal ' . MAKS_PER_JAM . ' janji). Pilih jam lain.';
        }
    }
    if (!$err) {
        [$newId, $kode] = simpan_janji_admin($d, $layanan, $statusAwal);
        flash_set('Janji ' . $kode . ' dicatat.');
        ke('detail.php?id=' . $newId);
    }
}

function nilai(array $in, string $k): string { return e($in[$k] ?? ''); }
function galat(array $err, string $k): string {
    return isset($err[$k]) ? '<p class="fld-error" role="alert">' . e($err[$k]) . '</p>' : '';
}

admin_awal('Tambah janji', 'janji', 'Untuk pelanggan yang datang langsung atau menelepon');
?>
    <section class="panel">
      <div class="panel-isi">
        <?php if ($err): ?><p class="pesan-form" role="alert"><?= ikon('i-awas') ?><span>Ada isian yang perlu diperbaiki. Lihat pesan merah di bawah kolomnya.</span></p><?php endif; ?>
        <form method="post" id="form-janji-admin" data-hari-ini="<?= e(hari_ini()) ?>" novalidate>
          <?= csrf_field() ?>
          <div class="grid-form">
            <div class="fld"><label for="nama">Nama pemilik</label><input type="text" id="nama" name="nama" value="<?= nilai($in, 'nama') ?>" autocomplete="off" required><?= galat($err, 'nama') ?></div>
            <div class="fld"><label for="telepon">Nomor WhatsApp</label><input type="tel" id="telepon" name="telepon" value="<?= nilai($in, 'telepon') ?>" placeholder="08xxxxxxxxxx" inputmode="numeric" required><?= galat($err, 'telepon') ?></div>
            <div class="fld"><label for="hewan">Nama hewan</label><input type="text" id="hewan" name="hewan" value="<?= nilai($in, 'hewan') ?>" required><?= galat($err, 'hewan') ?></div>
            <div class="fld"><label for="jenis">Jenis hewan</label>
              <select id="jenis" name="jenis" required>
                <option value="">Pilih jenis</option>
                <?php foreach (JENIS_HEWAN as $jh): ?><option<?= ($in['jenis'] ?? '') === $jh ? ' selected' : '' ?>><?= e($jh) ?></option><?php endforeach; ?>
              </select><?= galat($err, 'jenis') ?></div>
            <div class="fld"><label for="usia">Usia (tahun)</label><input type="number" id="usia" name="usia" min="0" max="30" value="<?= nilai($in, 'usia') ?>" required><?= galat($err, 'usia') ?></div>

            <fieldset class="fld penuh">
              <legend>Layanan</legend>
              <div class="aksi-baris">
                <?php foreach ($layanan as $l): ?>
                <label class="centang chip chip-ungu" style="padding:8px 14px;font-size:.92rem">
                  <input type="radio" name="layanan" value="<?= (int)$l['id'] ?>" data-titip="<?= (int)$l['perlu_ambil'] ?>"<?= (int)($in['layanan'] ?? 0) === (int)$l['id'] ? ' checked' : '' ?>>
                  <?= e($l['nama']) ?>
                </label>
                <?php endforeach; ?>
              </div>
              <?= galat($err, 'layanan') ?>
            </fieldset>

            <div class="fld"><label for="tanggal">Tanggal kunjungan</label><input type="date" id="tanggal" name="tanggal" value="<?= nilai($in, 'tanggal') ?>" required><?= galat($err, 'tanggal') ?></div>
            <div class="fld"><label for="jam">Jam kunjungan</label>
              <select id="jam" name="jam" required>
                <option value="">Pilih jam</option>
                <?php foreach (JAM_PRAKTIK as $jm): ?><option<?= ($in['jam'] ?? '') === $jm ? ' selected' : '' ?>><?= e($jm) ?></option><?php endforeach; ?>
              </select><?= galat($err, 'jam') ?></div>
            <div class="fld" id="grup-ambil" hidden><label for="ambil">Tanggal dijemput</label><input type="date" id="ambil" name="ambil" value="<?= nilai($in, 'ambil') ?>"><?= galat($err, 'ambil') ?></div>
            <div class="fld"><label for="status">Status awal</label>
              <select id="status" name="status">
                <option value="dikonfirmasi"<?= ($in['status'] ?? '') !== 'baru' ? ' selected' : '' ?>>Dikonfirmasi</option>
                <option value="baru"<?= ($in['status'] ?? '') === 'baru' ? ' selected' : '' ?>>Baru (belum pasti)</option>
              </select></div>
            <div class="fld penuh"><label for="keluhan">Keluhan atau catatan</label><textarea id="keluhan" name="keluhan" maxlength="200" rows="3"><?= nilai($in, 'keluhan') ?></textarea></div>
          </div>
          <div class="form-aksi">
            <button type="submit" class="btn"><?= ikon('i-centang') ?><span>Simpan janji</span></button>
            <a class="btn btn-garis" href="janji.php">Batal</a>
          </div>
        </form>
      </div>
    </section>
<?php admin_akhir(); ?>
