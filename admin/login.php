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
include __DIR__ . '/_atas.php';
?>
  <main class="halaman-tengah">
    <div class="kartu kartu-login">
      <span class="logo"><svg class="ikon"><use href="#i-kunci"/></svg></span>
      <h1>Masuk admin</h1>
      <p class="sub">Hanya untuk pengelola klinik.</p>
      <?php if ($pesan): ?><p class="alert-error" role="alert"><?= e($pesan) ?></p><?php endif; ?>
      <form method="post">
        <?= csrf_field() ?>
        <div class="baris">
          <label for="username">Username</label>
          <div class="kolom"><svg class="ikon"><use href="#i-user"/></svg>
            <input type="text" id="username" name="username" autocomplete="username" required></div>
        </div>
        <div class="baris">
          <label for="password">Password</label>
          <div class="kolom"><svg class="ikon"><use href="#i-kunci"/></svg>
            <input type="password" id="password" name="password" autocomplete="current-password" required></div>
        </div>
        <button type="submit" class="tombol">Masuk</button>
      </form>
    </div>
  </main>
</body>
</html>
