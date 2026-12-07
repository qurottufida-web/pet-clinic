<?php
require_once __DIR__ . '/_layout.php';
admin_mulai();

$hari = hari_ini();

// ------------------------------------------------------------ POST: tandai pengingat sudah / belum dikirim
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ajax = !isset($_POST['kembali']);          // dari fetch() JavaScript saat tombol WhatsApp ditekan
    if (!csrf_valid()) {
        if ($ajax) { http_response_code(403); exit; }
        flash_set('Sesi habis. Muat ulang halaman lalu coba lagi.', 'error');
        ke('pengingat.php');
    }
    $id = (int)($_POST['id'] ?? 0);
    $nilai = ($_POST['nilai'] ?? '1') === '0' ? 0 : 1;
    if (($_POST['aksi'] ?? '') === 'tandai' && $id > 0) {
        db()->prepare('UPDATE janji SET pengingat_dikirim = ? WHERE id = ?')->execute([$nilai, $id]);
    }
    if ($ajax) { http_response_code(204); exit; }
    flash_set($nilai ? 'Ditandai sudah dikirim.' : 'Tanda kirim dihapus.');
    ke(kembali_aman('pengingat.php'));
}

// Hari target pengingat: besok (bawaan), lusa, atau tanggal pilihan
$besok = tambah_hari($hari, 1);
$target = tanggal_valid($_GET['tgl'] ?? null) && $_GET['tgl'] > $hari ? $_GET['tgl'] : $besok;
$kembali = 'pengingat.php' . ($target !== $besok ? '?tgl=' . $target : '');

$ambil = function (string $sql, array $param): array {
    $st = db()->prepare(SQL_JANJI . $sql);
    $st->execute($param);
    return $st->fetchAll();
};
$untukTarget = $ambil(" WHERE j.tanggal = ? AND j.status IN ('baru','dikonfirmasi') ORDER BY j.jam, j.id", [$target]);
$hariIni = $ambil(" WHERE j.tanggal = ? AND j.status IN ('baru','dikonfirmasi') ORDER BY j.jam, j.id", [$hari]);
$jemput = $ambil(" WHERE l.perlu_ambil = 1 AND j.tanggal_ambil BETWEEN ? AND ? AND j.status IN ('baru','dikonfirmasi') ORDER BY j.tanggal_ambil, j.nama_hewan", [$hari, $besok]);
$terlewat = $ambil(" WHERE j.status IN ('baru','dikonfirmasi') AND COALESCE(j.tanggal_ambil, j.tanggal) < ? ORDER BY j.tanggal DESC LIMIT 10", [$hari]);

$belumKirim = 0;
foreach ($untukTarget as $j) if (!$j['pengingat_dikirim']) $belumKirim++;

// Satu baris pengingat. $penanda=true menampilkan status terkirim dan tombol tandai manual.
function baris_pengingat(array $j, string $jenis, string $kembali, bool $penanda, string $waktu): string {
    $html = '<li class="agenda-item" data-baris-ping>';
    $html .= '<div class="agenda-jam">' . e($waktu) . '</div>';
    $html .= '<div class="agenda-badan"><div class="agenda-judul"><a href="detail.php?id=' . (int)$j['id'] . '">' . e($j['nama_hewan']) . '</a> ' . lencana_status($j['status']);
    if ($penanda) {
        $html .= $j['pengingat_dikirim']
            ? ' <span class="chip chip-ok js-status-ping">Terkirim</span>'
            : ' <span class="chip chip-warn js-status-ping">Belum dikirim</span>';
    }
    $html .= '</div><p class="agenda-sub">' . e($j['layanan']) . ', pemilik ' . e($j['nama_pemilik']) . '</p>';
    $html .= '<div class="agenda-aksi">';
    $html .= '<a class="btn btn-kecil btn-wa" href="' . e(wa_link($j['telepon'], pesan_wa($jenis, $j))) . '" target="_blank" rel="noopener"'
        . ($penanda ? ' data-tandai="' . (int)$j['id'] . '" data-csrf="' . e($_SESSION['csrf'] ?? '') . '"' : '') . '>'
        . ikon('i-pesan') . '<span>' . ($penanda && $j['pengingat_dikirim'] ? 'Kirim lagi' : 'Kirim WhatsApp') . '</span></a>';
    if ($penanda) {
        $html .= '<form action="pengingat.php" method="post">' . csrf_field()
            . '<input type="hidden" name="aksi" value="tandai"><input type="hidden" name="id" value="' . (int)$j['id'] . '">'
            . '<input type="hidden" name="nilai" value="' . ($j['pengingat_dikirim'] ? '0' : '1') . '">'
            . '<input type="hidden" name="kembali" value="' . e($kembali) . '">'
            . '<button type="submit" class="btn btn-kecil btn-garis">' . ($j['pengingat_dikirim'] ? 'Batalkan tanda' : 'Tandai terkirim') . '</button></form>';
    }
    return $html . '</div></div></li>';
}

