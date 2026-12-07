<?php
// Mengembalikan daftar notifikasi dalam format JSON. Dipanggil JavaScript (lonceng) tiap menit.
require_once __DIR__ . '/../includes/admin.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (empty($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'login']);
    exit;
}
try {
    pastikan_skema();
    echo json_encode(notifikasi_admin(), JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'server']);
}
