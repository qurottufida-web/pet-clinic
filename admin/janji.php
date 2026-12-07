<?php
require_once __DIR__ . '/_layout.php';
admin_mulai();

$hari = hari_ini();
$status = $_GET['status'] ?? '';
$q = trim($_GET['q'] ?? '');
$layananId = (int)($_GET['layanan'] ?? 0);
$dari = tanggal_valid($_GET['dari'] ?? null) ? $_GET['dari'] : '';
$sampai = tanggal_valid($_GET['sampai'] ?? null) ? $_GET['sampai'] : '';

$where = [];
$param = [];
if (in_array($status, STATUS_JANJI, true)) {
    $where[] = 'j.status = ?';
    $param[] = $status;
} elseif ($status === 'terlewat') {
    $where[] = "j.status IN ('baru','dikonfirmasi') AND COALESCE(j.tanggal_ambil, j.tanggal) < ?";
    $param[] = $hari;
} else {
    $status = '';
}
if ($layananId > 0) { $where[] = 'j.layanan_id = ?'; $param[] = $layananId; }
if ($dari !== '') { $where[] = 'j.tanggal >= ?'; $param[] = $dari; }
if ($sampai !== '') { $where[] = 'j.tanggal <= ?'; $param[] = $sampai; }
if ($q !== '') {
    $where[] = '(j.nama_pemilik LIKE ? OR j.nama_hewan LIKE ? OR j.telepon LIKE ? OR j.kode LIKE ?)';
    $like = '%' . $q . '%';
    array_push($param, $like, $like, $like, $like);
}
$sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$st = db()->prepare('SELECT COUNT(*) FROM janji j JOIN layanan l ON l.id = j.layanan_id' . $sqlWhere);
$st->execute($param);
$total = (int)$st->fetchColumn();

$perHalaman = 15;
$p = hitung_halaman($total, $perHalaman, (int)($_GET['h'] ?? 1));
$st = db()->prepare(SQL_JANJI . $sqlWhere . ' ORDER BY j.tanggal DESC, j.jam DESC, j.id DESC LIMIT ' . (int)$perHalaman . ' OFFSET ' . (int)$p['offset']);
$st->execute($param);
$daftar = $st->fetchAll();

$semuaLayanan = semua_layanan();
$filterAktif = array_filter(['status' => $status, 'q' => $q, 'layanan' => $layananId ?: '', 'dari' => $dari, 'sampai' => $sampai], function ($v) { return $v !== ''; });
$kembali = 'janji.php' . ($filterAktif ? '?' . http_build_query($filterAktif) : '');

