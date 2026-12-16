<?php
// POST /api/layanan_simpan.php  (khusus admin)  Body JSON: { id?, nama, deskripsi, ikon, warna, perlu_ambil }
// Tanpa id = TAMBAH layanan baru; dengan id = UBAH layanan. Balasan: 201 dibuat | 200 diubah | 401 | 403 | 404 | 409 nama kembar | 422 | 500
require_once __DIR__ . '/../includes/api.php';

api_jalankan(function () {
    wajib_metode('POST');
    wajib_admin_api();
    $in = baca_input();
    csrf_api($in);

    $id = (int)($in['id'] ?? 0) ?: null;
    $h = simpan_layanan($id, $in);
    if (!$h['ok']) json_gagal($h['status'], $h['pesan'] ?? ($h['status'] === 409 ? reset($h['errors']) : 'Periksa kembali isian yang ditandai.'), $h['errors'] ?? []);
    json_ok(['id' => $h['id']], $id ? 200 : 201);
});
