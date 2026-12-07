<?php
require_once __DIR__ . '/_layout.php';
admin_mulai();

wajib_post('janji.php');

$id = (int)($_POST['id'] ?? 0);
$j = $id > 0 ? ambil_janji($id) : null;
if ($j) {
    db()->prepare('DELETE FROM janji WHERE id = ?')->execute([$id]);   // rincian tagihan ikut terhapus (ON DELETE CASCADE)
    flash_set('Janji ' . $j['kode'] . ' dihapus.');
} else {
    flash_set('Janji tidak ditemukan.', 'error');
}
ke('janji.php');
