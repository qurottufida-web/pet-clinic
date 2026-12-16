<?php
// GET /api/layanan_daftar.php  (khusus admin): semua layanan beserta harga dan jumlah janji yang memakainya
require_once __DIR__ . '/../includes/api.php';

api_jalankan(function () {
    wajib_metode('GET');
    wajib_admin_api();
    json_ok(['layanan' => daftar_layanan_admin(), 'ikon' => IKON_LAYANAN, 'warna' => WARNA_LAYANAN]);
});