admin_awal('Janji temu', 'janji', $total . ' janji ditemukan');
?>
    <div class="sapa">
      <div class="segmen" role="group" aria-label="Filter cepat status">
        <a href="janji.php"<?= $status === '' ? ' class="aktif"' : '' ?>>Semua</a>
        <a href="?status=baru"<?= $status === 'baru' ? ' class="aktif"' : '' ?>>Baru</a>
        <a href="?status=dikonfirmasi"<?= $status === 'dikonfirmasi' ? ' class="aktif"' : '' ?>>Dikonfirmasi</a>
        <a href="?status=selesai"<?= $status === 'selesai' ? ' class="aktif"' : '' ?>>Selesai</a>
        <a href="?status=batal"<?= $status === 'batal' ? ' class="aktif"' : '' ?>>Batal</a>
        <a href="?status=terlewat"<?= $status === 'terlewat' ? ' class="aktif"' : '' ?>>Terlewat</a>
      </div>
      <a class="btn" href="tambah.php"><?= ikon('i-tambah') ?><span>Tambah janji</span></a>
    </div>

    <form class="filter-bar" method="get" aria-label="Cari dan filter janji">
      <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
      <div class="fld cari">
        <label for="q">Cari</label>
        <div class="kolom"><?= ikon('i-cari') ?>
          <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Nama, hewan, nomor, atau kode"></div>
      </div>
      <div class="fld">
        <label for="layanan">Layanan</label>
        <select id="layanan" name="layanan" data-auto>
          <option value="">Semua layanan</option>
          <?php foreach ($semuaLayanan as $l): ?>
          <option value="<?= (int)$l['id'] ?>"<?= $layananId === (int)$l['id'] ? ' selected' : '' ?>><?= e($l['nama']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="fld"><label for="dari">Dari tanggal</label><input type="date" id="dari" name="dari" value="<?= e($dari) ?>"></div>
      <div class="fld"><label for="sampai">Sampai tanggal</label><input type="date" id="sampai" name="sampai" value="<?= e($sampai) ?>"></div>
      <button type="submit" class="btn"><?= ikon('i-cari') ?><span>Terapkan</span></button>
      <?php if ($filterAktif): ?><a class="btn btn-garis" href="janji.php">Atur ulang</a><?php endif; ?>
    </form>

    <section class="panel" aria-label="Daftar janji">
      <?php if (!$daftar): ?>
        <?= tampil_kosong('Belum ada janji yang cocok', $filterAktif ? 'Coba ubah atau atur ulang filter.' : 'Janji dari website dan yang kamu catat sendiri akan tampil di sini.', '<a class="btn btn-garis" href="tambah.php">Tambah janji</a>') ?>
      <?php else: ?>
      <div class="tabel-bungkus">
        <table class="tabel">
          <thead>
            <tr><th>Pemilik</th><th>Hewan dan layanan</th><th>Jadwal</th><th>Status</th><th class="kanan">Tagihan</th><th>Aksi</th></tr>
          </thead>
          <tbody>
            <?php foreach ($daftar as $j): ?>
            <tr>
              <td data-label="Pemilik"><span class="sel-ganda"><strong><?= e($j['nama_pemilik']) ?></strong><small><?= e($j['telepon']) ?></small></span></td>
              <td data-label="Hewan"><span class="sel-ganda"><strong><?= e($j['nama_hewan']) ?></strong><small><?= e($j['layanan']) ?>, <?= e($j['jenis_hewan']) ?></small></span></td>
              <td data-label="Jadwal"><span class="sel-ganda"><strong><?= e(tgl_pendek($j['tanggal'])) ?>, <?= e($j['jam']) ?></strong><?php if ($j['perlu_ambil'] && $j['tanggal_ambil']): ?><small>Jemput <?= e(tgl_pendek($j['tanggal_ambil'])) ?></small><?php endif; ?></span></td>
              <td data-label="Status"><span class="sel-ganda" style="align-items:flex-start"><?= lencana_status($j['status']) ?><a href="detail.php?id=<?= (int)$j['id'] ?>" style="font-size:.8rem"><?= e($j['kode']) ?></a></span></td>
              <td data-label="Tagihan" class="kanan angka"><?= $j['status'] === 'selesai' && $j['total'] !== null ? e(rupiah((int)$j['total'])) : '-' ?></td>
              <td data-label="Aksi" class="sel-aksi">
                <div class="aksi-sel">
                  <?php if ($j['status'] === 'baru') echo form_status((int)$j['id'], 'dikonfirmasi', 'Konfirmasi', $kembali, 'btn btn-kecil'); ?>
                  <a class="btn btn-kecil btn-garis" href="detail.php?id=<?= (int)$j['id'] ?>"><?= ikon('i-mata') ?><span>Detail</span></a>
                  <a class="btn btn-kecil btn-wa btn-ikon" href="<?= e(wa_link($j['telepon'])) ?>" target="_blank" rel="noopener" aria-label="WhatsApp <?= e($j['nama_pemilik']) ?>" title="WhatsApp"><?= ikon('i-pesan') ?></a>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?= tampil_paginasi($p['halaman'], $p['jumlah'], $filterAktif) ?>
      <?php endif; ?>
    </section>
<?php admin_akhir(); ?>
