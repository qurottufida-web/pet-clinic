<?php
require_once __DIR__ . '/_layout.php';
admin_mulai();

$hari = hari_ini();
$awalBulan = date('Y-m-01');

// ------------------------------------------------------------ Periode
$p = $_GET['p'] ?? 'bulan_ini';
$dari = $awalBulan;
$sampai = $hari;
if ($p === 'bulan_lalu') {
    $dari = date('Y-m-01', strtotime('-1 month', strtotime($awalBulan)));
    $sampai = date('Y-m-t', strtotime($dari));
} elseif ($p === '7') {
    $dari = tambah_hari($hari, -6);
} elseif ($p === '30') {
    $dari = tambah_hari($hari, -29);
} elseif ($p === 'tahun_ini') {
    $dari = date('Y-01-01');
} elseif ($p === 'kustom' && tanggal_valid($_GET['dari'] ?? null) && tanggal_valid($_GET['sampai'] ?? null)) {
    $dari = $_GET['dari'];
    $sampai = $_GET['sampai'];
    if ($dari > $sampai) [$dari, $sampai] = [$sampai, $dari];
    if (selisih_hari($dari, $sampai) > 1100) $dari = tambah_hari($sampai, -1100);
} else {
    $p = 'bulan_ini';
}
$panjang = selisih_hari($dari, $sampai) + 1;
$sampaiLalu = tambah_hari($dari, -1);
$dariLalu = tambah_hari($sampaiLalu, -($panjang - 1));
[$a, $b] = batas_waktu($dari, $sampai);

// ------------------------------------------------------------ Unduh CSV (semua transaksi pada periode)
if (($_GET['unduh'] ?? '') === '1') {
    $st = db()->prepare("SELECT j.dibayar_pada, j.kode, j.nama_pemilik, j.nama_hewan, l.nama AS layanan, j.diskon, j.total, j.metode_bayar,
                                (SELECT GROUP_CONCAT(CONCAT(nama_item, ' x', qty) ORDER BY id SEPARATOR ', ') FROM janji_item WHERE janji_id = j.id) AS rincian
                         FROM janji j JOIN layanan l ON l.id = j.layanan_id
                         WHERE j.status = 'selesai' AND j.total IS NOT NULL AND j.dibayar_pada BETWEEN ? AND ?
                         ORDER BY j.dibayar_pada");
    $st->execute([$a, $b]);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="omset-' . $dari . '_sd_' . $sampai . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");                       // BOM agar Excel membaca UTF-8 dengan benar
    // Titik koma dipakai sebagai pemisah supaya langsung rapi di Excel berbahasa Indonesia.
    // Sel yang diawali = + - @ diberi tanda petik agar tidak dibaca sebagai rumus.
    $aman = function ($v) { $v = (string)$v; return $v !== '' && strpos('=+-@', $v[0]) !== false ? "'" . $v : $v; };
    fputcsv($out, ['Tanggal bayar', 'Kode', 'Pemilik', 'Hewan', 'Layanan', 'Rincian', 'Diskon', 'Total', 'Metode'], ';');
    foreach ($st->fetchAll() as $r) {
        fputcsv($out, [$r['dibayar_pada'], $r['kode'], $aman($r['nama_pemilik']), $aman($r['nama_hewan']), $r['layanan'], $aman($r['rincian']), $r['diskon'], $r['total'], $r['metode_bayar']], ';');
    }
    fclose($out);
    exit;
}

// ------------------------------------------------------------ Data
$ini = omset_ringkas($dari, $sampai);
$lalu = omset_ringkas($dariLalu, $sampaiLalu);
$deret = omset_deret($dari, $sampai);
$pdo = db();

