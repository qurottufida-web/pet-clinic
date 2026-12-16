<?php
require_once __DIR__ . '/../includes/fungsi.php';
wajib_admin();
$saya = akun_aktif();
if ($saya['peran'] !== 'admin') { http_response_code(403); exit('Halaman ini hanya untuk admin.'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pesan = 'Sesi habis. Coba lagi.';
    if (csrf_valid()) {
        $aksi = $_POST['aksi'] ?? '';
        $id = (int)($_POST['id'] ?? 0);
        $pass = (string)($_POST['password'] ?? '');
        if ($aksi === 'tambah') {
            $nama = trim($_POST['nama'] ?? '');
            $user = trim($_POST['username'] ?? '');
            $peran = ($_POST['peran'] ?? '') === 'admin' ? 'admin' : 'karyawan';
            if (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) $pesan = 'Nama 3 sampai 100 karakter.';
            elseif (!preg_match('/^[a-zA-Z0-9_.]{3,50}$/', $user)) $pesan = 'Username 3 sampai 50 karakter: huruf, angka, titik, atau garis bawah.';
            elseif (strlen($pass) < 8) $pesan = 'Password minimal 8 karakter.';
            elseif (ambil_angka('SELECT COUNT(*) FROM admin WHERE username = ?', [$user])) $pesan = 'Username sudah dipakai.';
            else {
                db()->prepare('INSERT INTO admin (username, password_hash, nama, peran) VALUES (?, ?, ?, ?)')
                    ->execute([$user, password_hash($pass, PASSWORD_DEFAULT), $nama, $peran]);
                $pesan = "Akun $user ditambahkan.";
            }
        } elseif ($aksi === 'password') {
            if (strlen($pass) < 8) $pesan = 'Password minimal 8 karakter.';
            else {
                db()->prepare('UPDATE admin SET password_hash = ? WHERE id = ?')->execute([password_hash($pass, PASSWORD_DEFAULT), $id]);
                $pesan = 'Password diganti.';
            }
        } elseif ($aksi === 'hapus') {
            // Tidak bisa menghapus diri sendiri, jadi selalu tersisa minimal satu admin
            if ($id === (int)$saya['id']) $pesan = 'Akun yang sedang dipakai tidak bisa dihapus.';
            else { db()->prepare('DELETE FROM admin WHERE id = ?')->execute([$id]); $pesan = 'Akun dihapus.'; }
        }
    }
    $_SESSION['notif'] = $pesan;
    header('Location: akun.php');
    exit;
}

$notif = ambil_flash('notif');
$judul = 'Akun karyawan';
$halaman = 'akun';
include __DIR__ . '/_atas.php';
include __DIR__ . '/_header.php';
?>
        <?php if ($notif): ?><p class="notif" role="status"><?= e($notif) ?></p><?php endif; ?>
        <section class="panel form-akun">
          <h2>Tambah akun</h2>
          <form method="post" class="form-grid">
            <?= csrf_field() ?><input type="hidden" name="aksi" value="tambah">
            <div class="baris"><label for="nama">Nama lengkap</label><input type="text" id="nama" name="nama" required minlength="3" maxlength="100"></div>
            <div class="baris"><label for="username">Username</label><input type="text" id="username" name="username" required minlength="3" maxlength="50" pattern="[a-zA-Z0-9_.]+" autocomplete="off"></div>
            <div class="baris"><label for="password">Password (minimal 8)</label><input type="password" id="password" name="password" required minlength="8" autocomplete="new-password"></div>
            <div class="baris"><label for="peran">Peran</label><select id="peran" name="peran"><option value="karyawan">Karyawan</option><option value="admin">Admin</option></select></div>
            <div class="baris baris-penuh"><button type="submit" class="tombol">Tambah akun</button></div>
          </form>
        </section>
        <section class="daftar-akun">
          <?php foreach (ambil_semua('SELECT id, username, nama, peran FROM admin ORDER BY id') as $a): ?>
          <article class="panel">
            <h2><?= e($a['nama']) ?></h2>
            <p><?= e($a['username']) ?> · <span class="lencana status-dikonfirmasi"><?= e(ucfirst($a['peran'])) ?></span></p>
            <form method="post" class="aksi-akun">
              <?= csrf_field() ?><input type="hidden" name="aksi" value="password"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
              <input type="password" name="password" placeholder="Password baru" aria-label="Password baru <?= e($a['username']) ?>" required minlength="8" autocomplete="new-password">
              <button type="submit" class="tombol-kecil">Ganti</button>
            </form>
            <?php if ((int)$a['id'] !== (int)$saya['id']): ?>
            <details><summary>Hapus akun</summary>
              <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
              <button type="submit" class="tombol-kecil tombol-bahaya">Ya, hapus <?= e($a['username']) ?></button></form>
            </details>
            <?php endif; ?>
          </article>
          <?php endforeach; ?>
        </section>
<?php include __DIR__ . '/_bawah.php'; ?>
</body>
</html>
