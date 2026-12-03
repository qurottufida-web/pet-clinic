<?php
require_once __DIR__ . '/../includes/fungsi.php';
wajib_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid()) {
    $id = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    if ($id > 0 && in_array($status, STATUS_JANJI, true)) {
        $st = db()->prepare('SELECT kode FROM janji WHERE id = ?');
        $st->execute([$id]);
        $kode = $st->fetchColumn();
        if ($kode) {
            db()->prepare('UPDATE janji SET status = ? WHERE id = ?')->execute([$status, $id]);
            // Samakan statusnya di Google Spreadsheet
            kirimKeSheets(['aksi' => 'status', 'kode' => $kode, 'status' => $status]);
            $_SESSION['notif'] = 'Status ' . $kode . ' diubah menjadi ' . $status . '.';
        }
    }
}
header('Location: index.php');
exit;
