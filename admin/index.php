<?php
require_once __DIR__ . '/_layout.php';
admin_mulai();

$hari = hari_ini();
$pdo = db();

// ---- Periode omset: bulan ini (sampai hari ini) dibanding bulan lalu pada rentang yang sama ----
$awalBulan = date('Y-m-01');
$awalBulanLalu = date('Y-m-01', strtotime('-1 month', strtotime($awalBulan)));
$akhirBulanLalu = date('Y-m-t', strtotime($awalBulanLalu));
$sampaiLalu = min(tambah_hari($awalBulanLalu, (int)date('j') - 1), $akhirBulanLalu);
$omsetIni = omset_ringkas($awalBulan, $hari);
$omsetLalu = omset_ringkas($awalBulanLalu, $sampaiLalu);
$omsetHariIni = omset_ringkas($hari, $hari);

// ---- Grafik: pilihan 7, 14, atau 30 hari ----
$rentang = (int)($_GET['r'] ?? 14);
if (!in_array($rentang, [7, 14, 30], true)) $rentang = 14;
$dariGrafik = tambah_hari($hari, -($rentang - 1));
$deret = omset_deret($dariGrafik, $hari);
$totalGrafik = 0;
foreach ($deret as $d) $totalGrafik += $d['omset'];

// ---- Agenda hari ini ----
$st = $pdo->prepare(SQL_JANJI . " WHERE j.tanggal = ? AND j.status <> 'batal' ORDER BY j.jam, j.id");
$st->execute([$hari]);
$agenda = $st->fetchAll();
$jumlahAgenda = count($agenda);
$agendaSelesai = 0;
foreach ($agenda as $a) if ($a['status'] === 'selesai') $agendaSelesai++;

// ---- Angka ringkasan lain ----
$st = $pdo->prepare("SELECT COUNT(*) FROM janji WHERE status = 'baru' AND tanggal >= ?");
$st->execute([$hari]);
$perluKonfirmasi = (int)$st->fetchColumn();

