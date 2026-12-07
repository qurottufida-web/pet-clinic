<?php
// Kerangka halaman admin: menu samping, bilah atas (jam WIB, lonceng, akun), toast, dialog konfirmasi.
// Pemakaian di tiap halaman:
//   require_once __DIR__ . '/_layout.php';
//   admin_mulai();
//   ... logika dan query ...
//   admin_awal('Judul', 'kunci-menu');
//   ... isi halaman ...
//   admin_akhir();
require_once __DIR__ . '/../includes/admin.php';
require_once __DIR__ . '/../includes/maskot.php';

function daftar_menu(): array {
    return [
        ['Harian', [
            ['index.php',     'Dashboard',  'i-beranda',  'beranda'],
            ['janji.php',     'Janji temu', 'i-daftar',   'janji'],
            ['jadwal.php',    'Jadwal',     'i-kalender', 'jadwal'],
            ['pengingat.php', 'Pengingat',  'i-lonceng',  'pengingat'],
        ]],
        ['Keuangan', [
            ['omset.php',     'Omset',      'i-grafik',   'omset'],
        ]],
        ['Kelola', [
            ['layanan.php',    'Layanan dan harga', 'i-label', 'layanan'],
            ['pengaturan.php', 'Pengaturan',        'i-gear',  'pengaturan'],
        ]],
    ];
}

// Satu baris notifikasi (dipakai server untuk tampilan awal; JavaScript membuat yang sama saat memperbarui)
function baris_notif(array $n): string {
    return '<li><a class="notif-item level-' . e($n['level']) . '" href="' . e($n['url']) . '">'
        . '<span class="notif-ikon">' . ikon($n['ikon']) . '</span>'
        . '<span class="notif-teks"><strong>' . e($n['judul']) . '</strong><small>' . e($n['sub']) . '</small></span>'
        . '</a></li>';
}

