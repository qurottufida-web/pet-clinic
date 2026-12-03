<?php
// Menerima kiriman formulir: cek CSRF -> validasi -> cek duplikat -> simpan ke MySQL -> kirim ke Sheets.
require_once __DIR__ . '/includes/fungsi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    http_response_code(400);
    exit('Permintaan tidak valid. Kembali ke halaman utama lalu coba lagi.');
}

$layanan = semua_layanan();
[$err, $d] = validasi_janji($_POST, $layanan);

// Cegah daftar dua kali (masalah di cerita misi)
if (!$err) {
    $st = db()->prepare("SELECT COUNT(*) FROM janji WHERE telepon = ? AND tanggal = ? AND layanan_id = ? AND status <> 'batal'");
    $st->execute([$d['telepon'], $d['tanggal'], $d['layanan_id']]);
    if ((int)$st->fetchColumn() > 0) $err['telepon'] = 'Nomor ini sudah punya janji untuk layanan dan tanggal tersebut.';
}

// Batasi jumlah janji per jam (penitipan tidak dibatasi)
if (!$err && !$d['titip']) {
    $st = db()->prepare("SELECT COUNT(*) FROM janji WHERE tanggal = ? AND jam = ? AND status <> 'batal'");
    $st->execute([$d['tanggal'], $d['jam']]);
    if ((int)$st->fetchColumn() >= MAKS_PER_JAM) $err['jam'] = 'Jam ini sudah penuh. Silakan pilih jam lain.';
}

// Ada error: kembali ke formulir membawa pesan dan isian lama
if ($err) {
    $_SESSION['errors'] = $err;
    $_SESSION['old'] = $_POST;
    header('Location: index.php#janji');
    exit;
}

// Simpan ke database (prepared statement: aman dari SQL injection)
$kode = 'MPC-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
$st = db()->prepare('INSERT INTO janji (kode, nama_pemilik, telepon, nama_hewan, jenis_hewan, usia_hewan, layanan_id, tanggal, jam, tanggal_ambil, catatan)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
$st->execute([$kode, $d['nama'], $d['telepon'], $d['hewan'], $d['jenis'], $d['usia'], $d['layanan_id'],
              $d['tanggal'], $d['jam'], $d['ambil'], $d['catatan'] !== '' ? $d['catatan'] : null]);
$id = (int)db()->lastInsertId();

// Kirim salinan ke Google Spreadsheet lewat Apps Script
$terkirim = kirimKeSheets([
    'aksi' => 'tambah', 'kode' => $kode, 'dibuat' => date('Y-m-d H:i:s'),
    'nama' => $d['nama'], 'telepon' => $d['telepon'], 'hewan' => $d['hewan'], 'jenis' => $d['jenis'],
    'usia' => $d['usia'], 'layanan' => $layanan[$d['layanan_id']]['nama'],
    'tanggal' => $d['tanggal'], 'jam' => $d['jam'], 'tanggal_ambil' => $d['ambil'] ?? '',
    'catatan' => $d['catatan'], 'status' => 'baru',
]);
db()->prepare('UPDATE janji SET dikirim_sheets = ? WHERE id = ?')->execute([$terkirim ? 1 : 0, $id]);

$_SESSION['kode_terakhir'] = $kode;   // hanya pendaftar ini yang boleh melihat ringkasannya
unset($_SESSION['old'], $_SESSION['errors']);
header('Location: sukses.php?kode=' . urlencode($kode));
exit;
