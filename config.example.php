<?php
// ===== Pengaturan aplikasi. Ubah sesuai komputermu. =====
define('DB_HOST', 'localhost');
define('DB_NAME', 'mochi_pet');
define('DB_USER', 'root');
define('DB_PASS', '');                 // XAMPP bawaan: kosong

// Alamat Web App Google Apps Script (berakhiran /exec). Kosongkan bila belum dibuat.
define('SHEETS_URL', '');
define('SHEETS_TOKEN', 'ganti-dengan-token-rahasia');   // harus sama dengan TOKEN di Code.gs

define('MAKS_PER_JAM', 2);             // maksimal janji pada tanggal dan jam yang sama
date_default_timezone_set('Asia/Jakarta');
