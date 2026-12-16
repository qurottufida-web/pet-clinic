<?php
// Koneksi ke MySQL memakai PDO. Dipanggil lewat db().
require_once __DIR__ . '/../config.php';

function db(): PDO {
    static $pdo = null;               // koneksi dibuat sekali saja
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER, DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,        // error jadi exception
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,   // hasil berupa array
                PDO::ATTR_EMULATE_PREPARES => false,                // prepared statement asli
            ]
        );
        perbarui_database($pdo);
    }
    return $pdo;
}

// Menyesuaikan database versi lama secara otomatis. Aman dijalankan berulang: hanya bekerja bila kolomnya belum sesuai.
function perbarui_database(PDO $pdo): void {
    $ada = fn(string $tabel, string $kolom): bool => (bool)$pdo->query("SHOW COLUMNS FROM $tabel LIKE '$kolom'")->fetch();

    if (!$ada('admin', 'peran')) {
        $pdo->exec("ALTER TABLE admin ADD peran ENUM('admin','karyawan') NOT NULL DEFAULT 'karyawan'");
        $pdo->exec("UPDATE admin SET peran = 'admin'");   // semua akun lama adalah pengelola
    }
    if (!$ada('janji', 'biaya')) $pdo->exec('ALTER TABLE janji ADD biaya INT UNSIGNED NOT NULL DEFAULT 0');
    if ($ada('janji', 'usia_hewan')) {                    // usia lama dalam tahun, sekarang dalam bulan
        if (!$ada('janji', 'usia_bulan')) $pdo->exec('ALTER TABLE janji ADD usia_bulan SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER usia_hewan');
        $pdo->exec('UPDATE janji SET usia_bulan = usia_hewan * 12');
        $pdo->exec('ALTER TABLE janji DROP usia_hewan');
    }
}
