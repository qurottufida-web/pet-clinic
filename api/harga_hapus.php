<?php
// POST /api/harga_hapus.php  (khusus admin)  Body JSON: { id }
// Balasan: 200 | 401 | 403 | 404 | 422 | 500
require_once __DIR__ . '/../includes/api.php';

api_jalankan(function () {
    wajib_metode('POST');
    wajib_admin_api();
    $in = baca_input();
    csrf_api($in);

    $id = (int)($in['id'] ?? 0);
    if ($id <= 0) json_gagal(422, 'Data tidak valid: id item harga tidak dikenal.');
    $h = hapus_harga($id);
    if (!$h['ok']) json_gagal($h['status'], $h['pesan']);
    json_ok(['id' => $id]);
});
