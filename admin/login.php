<?php
require_once __DIR__ . '/../includes/fungsi.php';
require_once __DIR__ . '/../includes/maskot.php';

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
$bodyClass = 'admin admin-login';
include __DIR__ . '/_atas.php';
?>
  <main class="login">
    <section class="login-visual">
      <?= maskot_svg('maskot-login') ?>
      <h2>Mochi Pet Clinic</h2>
      <p>Janji temu, jadwal, pengingat, dan omset klinik dalam satu panel.</p>
    </section>

    <section class="login-form">
      <div class="login-kartu">
        <span class="logo"><svg class="ikon"><use href="#i-paw"/></svg></span>
        <h1>Masuk ke panel admin</h1>
        <p class="sub">Gunakan akun pengelola klinik.</p>
        <?php if ($pesan): ?><p class="pesan-form" role="alert"><svg class="ikon"><use href="#i-awas"/></svg><span><?= e($pesan) ?></span></p><?php endif; ?>
        <form method="post">
          <?= csrf_field() ?>
          <div class="fld">
            <label for="username">Username</label>
            <div class="kolom"><svg class="ikon"><use href="#i-user"/></svg>
              <input type="text" id="username" name="username" autocomplete="username" value="<?= e($_POST['username'] ?? '') ?>" required autofocus></div>
          </div>
          <div class="fld">
            <label for="password">Password</label>
            <div class="kolom"><svg class="ikon"><use href="#i-kunci"/></svg>
              <input type="password" id="password" name="password" data-sandi autocomplete="current-password" required></div>
            <label class="tampil-sandi"><input type="checkbox" id="tampil-sandi"> Tampilkan password</label>
          </div>
          <button type="submit" class="btn">Masuk</button>
        </form>
        <a class="kembali" href="../index.php">Kembali ke website</a>
      </div>
    </section>
  </main>
  <script src="../js/admin.js"></script>
</body>
</html>
