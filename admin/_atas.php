<?php
// Bagian <head> semua halaman admin. Variabel yang diisi halaman pemanggil:
//   $judul = judul tab, $kelasBody = (opsional) class tambahan pada <body>
require_once __DIR__ . '/../includes/maskot.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul) ?> | Admin Mochi Pet Clinic</title>
  <meta name="robots" content="noindex">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">   <!-- dibaca JavaScript untuk header X-CSRF-Token -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/admin.css">
</head>
<body class="<?= e($kelasBody ?? '') ?>">
  <?php include __DIR__ . '/../includes/ikon.php'; ?>
