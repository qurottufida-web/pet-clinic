<?php
// GET /api/janji_daftar.php?status=baru&q=mochi  (khusus admin)
// Balasan: 200 { ok, data: { janji: [...], jumlah, statistik: {...} } } | 401 belum login | 405 | 500
require_once __DIR__ . '/../includes/api.php';

api_jalankan(function () {
    wajib_metode('GET');
    wajib_admin_api();

    $status = (string)($_GET['status'] ?? '');
    $q = trim((string)($_GET['q'] ?? ''));
    $janji = daftar_janji($status, mb_substr($q, 0, 60));

    json_ok(['janji' => $janji, 'jumlah' => count($janji), 'statistik' => statistik_janji()]);
});