csrf_field();   // pastikan token sesi sudah ada sebelum dipakai tombol WhatsApp
admin_awal('Pengingat', 'pengingat', 'Hubungi pemilik sebelum jadwal supaya tidak ada yang lupa');
?>
    <div class="sapa">
      <div class="segmen" role="group" aria-label="Pilih hari">
        <a href="pengingat.php"<?= $target === $besok ? ' class="aktif"' : '' ?>>Besok</a>
        <a href="?tgl=<?= e(tambah_hari($hari, 2)) ?>"<?= $target === tambah_hari($hari, 2) ? ' class="aktif"' : '' ?>>Lusa</a>
      </div>
      <form method="get" class="aksi-baris">
        <label for="tgl" class="centang" style="margin:0">Atau pilih tanggal</label>
        <input type="date" id="tgl" name="tgl" min="<?= e($besok) ?>" value="<?= e($target) ?>" data-auto style="width:auto">
      </form>
    </div>

    <div class="grid-2k setara">
      <section class="panel" aria-labelledby="j-target">
        <div class="panel-kepala">
          <h2 id="j-target">Jadwal <?= e(tgl_lengkap($target)) ?></h2>
          <?php if ($belumKirim > 0): ?><span class="chip chip-warn"><?= $belumKirim ?> belum dikirim</span><?php elseif ($untukTarget): ?><span class="chip chip-ok">Semua terkirim</span><?php endif; ?>
          <p>Pengingat dikirim lewat WhatsApp. Tombol ini menandai otomatis begitu ditekan.</p>
        </div>
        <div class="panel-isi tanpa-pad">
          <?php if (!$untukTarget): ?>
            <?= tampil_kosong('Tidak ada janji', 'Belum ada janji aktif pada tanggal ini.') ?>
          <?php else: ?>
          <ol class="agenda"><?php foreach ($untukTarget as $j) echo baris_pengingat($j, 'pengingat', $kembali, true, $j['jam']); ?></ol>
          <?php endif; ?>
        </div>
      </section>

      <div class="tumpuk">
        <section class="panel" aria-labelledby="j-hariini">
          <div class="panel-kepala"><h2 id="j-hariini">Hari ini</h2><p>Jadwal yang belum selesai. Kirim kabar bila ada keterlambatan.</p></div>
          <div class="panel-isi tanpa-pad">
            <?php if (!$hariIni): ?>
              <?= tampil_kosong('Tidak ada jadwal tersisa') ?>
            <?php else: ?>
            <ol class="agenda"><?php foreach ($hariIni as $j) echo baris_pengingat($j, $j['status'] === 'baru' ? 'konfirmasi' : 'pengingat', $kembali, false, $j['jam']); ?></ol>
            <?php endif; ?>
          </div>
        </section>

        <section class="panel" aria-labelledby="j-jemput">
          <div class="panel-kepala"><h2 id="j-jemput">Hewan titipan siap dijemput</h2><p>Hari ini dan besok.</p></div>
          <div class="panel-isi tanpa-pad">
            <?php if (!$jemput): ?>
              <?= tampil_kosong('Tidak ada penjemputan') ?>
            <?php else: ?>
            <ol class="agenda"><?php foreach ($jemput as $j) echo baris_pengingat($j, 'jemput', $kembali, false, date('j', strtotime($j['tanggal_ambil'])) . ' ' . BULAN_PENDEK[(int)date('n', strtotime($j['tanggal_ambil']))]); ?></ol>
            <?php endif; ?>
          </div>
        </section>

        <?php if ($terlewat): ?>
        <section class="panel" aria-labelledby="j-lewat">
          <div class="panel-kepala"><h2 id="j-lewat">Lewat tanggal, belum ditutup</h2><p>Selesaikan atau batalkan agar omset dan jadwal akurat.</p></div>
          <div class="panel-isi tanpa-pad">
            <ul class="daftar-ringkas">
              <?php foreach ($terlewat as $j): ?>
              <li>
                <div class="isi-kecil"><a class="tautan-baris" href="detail.php?id=<?= (int)$j['id'] ?>"><strong><?= e($j['nama_hewan']) ?>, <?= e($j['layanan']) ?></strong></a><small><?= e(tgl_pendek($j['tanggal'])) ?>, <?= e($j['nama_pemilik']) ?></small></div>
                <a class="btn btn-kecil btn-garis" href="detail.php?id=<?= (int)$j['id'] ?>#bayar">Tutup</a>
              </li>
              <?php endforeach; ?>
            </ul>
          </div>
        </section>
        <?php endif; ?>
      </div>
    </div>
<?php admin_akhir(); ?>
