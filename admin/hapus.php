<?php
require_once __DIR__ . '/../includes/fungsi.php';
wajib_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid()) {
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        db()->prepare('DELETE FROM janji WHERE id = ?')->execute([$id]);
        $_SESSION['notif'] = 'Janji berhasil dihapus.';
    }
}
header('Location: index.php');
exit;
