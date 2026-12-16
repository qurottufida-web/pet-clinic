<?php
// POST /api/janji_ubah.php  (khusus admin)  Body JSON: { id, nama, telepon, hewan, jenis, usia, layanan, tanggal, jam, ambil, keluhan, status }
// Balasan: 200 { janji } | 401 | 403 CSRF | 404 | 409 duplikat/jam penuh | 422 validasi | 500
require_once __DIR__ . '/../includes/api.php';

api_jalankan(function () {
    wajib_metode('POST');
    wajib_admin_api();
    $in = baca_input();
    csrf_api($in);

    $id = (int)($in['id'] ?? 0);
    if ($id <= 0) json_gagal(422, 'Data tidak valid: id janji tidak dikenal.');

    $h = ubah_janji($id, $in);
    if (!$h['ok']) {
        $pesan = $h['pesan'] ?? ($h['status'] === 409 ? reset($h['errors']) : 'Periksa kembali isian yang ditandai.');
        json_gagal($h['status'], $pesan, $h['errors'] ?? []);
    }
    json_ok(['janji' => $h['janji'], 'statistik' => statistik_janji()]);
});
