<?php
require_once __DIR__ . '/../includes/fungsi.php';
wajib_admin();

// ---- Filter dari alamat (GET) ----
$status = $_GET['status'] ?? '';
$q = trim($_GET['q'] ?? '');
$where = [];
$param = [];
if (in_array($status, STATUS_JANJI, true)) { $where[] = 'j.status = ?'; $param[] = $status; }
if ($q !== '') {
    $where[] = '(j.nama_pemilik LIKE ? OR j.nama_hewan LIKE ? OR j.telepon LIKE ? OR j.kode LIKE ?)';
    $like = '%' . $q . '%';
    array_push($param, $like, $like, $like, $like);
}
$sql = 'SELECT j.*, l.nama AS layanan, l.perlu_ambil FROM janji j JOIN layanan l ON l.id = j.layanan_id'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . ' ORDER BY j.tanggal DESC, j.jam DESC, j.id DESC LIMIT 200';
$st = db()->prepare($sql);
$st->execute($param);
$daftar = $st->fetchAll();

// ---- Angka ringkasan ----
$r = db()->query("SELECT COUNT(*) AS total,
                         SUM(status = 'baru') AS baru,
                         SUM(status = 'dikonfirmasi') AS konfirmasi,
                         SUM(tanggal = CURDATE() AND status <> 'batal') AS hari_ini
                  FROM janji")->fetch();

$notif = ambil_flash('notif');
$judul = 'Dashboard';
include __DIR__ . '/_atas.php';
include __DIR__ . '/_header.php';
?>
  <main class="admin-isi">
    <h1>Dashboard</h1>
    <p class="sapaan">Halo, <?= e($_SESSION['admin_nama'] ?? 'Admin') ?>. Ini janji temu yang masuk.</p>

    <?php if ($notif): ?><p class="notif" role="status"><svg class="ikon"><use href="#i-centang"/></svg><?= e($notif) ?></p><?php endif; ?>

    <section class="statistik" aria-label="Ringkasan">
      <div class="stat"><span class="ikon-bulat lilac"><svg class="ikon"><use href="#i-grid"/></svg></span><div><strong><?= (int)$r['total'] ?></strong><span>Total janji</span></div></div>
      <div class="stat"><span class="ikon-bulat peach"><svg class="ikon"><use href="#i-jam"/></svg></span><div><strong><?= (int)$r['baru'] ?></strong><span>Perlu konfirmasi</span></div></div>
      <div class="stat"><span class="ikon-bulat aqua"><svg class="ikon"><use href="#i-centang"/></svg></span><div><strong><?= (int)$r['konfirmasi'] ?></strong><span>Dikonfirmasi</span></div></div>
      <div class="stat"><span class="ikon-bulat rose"><svg class="ikon"><use href="#i-kalender"/></svg></span><div><strong><?= (int)$r['hari_ini'] ?></strong><span>Jadwal hari ini</span></div></div>
    </section>

    <form class="filter" method="get" aria-label="Cari dan filter">
      <div class="kolom"><svg class="ikon"><use href="#i-cari"/></svg>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama, hewan, nomor, atau kode" aria-label="Cari janji"></div>
      <select name="status" aria-label="Filter status">
        <option value="">Semua status</option>
        <?php foreach (STATUS_JANJI as $s): ?>
        <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="tombol">Terapkan</button>
    </form>

    <div class="tabel-bungkus">
      <?php if (!$daftar): ?>
        <p class="kosong">Belum ada janji yang cocok.</p>
      <?php else: ?>
      <table class="janji">
        <thead>
          <tr><th>Kode</th><th>Pemilik</th><th>Hewan</th><th>Layanan</th><th>Jadwal</th><th>Status</th><th>Sheets</th><th>Aksi</th></tr>
        </thead>
        <tbody>
          <?php foreach ($daftar as $j): ?>
          <tr>
            <td data-label="Kode"><?= e($j['kode']) ?></td>
            <td data-label="Pemilik"><span><?= e($j['nama_pemilik']) ?><small><a href="https://wa.me/62<?= e(substr($j['telepon'], 1)) ?>" target="_blank" rel="noopener"><?= e($j['telepon']) ?></a></small></span></td>
            <td data-label="Hewan"><span><?= e($j['nama_hewan']) ?><small><?= e($j['jenis_hewan']) ?>, <?= (int)$j['usia_hewan'] ?> th</small></span></td>
            <td data-label="Layanan"><?= e($j['layanan']) ?></td>
            <td data-label="Jadwal"><span><?= e(tgl($j['tanggal'])) ?>, <?= e($j['jam']) ?><?php if ($j['perlu_ambil']): ?><small>Kembali <?= e(tgl($j['tanggal_ambil'])) ?></small><?php endif; ?></span></td>
            <td data-label="Status"><span class="lencana status-<?= e($j['status']) ?>"><?= e(ucfirst($j['status'])) ?></span></td>
            <td data-label="Sheets"><?php if ($j['dikirim_sheets']): ?><span class="sheet-ok">Terkirim</span><?php else: ?><span class="sheet-gagal">Belum</span><?php endif; ?></td>
            <td data-label="Aksi">
              <div class="aksi">
                <form action="ubah_status.php" method="post" class="aksi">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int)$j['id'] ?>">
                  <select name="status" aria-label="Ubah status <?= e($j['kode']) ?>">
                    <?php foreach (STATUS_JANJI as $s): ?>
                    <option value="<?= e($s) ?>" <?= $j['status'] === $s ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" class="tombol-kecil">Simpan</button>
                </form>
                <form action="hapus.php" method="post" onsubmit="return confirm('Hapus janji <?= e($j['kode']) ?>? Data tidak bisa dikembalikan.')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int)$j['id'] ?>">
                  <button type="submit" class="tombol-kecil tombol-bahaya" aria-label="Hapus <?= e($j['kode']) ?>"><svg class="ikon"><use href="#i-hapus"/></svg></button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </main>
</body>
</html>
