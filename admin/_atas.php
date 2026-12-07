<?php
// Kepala dokumen semua halaman admin (termasuk login).
// Variabel yang dipakai: $judul (judul tab), $bodyClass (class pada <body>).
$ver = static function (string $berkas): string {
    $path = __DIR__ . '/../' . $berkas;
    return $berkas . '?v=' . (is_file($path) ? filemtime($path) : 1);
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#2a1d4a">
  <meta name="robots" content="noindex">
  <title><?= e($judul) ?> | Admin Mochi Pet Clinic</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../<?= e($ver('css/style.css')) ?>">
  <link rel="stylesheet" href="../<?= e($ver('css/admin.css')) ?>">
</head>
<body class="<?= e($bodyClass ?? 'admin') ?>">
  <?php include __DIR__ . '/../includes/ikon.php'; ?>
