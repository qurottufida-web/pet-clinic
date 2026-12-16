<?php
// POST /api/janji_buat.php  (publik, dipanggil Fetch API dari js/form.js)
// Body JSON : { nama, telepon, hewan, jenis, usia, layanan, tanggal, jam, ambil, keluhan, setuju }
// Header    : X-CSRF-Token
// Balasan   : 201 sukses | 400 JSON rusak | 403 CSRF | 405 metode | 409 duplikat/jam penuh | 422 validasi | 500 server
require_once __DIR__ . '/../includes/api.php';

api_jalankan(function () {
    wajib_metode('POST');
    $in = baca_input();
    csrf_api($in);

    $hasil = simpan_janji($in);
    if (!$hasil['ok']) {
        $pesan = $hasil['status'] === 409 ? reset($hasil['errors']) : 'Periksa kembali isian yang ditandai.';
        json_gagal($hasil['status'], $pesan, $hasil['errors']);
    }
    json_ok(['kode' => $hasil['kode'], 'ringkasan' => $hasil['ringkasan'], 'sheets' => $hasil['sheets']], 201);
});
