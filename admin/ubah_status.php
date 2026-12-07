<?php
require_once __DIR__ . '/_layout.php';
admin_mulai();

$kembali = kembali_aman('janji.php');
wajib_post($kembali);

$id = (int)($_POST['id'] ?? 0);
$status = $_POST['status'] ?? '';
$j = $id > 0 ? ambil_janji($id) : null;

if (!$j || !in_array($status, STATUS_JANJI, true)) {
    flash_set('Permintaan tidak valid.', 'error');
    ke($kembali);
}

// Janji selesai harus punya tagihan supaya omset tercatat
if ($status === 'selesai' && $j['total'] === null) {
    flash_set('Catat tagihan dulu, lalu simpan. Janji otomatis menjadi selesai.', 'info');
    ke('detail.php?id=' . $id . '#bayar');
}

db()->prepare('UPDATE janji SET status = ? WHERE id = ?')->execute([$status, $id]);
// Samakan statusnya di Google Spreadsheet (diam-diam gagal bila Sheets belum diatur)
kirimKeSheets(['aksi' => 'status', 'kode' => $j['kode'], 'status' => $status]);
flash_set('Status ' . $j['kode'] . ' diubah menjadi ' . LABEL_STATUS[$status] . '.');
ke($kembali);
