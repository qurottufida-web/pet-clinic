<?php
// GET /api/dashboard.php  (khusus admin): ringkasan untuk halaman Dashboard
// Balasan: 200 { ok, data: { kartu, agenda, perlu_tindakan, terlaris, ... } } | 401 belum login | 405 | 500
require_once __DIR__ . '/../includes/api.php';

api_jalankan(function () {
    wajib_metode('GET');
    wajib_admin_api();
    json_ok(data_dashboard());
});
