<?php
require_once __DIR__ . '/includes/fungsi.php';

$kode = $_GET['kode'] ?? '';
// Ringkasan hanya tampil untuk pendaftar yang barusan mengirim (kode ada di sesi)
if ($kode === '' || ($_SESSION['kode_terakhir'] ?? '') !== $kode) { header('Location: index.php'); exit; }

$st = db()->prepare('SELECT j.*, l.nama AS layanan, l.perlu_ambil FROM janji j JOIN layanan l ON l.id = j.layanan_id WHERE j.kode = ?');
$st->execute([$kode]);
$j = $st->fetch();
if (!$j) { header('Location: index.php'); exit; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Janji temu terkirim | Mochi Pet Clinic</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
</head>
<body class="halaman-tengah">
  <?php include __DIR__ . '/includes/ikon.php'; ?>
  <main class="kartu kartu-sukses">
    <svg class="ikon ikon-besar"><use href="#i-centang"/></svg>
    <h1>Janji temu terkirim</h1>
    <p>Kami akan mengonfirmasi lewat WhatsApp. Simpan kode ini:</p>
    <p class="kode-janji"><?= e($j['kode']) ?></p>
    <dl class="ringkasan">
      <dt>Pemilik</dt><dd><?= e($j['nama_pemilik']) ?></dd>
      <dt>WhatsApp</dt><dd><?= e($j['telepon']) ?></dd>
      <dt>Hewan</dt><dd><?= e($j['nama_hewan']) ?> (<?= e($j['jenis_hewan']) ?>, <?= e(label_usia((int)$j['usia_bulan'])) ?>)</dd>
      <dt>Layanan</dt><dd><?= e($j['layanan']) ?></dd>
      <?php if ($j['perlu_ambil']): ?>
      <dt>Dititipkan</dt><dd><?= e(tgl($j['tanggal'])) ?>, pukul <?= e($j['jam']) ?></dd>
      <dt>Dikembalikan</dt><dd><?= e(tgl($j['tanggal_ambil'])) ?></dd>
      <?php else: ?>
      <dt>Jadwal</dt><dd><?= e(tgl($j['tanggal'])) ?>, pukul <?= e($j['jam']) ?></dd>
      <?php endif; ?>
      <dt>Status</dt><dd>Menunggu konfirmasi</dd>
    </dl>
    <a class="tombol tombol-garis" href="index.php">Kembali ke beranda</a>
  </main>

  <!-- Tombol WhatsApp mengambang: pengunjung bisa chat admin lebih dulu (nomor diatur di config.php: ADMIN_WA) -->
  <div class="wa-mengambang">
    <a class="wa-tombol" href="<?= e(tautan_wa_admin('Halo Admin Mochi Pet Clinic, saya ingin bertanya tentang layanan dan janji temu.')) ?>" target="_blank" rel="noopener" aria-label="Chat admin lewat WhatsApp"><svg class="ikon"><use href="#i-whatsapp"/></svg></a>
    <span class="wa-label" aria-hidden="true">Chat admin</span>
  </div>
</body>
</html>
