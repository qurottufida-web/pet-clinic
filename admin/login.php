<?php
require_once __DIR__ . '/../includes/fungsi.php';

if (!empty($_SESSION['admin_id'])) { header('Location: index.php'); exit; }

$pesan = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $pesan = 'Sesi habis. Muat ulang halaman lalu coba lagi.';
    } else {
        $st = db()->prepare('SELECT * FROM admin WHERE username = ?');
        $st->execute([trim($_POST['username'] ?? '')]);
        $admin = $st->fetch();
        // password_verify membandingkan password dengan hash di database
        if ($admin && password_verify($_POST['password'] ?? '', $admin['password_hash'])) {
            session_regenerate_id(true);     // ganti ID sesi setelah login (anti session fixation)
            $_SESSION['admin_id'] = (int)$admin['id'];
            $_SESSION['admin_nama'] = $admin['nama'];
            header('Location: index.php');
            exit;
        }
        usleep(500000);                      // jeda 0,5 detik agar tebak-tebakan password lambat
        $pesan = 'Username atau password salah.';
    }
}
$judul = 'Masuk';
$kelasBody = 'halaman-login';
include __DIR__ . '/_atas.php';
?>
  <main class="login">
    <!-- Panel kiri: identitas (di HP menjadi strip kecil di atas) -->
    <section class="login-hias" aria-hidden="true">
      <span class="gelembung gelembung-1"></span><span class="gelembung gelembung-2"></span>
      <?= maskot_svg('login-maskot') ?>
      <h2>Mochi Pet Clinic</h2>
      <p>Janji temu, jadwal, dan pantauan klinik dalam satu panel.</p>
    </section>

    <!-- Panel kanan: formulir masuk -->
    <section class="login-form">
      <div class="login-isi">
        <span class="logo logo-besar"><svg class="ikon"><use href="#i-paw"/></svg></span>
        <h1>Masuk ke panel admin</h1>
        <p class="sub">Gunakan akun pengelola klinik.</p>
        <?php if ($pesan): ?><p class="alert-error" role="alert"><?= e($pesan) ?></p><?php endif; ?>
        <form method="post" id="form-login">
          <?= csrf_field() ?>
          <div class="baris">
            <label for="username">Username</label>
            <div class="kolom"><svg class="ikon"><use href="#i-user"/></svg>
              <input type="text" id="username" name="username" autocomplete="username" required autofocus></div>
          </div>
          <div class="baris">
            <label for="password">Password</label>
            <div class="kolom"><svg class="ikon"><use href="#i-kunci"/></svg>
              <input type="password" id="password" name="password" autocomplete="current-password" required></div>
          </div>
          <label class="centang"><input type="checkbox" id="lihat-password"> Tampilkan password</label>
          <button type="submit" class="tombol" id="tombol-masuk"><span class="putar" aria-hidden="true"></span><span class="teks-tombol">Masuk</span></button>
        </form>
        <a class="tautan-balik" href="../index.php">Kembali ke website</a>
      </div>
    </section>
  </main>
  <script src="../js/login.js"></script>
</body>
</html>
