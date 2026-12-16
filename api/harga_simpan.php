<?php
// POST /api/harga_simpan.php  (khusus admin)  Body JSON: { id?, layanan_id, nama_item, harga }
// Tanpa id = TAMBAH item harga pada layanan_id; dengan id = UBAH item. Balasan: 201 | 200 | 401 | 403 | 404 | 422 | 500
require_once __DIR__ . '/../includes/api.php';

api_jalankan(function () {
    wajib_metode('POST');
    wajib_admin_api();
    $in = baca_input();
    csrf_api($in);

    $id = (int)($in['id'] ?? 0) ?: null;
    $h = simpan_harga($id, (int)($in['layanan_id'] ?? 0), $in);
    if (!$h['ok']) json_gagal($h['status'], $h['pesan'] ?? 'Periksa kembali isian yang ditandai.', $h['errors'] ?? []);
    json_ok(['id' => $h['id']], $id ? 200 : 201);
});