$st = $pdo->prepare("SELECT l.nama, l.warna, COUNT(*) AS n, SUM(j.total) AS omset
                     FROM janji j JOIN layanan l ON l.id = j.layanan_id
                     WHERE j.status = 'selesai' AND j.total IS NOT NULL AND j.dibayar_pada BETWEEN ? AND ?
                     GROUP BY l.id, l.nama, l.warna ORDER BY omset DESC");
$st->execute([$a, $b]);
$perLayanan = $st->fetchAll();

$st = $pdo->prepare("SELECT COALESCE(metode_bayar, '-') AS metode, COUNT(*) AS n, SUM(total) AS omset
                     FROM janji WHERE status = 'selesai' AND total IS NOT NULL AND dibayar_pada BETWEEN ? AND ?
                     GROUP BY metode_bayar ORDER BY omset DESC");
$st->execute([$a, $b]);
$perMetode = $st->fetchAll();

$st = $pdo->prepare("SELECT i.nama_item, SUM(i.qty) AS qty, SUM(i.harga * i.qty) AS nilai
                     FROM janji_item i JOIN janji j ON j.id = i.janji_id
                     WHERE j.status = 'selesai' AND j.total IS NOT NULL AND j.dibayar_pada BETWEEN ? AND ?
                     GROUP BY i.nama_item ORDER BY nilai DESC LIMIT 6");
$st->execute([$a, $b]);
$topItem = $st->fetchAll();

$st = $pdo->prepare(SQL_JANJI . " WHERE j.status = 'selesai' AND j.total IS NOT NULL AND j.dibayar_pada BETWEEN ? AND ? ORDER BY j.dibayar_pada DESC LIMIT 100");
$st->execute([$a, $b]);
$transaksi = $st->fetchAll();

$maksLayanan = $perLayanan ? max(1, (int)$perLayanan[0]['omset']) : 1;
$maksMetode = $perMetode ? max(1, (int)$perMetode[0]['omset']) : 1;
$maksItem = $topItem ? max(1, (int)$topItem[0]['nilai']) : 1;
$tren = persen_selisih($ini['omset'], $lalu['omset']);
$teksPeriode = $dari === $sampai ? tgl_pendek($dari) : tgl_pendek($dari) . ' sampai ' . tgl_pendek($sampai);
$param = ['p' => $p] + ($p === 'kustom' ? ['dari' => $dari, 'sampai' => $sampai] : []);

admin_awal('Omset', 'omset', $teksPeriode);
?>
    <div class="sapa no-print">
      <div class="segmen" role="group" aria-label="Pilih periode">
        <a href="?p=7"<?= $p === '7' ? ' class="aktif"' : '' ?>>7 hari</a>
        <a href="?p=30"<?= $p === '30' ? ' class="aktif"' : '' ?>>30 hari</a>
        <a href="?p=bulan_ini"<?= $p === 'bulan_ini' ? ' class="aktif"' : '' ?>>Bulan ini</a>
        <a href="?p=bulan_lalu"<?= $p === 'bulan_lalu' ? ' class="aktif"' : '' ?>>Bulan lalu</a>
        <a href="?p=tahun_ini"<?= $p === 'tahun_ini' ? ' class="aktif"' : '' ?>>Tahun ini</a>
      </div>
      <div class="aksi-baris">
        <a class="btn btn-garis" href="?<?= e(http_build_query($param + ['unduh' => 1])) ?>"><?= ikon('i-unduh') ?><span>Unduh CSV</span></a>
        <button type="button" class="btn btn-garis" onclick="window.print()"><?= ikon('i-cetak') ?><span>Cetak</span></button>
      </div>
    </div>

    <form class="filter-bar no-print" method="get" aria-label="Periode kustom">
      <input type="hidden" name="p" value="kustom">
      <div class="fld"><label for="dari">Dari tanggal</label><input type="date" id="dari" name="dari" value="<?= e($dari) ?>" max="<?= e($hari) ?>"></div>
      <div class="fld"><label for="sampai">Sampai tanggal</label><input type="date" id="sampai" name="sampai" value="<?= e($sampai) ?>" max="<?= e($hari) ?>"></div>
      <button type="submit" class="btn btn-garis">Terapkan periode</button>
    </form>

    <section class="grid-kpi" aria-label="Ringkasan omset">
      <div class="kpi">
        <div class="kpi-atas"><span class="kpi-ikon lilac"><?= ikon('i-uang') ?></span>Total omset</div>
        <div class="kpi-nilai"><?= e(rupiah($ini['omset'])) ?></div>
        <div class="kpi-kaki"><?= lencana_tren($tren, $ini['omset']) ?></div>
      </div>
      <div class="kpi">
        <div class="kpi-atas"><span class="kpi-ikon aqua"><?= ikon('i-struk') ?></span>Transaksi</div>
        <div class="kpi-nilai"><?= (int)$ini['n'] ?></div>
        <div class="kpi-kaki">Periode lalu <?= (int)$lalu['n'] ?></div>
      </div>
      <div class="kpi">
        <div class="kpi-atas"><span class="kpi-ikon rose"><?= ikon('i-grafik') ?></span>Rata-rata per transaksi</div>
        <div class="kpi-nilai"><?= e(rupiah($ini['rata'])) ?></div>
        <div class="kpi-kaki">Periode lalu <?= e(rupiah($lalu['rata'])) ?></div>
      </div>
      <div class="kpi">
        <div class="kpi-atas"><span class="kpi-ikon peach"><?= ikon('i-label') ?></span>Diskon diberikan</div>
        <div class="kpi-nilai"><?= e(rupiah($ini['diskon'])) ?></div>
        <div class="kpi-kaki">Sudah dikurangi dari omset</div>
      </div>
    </section>

    <section class="panel" aria-labelledby="j-grafik">
      <div class="panel-kepala">
        <h2 id="j-grafik">Omset <?= $panjang > 62 ? 'per bulan' : 'per hari' ?></h2>
        <p>Dibanding periode sebelumnya (<?= e(tgl_pendek($dariLalu)) ?> sampai <?= e(tgl_pendek($sampaiLalu)) ?>): <?= e(rupiah($lalu['omset'])) ?>.</p>
      </div>
      <div class="panel-isi">
        <?php if ($ini['omset'] === 0): ?>
          <?= tampil_kosong('Belum ada omset pada periode ini', 'Omset tercatat saat sebuah janji diselesaikan beserta tagihannya.', '<a class="btn btn-garis" href="janji.php?status=dikonfirmasi">Lihat janji yang belum selesai</a>') ?>
        <?php else: ?>
          <?= grafik_batang($deret, 'Grafik omset ' . $teksPeriode) ?>
        <?php endif; ?>
      </div>
    </section>

    <?php if ($ini['omset'] > 0): ?>
    <div class="grid-3k" style="margin-top:18px">
      <section class="panel" aria-labelledby="j-lay">
        <div class="panel-kepala"><h2 id="j-lay">Per layanan</h2></div>
        <div class="panel-isi">
          <ul class="meter">
            <?php foreach ($perLayanan as $r): ?>
            <li>
              <div class="meter-judul"><span><?= e($r['nama']) ?></span><span><?= e(rupiah((int)$r['omset'])) ?></span></div>
              <div class="meter-trek"><div class="meter-isi <?= e($r['warna']) ?>" style="width:<?= max(4, (int)round($r['omset'] / $maksLayanan * 100)) ?>%"></div></div>
              <small><?= (int)$r['n'] ?> transaksi, <?= (int)round($r['omset'] / max(1, $ini['omset']) * 100) ?>% dari omset</small>
            </li>
            <?php endforeach; ?>
          </ul>
        </div>
      </section>
      <section class="panel" aria-labelledby="j-met">
        <div class="panel-kepala"><h2 id="j-met">Metode pembayaran</h2></div>
        <div class="panel-isi">
          <ul class="meter">
            <?php foreach ($perMetode as $r): ?>
            <li>
              <div class="meter-judul"><span><?= e($r['metode']) ?></span><span><?= e(rupiah((int)$r['omset'])) ?></span></div>
              <div class="meter-trek"><div class="meter-isi aqua" style="width:<?= max(4, (int)round($r['omset'] / $maksMetode * 100)) ?>%"></div></div>
              <small><?= (int)$r['n'] ?> transaksi</small>
            </li>
            <?php endforeach; ?>
          </ul>
        </div>
      </section>
      <section class="panel" aria-labelledby="j-item">
        <div class="panel-kepala"><h2 id="j-item">Item terlaris</h2></div>
        <div class="panel-isi">
          <ul class="meter">
            <?php foreach ($topItem as $r): ?>
            <li>
              <div class="meter-judul"><span><?= e($r['nama_item']) ?></span><span><?= e(rupiah((int)$r['nilai'])) ?></span></div>
              <div class="meter-trek"><div class="meter-isi peach" style="width:<?= max(4, (int)round($r['nilai'] / $maksItem * 100)) ?>%"></div></div>
              <small>Terjual <?= (int)$r['qty'] ?></small>
            </li>
            <?php endforeach; ?>
          </ul>
        </div>
      </section>
    </div>

    <section class="panel" aria-labelledby="j-trx">
      <div class="panel-kepala">
        <h2 id="j-trx">Daftar transaksi</h2>
        <?php if ($ini['n'] > count($transaksi)): ?><p>Menampilkan 100 terbaru dari <?= (int)$ini['n'] ?>. Unduh CSV untuk semuanya.</p><?php endif; ?>
      </div>
      <div class="panel-isi tanpa-pad">
        <div class="tabel-bungkus">
          <table class="tabel">
            <thead><tr><th>Tanggal bayar</th><th>Kode</th><th>Pemilik</th><th>Layanan</th><th>Metode</th><th class="kanan">Total</th></tr></thead>
            <tbody>
              <?php foreach ($transaksi as $t): ?>
              <tr>
                <td data-label="Tanggal bayar"><?= e(tgl_pendek(substr($t['dibayar_pada'], 0, 10))) ?>, <?= e(substr($t['dibayar_pada'], 11, 5)) ?></td>
                <td data-label="Kode"><a href="detail.php?id=<?= (int)$t['id'] ?>"><?= e($t['kode']) ?></a></td>
                <td data-label="Pemilik"><?= e($t['nama_pemilik']) ?>, <?= e($t['nama_hewan']) ?></td>
                <td data-label="Layanan"><?= e($t['layanan']) ?></td>
                <td data-label="Metode"><?= e($t['metode_bayar']) ?></td>
                <td data-label="Total" class="kanan angka"><?= e(rupiah((int)$t['total'])) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>
    <?php endif; ?>
<?php admin_akhir(); ?>
