<?php
// Mengirim ulang janji yang belum masuk Spreadsheet
require_once __DIR__ . '/../includes/fungsi.php';
wajib_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid() || SHEETS_URL === '') { header('Location: janji.php'); exit; }
$ok = 0; $gagal = 0;
foreach (ambil_semua(SELECT_JANJI_LENGKAP . ' WHERE j.dikirim_sheets = 0 ORDER BY j.id LIMIT 20') as $j) {
    $terkirim = kirimKeSheets([
        'aksi' => 'tambah', 'kode' => $j['kode'], 'dibuat' => $j['dibuat_pada'], 'nama' => $j['nama_pemilik'], 'telepon' => $j['telepon'],
        'hewan' => $j['nama_hewan'], 'jenis' => $j['jenis_hewan'], 'usia' => label_usia((int)$j['usia_bulan']), 'layanan' => $j['layanan'],
        'tanggal' => $j['tanggal'], 'jam' => $j['jam'], 'tanggal_ambil' => $j['tanggal_ambil'] ?? '', 'catatan' => $j['catatan'] ?? '', 'status' => $j['status'],
    ]);
    if (!$terkirim) { $gagal++; break; }
    db()->prepare('UPDATE janji SET dikirim_sheets = 1 WHERE id = ?')->execute([$j['id']]);
    $ok++;
}
$_SESSION['notif'] = $gagal ? "Terkirim $ok, lalu gagal. Cek SHEETS_URL dan token." : "$ok janji dikirim ke Spreadsheet.";
header('Location: janji.php');
