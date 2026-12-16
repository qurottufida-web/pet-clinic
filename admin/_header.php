<?php
// Kerangka panel admin: sidebar kiri + bilah atas. Variabel dari halaman pemanggil:
//   $judul   = judul di bilah atas
//   $halaman = 'dashboard' | 'janji' | 'layanan' (menu yang ditandai aktif)
$namaAdmin = $_SESSION['admin_nama'] ?? 'Admin';
$perluKonfirmasi = (int)(statistik_janji()['baru'] ?? 0);   // angka awal untuk lencana lonceng (diperbarui JavaScript)
$menu = [
    'Harian' => [
        ['dashboard', 'index.php', 'i-grid', 'Dashboard'],
        ['janji', 'janji.php', 'i-tabel', 'Janji temu'],
    ],
    'Kelola' => [
        ['layanan', 'layanan.php', 'i-tag', 'Layanan dan harga'],
    ],
];
if ((akun_aktif()['peran'] ?? '') === 'admin') $menu['Kelola'][] = ['akun', 'akun.php', 'i-user', 'Akun karyawan'];
?>
  <div class="app">
    <!-- Sidebar: layar lebar tampil tetap, HP/tablet menjadi laci yang digeser (js/shell.js) -->
    <aside class="sisi" id="sisi" aria-label="Menu utama">
      <a class="sisi-merek" href="index.php">
        <span class="logo"><svg class="ikon"><use href="#i-paw"/></svg></span>
        <span><strong>Mochi Pet Clinic</strong><small>Panel admin</small></span>
      </a>
      <nav class="sisi-nav">
        <?php foreach ($menu as $label => $butir): ?>
          <p class="sisi-label"><?= e($label) ?></p>
          <?php foreach ($butir as [$kunci, $url, $ikon, $teks]): ?>
            <a class="sisi-link<?= $halaman === $kunci ? ' aktif' : '' ?>" href="<?= e($url) ?>"<?= $halaman === $kunci ? ' aria-current="page"' : '' ?>>
              <svg class="ikon"><use href="#<?= e($ikon) ?>"/></svg><span><?= e($teks) ?></span>
              <?php if ($kunci === 'janji'): ?><span class="sisi-badge" data-badge-baru<?= $perluKonfirmasi ? '' : ' hidden' ?>><?= $perluKonfirmasi ?></span><?php endif; ?>
            </a>
          <?php endforeach; ?>
        <?php endforeach; ?>
      </nav>
      <div class="sisi-bawah">
        <a class="sisi-link" href="../index.php" target="_blank" rel="noopener"><svg class="ikon"><use href="#i-web"/></svg><span>Lihat website</span></a>
        <?= maskot_svg('sisi-maskot') ?>
      </div>
    </aside>
    <div class="sisi-latar" id="sisi-latar" hidden></div>

    <div class="utama">
      <header class="topbar">
        <button type="button" class="ikon-tombol tombol-menu" id="buka-sisi" aria-label="Buka menu" aria-expanded="false" aria-controls="sisi"><svg class="ikon"><use href="#i-menu"/></svg></button>
        <h1 class="topbar-judul"><?= e($judul) ?></h1>
        <div class="topbar-kanan">
          <!-- Jam berjalan (js/shell.js, zona Asia/Jakarta) -->
          <div class="jam-pill" aria-hidden="true"><span id="jam-tanggal"></span> <strong id="jam-waktu"></strong> <small>WIB</small></div>
          <a class="ikon-tombol ikon-lonceng" href="janji.php?status=baru" aria-label="Pengingat: janji yang perlu dikonfirmasi" title="Janji yang perlu dikonfirmasi"><svg class="ikon"><use href="#i-lonceng"/></svg><span class="titik" data-badge-baru<?= $perluKonfirmasi ? '' : ' hidden' ?>><?= $perluKonfirmasi ?></span></a>
          <div class="admin-chip"><span class="avatar" aria-hidden="true"><?= e(inisial($namaAdmin)) ?></span><span class="admin-nama"><?= e($namaAdmin) ?></span></div>
          <form action="logout.php" method="post">
            <?= csrf_field() ?>
            <button type="submit" class="ikon-tombol" aria-label="Keluar" title="Keluar"><svg class="ikon"><use href="#i-keluar"/></svg></button>
          </form>
        </div>
      </header>
      <main class="isi">
