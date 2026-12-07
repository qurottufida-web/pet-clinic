<?php
// Memperbarui struktur database lama secara otomatis (aman dijalankan berulang).
// Dipanggil sekali per sesi admin oleh admin_mulai(). Database baru dari database.sql
// sudah lengkap, jadi fungsi ini tidak mengubah apa pun.

function kolom_ada(string $tabel, string $kolom): bool {
    $st = db()->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $st->execute([$tabel, $kolom]);
    return (int)$st->fetchColumn() > 0;
}

function tabel_ada(string $tabel): bool {
    $st = db()->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
    $st->execute([$tabel]);
    return (int)$st->fetchColumn() > 0;
}

function indeks_ada(string $tabel, string $indeks): bool {
    $st = db()->prepare('SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?');
    $st->execute([$tabel, $indeks]);
    return (int)$st->fetchColumn() > 0;
}

function pastikan_skema(): void {
    if (!empty($_SESSION['skema_v2'])) return;
    $pdo = db();

    $kolomBaru = [
        'total'             => 'INT UNSIGNED NULL',
        'diskon'            => 'INT UNSIGNED NOT NULL DEFAULT 0',
        'metode_bayar'      => 'VARCHAR(20) NULL',
        'dibayar_pada'      => 'DATETIME NULL',
        'pengingat_dikirim' => 'TINYINT(1) NOT NULL DEFAULT 0',
        'catatan_admin'     => 'VARCHAR(255) NULL',
    ];
    foreach ($kolomBaru as $nama => $definisi) {
        if (!kolom_ada('janji', $nama)) {
            $pdo->exec('ALTER TABLE janji ADD COLUMN ' . $nama . ' ' . $definisi);
        }
    }

    if (!tabel_ada('janji_item')) {
        $pdo->exec('CREATE TABLE janji_item (
            id        INT AUTO_INCREMENT PRIMARY KEY,
            janji_id  INT          NOT NULL,
            nama_item VARCHAR(80)  NOT NULL,
            harga     INT UNSIGNED NOT NULL,
            qty       SMALLINT UNSIGNED NOT NULL DEFAULT 1,
            FOREIGN KEY (janji_id) REFERENCES janji(id) ON DELETE CASCADE,
            INDEX idx_janji (janji_id)
        )');
    }

    if (!indeks_ada('janji', 'idx_bayar')) {
        $pdo->exec('ALTER TABLE janji ADD INDEX idx_bayar (dibayar_pada)');
    }

    $_SESSION['skema_v2'] = true;
}
