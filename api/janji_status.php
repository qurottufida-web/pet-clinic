<?php
// POST /api/janji_status.php  (khusus admin)  Body JSON: { id, status }
// Balasan: 200 status tersimpan | 401 | 403 CSRF | 404 janji tidak ada | 422 status tidak dikenal | 500
require_once __DIR__ . '/../includes/api.php';

api_jalankan(function () {
    wajib_metode('POST');
    wajib_admin_api();
    $in = baca_input();
    csrf_api($in);

    $id = (int)($in['id'] ?? 0);
    $status = (string)($in['status'] ?? '');
    if ($id <= 0 || !in_array($status, STATUS_JANJI, true)) json_gagal(422, 'Data tidak valid: id atau status tidak dikenal.');

    $st = db()->prepare('SELECT kode FROM janji WHERE id = ?');
    $st->execute([$id]);
    $kode = $st->fetchColumn();
    if (!$kode) json_gagal(404, 'Janji tidak ditemukan. Mungkin sudah dihapus.');

    db()->prepare('UPDATE janji SET status = ? WHERE id = ?')->execute([$status, $id]);
    $sheets = kirimKeSheets(['aksi' => 'status', 'kode' => $kode, 'status' => $status]);   // samakan di Spreadsheet

    json_ok(['id' => $id, 'kode' => $kode, 'status' => $status, 'sheets' => $sheets, 'statistik' => statistik_janji()]);
});