function admin_awal(string $judul, string $aktif = '', string $subjudul = ''): void {
    $hitung = hitungan_menu();
    $notif = notifikasi_admin();
    $flash = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    $lama = ambil_flash('notif');            // pesan dari kode lama
    if ($lama) $flash[] = ['tipe' => 'ok', 'pesan' => $lama];
    $bodyClass = 'admin';
    $nama = $_SESSION['admin_nama'] ?? 'Admin';
    $jumlahNotif = (int)$notif['jumlah'];
    $badgeMenu = ['janji' => $hitung['baru'], 'pengingat' => $hitung['pengingat']];

    include __DIR__ . '/_atas.php';
    ?>
  <a class="lewati" href="#isi">Lewati ke isi halaman</a>
  <div class="app">
    <aside class="side" id="side" aria-label="Menu admin">
      <a class="side-merek" href="index.php">
        <span class="logo"><?= ikon('i-paw') ?></span>
        <span><strong>Mochi Pet Clinic</strong><small>Panel admin</small></span>
      </a>
      <nav class="side-nav" aria-label="Menu utama">
        <?php foreach (daftar_menu() as [$grup, $menu]): ?>
        <p class="side-grup"><?= e($grup) ?></p>
        <?php foreach ($menu as [$url, $label, $ikonId, $kunci]): ?>
        <a class="menu-item<?= $aktif === $kunci ? ' aktif' : '' ?>" href="<?= e($url) ?>"<?= $aktif === $kunci ? ' aria-current="page"' : '' ?>>
          <?= ikon($ikonId) ?><span><?= e($label) ?></span>
          <?php if (!empty($badgeMenu[$kunci])): ?><b class="menu-badge" title="Perlu perhatian"><?= (int)$badgeMenu[$kunci] ?></b><?php endif; ?>
        </a>
        <?php endforeach; ?>
        <?php endforeach; ?>
      </nav>
      <div class="side-kaki">
        <a class="menu-item" href="../index.php" target="_blank" rel="noopener"><?= ikon('i-web') ?><span>Lihat website</span></a>
        <?= maskot_svg('maskot-side') ?>
      </div>
    </aside>
    <div class="scrim" id="scrim" hidden></div>

    <div class="utama">
      <header class="topbar">
        <button type="button" class="ikon-tombol tombol-menu" id="tombol-menu" aria-controls="side" aria-expanded="false" aria-label="Buka menu"><?= ikon('i-menu') ?></button>
        <div class="topbar-judul">
          <h1><?= e($judul) ?></h1>
          <?php if ($subjudul !== ''): ?><p><?= e($subjudul) ?></p><?php endif; ?>
        </div>
        <div class="topbar-kanan">
          <div class="jam" id="jam-wib" aria-label="Waktu sekarang di WIB">
            <span class="jam-tgl" id="jam-tgl"><?= e(substr(nama_hari(hari_ini()), 0, 3) . ', ' . date('d') . ' ' . BULAN_PENDEK[(int)date('n')] . ' ' . date('Y')) ?></span>
            <strong class="jam-waktu" id="jam-waktu"><?= e(date('H:i:s')) ?></strong>
            <span class="jam-zona">WIB</span>
          </div>

          <div class="lonceng">
            <button type="button" class="ikon-tombol" id="tombol-lonceng" aria-haspopup="true" aria-expanded="false" aria-controls="panel-notif"
                    aria-label="Notifikasi, <?= $jumlahNotif ?> perlu perhatian">
              <?= ikon('i-lonceng') ?>
              <span class="badge-notif" id="badge-notif"<?= $jumlahNotif === 0 ? ' hidden' : '' ?>><?= $jumlahNotif > 99 ? '99+' : $jumlahNotif ?></span>
            </button>
            <div class="panel-notif" id="panel-notif" role="region" aria-label="Daftar notifikasi" hidden>
              <div class="panel-notif-kepala">
                <strong>Perlu perhatian</strong>
                <a href="pengingat.php">Buka pengingat</a>
              </div>
              <ul class="notif-daftar" id="notif-daftar">
                <?php if (!$notif['item']): ?>
                <li class="notif-kosong">Semua beres. Tidak ada yang perlu ditindak sekarang.</li>
                <?php else: foreach ($notif['item'] as $n) echo baris_notif($n); endif; ?>
              </ul>
              <div class="panel-notif-kaki">
                <button type="button" class="tautan-tombol" id="tombol-notif-browser"><?= ikon('i-lonceng') ?><span>Aktifkan notifikasi browser</span></button>
              </div>
            </div>
          </div>

          <div class="akun">
            <span class="avatar" aria-hidden="true"><?= e(inisial($nama)) ?></span>
            <span class="akun-nama"><?= e($nama) ?></span>
            <form action="logout.php" method="post">
              <?= csrf_field() ?>
              <button type="submit" class="ikon-tombol" aria-label="Keluar" title="Keluar"><?= ikon('i-keluar') ?></button>
            </form>
          </div>
        </div>
      </header>

      <div class="toast-area" id="toast-area" aria-live="polite">
        <?php foreach ($flash as $f): ?>
        <div class="toast toast-<?= e($f['tipe']) ?>" role="status"><?= ikon($f['tipe'] === 'error' ? 'i-awas' : 'i-centang') ?><span><?= e($f['pesan']) ?></span><button type="button" class="toast-tutup" aria-label="Tutup"><?= ikon('i-tutup') ?></button></div>
        <?php endforeach; ?>
      </div>

      <main class="isi" id="isi" tabindex="-1">
<?php
}

function admin_akhir(array $skripTambahan = []): void {
    ?>
      </main>
    </div>
  </div>

  <dialog class="dlg" id="dlg-konfirmasi" aria-labelledby="dlg-judul">
    <form method="dialog">
      <h2 id="dlg-judul">Yakin?</h2>
      <p id="dlg-isi"></p>
      <div class="dlg-aksi">
        <button type="submit" value="batal" class="tombol-sekunder">Batal</button>
        <button type="submit" value="ya" class="tombol-bahaya-isi" id="dlg-ya">Lanjutkan</button>
      </div>
    </form>
  </dialog>

  <script src="../js/admin.js?v=<?= (int)@filemtime(__DIR__ . '/../js/admin.js') ?>"></script>
<?php foreach ($skripTambahan as $s): ?>
  <script src="../js/<?= e($s) ?>?v=<?= (int)@filemtime(__DIR__ . '/../js/' . $s) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}
