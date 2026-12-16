<?php
// Jalur CADANGAN tanpa JavaScript (WEB-02). Bila JavaScript aktif, formulir memakai api/janji_buat.php (Fetch API).
// Keduanya memakai fungsi simpan_janji() yang sama, jadi aturan validasinya tidak bisa berbeda.
require_once __DIR__ . '/includes/fungsi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    http_response_code(400);
    exit('Permintaan tidak valid. Kembali ke halaman utama lalu coba lagi.');
}

$hasil = simpan_janji($_POST);

if (!$hasil['ok']) {
    $_SESSION['errors'] = $hasil['errors'];
    $_SESSION['old'] = $_POST;
    header('Location: index.php#janji');
    exit;
}

unset($_SESSION['old'], $_SESSION['errors']);
header('Location: sukses.php?kode=' . urlencode($hasil['kode']));
exit;
