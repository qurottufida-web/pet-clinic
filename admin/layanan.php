<?php
require_once __DIR__ . '/../includes/fungsi.php';
wajib_admin();

$judul = 'Layanan dan harga';
$halaman = 'layanan';
include __DIR__ . '/_atas.php';
include __DIR__ . '/_header.php';
?>
        <section class="sapa-baris">
          <p class="sapaan">Kelola layanan dan daftar harga yang tampil di website: tambah, edit, atau hapus.</p>
          <div class="sapa-aksi"><button type="button" class="tombol" id="tambah-layanan"><svg class="ikon"><use href="#i-tambah"/></svg> Tambah layanan</button></div>
        </section>

        <!-- Isi diganti antara skeleton, kosong, error, dan daftar kartu oleh js/layanan.js -->
        <div id="daftar-layanan" aria-busy="true" aria-live="polite">
          <noscript><p class="kosong">Halaman ini memerlukan JavaScript agar data dapat dimuat dan diubah. Aktifkan JavaScript lalu muat ulang halaman.</p></noscript>
        </div>
<?php include __DIR__ . '/_bawah.php'; ?>
  <script src="../js/form-dialog.js"></script>
  <script src="../js/layanan.js"></script>
</body>
</html>
