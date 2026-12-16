<?php
// Fungsi bantu khusus endpoint JSON di folder api/ (WEB-03 / C3).
// Semua endpoint membalas format yang sama:
//   sukses : { "ok": true,  "data": { ... } }
//   gagal  : { "ok": false, "error": { "pesan": "...", "fields": { "nama": "..." } } }
require_once __DIR__ . '/fungsi.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

// Mengirim balasan JSON lalu menghentikan skrip
function json_balas(int $status, array $isi): void {
    http_response_code($status);
    echo json_encode($isi, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function json_ok(array $data, int $status = 200): void {
    json_balas($status, ['ok' => true, 'data' => $data]);
}
function json_gagal(int $status, string $pesan, array $fields = []): void {
    json_balas($status, ['ok' => false, 'error' => ['pesan' => $pesan, 'fields' => (object)$fields]]);
}

// Pastikan metode HTTP sesuai (405 + header Allow bila salah)
function wajib_metode(string $metode): void {
    if ($_SERVER['REQUEST_METHOD'] !== $metode) {
        header('Allow: ' . $metode);
        json_gagal(405, 'Metode ' . $_SERVER['REQUEST_METHOD'] . ' tidak diizinkan. Gunakan ' . $metode . '.');
    }
}

// Membaca isi permintaan: JSON (dari fetch) atau form biasa
function baca_input(): array {
    $tipe = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($tipe, 'application/json') !== false) {
        $mentah = file_get_contents('php://input');
        $data = json_decode($mentah, true);
        if (!is_array($data)) json_gagal(400, 'Format data tidak valid (bukan JSON yang benar).');
        return $data;
    }
    return $_POST;
}

// Token CSRF dikirim lewat header X-CSRF-Token (atau field "csrf" di body)
function csrf_api(array $input): void {
    $kirim = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($input['csrf'] ?? '');
    if (empty($_SESSION['csrf']) || !is_string($kirim) || !hash_equals($_SESSION['csrf'], $kirim)) {
        json_gagal(403, 'Sesi keamanan tidak cocok. Muat ulang halaman lalu coba lagi.');
    }
}

// Versi JSON dari wajib_admin(): membalas 401, bukan mengalihkan ke halaman login
function wajib_admin_api(): void {
    if (!akun_aktif()) {
        json_gagal(401, 'Sesi admin berakhir. Silakan masuk lagi.');
    }
}

// Menangkap error tak terduga: detail masuk log server, pengguna hanya melihat pesan umum
function api_jalankan(callable $isi): void {
    try {
        $isi();
    } catch (Throwable $ex) {
        error_log('[API] ' . $ex->getMessage() . ' @ ' . $ex->getFile() . ':' . $ex->getLine());
        json_gagal(500, 'Terjadi kesalahan di server. Silakan coba lagi sebentar lagi.');
    }
}
