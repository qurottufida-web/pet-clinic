<?php
require_once __DIR__ . '/_layout.php';
admin_mulai();

$hari = hari_ini();
$acuan = tanggal_valid($_GET['w'] ?? null) ? $_GET['w'] : $hari;
$senin = tambah_hari($acuan, -(((int)date('w', strtotime($acuan)) + 6) % 7));
$minggu = tambah_hari($senin, 6);

// Janji pada minggu ini (tanpa yang dibatalkan)
$st = db()->prepare(SQL_JANJI . " WHERE j.tanggal BETWEEN ? AND ? AND j.status <> 'batal' ORDER BY j.tanggal, j.jam, j.id");
$st->execute([$senin, $minggu]);
$perHari = [];
foreach ($st->fetchAll() as $j) $perHari[$j['tanggal']][] = $j;

// Hewan titipan yang dijemput pada minggu ini
$st = db()->prepare(SQL_JANJI . " WHERE l.perlu_ambil = 1 AND j.tanggal_ambil BETWEEN ? AND ? AND j.status IN ('baru','dikonfirmasi') ORDER BY j.nama_hewan");
$st->execute([$senin, $minggu]);
$jemput = [];
foreach ($st->fetchAll() as $j) $jemput[$j['tanggal_ambil']][] = $j;

$kapasitas = count(JAM_PRAKTIK) * MAKS_PER_JAM;
$bulanSenin = (int)date('n', strtotime($senin));
$bulanMinggu = (int)date('n', strtotime($minggu));
$rentangTeks = date('j', strtotime($senin)) . ($bulanSenin !== $bulanMinggu ? ' ' . BULAN_PENDEK[$bulanSenin] : '') . ' - ' . date('j', strtotime($minggu)) . ' ' . BULAN_PENDEK[$bulanMinggu] . ' ' . date('Y', strtotime($minggu));
$iniMinggu = $senin <= $hari && $hari <= $minggu;

admin_awal('Jadwal', 'jadwal', 'Agenda mingguan dan hewan yang dijemput');
?>
    <div class="nav-minggu">
      <h2><?= e($rentangTeks) ?></h2>
      <div class="aksi-baris">
        <a class="btn btn-garis btn-ikon" href="?w=<?= e(tambah_hari($senin, -7)) ?>" aria-label="Minggu sebelumnya"><?= ikon('i-kiri') ?></a>
        <a class="btn btn-garis"<?= $iniMinggu ? ' aria-current="true"' : '' ?> href="jadwal.php">Minggu ini</a>
        <a class="btn btn-garis btn-ikon" href="?w=<?= e(tambah_hari($senin, 7)) ?>" aria-label="Minggu berikutnya"><?= ikon('i-kanan') ?></a>
        <a class="btn" href="tambah.php"><?= ikon('i-tambah') ?><span>Tambah janji</span></a>
      </div>
    </div>

    <div class="minggu">
      <?php for ($i = 0; $i < 7; $i++):
          $tgl = tambah_hari($senin, $i);
          $daftar = $perHari[$tgl] ?? [];
          $keluar = $jemput[$tgl] ?? [];
          $kelas = 'hari-kartu' . ($tgl === $hari ? ' hari-ini' : '');
      ?>
      <section class="<?= $kelas ?>" aria-label="<?= e(tgl_lengkap($tgl)) ?>">
        <div class="hari-kepala">
          <div><strong><?= e(nama_hari($tgl)) ?></strong><small><?= e(tgl_pendek($tgl)) ?></small></div>
          <span class="chip" title="Terisi dari kapasitas <?= $kapasitas ?> janji per hari"><?= count($daftar) ?>/<?= $kapasitas ?></span>
        </div>
        <?php if (!$daftar && !$keluar): ?>
          <p class="hari-kosong">Belum ada jadwal</p>
        <?php else: ?>
        <ul class="hari-isi">
          <?php foreach ($daftar as $j): ?>
          <li><a class="slot s-<?= e($j['status']) ?>" href="detail.php?id=<?= (int)$j['id'] ?>">
            <b><?= e($j['jam']) ?></b> <?= e($j['nama_hewan']) ?>
            <small><?= e($j['layanan']) ?>, <?= e($j['nama_pemilik']) ?></small>
          </a></li>
          <?php endforeach; ?>
          <?php foreach ($keluar as $j): ?>
          <li><a class="slot s-selesai" href="detail.php?id=<?= (int)$j['id'] ?>">
            <b>Jemput</b> <?= e($j['nama_hewan']) ?>
            <small>Pemilik <?= e($j['nama_pemilik']) ?></small>
          </a></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </section>
      <?php endfor; ?>
    </div>
<?php admin_akhir(); ?>