$st = $pdo->prepare("SELECT COUNT(*) FROM janji j JOIN layanan l ON l.id = j.layanan_id
                     WHERE l.perlu_ambil = 1 AND j.status = 'dikonfirmasi' AND j.tanggal <= ? AND j.tanggal_ambil >= ?");
$st->execute([$hari, $hari]);
$menginap = (int)$st->fetchColumn();

$st = $pdo->prepare("SELECT COUNT(*) FROM janji j JOIN layanan l ON l.id = j.layanan_id
                     WHERE l.perlu_ambil = 1 AND j.status IN ('baru','dikonfirmasi') AND j.tanggal_ambil = ?");
$st->execute([$hari]);
$dijemputHariIni = (int)$st->fetchColumn();

// ---- Layanan terlaris bulan ini (berdasarkan omset) ----
[$a, $b] = batas_waktu($awalBulan, $hari);
$st = $pdo->prepare("SELECT l.nama, l.warna, COUNT(*) AS n, COALESCE(SUM(j.total), 0) AS omset
                     FROM janji j JOIN layanan l ON l.id = j.layanan_id
                     WHERE j.status = 'selesai' AND j.total IS NOT NULL AND j.dibayar_pada BETWEEN ? AND ?
                     GROUP BY l.id, l.nama, l.warna ORDER BY omset DESC");
$st->execute([$a, $b]);
$terlaris = $st->fetchAll();
$maksLayanan = $terlaris ? max(1, (int)$terlaris[0]['omset']) : 1;

$notif = notifikasi_admin();
$bawaan = sandi_masih_bawaan();
$nama = $_SESSION['admin_nama'] ?? 'Admin';
$sekarangTs = time();

admin_awal('Dashboard', 'beranda');
?>
    <div class="sapa">
      <div>
        <h2>Halo, <?= e($nama) ?></h2>
        <p><?= e(tgl_lengkap($hari)) ?>. <?= $jumlahAgenda > 0 ? 'Ada ' . $jumlahAgenda . ' jadwal hari ini.' : 'Belum ada jadwal hari ini.' ?></p>
      </div>
      <div class="aksi-baris">
        <a class="btn btn-garis" href="jadwal.php"><?= ikon('i-kalender') ?><span>Lihat jadwal</span></a>
        <a class="btn" href="tambah.php"><?= ikon('i-tambah') ?><span>Tambah janji</span></a>
      </div>
    </div>

    <?php if ($bawaan): ?>
    <div class="banner" role="alert">
      <?= ikon('i-awas') ?>
      <div><strong>Password bawaan masih dipakai</strong>
        Siapa pun yang membaca README bisa masuk. <a href="pengaturan.php#sandi">Ganti password sekarang</a>.</div>
    </div>
    <?php endif; ?>

    <section class="grid-kpi" aria-label="Ringkasan">
      <a class="kpi" href="jadwal.php">
        <div class="kpi-atas"><span class="kpi-ikon rose"><?= ikon('i-kalender') ?></span>Jadwal hari ini</div>
        <div class="kpi-nilai"><?= $jumlahAgenda ?></div>
        <div class="kpi-kaki"><?= $jumlahAgenda > 0 ? $agendaSelesai . ' selesai, ' . ($jumlahAgenda - $agendaSelesai) . ' menunggu' : 'Tidak ada janji' ?></div>
      </a>
      <a class="kpi" href="janji.php?status=baru">
        <div class="kpi-atas"><span class="kpi-ikon peach"><?= ikon('i-jam') ?></span>Perlu konfirmasi</div>
        <div class="kpi-nilai"><?= $perluKonfirmasi ?></div>
        <div class="kpi-kaki"><?= $perluKonfirmasi > 0 ? 'Segera balas lewat WhatsApp' : 'Semua sudah dikonfirmasi' ?></div>
      </a>
      <a class="kpi" href="omset.php">
        <div class="kpi-atas"><span class="kpi-ikon lilac"><?= ikon('i-uang') ?></span>Omset bulan ini</div>
        <div class="kpi-nilai"><?= e(rupiah($omsetIni['omset'])) ?></div>
        <div class="kpi-kaki"><?= lencana_tren(persen_selisih($omsetIni['omset'], $omsetLalu['omset']), $omsetIni['omset']) ?></div>
      </a>
      <a class="kpi" href="janji.php?status=dikonfirmasi">
        <div class="kpi-atas"><span class="kpi-ikon aqua"><?= ikon('i-rumah') ?></span>Sedang dititipkan</div>
        <div class="kpi-nilai"><?= $menginap ?> <small>hewan</small></div>
        <div class="kpi-kaki"><?= $dijemputHariIni > 0 ? $dijemputHariIni . ' dijemput hari ini' : 'Tidak ada penjemputan hari ini' ?></div>
      </a>
    </section>

    <div class="grid-2k">
      <div class="tumpuk">
        <section class="panel" aria-labelledby="j-agenda">
          <div class="panel-kepala">
            <h2 id="j-agenda">Agenda hari ini</h2>
            <a class="btn btn-garis btn-kecil" href="jadwal.php">Jadwal mingguan</a>
          </div>
          <div class="panel-isi tanpa-pad">
            <?php if (!$agenda): ?>
              <?= tampil_kosong('Hari ini masih lengang', 'Belum ada janji untuk hari ini. Janji dari website akan muncul di sini.', '<a class="btn btn-garis" href="tambah.php">Catat janji langsung</a>') ?>
            <?php else: ?>
            <ol class="agenda">
              <?php foreach ($agenda as $j):
                  $ts = strtotime($hari . ' ' . $j['jam']);
                  $kelas = $j['status'] === 'selesai' ? 'selesai' : (($ts >= $sekarangTs - 1800 && $ts <= $sekarangTs + 5400) ? 'sekarang' : '');
                  $jenisPesan = $j['status'] === 'baru' ? 'konfirmasi' : 'pengingat';
              ?>
              <li class="agenda-item <?= e($kelas) ?>">
                <div class="agenda-jam"><?= e($j['jam']) ?><?php if ($j['perlu_ambil']): ?><small>Antar</small><?php endif; ?></div>
                <div class="agenda-badan">
                  <div class="agenda-judul">
                    <a href="detail.php?id=<?= (int)$j['id'] ?>"><?= e($j['nama_hewan']) ?></a>
                    <?= lencana_status($j['status']) ?>
                    <?php if ($j['perlu_ambil'] && $j['tanggal_ambil']): ?><span class="chip"><?= ikon('i-rumah') ?>Jemput <?= e(tgl_pendek($j['tanggal_ambil'])) ?></span><?php endif; ?>
                  </div>
                  <p class="agenda-sub"><?= e($j['layanan']) ?>, <?= e($j['jenis_hewan']) ?>, pemilik <?= e($j['nama_pemilik']) ?></p>
                  <?php if ($j['status'] !== 'selesai'): ?>
                  <div class="agenda-aksi">
                    <?php if ($j['status'] === 'baru') echo form_status((int)$j['id'], 'dikonfirmasi', 'Konfirmasi', 'index.php', 'btn btn-kecil', 'i-centang'); ?>
                    <a class="btn btn-kecil btn-wa" href="<?= e(wa_link($j['telepon'], pesan_wa($jenisPesan, $j))) ?>" target="_blank" rel="noopener"><?= ikon('i-pesan') ?><span>WhatsApp</span></a>
                    <a class="btn btn-kecil btn-garis" href="detail.php?id=<?= (int)$j['id'] ?>#bayar"><?= ikon('i-uang') ?><span>Selesaikan</span></a>
                  </div>
                  <?php endif; ?>
                </div>
              </li>
              <?php endforeach; ?>
            </ol>
            <?php endif; ?>
          </div>
        </section>

        <section class="panel" aria-labelledby="j-omset">
          <div class="panel-kepala">
            <h2 id="j-omset">Omset <?= $rentang ?> hari terakhir</h2>
            <div class="segmen" role="group" aria-label="Rentang grafik">
              <?php foreach ([7, 14, 30] as $r): ?>
              <a href="?r=<?= $r ?>"<?= $rentang === $r ? ' class="aktif" aria-current="true"' : '' ?>><?= $r ?> hari</a>
              <?php endforeach; ?>
            </div>
            <p>Total <?= e(rupiah($totalGrafik)) ?>. Hari ini <?= e(rupiah($omsetHariIni['omset'])) ?> dari <?= (int)$omsetHariIni['n'] ?> transaksi.</p>
          </div>
          <div class="panel-isi">
            <?php if ($totalGrafik === 0): ?>
              <?= tampil_kosong('Belum ada omset tercatat', 'Omset dihitung dari janji yang diselesaikan beserta tagihannya.') ?>
            <?php else: ?>
              <?= grafik_batang($deret, 'Omset harian ' . $rentang . ' hari terakhir') ?>
            <?php endif; ?>
          </div>
        </section>
      </div>

      <div class="tumpuk">
        <section class="panel" aria-labelledby="j-tindakan">
          <div class="panel-kepala">
            <h2 id="j-tindakan">Perlu tindakan</h2>
            <?php if ($notif['jumlah'] > 0): ?><span class="chip chip-err"><?= (int)$notif['jumlah'] ?> hal</span><?php endif; ?>
          </div>
          <div class="panel-isi tanpa-pad">
            <?php if (!$notif['item']): ?>
              <?= tampil_kosong('Semua beres', 'Tidak ada pengingat atau janji yang menunggu tindakan.') ?>
            <?php else: ?>
            <ul class="notif-daftar">
              <?php foreach ($notif['item'] as $n) echo baris_notif($n); ?>
            </ul>
            <?php endif; ?>
          </div>
        </section>

        <section class="panel" aria-labelledby="j-terlaris">
          <div class="panel-kepala">
            <h2 id="j-terlaris">Layanan terlaris</h2>
            <p>Berdasarkan omset <?= e(BULAN_PANJANG[(int)date('n')]) ?>.</p>
          </div>
          <div class="panel-isi">
            <?php if (!$terlaris): ?>
              <p class="fld-bantu">Belum ada transaksi bulan ini.</p>
            <?php else: ?>
            <ul class="meter">
              <?php foreach ($terlaris as $t): $lebar = max(4, (int)round($t['omset'] / $maksLayanan * 100)); ?>
              <li>
                <div class="meter-judul"><span><?= e($t['nama']) ?></span><span><?= e(rupiah((int)$t['omset'])) ?></span></div>
                <div class="meter-trek"><div class="meter-isi <?= e($t['warna']) ?>" style="width:<?= $lebar ?>%"></div></div>
                <small><?= (int)$t['n'] ?> transaksi</small>
              </li>
              <?php endforeach; ?>
            </ul>
            <?php endif; ?>
          </div>
        </section>
      </div>
    </div>
<?php admin_akhir(); ?>
