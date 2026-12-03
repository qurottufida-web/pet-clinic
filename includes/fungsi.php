<?php
// Fungsi bantu yang dipakai semua halaman. Selalu di-require paling atas.
// Cookie sesi tidak bisa dibaca JavaScript dan tidak ikut terkirim dari situs lain
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/sheets.php';

const JENIS_HEWAN = ['Kucing', 'Anjing', 'Kelinci', 'Hamster', 'Burung', 'Lainnya'];
const JAM_PRAKTIK = ['09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '16:00'];
const STATUS_JANJI = ['baru', 'dikonfirmasi', 'selesai', 'batal'];

// Mengamankan teks sebelum dicetak ke HTML (mencegah XSS)
function e($teks): string {
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

// ---- CSRF: token rahasia agar form hanya bisa dikirim dari halaman kita ----
function csrf_field(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}
function csrf_valid(): bool {
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

// ---- Pesan sekali tampil (flash) ----
function ambil_flash(string $kunci) {
    $nilai = $_SESSION[$kunci] ?? null;
    unset($_SESSION[$kunci]);
    return $nilai;
}

// ---- Login admin ----
function wajib_admin(): void {
    if (empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
}

// ---- Format tampilan ----
function rupiah(int $angka): string {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}
function tgl(?string $tanggal): string {
    if (!$tanggal) return '-';
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $t = strtotime($tanggal);
    return date('j', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t);
}

// ---- Data layanan (indeks array = id layanan) ----
function semua_layanan(): array {
    $hasil = [];
    foreach (db()->query('SELECT * FROM layanan ORDER BY id') as $baris) {
        $hasil[(int)$baris['id']] = $baris;
    }
    return $hasil;
}

// ---- Validasi sisi server (JavaScript saja tidak cukup, karena bisa dilewati) ----
// Mengembalikan [daftar_error, data_bersih]
function validasi_janji(array $in, array $layanan): array {
    $err = [];

    $nama = trim($in['nama'] ?? '');
    if (mb_strlen($nama) < 3) $err['nama'] = 'Nama wajib diisi, minimal 3 huruf.';

    $telepon = trim($in['telepon'] ?? '');
    if (!preg_match('/^08[0-9]{8,11}$/', $telepon)) $err['telepon'] = 'Nomor WhatsApp harus diawali 08 dan berisi 10 sampai 13 angka.';

    $hewan = trim($in['hewan'] ?? '');
    if ($hewan === '') $err['hewan'] = 'Nama hewan wajib diisi.';

    $jenis = $in['jenis'] ?? '';
    if (!in_array($jenis, JENIS_HEWAN, true)) $err['jenis'] = 'Pilih jenis hewan.';

    $usia = trim((string)($in['usia'] ?? ''));
    if (!ctype_digit($usia) || (int)$usia > 30) $err['usia'] = 'Usia harus berupa angka 0 sampai 30.';

    $layananId = (int)($in['layanan'] ?? 0);
    if (!isset($layanan[$layananId])) $err['layanan'] = 'Pilih salah satu layanan.';
    $titip = isset($layanan[$layananId]) && (int)$layanan[$layananId]['perlu_ambil'] === 1;

    $tanggal = $in['tanggal'] ?? '';
    $d = DateTime::createFromFormat('Y-m-d', $tanggal);
    if (!$d || $d->format('Y-m-d') !== $tanggal) $err['tanggal'] = 'Pilih tanggal yang valid.';
    elseif ($tanggal < date('Y-m-d')) $err['tanggal'] = 'Tanggal tidak boleh sebelum hari ini.';

    $jam = $in['jam'] ?? '';
    if (!in_array($jam, JAM_PRAKTIK, true)) $err['jam'] = 'Pilih jam yang tersedia.';

    $ambil = null;
    if ($titip) {
        $ambil = $in['ambil'] ?? '';
        $a = DateTime::createFromFormat('Y-m-d', $ambil);
        if (!$a || $a->format('Y-m-d') !== $ambil) $err['ambil'] = 'Pilih tanggal dikembalikan.';
        elseif (!isset($err['tanggal']) && $ambil <= $tanggal) $err['ambil'] = 'Tanggal dikembalikan harus setelah tanggal penitipan.';
    }

    if (empty($in['setuju'])) $err['setuju'] = 'Centang dulu untuk melanjutkan.';

    $bersih = [
        'nama' => $nama, 'telepon' => $telepon, 'hewan' => $hewan, 'jenis' => $jenis,
        'usia' => (int)$usia, 'layanan_id' => $layananId, 'tanggal' => $tanggal, 'jam' => $jam,
        'ambil' => $ambil, 'titip' => $titip,
        'catatan' => mb_substr(trim($in['keluhan'] ?? ''), 0, 200),
    ];
    return [$err, $bersih];
}
