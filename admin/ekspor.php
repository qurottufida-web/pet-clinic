<?php
// Unduh semua janji sebagai CSV (bisa dibuka di Excel atau diimpor ke Google Sheets)
require_once __DIR__ . '/../includes/fungsi.php';
wajib_admin();
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="janji-' . date('Y-m-d') . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, ['Kode', 'Pemilik', 'WhatsApp', 'Hewan', 'Jenis', 'Usia', 'Layanan', 'Tanggal', 'Jam', 'Tanggal kembali', 'Catatan', 'Status', 'Biaya'], ',', '"', '');
foreach (ambil_semua(SELECT_JANJI_LENGKAP . ' ORDER BY j.tanggal, j.jam') as $j) {
    $baris = [$j['kode'], $j['nama_pemilik'], $j['telepon'], $j['nama_hewan'], $j['jenis_hewan'], label_usia((int)$j['usia_bulan']),
              $j['layanan'], $j['tanggal'], $j['jam'], $j['tanggal_ambil'], $j['catatan'], $j['status'], $j['biaya']];
    // Awalan =,+,-,@ diberi kutip agar tidak dijalankan sebagai rumus
    fputcsv($out, array_map(fn($v) => preg_match('/^[=+\-@]/', (string)$v) ? "'" . $v : $v, $baris), ',', '"', '');
}
