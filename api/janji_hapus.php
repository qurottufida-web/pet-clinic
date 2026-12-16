<?php
// POST /api/janji_hapus.php  (khusus admin)  Body JSON: { id }
// Balasan: 200 terhapus | 401 | 403 CSRF | 404 | 422 | 500
require_once __DIR__ . '/../includes/api.php';

api_jalankan(function () {
    wajib_metode('POST');
    wajib_admin_api();
    $in = baca_input();
    csrf_api($in);

    $id = (int)($in['id'] ?? 0);
    if ($id <= 0) json_gagal(422, 'Data tidak valid: id janji tidak dikenal.');

    $st = db()->prepare('DELETE FROM janji WHERE id = ?');
    $st->execute([$id]);
    if ($st->rowCount() === 0) json_gagal(404, 'Janji tidak ditemukan. Mungkin sudah dihapus.');

    json_ok(['id' => $id, 'statistik' => statistik_janji()]);
});
