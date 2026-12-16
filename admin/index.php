<?php
require_once __DIR__ . '/../includes/fungsi.php';
wajib_admin();

$judul = 'Dashboard';
$halaman = 'dashboard';
include __DIR__ . '/_atas.php';
include __DIR__ . '/_header.php';
?>
        <section class="sapa-baris">
          <div>
            <h2 class="sapa">Halo, <?= e($_SESSION['admin_nama'] ?? 'Admin') ?></h2>
            <p class="sapaan" id="sapa-sub">Memuat ringkasan hari ini…</p>
          </div>
          <div class="sapa-aksi">
            <a class="tombol tombol-garis" href="janji.php"><svg class="ikon"><use href="#i-kalender"/></svg> Lihat janji</a>
            <a class="tombol" href="janji.php?tambah=1"><svg class="ikon"><use href="#i-tambah"/></svg> Tambah janji</a>
          </div>
        </section>

        <!-- Seluruh isi dashboard diisi js/dashboard.js dari api/dashboard.php (skeleton, kosong, error ditangani di sana) -->
        <div id="dashboard" aria-busy="true" aria-live="polite">
          <noscript><p class="kosong">Dashboard memerlukan JavaScript agar data dapat dimuat. Aktifkan JavaScript lalu muat ulang halaman.</p></noscript>
        </div>

        <!-- Cetakan maskot untuk keadaan kosong (dikloning oleh JavaScript) -->
        <template id="tpl-maskot"><?= maskot_svg('maskot-kosong') ?></template>
<?php include __DIR__ . '/_bawah.php'; ?>
  <script src="../js/dashboard.js"></script>
</body>
</html>
